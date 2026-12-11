<?php

namespace App\Livewire;

use App\Services\SystemDiagnosticsService;
use Filament\Notifications\Notification;
use Livewire\Component;

class ServerDiagnosticsPanel extends Component
{
    public int $serverId = 1;

    public string $diagTab = 'config';

    /** @var array<int, array<string, mixed>> */
    public array $serverChecks = [];

    /** @var array<int, array<string, mixed>> */
    public array $domainResults = [];

    public function mount(int $serverId = 1): void
    {
        $this->serverId = $serverId;
        $this->serverChecks = SystemDiagnosticsService::runServerSelfCheck();
    }

    public function runSelfCheck(): void
    {
        abort_unless(auth()->user()?->typ === 'admin', 403);
        $this->serverChecks = SystemDiagnosticsService::runServerSelfCheck();
        Notification::make()->title('System-Konfigurationscheck abgeschlossen')->success()->send();
    }

    public function runDomainValidation(): void
    {
        abort_unless(auth()->user()?->typ === 'admin', 403);
        $this->diagTab = 'domains';
        $this->domainResults = SystemDiagnosticsService::validateAllDomains();
        Notification::make()->title(count($this->domainResults) . ' Domains validiert')->success()->send();
    }

    public function render()
    {
        return view('livewire.server-diagnostics-panel');
    }
}
