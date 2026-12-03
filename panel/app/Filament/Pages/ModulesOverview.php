<?php

namespace App\Filament\Pages;

use App\Contracts\RivoModule;
use App\Services\ModuleRegistry;
use App\Support\RivoLang;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class ModulesOverview extends Page
{
    protected string $view = 'filament.pages.modules-overview';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPuzzlePiece;

    protected static ?int $navigationSort = 9;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('system');
    }

    public static function getNavigationLabel(): string
    {
        return 'Modules & OpenAPI';
    }

    protected function getViewData(): array
    {
        $registry = app(ModuleRegistry::class);

        $modules = $registry->all()->map(function (RivoModule $module) use ($registry) {
            $nodes = $registry->serversForCapabilities($module->serverCapabilities());

            return [
                'id' => $module->id(),
                'name' => $module->name(),
                'description' => $module->description(),
                'version' => $module->version(),
                'enabled' => $registry->isEnabled($module->id()),
                'capabilities' => $module->serverCapabilities(),
                'apiBase' => '/api/v1/' . $module->apiPrefix(),
                'nodes' => $nodes->pluck('server_name')->all(),
            ];
        })->values()->all();

        return [
            'modules' => $modules,
        ];
    }
}
