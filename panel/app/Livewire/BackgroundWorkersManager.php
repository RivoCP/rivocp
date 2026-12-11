<?php

namespace App\Livewire;

use App\Models\WebDomain;
use App\Services\DatalogService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Component;
use RivoCP\Workers\Models\BackgroundWorker;

class BackgroundWorkersManager extends Component
{
    public int $serverId = 1;

    public int $webDomainId = 0;

    public string $name = '';

    public string $command = 'php artisan queue:work --sleep=3 --tries=3';

    public string $workingDir = '/var/www';

    public string $systemUser = 'www-data';

    public int $numprocs = 1;

    public bool $autoRestart = true;

    public function mount(int $serverId = 1, int $webDomainId = 0): void
    {
        $this->serverId = $serverId;
        $this->webDomainId = $webDomainId;

        if ($webDomainId > 0) {
            $domain = WebDomain::query()->find($webDomainId);
            if ($domain) {
                $this->workingDir = rtrim((string) $domain->document_root, '/') . '/web';
                $this->systemUser = (string) ($domain->system_user ?: 'www-data');
                $this->name = $domain->domain . ' Queue Worker';
            }
        }
    }

    public function createWorker(): void
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);
        if ($this->webDomainId === 0) {
            abort_unless($user->typ === 'admin', 403);
        }

        $name = trim($this->name);
        $cmd = trim($this->command);
        if ($name === '' || $cmd === '') {
            Notification::make()->title('Name und Befehl sind erforderlich')->danger()->send();

            return;
        }

        $slug = Str::slug($name, '-');
        if ($slug === '' || strlen($slug) < 2) {
            $slug = 'worker-' . random_int(100, 999);
        }
        $slug = substr($slug, 0, 44);
        if (Schema::hasTable('rivo_background_workers')) {
            $baseSlug = $slug;
            $suffix = 2;
            while (BackgroundWorker::query()->where('server_id', $this->serverId)->where('slug', $slug)->exists()) {
                $slug = substr($baseSlug, 0, 44) . '-' . $suffix++;
            }
        }

        $sysUser = preg_match('/^[a-z][a-z0-9_-]{1,31}$/', $this->systemUser) ? $this->systemUser : 'www-data';
        $workDir = str_starts_with(trim($this->workingDir), '/') ? trim($this->workingDir) : '/var/www';
        if (str_contains($workDir, '..')) {
            $workDir = '/var/www';
        }

        // Lock website-scoped workers strictly to the domain's own system_user and docroot
        if ($this->webDomainId > 0) {
            $domain = WebDomain::query()->find($this->webDomainId);
            if (! $domain) {
                return;
            }
            if ($user->typ !== 'admin' && (int) $domain->sys_groupid !== (int) $user->default_group) {
                abort(403);
            }
            $sysUser = (string) ($domain->system_user ?: 'www-data');
            $baseDir = rtrim((string) $domain->document_root, '/');
            if ($workDir !== $baseDir && ! str_starts_with($workDir, $baseDir . '/')) {
                $workDir = $baseDir . '/web';
            }
        }

        $workerId = 0;
        if (Schema::hasTable('rivo_background_workers')) {
            $w = BackgroundWorker::query()->create([
                'server_id' => $this->serverId,
                'web_domain_id' => $this->webDomainId > 0 ? $this->webDomainId : null,
                'name' => $name,
                'slug' => $slug,
                'system_user' => $sysUser,
                'working_dir' => $workDir,
                'command' => $cmd,
                'numprocs' => max(1, min(8, $this->numprocs)),
                'auto_restart' => $this->autoRestart ? 'y' : 'n',
                'status' => 'queued',
            ]);
            $workerId = (int) $w->id;
        }

        $this->queueWorkerDatalog('i', max(1, $workerId), [
            'id' => $workerId,
            'slug' => $slug,
            'system_user' => $sysUser,
            'working_dir' => $workDir,
            'command' => $cmd,
            'auto_restart' => $this->autoRestart ? 'y' : 'n',
            'desired_state' => 'running',
        ]);

        $this->name = '';
        Notification::make()->title("Hintergrund-Worker „{$name}“ erstellt")->body('rivocpd erstellt den systemd-Service und startet ihn automatisch.')->success()->send();
    }

    public function controlWorker(int $id, string $state): void
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);
        if ($this->webDomainId === 0) {
            abort_unless($user->typ === 'admin', 403);
        }
        if (! Schema::hasTable('rivo_background_workers')) {
            return;
        }
        $q = BackgroundWorker::query()->where('server_id', $this->serverId);
        if ($this->webDomainId > 0) {
            $q->where('web_domain_id', $this->webDomainId);
        }
        $w = $q->find($id);
        if (! $w) {
            return;
        }
        if ($state === 'delete') {
            $this->queueWorkerDatalog('d', (int) $w->id, ['id' => (int) $w->id, 'slug' => $w->slug]);
            $w->delete();
            Notification::make()->title("Worker „{$w->name}“ entfernt")->info()->send();

            return;
        }
        $w->status = $state === 'running' ? 'running' : 'stopped';
        $w->save();
        $this->queueWorkerDatalog('u', (int) $w->id, [
            'id' => (int) $w->id,
            'slug' => $w->slug,
            'system_user' => $w->system_user,
            'working_dir' => $w->working_dir,
            'command' => $w->command,
            'auto_restart' => $w->auto_restart,
            'desired_state' => $state,
        ]);
        Notification::make()->title("Worker „{$w->name}“ → {$state}")->success()->send();
    }

    private function queueWorkerDatalog(string $action, int $id, array $payload): void
    {
        if (Schema::hasTable('sys_datalog')) {
            app(DatalogService::class)->record(
                table: 'rivo_background_workers',
                action: $action,
                primaryField: 'id',
                primaryId: $id,
                oldRecord: $action === 'd' ? $payload : [],
                newRecord: $action === 'd' ? [] : $payload,
                serverId: $this->serverId,
            );
        }
    }

    public function render()
    {
        $workers = collect();
        if (Schema::hasTable('rivo_background_workers')) {
            $q = BackgroundWorker::query()->where('server_id', $this->serverId);
            if ($this->webDomainId > 0) {
                $q->where('web_domain_id', $this->webDomainId);
            }
            $workers = $q->latest('id')->get();
        }

        return view('livewire.background-workers-manager', [
            'workers' => $workers,
        ]);
    }
}
