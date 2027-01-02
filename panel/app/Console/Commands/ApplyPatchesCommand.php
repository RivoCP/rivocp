<?php

namespace App\Console\Commands;

use App\Models\UpdateJob;
use App\Services\UpdateCatalogService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;

/**
 * Checks `RivoCP/registry/patches.json` for applicable unapplied micro-patches,
 * verifies HTTPS origin + SHA-256 checksums, backs up original files, applies them atomically,
 * and records `completed` `hotfix_apply` jobs in `rivo_update_jobs`.
 *
 * Called automatically at the end of a fresh RivoCP AutoInstaller installation.
 */
class ApplyPatchesCommand extends Command
{
    protected $signature = 'rivocp:patches:apply
        {--server-id=1 : Target RivoCP server ID for rivo_update_jobs audit records}
        {--dry-run : List applicable patches without modifying files}';

    protected $description = 'Check and apply all pending signed RivoCP micro-patches for the current version';

    public function handle(UpdateCatalogService $catalog): int
    {
        $serverId = max(1, (int) $this->option('server-id'));
        $dryRun = (bool) $this->option('dry-run');

        $version = $catalog->currentVersion();
        $patches = $catalog->availablePatches(fresh: true);
        $applied = array_flip($catalog->appliedPatchIds());

        $pending = [];
        foreach ($patches as $patch) {
            $id = trim((string) ($patch['id'] ?? ''));
            if ($id === '' || isset($applied[$id])) {
                continue;
            }
            if (! $catalog->matchesVersionConstraint($version, (string) ($patch['applies_to'] ?? '*'))) {
                continue;
            }
            $pending[] = $patch;
        }

        if ($pending === []) {
            $this->info("No pending micro-patches for RivoCP {$version}.");

            return self::SUCCESS;
        }

        // Apply oldest -> newest so overlapping file patches converge deterministically
        usort($pending, fn (array $a, array $b): int => strcmp((string) ($a['id'] ?? ''), (string) ($b['id'] ?? '')));

        $this->info(sprintf('Found %d pending micro-patch(es) for RivoCP %s.', count($pending), $version));

        $appliedCount = 0;
        $postActions = [];

        foreach ($pending as $patch) {
            $id = (string) $patch['id'];
            $title = (string) ($patch['title'] ?? $id);

            try {
                $catalog->validatePatch($patch);
            } catch (\Throwable $e) {
                $this->error("Skipping invalid patch {$id}: {$e->getMessage()}");

                continue;
            }

            if ($dryRun) {
                $this->line("  [dry-run] Would apply {$id}: {$title}");

                continue;
            }

            $files = is_array($patch['files'] ?? null) ? $patch['files'] : [];
            $backupDir = storage_path('app/patch-backups/' . $id);
            $staged = [];
            $failedReason = null;

            foreach ($files as $file) {
                $url = (string) $file['url'];
                $expectedSha = strtolower((string) $file['sha256']);
                $targetRel = ltrim((string) $file['target_path'], '/');

                try {
                    $resp = Http::connectTimeout(5)->timeout(20)->get($url);
                    if (! $resp->successful()) {
                        $failedReason = "Download failed for {$targetRel} (HTTP {$resp->status()})";

                        break;
                    }
                    $body = $resp->body();
                    $actualSha = hash('sha256', $body);
                    if (! hash_equals($expectedSha, $actualSha)) {
                        $failedReason = "SHA-256 mismatch for {$targetRel} (expected {$expectedSha}, got {$actualSha})";

                        break;
                    }
                    $staged[] = ['target' => base_path($targetRel), 'rel' => $targetRel, 'body' => $body];
                } catch (\Throwable $e) {
                    $failedReason = "Error fetching {$targetRel}: {$e->getMessage()}";

                    break;
                }
            }

            if ($failedReason !== null) {
                $this->error("  ✗ {$id} failed: {$failedReason}");
                $this->recordJob($serverId, $id, $patch, 'failed', $failedReason);

                continue;
            }

            foreach ($staged as $item) {
                $dst = $item['target'];
                $dir = dirname($dst);
                if (! is_dir($dir)) {
                    @mkdir($dir, 0755, true);
                }
                if (is_file($dst)) {
                    $bakFile = $backupDir . '/' . $item['rel'];
                    if (! is_dir(dirname($bakFile))) {
                        @mkdir(dirname($bakFile), 0750, true);
                    }
                    @copy($dst, $bakFile);
                }
                $tmp = $dst . '.rivocp-patch.tmp';
                file_put_contents($tmp, $item['body']);
                rename($tmp, $dst);
            }

            foreach (is_array($patch['post_actions'] ?? null) ? $patch['post_actions'] : [] as $act) {
                if (is_string($act) && in_array($act, ['view:clear', 'cache:clear', 'config:clear', 'filament:optimize'], true)) {
                    $postActions[$act] = true;
                }
            }

            $this->recordJob($serverId, $id, $patch, 'completed', 'Applied automatically during installation (' . count($staged) . ' file(s), SHA-256 verified)');
            $this->info("  ✓ Applied {$id}: {$title}");
            $appliedCount++;
        }

        if (! $dryRun && $appliedCount > 0) {
            foreach (array_keys($postActions) as $act) {
                try {
                    Artisan::call($act);
                } catch (\Throwable) {
                    // non-fatal
                }
            }
        }

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $patch
     */
    private function recordJob(int $serverId, string $patchId, array $patch, string $status, string $output): void
    {
        try {
            UpdateJob::query()->create([
                'server_id' => $serverId,
                'job_type' => 'hotfix_apply',
                'channel' => 'stable',
                'patch_id' => $patchId,
                'payload_json' => json_encode($patch, JSON_UNESCAPED_SLASHES),
                'status' => $status,
                'output' => $output,
                'requested_by' => 'autoinstaller',
                'completed_at' => now(),
            ]);
        } catch (\Throwable) {
            // DB table may not exist yet in isolated contexts
        }
    }
}
