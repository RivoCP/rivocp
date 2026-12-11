<?php

namespace App\Filament\Pages;

use App\Services\ExtensionCatalogService;
use App\Support\RivoLang;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class ModulesOverview extends Page
{
    protected string $view = 'filament.pages.modules-overview';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPuzzlePiece;

    protected static ?int $navigationSort = 10;

    public string $selectedCategory = 'All';

    public string $moduleSearch = '';

    public string $moduleStatusFilter = 'all';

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
        return RivoLang::label('Module & Erweiterungen', 'Modules & Extensions');
    }

    public function getTitle(): string
    {
        return RivoLang::label('Module, Erweiterungen & Themes', 'Modules, Extensions & Themes');
    }

    public function setCategory(string $category): void
    {
        $this->selectedCategory = $category;
    }

    public function syncRegistry(): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);

        $items = app(ExtensionCatalogService::class)->fetchRemoteRegistry(true);

        Notification::make()
            ->title(RivoLang::label('RivoCP Registry aktualisiert', 'RivoCP Registry synchronized'))
            ->body(RivoLang::label(
                count($items).' Einträge aus der Registry geladen.',
                'Loaded '.count($items).' entries from '.config('rivocp.registry_url')
            ))
            ->success()
            ->send();
    }

    public function installExtension(string $extensionId): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);

        app(ExtensionCatalogService::class)->setStatus($extensionId, 'installed', 1, (int) auth()->user()?->userid);

        Notification::make()
            ->title(RivoLang::label("Erweiterung „{$extensionId}“ installiert & aktiviert", "Extension '{$extensionId}' installed & enabled"))
            ->success()
            ->send();
    }

    public function disableExtension(string $extensionId): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);

        app(ExtensionCatalogService::class)->setStatus($extensionId, 'disabled', 1, (int) auth()->user()?->userid);

        Notification::make()
            ->title(RivoLang::label("Erweiterung „{$extensionId}“ deaktiviert", "Extension '{$extensionId}' disabled"))
            ->warning()
            ->send();
    }

    public function uninstallExtension(string $extensionId): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);

        app(ExtensionCatalogService::class)->setStatus($extensionId, 'uninstalled', 1, (int) auth()->user()?->userid);

        Notification::make()
            ->title(RivoLang::label("Erweiterung „{$extensionId}“ deinstalliert", "Extension '{$extensionId}' uninstalled"))
            ->info()
            ->send();
    }

    protected function getViewData(): array
    {
        // Database engines (Valkey/Redis) & DB Web UIs (phpMyAdmin) live strictly inside the Database module
        $databaseModuleOwned = ['phpmyadmin', 'addon-valkey'];
        $all = array_values(array_filter(
            app(ExtensionCatalogService::class)->listAll(1),
            static fn (array $e): bool => ! in_array($e['id'] ?? '', $databaseModuleOwned, true)
        ));
        $categories = array_values(array_unique(array_merge(['All'], array_column($all, 'category'))));

        $search = mb_strtolower(trim($this->moduleSearch));
        $filtered = array_values(array_filter($all, function (array $e) use ($search): bool {
            if ($this->selectedCategory !== 'All' && ($e['category'] ?? '') !== $this->selectedCategory) {
                return false;
            }
            if ($this->moduleStatusFilter === 'active' && empty($e['enabled'])) {
                return false;
            }
            if ($this->moduleStatusFilter === 'available' && ! empty($e['enabled'])) {
                return false;
            }
            if ($search !== '') {
                $haystack = mb_strtolower(($e['name'] ?? '').' '.($e['summary'] ?? '').' '.($e['category'] ?? '').' '.($e['id'] ?? ''));
                if (! str_contains($haystack, $search)) {
                    return false;
                }
            }

            return true;
        }));

        return [
            'extensions' => $filtered,
            'categories' => $categories,
            'selectedCategory' => $this->selectedCategory,
        ];
    }
}
