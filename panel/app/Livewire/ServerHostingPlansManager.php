<?php

namespace App\Livewire;

use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Component;
use RivoCP\Plans\Models\HostingPlan;

class ServerHostingPlansManager extends Component
{
    public string $name = '';

    public int $diskQuotaMb = 10240;

    public int $trafficQuotaMb = 256000;

    public int $maxWebDomains = 5;

    public int $maxDatabases = 5;

    public int $maxMailboxes = 15;

    public int $quotaWarnPct = 80;

    public bool $allowWebTerminal = false;

    public bool $allowWorkers = false;

    public bool $allowPython = false;

    public function createPlan(): void
    {
        abort_unless(auth()->user()?->typ === 'admin', 403);
        if (! Schema::hasTable('rivo_hosting_plans')) {
            return;
        }
        $name = trim($this->name);
        if ($name === '') {
            Notification::make()->title('Bitte einen Tarifnamen eingeben')->danger()->send();

            return;
        }
        $slug = Str::slug($name) ?: ('plan-' . random_int(100, 999));

        HostingPlan::query()->updateOrCreate(
            ['slug' => $slug],
            [
                'name' => $name,
                'disk_quota_mb' => max(256, $this->diskQuotaMb),
                'traffic_quota_mb' => max(1024, $this->trafficQuotaMb),
                'max_web_domains' => max(1, $this->maxWebDomains),
                'max_databases' => max(0, $this->maxDatabases),
                'max_mailboxes' => max(0, $this->maxMailboxes),
                'quota_warn_pct' => max(50, min(99, $this->quotaWarnPct)),
                'allow_web_terminal' => $this->allowWebTerminal ? 'y' : 'n',
                'allow_workers' => $this->allowWorkers ? 'y' : 'n',
                'allow_python' => $this->allowPython ? 'y' : 'n',
            ]
        );

        $this->name = '';
        Notification::make()->title("Hosting-Tarif „{$name}“ gespeichert")->success()->send();
    }

    public function deletePlan(int $id): void
    {
        abort_unless(auth()->user()?->typ === 'admin', 403);
        if (Schema::hasTable('rivo_hosting_plans')) {
            HostingPlan::query()->where('id', $id)->delete();
            Notification::make()->title('Hosting-Tarif gelöscht')->info()->send();
        }
    }

    public function render()
    {
        $plans = Schema::hasTable('rivo_hosting_plans')
            ? HostingPlan::query()->orderBy('disk_quota_mb')->get()
            : collect();

        return view('livewire.server-hosting-plans-manager', ['plans' => $plans]);
    }
}
