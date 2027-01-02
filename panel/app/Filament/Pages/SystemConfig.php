<?php

namespace App\Filament\Pages;

use App\Models\SysIni;
use App\Models\TurnstileSetting;
use App\Support\RivoLang;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Schema;

class SystemConfig extends Page
{
    protected string $view = 'filament.pages.system-config';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 11;

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('system');
    }

    public static function getNavigationLabel(): string
    {
        return RivoLang::label('Systemkonfiguration', 'System Config');
    }

    public function getTitle(): string
    {
        return RivoLang::label('Systemkonfiguration', 'System Configuration');
    }

    public string $config = '';

    // Cloudflare Turnstile UI settings
    public bool $turnstileEnabled = false;
    public string $turnstileSiteKey = '';
    public string $turnstileSecretKey = '';
    public bool $turnstileHasSecret = false;
    public string $turnstileAllowedHostnames = '';
    public string $turnstileTheme = 'auto';
    public string $turnstileMode = 'managed';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public function mount(): void
    {
        if (Schema::hasTable('sys_ini')) {
            $record = SysIni::query()->find(1);
            $this->config = (string) ($record?->config ?? '');
        }

        if (Schema::hasTable('rivo_turnstile_settings')) {
            $ts = TurnstileSetting::query()->find(1);
            if ($ts) {
                $this->turnstileEnabled = $ts->enabled === 'y';
                $this->turnstileSiteKey = (string) $ts->site_key;
                $this->turnstileHasSecret = ! empty($ts->secret_key_encrypted);
                $this->turnstileAllowedHostnames = (string) $ts->allowed_hostnames;
                $this->turnstileTheme = (string) ($ts->theme ?: 'auto');
                $this->turnstileMode = (string) ($ts->mode ?: 'managed');
            }
        }
    }

    public function save(): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);

        if (Schema::hasTable('sys_ini')) {
            SysIni::query()->updateOrCreate(
                ['sysini_id' => 1],
                ['config' => $this->config]
            );
        }

        Notification::make()
            ->title('System configuration saved')
            ->success()
            ->send();
    }

    public function saveTurnstile(): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);

        $setting = TurnstileSetting::query()->firstOrNew(['id' => 1]);
        $setting->enabled = $this->turnstileEnabled ? 'y' : 'n';
        $setting->site_key = trim($this->turnstileSiteKey);
        $setting->allowed_hostnames = trim($this->turnstileAllowedHostnames);
        $setting->theme = in_array($this->turnstileTheme, ['auto', 'light', 'dark'], true) ? $this->turnstileTheme : 'auto';
        $setting->mode = in_array($this->turnstileMode, ['managed', 'non-interactive', 'invisible'], true) ? $this->turnstileMode : 'managed';
        $setting->updated_by = (int) auth()->user()?->userid;

        if (trim($this->turnstileSecretKey) !== '') {
            $setting->setSecretKey(trim($this->turnstileSecretKey));
            $this->turnstileSecretKey = '';
            $this->turnstileHasSecret = true;
        }

        $setting->save();

        Notification::make()
            ->title('Cloudflare Turnstile settings saved')
            ->body($this->turnstileEnabled ? 'Bot protection is active on the RivoCP login page.' : 'Turnstile bot protection is disabled.')
            ->success()
            ->send();
    }
}
