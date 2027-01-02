<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\UserProfile;
use App\Filament\Resources\SysDatalogs\SysDatalogResource;
use App\Filament\Resources\SysLogs\SysLogResource;
use App\Filament\Widgets\RivoStatsOverview;
use App\Http\Middleware\ApplyUserTheme;
use App\Http\Middleware\SetUserLocale;
use App\Services\ModuleRegistry;
use App\Support\LocalInitialsAvatarProvider;
use App\Support\PanelTheme;
use App\Support\RivoLang;
use Awcodes\QuickCreate\QuickCreatePlugin;
use Filament\Actions\Action;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Navigation\NavigationGroup;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Schemas\Components\Section;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use pxlrbt\FilamentEnvironmentIndicator\EnvironmentIndicatorPlugin;
use pxlrbt\FilamentSpotlight\SpotlightPlugin;
use ShuvroRoy\FilamentSpatieLaravelHealth\FilamentSpatieLaravelHealthPlugin;

class AdminPanelProvider extends PanelProvider
{
    public function boot(): void
    {
        // Filament 5 Best Practice: stack form Sections cleanly vertically (1 per row) across all 50+ resources
        Section::configureUsing(function (Section $section): void {
            $section->columnSpanFull();
        });
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('RivoCP')
            ->brandLogo(fn () => view('filament.components.brand-logo'))
            ->brandLogoHeight('2rem')
            ->favicon(asset('images/rivocp-logo.svg'))
            ->maxContentWidth(Width::Full)
            ->unsavedChangesAlerts()
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('16.5rem')
            ->navigationGroups([
                NavigationGroup::make()->label(fn () => RivoLang::group('clients')),
                NavigationGroup::make()->label(fn () => RivoLang::group('sites')),
                NavigationGroup::make()->label(fn () => RivoLang::group('docker')),
                NavigationGroup::make()->label(fn () => RivoLang::group('dns')),
                NavigationGroup::make()->label(fn () => RivoLang::group('security')),
                NavigationGroup::make()->label(fn () => RivoLang::group('monitor')),
                NavigationGroup::make()->label(fn () => RivoLang::group('system')),
            ])
            ->userMenuItems([
                'profile' => Action::make('profile')
                    ->label(fn () => RivoLang::label('Profil, Sprache & Design', 'Profile, Language & Theme'))
                    ->url(fn () => UserProfile::getUrl())
                    ->icon(Heroicon::OutlinedUserCircle),
                'security_2fa' => Action::make('security_2fa')
                    ->label(fn () => RivoLang::label('Passwort & 2FA', 'Password & 2FA'))
                    ->url(fn () => UserProfile::getUrl() . '#two-factor')
                    ->icon(Heroicon::OutlinedShieldCheck),
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn () => view('filament.components.panel-polish'),
            )
            ->login(Login::class)
            ->defaultAvatarProvider(LocalInitialsAvatarProvider::class)
            ->colors(PanelTheme::themes()[PanelTheme::DEFAULT_THEME]['colors'])
            ->font(PanelTheme::themes()[PanelTheme::DEFAULT_THEME]['font'], provider: LocalFontProvider::class)
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn () => view('filament.components.impersonation-banner'),
            )
            ->renderHook(
                PanelsRenderHook::CONTENT_START,
                fn () => view('filament.components.patch-alert-banner'),
            )
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                fn (): string => \Illuminate\Support\Facades\Blade::render('@livewire(\'pending-jobs-indicator\')'),
            )
            ->plugins(array_merge(
                app(ModuleRegistry::class)->enabled()->values()->all(),
                [
                    EnvironmentIndicatorPlugin::make()
                        ->visible(fn (): bool => (bool) auth()->user()?->isAdmin())
                        ->showGitBranch(false)
                        ->showDebugModeWarning(false),
                    QuickCreatePlugin::make()
                        ->excludes([
                            SysDatalogResource::class,
                            SysLogResource::class,
                            \App\Filament\Resources\WebDatabases\WebDatabaseResource::class,
                            \App\Filament\Resources\ServerOperations\ServerOperationResource::class,
                            \App\Filament\Resources\MailServerHardenings\MailServerHardeningResource::class,
                            \App\Filament\Resources\ClusterMigrations\ClusterMigrationResource::class,
                            \App\Filament\Resources\DirectiveSnippets\DirectiveSnippetResource::class,
                            \App\Filament\Resources\ClientTemplates\ClientTemplateResource::class,
                            \RivoCP\PhpMyAdmin\Filament\Resources\PhpMyAdminSsoLogResource::class,
                            \RivoCP\FileManager\Filament\Resources\FileManagerSsoLogResource::class,
                            \RivoCP\Web\Filament\Resources\WebSiteProfileResource::class,
                            \RivoCP\Mail\Filament\Resources\MailDomainSecurityResource::class,
                        ])
                        ->sortBy('label')
                        ->keyBindings(['command+shift+a', 'ctrl+shift+a']),
                    SpotlightPlugin::make(),
                    FilamentSpatieLaravelHealthPlugin::make()
                        ->authorize(fn (): bool => (bool) auth()->user()?->isAdmin())
                        ->authorizeRunChecks(fn (): bool => (bool) auth()->user()?->isAdmin())
                        ->navigationGroup(fn () => RivoLang::group('monitor'))
                        ->navigationLabel(fn () => RivoLang::label('Systemzustand', 'System Health'))
                        ->navigationSort(2),
                ]
            ))
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                ApplyUserTheme::class,
                DispatchServingFilamentEvent::class,
                SetUserLocale::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
