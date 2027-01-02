<?php

namespace App\Services;

use App\Models\UpdateJob;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

/**
 * Fetches official RivoCP micro-patches (patches.json from RivoCP/registry) and latest
 * releases, validates HTTPS + SHA-256 integrity, and dispatches update/rollback jobs to rivocpd.
 */
class UpdateCatalogService
{
    public const PATCHES_URL = 'https://raw.githubusercontent.com/RivoCP/registry/main/patches.json';

    private const CACHE_KEY = 'rivocp:updates:patches:v1';

    /**
     * @return array<int, array<string, mixed>>
     */
    public function availablePatches(bool $fresh = false): array
    {
        if ($fresh) {
            Cache::forget(self::CACHE_KEY);
        }

        return Cache::remember(self::CACHE_KEY, now()->addMinutes(10), function (): array {
            try {
                $res = Http::connectTimeout(2)->timeout(5)->acceptJson()->get(self::PATCHES_URL);
                if (! $res->successful()) {
                    return [];
                }
                $patches = $res->json('patches');
                if (! is_array($patches)) {
                    return [];
                }

                return array_values(array_filter($patches, fn ($p) => is_array($p) && ! empty($p['id'])));
            } catch (\Throwable) {
                return [];
            }
        });
    }

    /**
     * Validate a patch manifest entry's files strictly against RivoCP HTTPS + 64-hex SHA-256 rules.
     *
     * @param  array<string, mixed>  $patch
     */
    public function validatePatch(array $patch): void
    {
        $id = trim((string) ($patch['id'] ?? ''));
        if ($id === '' || ! preg_match('/^[A-Za-z0-9._-]{3,64}$/', $id)) {
            throw new InvalidArgumentException('Invalid patch ID.');
        }

        $files = $patch['files'] ?? [];
        if (! is_array($files)) {
            throw new InvalidArgumentException('Patch files must be an array.');
        }

        foreach ($files as $file) {
            $url = (string) ($file['url'] ?? '');
            $sha = strtolower((string) ($file['sha256'] ?? ''));
            $target = (string) ($file['target_path'] ?? '');

            if (! str_starts_with($url, 'https://raw.githubusercontent.com/RivoCP/')) {
                throw new InvalidArgumentException("Untrusted patch URL: {$url}");
            }
            if (! preg_match('/^[a-f0-9]{64}$/', $sha)) {
                throw new InvalidArgumentException("Invalid SHA-256 checksum for {$target}");
            }
            if ($target === '' || str_contains($target, '..') || str_starts_with($target, '/')) {
                throw new InvalidArgumentException("Unsafe patch target path: {$target}");
            }
        }
    }

    public function queueHotfix(string $patchId, int $serverId = 1, string $requestedBy = 'admin'): UpdateJob
    {
        $patch = collect($this->availablePatches())->firstWhere('id', $patchId);
        if (! is_array($patch)) {
            throw new InvalidArgumentException("Patch {$patchId} not found in official registry.");
        }

        $this->validatePatch($patch);

        return UpdateJob::query()->create([
            'server_id' => $serverId,
            'job_type' => 'hotfix_apply',
            'channel' => 'stable',
            'patch_id' => $patchId,
            'payload_json' => json_encode($patch, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            'status' => 'pending',
            'output' => 'Queued micro-patch for rivocpd',
            'requested_by' => $requestedBy,
        ]);
    }

    public function queueRollback(string $patchId, int $serverId = 1, string $requestedBy = 'admin'): UpdateJob
    {
        if (! preg_match('/^[A-Za-z0-9._-]{3,64}$/', $patchId)) {
            throw new InvalidArgumentException('Invalid patch ID.');
        }

        return UpdateJob::query()->create([
            'server_id' => $serverId,
            'job_type' => 'hotfix_rollback',
            'channel' => 'stable',
            'patch_id' => $patchId,
            'payload_json' => json_encode(['id' => $patchId], JSON_THROW_ON_ERROR),
            'status' => 'pending',
            'output' => 'Queued micro-patch rollback for rivocpd',
            'requested_by' => $requestedBy,
        ]);
    }

    public function queueFullUpdate(string $channel = 'stable', int $serverId = 1, string $requestedBy = 'admin'): UpdateJob
    {
        $safeChannel = in_array($channel, ['stable', 'dev'], true) ? $channel : 'stable';

        return UpdateJob::query()->create([
            'server_id' => $serverId,
            'job_type' => 'full_update',
            'channel' => $safeChannel,
            'patch_id' => null,
            'payload_json' => json_encode(['channel' => $safeChannel], JSON_THROW_ON_ERROR),
            'status' => 'pending',
            'output' => "Queued full RivoCP ({$safeChannel}) update for rivocpd",
            'requested_by' => $requestedBy,
        ]);
    }

    /**
     * Detect the running RivoCP version for `applies_to` patch filtering.
     */
    public function currentVersion(): string
    {
        $configured = trim((string) config('app.rivocp_version', ''));
        if ($configured !== '') {
            return ltrim($configured, 'vV');
        }

        $cfgFile = '/usr/local/rivocp/server/lib/config.inc.php';
        if (is_file($cfgFile) && is_readable($cfgFile)) {
            $raw = @file_get_contents($cfgFile);
            if (is_string($raw) && preg_match("/define\(\s*'ISPC_APP_VERSION'\s*,\s*'([^']+)'\s*\)/", $raw, $m)) {
                $ver = trim($m[1]);
                if ($ver !== '' && ! str_contains($ver, 'dev')) {
                    return ltrim($ver, 'vV');
                }
            }
        }

        return '1.0.0';
    }

    /**
     * Evaluate space/comma-separated semver constraints like `>=1.0.0 <1.0.1` or `>=0.1.0`.
     */
    public function matchesVersionConstraint(string $version, string $constraint): bool
    {
        $constraint = trim($constraint);
        if ($constraint === '' || $constraint === '*') {
            return true;
        }

        $normVer = ltrim(trim($version), 'vV');
        $parts = preg_split('/[\s,]+/', $constraint) ?: [];
        foreach ($parts as $part) {
            $part = trim($part);
            if ($part === '' || $part === '*') {
                continue;
            }
            if (! preg_match('/^(>=|<=|!=|==|>|<|=)?\s*v?([0-9]+(?:\.[0-9]+){0,2}(?:-[0-9A-Za-z.-]+)?)$/', $part, $m)) {
                continue;
            }
            $op = $m[1] === '' || $m[1] === '=' ? '==' : $m[1];
            $target = $m[2];
            if (! version_compare($normVer, $target, $op)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Return active applied patch IDs (installed via `hotfix_apply` and not subsequently rolled back).
     *
     * @return array<int, string>
     */
    public function appliedPatchIds(): array
    {
        try {
            $jobs = UpdateJob::query()
                ->whereIn('job_type', ['hotfix_apply', 'hotfix_rollback'])
                ->where('status', 'completed')
                ->whereNotNull('patch_id')
                ->orderBy('id')
                ->get(['patch_id', 'job_type']);

            $state = [];
            foreach ($jobs as $job) {
                $pid = (string) $job->patch_id;
                if ($pid === '') {
                    continue;
                }
                $state[$pid] = ($job->job_type === 'hotfix_apply');
            }

            return array_keys(array_filter($state));
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Build the global Admin Patch Alert Banner payload for unapplied `critical`, `high`, or `recommended` patches.
     * Returns `null` when no banner-worthy patches are pending.
     *
     * @return array{severity: string, count: int, top_patch: array<string, mixed>, patches: array<int, array<string, mixed>>, dismissible: bool, fingerprint: string}|null
     */
    public function pendingBannerSummary(?string $versionOverride = null): ?array
    {
        $patches = $this->availablePatches();
        if (empty($patches)) {
            return null;
        }

        $applied = array_flip($this->appliedPatchIds());
        $currentVersion = $versionOverride ?? $this->currentVersion();

        $rank = [
            'critical' => 4,
            'high' => 3,
            'security' => 3,
            'recommended' => 2,
            'optional' => 1,
            'low' => 1,
        ];

        $pending = [];
        foreach ($patches as $patch) {
            $id = trim((string) ($patch['id'] ?? ''));
            if ($id === '' || isset($applied[$id])) {
                continue;
            }
            $appliesTo = (string) ($patch['applies_to'] ?? '*');
            if (! $this->matchesVersionConstraint($currentVersion, $appliesTo)) {
                continue;
            }
            $sev = strtolower(trim((string) ($patch['severity'] ?? 'recommended')));
            if ($sev === 'security') {
                $sev = 'high';
            }
            if (($rank[$sev] ?? 0) < 2) {
                // Skip optional/low patches from the global page banner
                continue;
            }
            $patch['_norm_severity'] = in_array($sev, ['critical', 'high', 'recommended'], true) ? $sev : 'recommended';
            $patch['_rank'] = $rank[$patch['_norm_severity']] ?? 2;
            $pending[] = $patch;
        }

        if (empty($pending)) {
            return null;
        }

        usort($pending, fn (array $a, array $b): int => ($b['_rank'] <=> $a['_rank']) ?: strcmp((string) ($b['released_at'] ?? ''), (string) ($a['released_at'] ?? '')));

        $top = $pending[0];
        $severity = (string) $top['_norm_severity'];
        $ids = array_map(fn (array $p): string => (string) ($p['id'] ?? ''), $pending);

        return [
            'severity' => $severity,
            'count' => count($pending),
            'top_patch' => [
                'id' => (string) ($top['id'] ?? ''),
                'title' => (string) ($top['title'] ?? 'Security / System Patch'),
                'description' => (string) ($top['description'] ?? ''),
                'severity' => $severity,
            ],
            'patches' => $pending,
            'dismissible' => $severity === 'recommended',
            'fingerprint' => substr(hash('sha256', implode('|', $ids)), 0, 16),
        ];
    }
}
