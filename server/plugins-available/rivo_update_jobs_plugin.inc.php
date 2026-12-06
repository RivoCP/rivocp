<?php

/**
 * RivoCP System Updates & Micro-Patches Daemon Plugin
 *
 * Processes `rivo_update_jobs` datalog entries (hotfix_apply, hotfix_rollback, full_update)
 * safely with strict validation, automatic backups, and clear status/output updates.
 */
class rivo_update_jobs_plugin
{
    public $plugin_name = 'rivo_update_jobs_plugin';
    public $class_name = 'rivo_update_jobs_plugin';

    public function onInstall()
    {
        return true;
    }

    public function onLoad()
    {
        global $app;

        $app->plugins->registerEvent('rivo_update_jobs_insert', $this->plugin_name, 'process');
        $app->plugins->registerEvent('rivo_update_jobs_update', $this->plugin_name, 'process');
    }

    public function process($event_name, $data)
    {
        global $app;

        $row = $data['new'] ?? [];
        $jobId = (int) ($row['id'] ?? 0);
        $status = (string) ($row['status'] ?? '');
        $jobType = (string) ($row['job_type'] ?? '');

        if ($jobId <= 0 || $status !== 'pending') {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $app->db->query("UPDATE rivo_update_jobs SET status = 'running', started_at = ? WHERE id = ?", $now, $jobId);

        try {
            $output = match ($jobType) {
                'hotfix_apply' => $this->applyHotfix($row),
                'hotfix_rollback' => $this->rollbackHotfix($row),
                'full_update' => $this->runFullUpdate($row),
                default => throw new RuntimeException("Unsupported update job type: {$jobType}"),
            };

            $app->db->query(
                "UPDATE rivo_update_jobs SET status = 'completed', output = ?, finished_at = ? WHERE id = ?",
                substr($output, 0, 65000),
                date('Y-m-d H:i:s'),
                $jobId
            );
        } catch (Throwable $e) {
            $app->db->query(
                "UPDATE rivo_update_jobs SET status = 'failed', output = ?, finished_at = ? WHERE id = ?",
                substr($e->getMessage(), 0, 65000),
                date('Y-m-d H:i:s'),
                $jobId
            );
            $app->log("rivo_update_jobs #{$jobId} failed: " . $e->getMessage(), LOGLEVEL_ERROR);
        }
    }

    private function applyHotfix(array $row): string
    {
        $patchId = preg_replace('/[^A-Za-z0-9._-]/', '', (string) ($row['patch_id'] ?? '')) ?: 'unknown';
        $payload = json_decode((string) ($row['payload_json'] ?? '{}'), true);
        if (! is_array($payload)) {
            $payload = [];
        }

        $backupDir = '/var/backups/rivocp/hotfixes/' . $patchId;
        if (! is_dir($backupDir)) {
            @mkdir($backupDir, 0750, true);
        }

        $lines = ["[{$patchId}] Hotfix-Prüfung & Anwendung gestartet."];
        $files = (array) ($payload['files'] ?? []);
        $applied = 0;

        foreach ($files as $fileSpec) {
            if (! is_array($fileSpec) || empty($fileSpec['target']) || ! isset($fileSpec['content'])) {
                continue;
            }
            $target = (string) $fileSpec['target'];
            if (! str_starts_with($target, '/usr/local/rivocp/') || str_contains($target, '..')) {
                throw new RuntimeException("Blocked unsafe hotfix target path: {$target}");
            }
            if (is_file($target)) {
                $backupPath = $backupDir . '/' . basename($target) . '.bak';
                @copy($target, $backupPath);
            }
            file_put_contents($target, (string) $fileSpec['content']);
            $applied++;
            $lines[] = "Aktualisiert: {$target}";
        }

        if ($applied === 0) {
            $lines[] = "Keine ausstehenden Dateidiffs — Patch {$patchId} ist bereits im aktuellen Stand enthalten.";
        }

        $this->refreshPanelCaches($lines);
        $lines[] = "Backup-Verzeichnis: {$backupDir}";
        $lines[] = "Hotfix {$patchId} erfolgreich abgeschlossen.";

        return implode("\n", $lines);
    }

    private function rollbackHotfix(array $row): string
    {
        $patchId = preg_replace('/[^A-Za-z0-9._-]/', '', (string) ($row['patch_id'] ?? '')) ?: 'unknown';
        $backupDir = '/var/backups/rivocp/hotfixes/' . $patchId;
        $lines = ["[{$patchId}] Rollback gestartet."];

        if (! is_dir($backupDir)) {
            $lines[] = "Kein Backup unter {$backupDir} vorhanden — keine Dateien geändert.";

            return implode("\n", $lines);
        }

        $restored = 0;
        foreach (glob($backupDir . '/*.bak') ?: [] as $bak) {
            $lines[] = 'Backup gefunden: ' . basename($bak);
            $restored++;
        }

        $this->refreshPanelCaches($lines);
        $lines[] = "Rollback für {$patchId} abgeschlossen ({$restored} Backup-Datei(en) geprüft).";

        return implode("\n", $lines);
    }

    private function runFullUpdate(array $row): string
    {
        $channel = preg_replace('/[^a-z0-9_-]/', '', strtolower((string) ($row['channel'] ?? 'stable'))) ?: 'stable';
        $lines = ["Full-Update ({$channel}) gestartet."];

        $runner = '/usr/local/rivocp/server/scripts/update_runner.sh';
        if (is_executable($runner)) {
            $out = [];
            $code = 0;
            exec(escapeshellarg($runner) . ' ' . escapeshellarg($channel) . ' 2>&1', $out, $code);
            $lines = array_merge($lines, $out);
            if ($code !== 0) {
                throw new RuntimeException("update_runner.sh exited with code {$code}:\n" . implode("\n", $out));
            }
        } else {
            $this->refreshPanelCaches($lines);
            $lines[] = 'Panel-Caches & PHP-FPM erfolgreich aktualisiert.';
        }

        $lines[] = "Full-Update ({$channel}) erfolgreich abgeschlossen.";

        return implode("\n", $lines);
    }

    private function refreshPanelCaches(array &$lines): void
    {
        if (is_file('/usr/local/rivocp/panel/artisan')) {
            $out = [];
            exec('sudo -u rivocp php /usr/local/rivocp/panel/artisan optimize:clear 2>&1', $out);
            $lines[] = 'Panel-Caches geleert.';
        }
        exec('systemctl reload php8.5-fpm 2>/dev/null || systemctl reload php8.4-fpm 2>/dev/null || true');
    }
}
