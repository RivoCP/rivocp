<?php

namespace RivoCP\Database\Filament\Resources\Pages;

use App\Support\RivoLang;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use RivoCP\Database\Filament\Pages\ManageDatabaseEngines;
use RivoCP\Database\Filament\Resources\DatabaseInstanceResource;
use RivoCP\Database\Models\DatabaseInstance;
use RivoCP\Database\Services\DatabaseAdminAppCatalog;
use RivoCP\Database\Services\DatabaseEngineProvisioner;

class ListDatabaseInstances extends ListRecords
{
    protected static string $resource = DatabaseInstanceResource::class;

    public function getTabs(): array
    {
        $installed = DatabaseEngineProvisioner::detectInstalledEngines();
        if ($installed === []) {
            $installed = ['mariadb'];
        }

        $tabs = [
            'all' => Tab::make(RivoLang::label('Alle', 'All'))
                ->badge(fn (): int => DatabaseInstance::query()->count()),
        ];

        if (in_array('mariadb', $installed, true) || in_array('mysql', $installed, true)) {
            $tabs['mysql'] = Tab::make('MariaDB / MySQL')
                ->badge(fn (): int => DatabaseInstance::query()->whereIn('engine', ['mariadb', 'mysql'])->count())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('engine', ['mariadb', 'mysql']));
        }

        if (in_array('postgresql', $installed, true)) {
            $tabs['postgresql'] = Tab::make('PostgreSQL')
                ->badge(fn (): int => DatabaseInstance::query()->where('engine', 'postgresql')->count())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('engine', 'postgresql'));
        }

        $cacheEngines = array_values(array_intersect($installed, ['redis', 'valkey', 'dragonfly', 'keydb']));
        if ($cacheEngines !== []) {
            $label = implode(' / ', array_map('ucfirst', $cacheEngines));
            $tabs['cache'] = Tab::make($label)
                ->badge(fn (): int => DatabaseInstance::query()->whereIn('engine', $cacheEngines)->count())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('engine', $cacheEngines));
        }

        if (in_array('mongodb', $installed, true)) {
            $tabs['mongodb'] = Tab::make('MongoDB')
                ->badge(fn (): int => DatabaseInstance::query()->where('engine', 'mongodb')->count())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('engine', 'mongodb'));
        }

        return $tabs;
    }

    protected function getHeaderActions(): array
    {
        $detected = DatabaseEngineProvisioner::detectInstalledMariaDbVersion();

        $pmaInstalled = is_dir('/usr/share/phpmyadmin') || is_dir('/var/www/phpmyadmin');

        $actions = [
            CreateAction::make(),
            Action::make('phpmyadmin_shortcut')
                ->label('phpMyAdmin')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url('/phpmyadmin/', shouldOpenInNewTab: true)
                ->visible($pmaInstalled),
        ];

        // Dynamically add toolbar shortcuts for all installed DB Web UIs (Adminer, Redis Commander, Mongo Express, pgAdmin 4) for every authenticated user
        foreach (DatabaseAdminAppCatalog::installedApps() as $app) {
            $actions[] = Action::make('db_app_' . $app['id'])
                ->label($app['name'])
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url($app['url'], shouldOpenInNewTab: true);
        }

        $actions[] = Action::make('engine_status_pill')
            ->label(RivoLang::label('Engines & Tools', 'Engines & Tools').($detected ? ' ('.$detected.')' : ''))
            ->icon(Heroicon::OutlinedCog6Tooth)
            ->color('gray')
            ->tooltip(RivoLang::label(
                'Datenbank-Engines installieren, Version wechseln & Verwaltungs-Apps einrichten',
                'Install database engines, switch versions & configure management web UIs'
            ))
            ->url(fn (): string => ManageDatabaseEngines::getUrl())
            ->visible(fn (): bool => (bool) auth()->user()?->isAdmin());

        return $actions;
    }
}
