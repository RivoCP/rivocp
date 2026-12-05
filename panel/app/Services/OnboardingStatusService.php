<?php

namespace App\Services;

use App\Models\IntegratedService;
use App\Models\RivoUser;
use App\Models\ServerPhp;
use App\Models\TurnstileSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RivoCP\Dns\Models\DnsProvider;

class OnboardingStatusService
{
    public function stateFilePath(): string
    {
        return storage_path('app/rivocp-onboarding.json');
    }

    public function isCompleted(): bool
    {
        $path = $this->stateFilePath();
        if (! is_file($path)) {
            return false;
        }

        $decoded = json_decode((string) @file_get_contents($path), true);

        return is_array($decoded) && (bool) ($decoded['completed'] ?? false);
    }

    public function markCompleted(?string $username = null): void
    {
        $path = $this->stateFilePath();
        $dir = dirname($path);
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        @file_put_contents($path, json_encode([
            'completed' => true,
            'completed_at' => now()->toIso8601String(),
            'completed_by' => $username ?: (auth()->user()?->username ?? 'admin'),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    public function reset(): void
    {
        $path = $this->stateFilePath();
        if (is_file($path)) {
            @unlink($path);
        }
    }

    /**
     * @return array<string, array{done: bool, title_de: string, title_en: string, detail_de: string, detail_en: string}>
     */
    public function checks(): array
    {
        $admin2fa = false;
        if (Schema::hasTable('sys_user') && Schema::hasColumn('sys_user', 'otp_type')) {
            $admin2fa = RivoUser::query()
                ->where('typ', 'admin')
                ->where('active', 1)
                ->whereRaw('LOWER(COALESCE(otp_type, "")) = ?', ['totp'])
                ->exists();
        }

        $cloudflareReady = false;
        if (Schema::hasTable('rivo_dns_providers')) {
            $cloudflareReady = DnsProvider::query()
                ->where('driver', 'cloudflare')
                ->where('active', 'y')
                ->exists();
        }

        $phpCount = 0;
        if (Schema::hasTable('server_php')) {
            $phpCount = ServerPhp::query()->where('active', 'y')->count();
        }

        $beszelReady = false;
        if (Schema::hasTable('rivo_integrated_services')) {
            $beszelReady = IntegratedService::query()
                ->where('service_key', 'beszel')
                ->where('enabled', 'y')
                ->exists();
        }

        $turnstileReady = false;
        if (Schema::hasTable('rivo_turnstile_settings')) {
            $turnstileReady = TurnstileSetting::query()
                ->where('enabled', 'y')
                ->exists();
        }

        $backupReady = false;
        if (Schema::hasTable('rivo_backup_targets')) {
            $backupReady = DB::table('rivo_backup_targets')
                ->where('active', 'y')
                ->exists();
        }

        return [
            'cloudflare_dns' => [
                'done' => $cloudflareReady,
                'title_de' => 'Cloudflare DNS & ACME DNS-01',
                'title_en' => 'Cloudflare DNS & ACME DNS-01',
                'detail_de' => $cloudflareReady ? 'Cloudflare-Anbieter aktiv eingerichtet' : 'Noch kein Cloudflare-API-Token hinterlegt',
                'detail_en' => $cloudflareReady ? 'Cloudflare provider configured & active' : 'No Cloudflare API token configured yet',
            ],
            'admin_2fa' => [
                'done' => $admin2fa,
                'title_de' => 'Admin Zwei-Faktor-Authentifizierung (2FA)',
                'title_en' => 'Admin Two-Factor Authentication (2FA)',
                'detail_de' => $admin2fa ? 'TOTP-2FA für Admin aktiviert' : 'Empfohlen: TOTP-2FA im Benutzermenü aktivieren',
                'detail_en' => $admin2fa ? 'TOTP 2FA enabled for admin' : 'Recommended: enable TOTP 2FA in User Menu',
            ],
            'php_versions' => [
                'done' => $phpCount > 0,
                'title_de' => 'PHP-FPM Versionen',
                'title_en' => 'PHP-FPM Versions',
                'detail_de' => $phpCount > 0 ? "{$phpCount} aktive PHP-Version(en) registriert" : 'Noch keine PHP-FPM-Versionen erkannt',
                'detail_en' => $phpCount > 0 ? "{$phpCount} active PHP version(s) registered" : 'No PHP-FPM versions discovered yet',
            ],
            'beszel_monitoring' => [
                'done' => $beszelReady,
                'title_de' => 'Beszel Monitoring & SnappyMail SSO',
                'title_en' => 'Beszel Monitoring & SnappyMail SSO',
                'detail_de' => $beszelReady ? 'Beszel-Monitoring aktiviert' : 'Optional: Live-Server-Monitoring & Webmail-SSO prüfen',
                'detail_en' => $beszelReady ? 'Beszel monitoring enabled' : 'Optional: review live monitoring & webmail SSO',
            ],
            'turnstile' => [
                'done' => $turnstileReady,
                'title_de' => 'Cloudflare Turnstile Login-Schutz',
                'title_en' => 'Cloudflare Turnstile Bot Protection',
                'detail_de' => $turnstileReady ? 'Turnstile-Botschutz aktiv' : 'Optional: Unsichtbaren Login-Botschutz aktivieren',
                'detail_en' => $turnstileReady ? 'Turnstile bot protection active' : 'Optional: enable invisible login bot protection',
            ],
            'backups' => [
                'done' => $backupReady,
                'title_de' => 'Offsite-Backups (Borg / S3 / SFTP)',
                'title_en' => 'Offsite Backups (Borg / S3 / SFTP)',
                'detail_de' => $backupReady ? 'Mindestens ein Backup-Ziel aktiv' : 'Empfohlen: Externes Backup-Ziel anlegen',
                'detail_en' => $backupReady ? 'At least one backup target active' : 'Recommended: configure an offsite backup target',
            ],
        ];
    }

    /**
     * @return array{completed: bool, done_count: int, total_count: int, percent: int, checks: array<string, array<string, mixed>>}
     */
    public function summary(): array
    {
        $checks = $this->checks();
        $total = count($checks);
        $done = count(array_filter($checks, fn (array $c): bool => (bool) $c['done']));

        return [
            'completed' => $this->isCompleted(),
            'done_count' => $done,
            'total_count' => $total,
            'percent' => $total > 0 ? (int) round(($done / $total) * 100) : 100,
            'checks' => $checks,
        ];
    }
}
