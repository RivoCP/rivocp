<?php

namespace App\Filament\Pages;

use App\Models\Server;
use App\Models\UpdateJob;
use App\Services\UpdateCatalogService;
use App\Support\RivoLang;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class SystemUpdatesPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPath;

    protected static ?int $navigationSort = 8;

    protected string $view = 'filament.pages.system-updates';

    public int $serverId = 1;

    public string $channel = 'stable';

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::nav('system', 'System', 'System');
    }

    public static function getNavigationLabel(): string
    {
        return RivoLang::label('System-Updates & Hotfixes', 'System Updates & Hotfixes');
    }

    public function getTitle(): string
    {
        return RivoLang::label('RivoCP System-Updates & Micro-Patches', 'RivoCP System Updates & Micro-Patches');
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
        }
    }

    public function syncCatalog(): void
    {
        abort_unless(static::canAccess(), 403);
        $patches = app(UpdateCatalogService::class)->availablePatches(fresh: true);

        Notification::make()
            ->title('Patch-Katalog synchronisiert')
            ->body(count($patches) . ' verfügbare(r) Hotfix(es) aus RivoCP/registry geladen.')
            ->success()
            ->send();
    }

    public function applyHotfix(string $patchId): void
    {
        abort_unless(static::canAccess(), 403);

        if (in_array($patchId, $this->appliedPatchIds, true)) {
            Notification::make()
                ->title("Hotfix {$patchId} ist bereits installiert")
                ->body('Dieser Patch wurde auf dem ausgewählten Server bereits erfolgreich angewendet.')
                ->info()
                ->send();

            return;
        }

        $job = app(UpdateCatalogService::class)->queueHotfix(
            patchId: $patchId,
            serverId: $this->serverId,
            requestedBy: (string) (Auth::user()?->username ?? 'admin'),
        );

        Notification::make()
            ->title("Hotfix {$patchId} gestartet")
            ->body("Job #{$job->id} an rivocpd (Server #{$this->serverId}) übergeben — inkl. automatischem Backup.")
            ->success()
            ->send();
    }

    public function rollbackHotfix(string $patchId): void
    {
        abort_unless(static::canAccess(), 403);
        $job = app(UpdateCatalogService::class)->queueRollback(
            patchId: $patchId,
            serverId: $this->serverId,
            requestedBy: (string) (Auth::user()?->username ?? 'admin'),
        );

        Notification::make()
            ->title("Rollback für {$patchId} gestartet")
            ->body("Job #{$job->id} stellt die gesicherten Originaldateien wieder her.")
            ->warning()
            ->send();
    }

    public function triggerFullUpdate(): void
    {
        abort_unless(static::canAccess(), 403);
        $job = app(UpdateCatalogService::class)->queueFullUpdate(
            channel: $this->channel,
            serverId: $this->serverId,
            requestedBy: (string) (Auth::user()?->username ?? 'admin'),
        );

        Notification::make()
            ->title("Full-Update ({$this->channel}) gestartet")
            ->body("Job #{$job->id} aktualisiert Panel, SQL-Migrationen & rivocpd atomar.")
            ->success()
            ->send();
    }

    /**
     * Patch IDs whose latest completed hotfix job on the selected server is `hotfix_apply`.
     *
     * @return array<int, string>
     */
    public function getAppliedPatchIdsProperty(): array
    {
        $jobs = UpdateJob::query()
            ->where('server_id', $this->serverId)
            ->whereIn('job_type', ['hotfix_apply', 'hotfix_rollback'])
            ->where('status', 'completed')
            ->whereNotNull('patch_id')
            ->where('patch_id', '!=', '')
            ->orderByDesc('id')
            ->get(['patch_id', 'job_type']);

        $latestByPatch = [];
        foreach ($jobs as $job) {
            $pid = (string) $job->patch_id;
            if (! isset($latestByPatch[$pid])) {
                $latestByPatch[$pid] = (string) $job->job_type;
            }
        }

        return array_keys(array_filter(
            $latestByPatch,
            fn (string $type): bool => $type === 'hotfix_apply'
        ));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getPatchesProperty(): array
    {
        return app(UpdateCatalogService::class)->availablePatches();
    }

    /**
     * Only hotfixes that have NOT yet been applied on the selected server.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getPendingPatchesProperty(): array
    {
        $applied = $this->appliedPatchIds;

        return array_values(array_filter(
            $this->patches,
            fn (array $p): bool => ! in_array((string) ($p['id'] ?? ''), $applied, true)
        ));
    }

    /**
     * Hotfixes already installed on the selected server (available for rollback).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getInstalledPatchesProperty(): array
    {
        $applied = $this->appliedPatchIds;

        return array_values(array_filter(
            $this->patches,
            fn (array $p): bool => in_array((string) ($p['id'] ?? ''), $applied, true)
        ));
    }

    /**
     * @return Collection<int, UpdateJob>
     */
    public function getRecentJobsProperty(): Collection
    {
        return UpdateJob::query()->orderByDesc('id')->limit(15)->get();
    }

    /**
     * @return array<int, string>
     */
    public function getServersProperty(): array
    {
        return Server::query()->where('active', 1)->orderBy('server_id')->pluck('server_name', 'server_id')->all();
    }
}
