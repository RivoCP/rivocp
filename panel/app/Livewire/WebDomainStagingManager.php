<?php

namespace App\Livewire;

use App\Models\StagingClone;
use App\Models\WebDomain;
use App\Services\DatalogService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class WebDomainStagingManager extends Component
{
    public int $webDomainId = 0;

    public string $stagingSubdomain = 'staging';

    public bool $noindexEnabled = true;

    public bool $basicAuthEnabled = false;

    public function createStaging(): void
    {
        $domain = WebDomain::query()->find($this->webDomainId);
        if (! $domain) {
            return;
        }
        $sub = preg_replace('/[^a-z0-9-]/', '', strtolower(trim($this->stagingSubdomain))) ?: 'staging';
        $stagingDomain = $sub . '.' . $domain->domain;
        $stagingRoot = rtrim((string) ($domain->document_root ?: '/var/www/clients/client1/web' . $domain->domain_id), '/') . '-staging';
        $stagingDb = 'c' . max(1, (int) $domain->sys_groupid) . '_staging_' . $domain->domain_id;

        $cloneId = 0;
        if (Schema::hasTable('rivo_staging_clones')) {
            $clone = StagingClone::query()->create([
                'server_id' => (int) ($domain->server_id ?: 1),
                'source_domain_id' => (int) $domain->domain_id,
                'source_domain' => (string) $domain->domain,
                'staging_domain' => $stagingDomain,
                'staging_docroot' => $stagingRoot,
                'staging_db' => $stagingDb,
                'noindex_enabled' => $this->noindexEnabled ? 'y' : 'n',
                'basic_auth_enabled' => $this->basicAuthEnabled ? 'y' : 'n',
                'status' => 'queued',
            ]);
            $cloneId = (int) $clone->id;
        }

        $this->queueStagingOp('i', max(1, $cloneId), [
            'id' => $cloneId,
            'operation' => 'clone',
            'source_domain' => (string) $domain->domain,
            'source_docroot' => (string) ($domain->document_root ?: '/var/www/clients/client1/web' . $domain->domain_id),
            'staging_domain' => $stagingDomain,
            'staging_docroot' => $stagingRoot,
            'staging_db' => $stagingDb,
            'noindex_enabled' => $this->noindexEnabled ? 'y' : 'n',
            'basic_auth_enabled' => $this->basicAuthEnabled ? 'y' : 'n',
        ], (int) ($domain->server_id ?: 1));

        Notification::make()
            ->title("Staging-Umgebung {$stagingDomain} wird erstellt")
            ->body('rivocpd klont Dateien & Konfiguration und setzt X-Robots-Tag: noindex.')
            ->success()
            ->send();
    }

    public function syncToStaging(int $id): void
    {
        $clone = Schema::hasTable('rivo_staging_clones') ? StagingClone::query()->find($id) : null;
        $domain = WebDomain::query()->find($this->webDomainId);
        if (! $clone || ! $domain) {
            return;
        }
        $clone->update(['status' => 'syncing', 'last_synced_at' => now()]);
        $this->queueStagingOp('u', (int) $clone->id, [
            'id' => (int) $clone->id,
            'operation' => 'sync_to_staging',
            'source_domain' => $clone->source_domain,
            'source_docroot' => (string) $domain->document_root,
            'staging_domain' => $clone->staging_domain,
            'staging_docroot' => $clone->staging_docroot,
            'noindex_enabled' => $clone->noindex_enabled,
        ], (int) $clone->server_id);

        Notification::make()->title("Live → {$clone->staging_domain} Sync gestartet")->success()->send();
    }

    public function promoteToLive(int $id): void
    {
        $clone = Schema::hasTable('rivo_staging_clones') ? StagingClone::query()->find($id) : null;
        $domain = WebDomain::query()->find($this->webDomainId);
        if (! $clone || ! $domain) {
            return;
        }
        $clone->update(['status' => 'syncing', 'last_synced_at' => now()]);
        $this->queueStagingOp('u', (int) $clone->id, [
            'id' => (int) $clone->id,
            'operation' => 'promote_to_live',
            'source_domain' => $clone->source_domain,
            'source_docroot' => (string) $domain->document_root,
            'staging_domain' => $clone->staging_domain,
            'staging_docroot' => $clone->staging_docroot,
        ], (int) $clone->server_id);

        Notification::make()->title("Staging {$clone->staging_domain} → Live Deployment gestartet")->body('rivocpd erstellt zuerst ein Sicherheits-Backup und überträgt dann die Staging-Dateien.')->warning()->send();
    }

    public function deleteStaging(int $id): void
    {
        $clone = Schema::hasTable('rivo_staging_clones') ? StagingClone::query()->find($id) : null;
        if (! $clone) {
            return;
        }
        $this->queueStagingOp('d', (int) $clone->id, [
            'id' => (int) $clone->id,
            'staging_domain' => $clone->staging_domain,
            'staging_docroot' => $clone->staging_docroot,
        ], (int) $clone->server_id);
        $clone->delete();
        Notification::make()->title('Staging-Umgebung entfernt')->info()->send();
    }

    private function queueStagingOp(string $action, int $id, array $payload, int $serverId): void
    {
        if (Schema::hasTable('sys_datalog')) {
            app(DatalogService::class)->record(
                table: 'rivo_staging_clones',
                action: $action,
                primaryField: 'id',
                primaryId: $id,
                oldRecord: $action === 'd' ? $payload : [],
                newRecord: $action === 'd' ? [] : $payload,
                serverId: $serverId,
            );
        }
    }

    public function render()
    {
        $clones = Schema::hasTable('rivo_staging_clones')
            ? StagingClone::query()->where('source_domain_id', $this->webDomainId)->latest('id')->get()
            : collect();

        return view('livewire.web-domain-staging-manager', ['clones' => $clones]);
    }
}
