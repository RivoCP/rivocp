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
        return 'Extension Store & Modules';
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
            ->title('RivoCP Registry synchronized')
            ->body('Loaded ' . count($items) . ' entries from ' . config('rivocp.registry_url'))
            ->success()
            ->send();
    }

    public function installExtension(string $extensionId): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);

        app(ExtensionCatalogService::class)->setStatus($extensionId, 'installed', 1, (int) auth()->user()?->userid);

        Notification::make()
            ->title("Extension '{$extensionId}' installed & enabled")
            ->success()
            ->send();
    }

    public function disableExtension(string $extensionId): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);

        app(ExtensionCatalogService::class)->setStatus($extensionId, 'disabled', 1, (int) auth()->user()?->userid);

        Notification::make()
            ->title("Extension '{$extensionId}' disabled")
            ->warning()
            ->send();
    }

    public function uninstallExtension(string $extensionId): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);

        app(ExtensionCatalogService::class)->setStatus($extensionId, 'uninstalled', 1, (int) auth()->user()?->userid);

        Notification::make()
            ->title("Extension '{$extensionId}' uninstalled")
            ->info()
            ->send();
    }

    protected function getViewData(): array
    {
        $all = app(ExtensionCatalogService::class)->listAll(1);
        $categories = array_values(array_unique(array_merge(['All'], array_column($all, 'category'))));

        $filtered = $this->selectedCategory === 'All'
            ? $all
            : array_values(array_filter($all, fn (array $e) => $e['category'] === $this->selectedCategory));

        return [
            'extensions' => $filtered,
            'categories' => $categories,
            'selectedCategory' => $this->selectedCategory,
        ];
    }
}
