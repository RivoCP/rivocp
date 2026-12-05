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
}
