<?php

namespace App\Filament\Pages;

use App\Models\SecurityAudit;
use App\Models\Server;
use App\Support\RivoLang;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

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
        return RivoLang::label('Security Audit (Lynis · Trivy · TLS)', 'Security Audit (Lynis · Trivy · TLS)');
    }

    public function getTitle(): string
    {
        return RivoLang::label('Security Audit Suite (Lynis · Trivy · testssl.sh)', 'Security Audit Suite (Lynis · Trivy · testssl.sh)');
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

        if (! in_array($scanner, ['all', 'lynis', 'trivy', 'testssl'], true)) {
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
