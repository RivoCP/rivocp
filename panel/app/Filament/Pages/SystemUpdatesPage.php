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

    protected static ?int $navigationSort = 60;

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
     * @return array<int, array<string, mixed>>
     */
    public function getPatchesProperty(): array
    {
        return app(UpdateCatalogService::class)->availablePatches();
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
