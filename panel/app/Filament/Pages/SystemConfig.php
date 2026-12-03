<?php

namespace App\Filament\Pages;

use App\Models\SysIni;
use App\Support\RivoLang;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class SystemConfig extends Page
{
    protected string $view = 'filament.pages.system-config';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 8;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('system');
    }

    public static function getNavigationLabel(): string
    {
        return RivoLang::t('Main Config', 'Interface / System Config');
    }

    public string $config = '';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public function mount(): void
    {
        $record = SysIni::query()->find(1);
        $this->config = (string) ($record?->config ?? '');
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        SysIni::query()->updateOrCreate(
            ['sysini_id' => 1],
            ['config' => $this->config]
        );

        Notification::make()
            ->title('System configuration saved')
            ->success()
            ->send();
    }
}
