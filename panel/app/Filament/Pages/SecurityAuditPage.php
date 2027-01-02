<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Firewalls\FirewallResource;
use App\Filament\Resources\MailDomains\MailDomainResource;
use App\Filament\Resources\MailServerHardenings\MailServerHardeningResource;
use App\Filament\Resources\ServerPhps\ServerPhpResource;
use App\Filament\Resources\Servers\ServerResource;
use App\Filament\Resources\WebDomains\WebDomainResource;
use App\Models\MailDomain;
use App\Models\SecurityAudit;
use App\Models\Server;
use App\Models\WebDomain;
use App\Support\RivoLang;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use RivoCP\Mail\Services\AutoMailDnsProvisioner;

class SecurityAuditPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldExclamation;

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.security-audit';

    public int $serverId = 1;

    public string $targetDomain = '';

    public ?int $selectedAuditId = null;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::nav('security', 'Sicherheit', 'Security');
    }

    public static function getNavigationLabel(): string
    {
        return RivoLang::label('Sicherheits-Audit (Lynis · Trivy · TLS · Mail)', 'Security Audit (Lynis · Trivy · TLS · Mail)');
    }

    public function getTitle(): string
    {
        return RivoLang::label('Security Audit Suite (Lynis · Trivy · TLS · Mail)', 'Security Audit Suite (Lynis · Trivy · TLS · Mail)');
    }

    public static function canAccess(): bool
    {
        return Auth::user()?->typ === 'admin';
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $first = Server::query()->where('active', 1)->orderBy('server_id')->first();
        if ($first) {
            $this->serverId = (int) $first->server_id;
            $this->targetDomain = (string) ($first->server_name ?? '');
        }
    }

    public function triggerAudit(string $scanner): void
    {
        abort_unless(static::canAccess(), 403);

        if (! in_array($scanner, ['all', 'lynis', 'trivy', 'testssl', 'mail'], true)) {
            return;
        }

        if ($scanner === 'mail') {
            $this->runMailSecurityAudit();

            return;
        }

        $target = trim($this->targetDomain);
        if ($scanner === 'testssl' && $target === '') {
            Notification::make()
                ->title('Bitte eine Ziel-Domain für testssl.sh angeben')
                ->warning()
                ->send();

            return;
        }

        $audit = SecurityAudit::query()->create([
            'server_id' => $this->serverId,
            'scanner' => $scanner,
            'target' => $target,
            'status' => 'pending',
            'summary' => 'Queued for rivocpd execution',
            'requested_by' => (string) (Auth::user()?->username ?? 'admin'),
        ]);

        $this->selectedAuditId = (int) $audit->id;

        Notification::make()
            ->title("Security Audit ({$scanner}) gestartet")
            ->body("Audit #{$audit->id} wurde an rivocpd (Server #{$this->serverId}) übergeben.")
            ->success()
            ->send();
    }

    public function selectAudit(int $id): void
    {
        $this->selectedAuditId = $id;
    }

    public function deleteAudit(int $id): void
    {
        abort_unless(static::canAccess(), 403);

        SecurityAudit::query()->where('id', $id)->delete();
        if ($this->selectedAuditId === $id) {
            $this->selectedAuditId = null;
        }

        Notification::make()
            ->title("Audit #{$id} gelöscht")
            ->success()
            ->send();
    }

    public function clearFailedAudits(): void
    {
        abort_unless(static::canAccess(), 403);

        $deleted = SecurityAudit::query()
            ->whereIn('status', ['failed', 'error'])
            ->delete();

        $this->selectedAuditId = null;

        Notification::make()
            ->title("{$deleted} fehlgeschlagene(s) Audit(s) gelöscht")
            ->success()
            ->send();
    }

    private function runMailSecurityAudit(): void
    {
        $domains = MailDomain::withoutGlobalScopes()
            ->where('server_id', $this->serverId)
            ->where('active', 'y')
            ->orderBy('domain')
            ->get();

        $findings = [];
        $critical = 0;
        $high = 0;
        $medium = 0;
        $score = 100;

        if ($domains->isEmpty()) {
            $findings[] = [
                'scanner' => 'mail',
                'severity' => 'medium',
                'title' => 'Keine aktiven E-Mail-Domains auf diesem Server',
                'detail' => 'Legen Sie unter E-Mail → E-Mail-Domains eine Domain an, um DKIM, SPF & DMARC zu prüfen.',
            ];
            $medium++;
            $score = 80;
        }

        $provisioner = app(AutoMailDnsProvisioner::class);
        foreach ($domains as $md) {
            $d = (string) $md->domain;
            if (($md->dkim ?? 'n') !== 'y' || trim((string) ($md->dkim_public ?? '')) === '') {
                $findings[] = [
                    'scanner' => 'mail',
                    'severity' => 'high',
                    'title' => "{$d}: DKIM-Schlüssel fehlt oder deaktiviert",
                    'detail' => "Generieren Sie unter E-Mail-Domains → {$d} → DKIM & Sicherheit einen 2048-Bit DKIM-Schlüssel.",
                ];
                $high++;
                $score -= 15;
            }

            $rep = $provisioner->inspectMailDns($md);
            foreach ($rep['items'] as $it) {
                if ($it['status'] === 'duplicate') {
                    $findings[] = [
                        'scanner' => 'mail',
                        'severity' => 'critical',
                        'title' => "{$d}: Doppelter {$it['type']}-Eintrag ({$it['label']})",
                        'detail' => 'Mehrere Einträge gefunden: ' . implode(' | ', $it['existing']),
                    ];
                    $critical++;
                    $score -= 20;
                } elseif ($it['status'] === 'missing') {
                    $isCore = in_array(strtoupper((string) $it['label']), ['MX', 'SPF', 'DKIM', 'DMARC'], true);
                    $sev = $isCore ? 'high' : 'medium';
                    $findings[] = [
                        'scanner' => 'mail',
                        'severity' => $sev,
                        'title' => "{$d}: Fehlender Mail-DNS-Eintrag ({$it['type']} " . rtrim($it['name'], '.') . ')',
                        'detail' => 'Empfohlener Wert: ' . $it['proposed'],
                    ];
                    if ($isCore) {
                        $high++;
                        $score -= 10;
                    } else {
                        $medium++;
                        $score -= 4;
                    }
                }
            }

            if ($rep['dmarc_policy'] === 'none') {
                $findings[] = [
                    'scanner' => 'mail',
                    'severity' => 'medium',
                    'title' => "{$d}: DMARC-Policy steht nur auf p=none",
                    'detail' => 'Empfehlung: Nach der Testphase auf p=quarantine oder p=reject umstellen.',
                ];
                $medium++;
                $score -= 5;
            }
        }

        $score = max(0, min(100, $score));
        $grade = match (true) {
            $score >= 95 => 'A+',
            $score >= 85 => 'A',
            $score >= 70 => 'B',
            $score >= 55 => 'C',
            default => 'D',
        };

        $audit = SecurityAudit::query()->create([
            'server_id' => $this->serverId,
            'scanner' => 'mail',
            'target' => $domains->pluck('domain')->implode(', ') ?: 'mail',
            'status' => 'completed',
            'score' => $score,
            'grade' => $grade,
            'critical_count' => $critical,
            'high_count' => $high,
            'medium_count' => $medium,
            'summary' => "Mail-Audit ({$domains->count()} Domain(s)) · Score {$score}/100 ({$grade}) · C:{$critical} H:{$high} M:{$medium}",
            'findings_json' => json_encode($findings, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'requested_by' => (string) (Auth::user()?->username ?? 'admin'),
            'completed_at' => now(),
        ]);

        $this->selectedAuditId = (int) $audit->id;

        Notification::make()
            ->title("Mail-Security-Audit abgeschlossen ({$grade} · {$score}/100)")
            ->body(count($findings) === 0 ? 'Alle Mail-DNS- & DKIM-Prüfungen bestanden.' : count($findings) . ' Hinweis(e) / Problem(e) gefunden.')
            ->status($critical > 0 || $high > 0 ? 'warning' : 'success')
            ->send();
    }

    /**
     * @return Collection<int, SecurityAudit>
     */
    public function getRecentAuditsProperty(): Collection
    {
        return SecurityAudit::query()
            ->orderByDesc('id')
            ->limit(20)
            ->get();
    }

    public function getLatestLynisProperty(): ?SecurityAudit
    {
        return SecurityAudit::query()
            ->whereIn('scanner', ['lynis', 'all'])
            ->where('status', 'completed')
            ->whereNotNull('score')
            ->orderByDesc('id')
            ->first();
    }

    public function getLatestTrivyProperty(): ?SecurityAudit
    {
        return SecurityAudit::query()
            ->whereIn('scanner', ['trivy', 'all'])
            ->where('status', 'completed')
            ->orderByDesc('id')
            ->first();
    }

    public function getLatestTlsProperty(): ?SecurityAudit
    {
        return SecurityAudit::query()
            ->whereIn('scanner', ['testssl', 'all'])
            ->where('status', 'completed')
            ->whereNotNull('grade')
            ->orderByDesc('id')
            ->first();
    }

    public function getSelectedAuditProperty(): ?SecurityAudit
    {
        if (! $this->selectedAuditId) {
            return $this->recentAudits->first();
        }

        return SecurityAudit::query()->find($this->selectedAuditId);
    }

    /**
     * Findings for the selected audit, sorted CRITICAL -> HIGH -> MEDIUM -> LOW,
     * enriched with contextual `fix_url` & `fix_label` links to the matching panel page.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getSelectedFindingsProperty(): array
    {
        $audit = $this->selectedAudit;
        if (! $audit) {
            return [];
        }

        $raw = $audit->parsedFindings();
        if (empty($raw)) {
            return [];
        }

        $rank = [
            'critical' => 4,
            'high' => 3,
            'medium' => 2,
            'warn' => 2,
            'warning' => 2,
            'low' => 1,
            'info' => 0,
        ];

        usort($raw, function (array $a, array $b) use ($rank): int {
            $ra = $rank[strtolower((string) ($a['severity'] ?? 'info'))] ?? 0;
            $rb = $rank[strtolower((string) ($b['severity'] ?? 'info'))] ?? 0;

            return $rb <=> $ra;
        });

        $mailMap = [];
        try {
            $mailMap = MailDomain::withoutGlobalScopes()
                ->pluck('domain_id', 'domain')
                ->mapWithKeys(fn ($id, $dom): array => [strtolower(trim((string) $dom)) => (int) $id])
                ->all();
        } catch (\Throwable) {
            // ignore in isolated unit tests without mail_domain table
        }

        $webMap = [];
        try {
            $webMap = WebDomain::withoutGlobalScopes()
                ->pluck('domain_id', 'domain')
                ->mapWithKeys(fn ($id, $dom): array => [strtolower(trim((string) $dom)) => (int) $id])
                ->all();
        } catch (\Throwable) {
            // ignore in isolated unit tests without web_domain table
        }

        $auditScanner = strtolower((string) ($audit->scanner ?? ''));
        $auditTarget = strtolower(trim((string) ($audit->target ?? '')));

        return array_map(function (array $f) use ($auditScanner, $auditTarget, $mailMap, $webMap): array {
            $fix = $this->resolveFixAction($f, $auditScanner, $auditTarget, $mailMap, $webMap);
            $f['fix_url'] = $fix['url'];
            $f['fix_label'] = $fix['label'];

            return $f;
        }, $raw);
    }

    /**
     * Resolve the best matching Filament admin URL for a security audit finding.
     *
     * @param  array<string, mixed>  $finding
     * @param  array<string, int>  $mailMap
     * @param  array<string, int>  $webMap
     * @return array{url: ?string, label: string}
     */
    public function resolveFixAction(
        array $finding,
        string $auditScanner = '',
        string $auditTarget = '',
        array $mailMap = [],
        array $webMap = []
    ): array {
        $scanner = strtolower((string) ($finding['scanner'] ?? $auditScanner));
        $title = (string) ($finding['title'] ?? ($finding['id'] ?? ''));
        $detail = (string) ($finding['detail'] ?? '');
        $haystack = strtolower($title . ' ' . $detail);

        // Extract leading "example.com: ..." domain if present
        $domain = '';
        if (preg_match('/^([a-z0-9](?:[a-z0-9-]*[a-z0-9])?(?:\.[a-z0-9-]+)+)\s*:/i', trim($title), $m)) {
            $domain = strtolower($m[1]);
        } elseif ($auditTarget !== '' && ! str_contains($auditTarget, ',') && str_contains($auditTarget, '.')) {
            $domain = $auditTarget;
        }

        $safeUrl = static function (string $class, string $page = 'index', array $params = []): ?string {
            if (! class_exists($class)) {
                return null;
            }
            try {
                return $params !== [] ? $class::getUrl($page, $params) : $class::getUrl($page);
            } catch (\Throwable) {
                try {
                    return $class::getUrl();
                } catch (\Throwable) {
                    return null;
                }
            }
        };

        // 1. Mail / DKIM / SPF / DMARC / MTA-STS / MX findings -> MailDomain edit page
        if ($scanner === 'mail' || preg_match('/\b(dkim|dmarc|spf|mta-sts|mail-dns|mx-eintrag|e-mail-domain)\b/i', $haystack)) {
            if ($domain !== '' && isset($mailMap[$domain])) {
                return [
                    'url' => $safeUrl(MailDomainResource::class, 'edit', ['record' => $mailMap[$domain]]),
                    'label' => RivoLang::label('Beheben', 'Fix'),
                ];
            }

            return [
                'url' => $safeUrl(MailDomainResource::class),
                'label' => RivoLang::label('Mail-Domains', 'Mail Domains'),
            ];
        }

        // 2. Postfix / Dovecot / Rspamd hardening
        if (preg_match('/\b(postfix|dovecot|rspamd|smtp|imap)\b/i', $haystack)) {
            return [
                'url' => $safeUrl(MailServerHardeningResource::class),
                'label' => RivoLang::label('Mail-Hardening', 'Mail Hardening'),
            ];
        }

        // 3. TLS / SSL / HSTS / testssl findings -> WebDomain edit or Certificates
        if ($scanner === 'testssl' || preg_match('/\b(tls|ssl|hsts|certificate|zertifikat|cipher|https)\b/i', $haystack)) {
            if ($domain !== '' && isset($webMap[$domain])) {
                return [
                    'url' => $safeUrl(WebDomainResource::class, 'edit', ['record' => $webMap[$domain]]),
                    'label' => RivoLang::label('Beheben', 'Fix'),
                ];
            }
            $certUrl = $safeUrl(\RivoCP\Certificates\Filament\Resources\CertificateResource::class);

            return [
                'url' => $certUrl ?? $safeUrl(WebDomainResource::class),
                'label' => RivoLang::label('TLS prüfen', 'Check TLS'),
            ];
        }

        // 4. Firewall / UFW / Open ports
        if (preg_match('/\b(ufw|firewall|iptables|nftables|open port|offene ports)\b/i', $haystack)) {
            return [
                'url' => $safeUrl(FirewallResource::class),
                'label' => RivoLang::label('Firewall', 'Firewall'),
            ];
        }

        // 5. CrowdSec / Bruteforce / Fail2ban / IPS
        if (preg_match('/\b(crowdsec|fail2ban|bruteforce|ips|bouncer|ssh.*auth)\b/i', $haystack)) {
            return [
                'url' => $safeUrl(\RivoCP\CrowdSec\Filament\Pages\CrowdSecWebUiPage::class),
                'label' => RivoLang::label('CrowdSec', 'CrowdSec'),
            ];
        }

        // 6. PHP configuration / versions
        if (preg_match('/\b(php|expose_php|disable_functions|php-fpm)\b/i', $haystack)) {
            return [
                'url' => $safeUrl(ServerPhpResource::class),
                'label' => RivoLang::label('PHP', 'PHP'),
            ];
        }

        // 7. Trivy / CVEs / OS packages / Kernel updates -> System Updates
        if ($scanner === 'trivy' || preg_match('/\b(cve-|package|upgrade|update|kernel|vulnerable|outdated|apt|composer|npm)\b/i', $haystack)) {
            return [
                'url' => $safeUrl(SystemUpdatesPage::class),
                'label' => RivoLang::label('Updates', 'Updates'),
            ];
        }

        // 8. Default fallback -> Server settings
        return [
            'url' => $safeUrl(ServerResource::class),
            'label' => RivoLang::label('Server', 'Server'),
        ];
    }

    /**
     * @return array<int, string>
     */
    public function getServersProperty(): array
    {
        return Server::query()
            ->where('active', 1)
            ->orderBy('server_id')
            ->pluck('server_name', 'server_id')
            ->all();
    }
}
