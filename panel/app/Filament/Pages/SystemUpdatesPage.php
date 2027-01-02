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

    /** @var array<int, int> */
    public array $watchedJobIds = [];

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
        $this->watchedJobIds = UpdateJob::query()
            ->whereIn('status', ['pending', 'running'])
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    public function pollActiveJobs(): void
    {
        abort_unless(static::canAccess(), 403);

        if (empty($this->watchedJobIds)) {
            return;
        }

        $jobs = UpdateJob::query()->whereIn('id', $this->watchedJobIds)->get();
        $stillActive = [];
        $anyCompleted = false;

        foreach ($jobs as $job) {
            $st = strtolower((string) $job->status);
            if (in_array($st, ['pending', 'running'], true)) {
                $stillActive[] = (int) $job->id;

                continue;
            }

            $label = $job->patch_id ?: strtoupper((string) $job->channel);
            if (in_array($st, ['completed', 'ok'], true)) {
                $anyCompleted = true;
                Notification::make()
                    ->title(RivoLang::label("Update / Patch {$label} abgeschlossen", "Update / Patch {$label} completed"))
                    ->body((string) ($job->output ?: RivoLang::label('Erfolgreich ausgeführt.', 'Executed successfully.')))
                    ->success()
                    ->send();
            } else {
                Notification::make()
                    ->title(RivoLang::label("Update / Patch {$label} fehlgeschlagen", "Update / Patch {$label} failed"))
                    ->body((string) ($job->output ?: RivoLang::label('Siehe Job-Verlauf für Details.', 'See job history for details.')))
                    ->danger()
                    ->send();
            }
        }

        $this->watchedJobIds = $stillActive;

        if ($anyCompleted) {
            $this->dispatch('rivocp-patch-completed');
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
        $this->watchedJobIds[] = (int) $job->id;

        Notification::make()
            ->title("Hotfix {$patchId} wird installiert…")
            ->body("Job #{$job->id} an rivocpd (Server #{$this->serverId}) übergeben — Fortschritt wird live aktualisiert.")
            ->info()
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
        $this->watchedJobIds[] = (int) $job->id;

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
        $this->watchedJobIds[] = (int) $job->id;

        Notification::make()
            ->title("Full-Update ({$this->channel}) gestartet")
            ->body("Job #{$job->id} aktualisiert Panel, SQL-Migrationen & rivocpd atomar.")
            ->info()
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
        $svc = app(UpdateCatalogService::class);
        $ver = $svc->currentVersion();

        return array_values(array_filter(
            $svc->availablePatches(),
            fn (array $p): bool => $svc->matchesVersionConstraint($ver, (string) ($p['applies_to'] ?? '*'))
        ));
    }

    /**
     * @return Collection<int, UpdateJob>
     */
    public function getActiveJobsProperty(): Collection
    {
        return UpdateJob::query()
            ->whereIn('status', ['pending', 'running'])
            ->orderByDesc('id')
            ->limit(5)
            ->get();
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
