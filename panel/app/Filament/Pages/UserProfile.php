<?php

namespace App\Filament\Pages;

use App\Livewire\GitConnectionsManager;
use App\Models\Client;
use App\Models\RivoUser;
use App\Services\ModuleRegistry;
use App\Services\BeszelUserSyncService;
use App\Services\TotpService;
use App\Support\PanelTheme;
use App\Support\RivoLang;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema as DbSchema;

class UserProfile extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('tools');
    }

    public static function getNavigationLabel(): string
    {
        return RivoLang::label('Profil, Sprache & Design', 'Profile, Language & Theme');
    }

    public function getTitle(): string
    {
        return RivoLang::label('Benutzereinstellungen — Profil, E-Mail, Design & 2FA', 'User Settings — Profile, Email, Theme & 2FA');
    }

    protected string $view = 'filament.pages.user-profile';

    public ?array $data = [];

    public bool $hasClientRecord = false;

    public bool $isAdminUser = false;

    public bool $totpEnabled = false;

    public string $pendingTotpSecret = '';

    public string $pendingTotpUrl = '';

    public string $totpConfirmCode = '';

    /** @var array<int, string> */
    public array $recoveryCodes = [];

    public static function availableLanguages(): array
    {
        $languages = [
            'ar' => 'العربية (ar)',
            'bg' => 'Български (bg)',
            'br' => 'Português (BR)',
            'ca' => 'Català (ca)',
            'cn' => '中文 (cn)',
            'cz' => 'Čeština (cz)',
            'de' => 'Deutsch (de)',
            'dk' => 'Dansk (dk)',
            'el' => 'Ελληνικά (el)',
            'en' => 'English (en)',
            'es' => 'Español (es)',
            'fi' => 'Suomi (fi)',
            'fr' => 'Français (fr)',
            'hr' => 'Hrvatski (hr)',
            'hu' => 'Magyar (hu)',
            'id' => 'Bahasa Indonesia (id)',
            'it' => 'Italiano (it)',
            'ja' => '日本語 (ja)',
            'nl' => 'Nederlands (nl)',
            'pl' => 'Polski (pl)',
            'pt' => 'Português (pt)',
            'ro' => 'Română (ro)',
            'ru' => 'Русский (ru)',
            'se' => 'Svenska (se)',
            'sk' => 'Slovenčina (sk)',
            'ti' => 'Tigrinya (ti)',
            'tr' => 'Türkçe (tr)',
        ];

        asort($languages, SORT_NATURAL | SORT_FLAG_CASE);

        return $languages;
    }

    public function mount(): void
    {
        /** @var RivoUser $user */
        $user = Auth::user();
        $this->totpEnabled = strtolower((string) ($user->otp_type ?? 'none')) === 'totp';
        $this->isAdminUser = $user->isAdmin();

        $client = ((int) $user->client_id > 0)
            ? Client::query()->where('client_id', (int) $user->client_id)->first()
            : null;
        $this->hasClientRecord = $client !== null;

        $email = trim((string) ($user->email ?? ''));
        if ($email === '' && $client !== null) {
            $email = trim((string) ($client->email ?? ''));
        }

        $roleLabel = $user->isAdmin()
            ? RivoLang::label('Administrator', 'Administrator')
            : ($user->isReseller()
                ? RivoLang::label('Reseller', 'Reseller')
                : RivoLang::label('Kunde / Benutzer', 'Client / User'));

        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'rivocp.local';
        $beszelEmail = $this->isAdminUser
            ? app(BeszelUserSyncService::class)->emailForUser($user, $host)
            : '';

        $this->form->fill([
            'username' => $user->username,
            'role_label' => $roleLabel,
            'display_name' => (string) ($user->display_name ?? ''),
            'email' => $email,
            'beszel_email' => $beszelEmail,
            'company_name' => (string) ($client?->company_name ?? ''),
            'contact_name' => (string) ($client?->contact_name ?? ''),
            'telephone' => (string) ($client?->telephone ?? ''),
            'street' => (string) ($client?->street ?? ''),
            'zip' => (string) ($client?->zip ?? ''),
            'city' => (string) ($client?->city ?? ''),
            'country' => (string) ($client?->country ?? ''),
            'language' => $user->language ?: 'en',
            'theme' => PanelTheme::resolve(),
            'current_password' => '',
            'new_password' => '',
            'new_password_confirmation' => '',
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('UserProfileTabs')
                    ->vertical()
                    ->columnSpanFull()
                    ->extraAttributes(['class' => 'rivo-website-tabs'])
                    ->tabs([
                        Tab::make(RivoLang::label('Profil & E-Mail', 'Profile & Email'))
                            ->icon(Heroicon::OutlinedUserCircle)
                            ->schema([
                                Section::make(RivoLang::label('Kontodaten', 'Account Details'))
                                    ->description(RivoLang::label('Anzeigename, E-Mail-Adresse und Basisinformationen zu deinem RivoCP-Konto.', 'Display name, email address, and basic information about your RivoCP account.'))
                                    ->compact()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('username')
                                            ->label(RivoLang::label('Benutzername', 'Username'))
                                            ->disabled()
                                            ->dehydrated(false),
                                        TextInput::make('role_label')
                                            ->label(RivoLang::label('Rolle', 'Role'))
                                            ->disabled()
                                            ->dehydrated(false),
                                        TextInput::make('display_name')
                                            ->label(RivoLang::label('Anzeigename', 'Display Name'))
                                            ->placeholder(RivoLang::label('z. B. Max Mustermann', 'e.g. Jane Doe'))
                                            ->maxLength(128)
                                            ->helperText(RivoLang::label('Wird oben rechts in der Kopfzeile anstelle des Benutzernamens angezeigt.', 'Shown in the top-right header instead of the login username.')),
                                        TextInput::make('email')
                                            ->label(RivoLang::label('E-Mail-Adresse', 'Email Address'))
                                            ->email()
                                            ->placeholder('admin@example.com')
                                            ->maxLength(255)
                                            ->helperText(RivoLang::label('Wird für Systembenachrichtigungen, Beszel-Sync und dein Kundenkonto verwendet.', 'Used for system notifications, Beszel sync, and your client account.')),
                                        TextInput::make('beszel_email')
                                            ->label(RivoLang::label('Aktive Beszel Login-E-Mail', 'Active Beszel Login Email'))
                                            ->disabled()
                                            ->dehydrated(false)
                                            ->visible(fn (): bool => $this->isAdminUser)
                                            ->helperText(RivoLang::label('Automatisch aus deiner hinterlegten E-Mail-Adresse (sonst Fallback benutzer@host). Nach Änderung unter Beszel Monitoring synchronisieren.', 'Derived from your configured email address (fallback: user@host). Run sync in Beszel Monitoring after changing.'))
                                            ->columnSpanFull(),
                                    ]),

                                Section::make(RivoLang::label('Kontaktdaten (Kundenkonto)', 'Contact Details (Client Account)'))
                                    ->description(RivoLang::label('Diese Angaben sind direkt mit deinem verknüpften Kundenkonto synchronisiert.', 'These fields are synchronized directly with your linked client record.'))
                                    ->compact()
                                    ->columns(2)
                                    ->visible(fn (): bool => $this->hasClientRecord)
                                    ->schema([
                                        TextInput::make('company_name')
                                            ->label(RivoLang::label('Firma / Organisation', 'Company / Organization'))
                                            ->maxLength(64),
                                        TextInput::make('contact_name')
                                            ->label(RivoLang::label('Kontaktperson', 'Contact Name'))
                                            ->maxLength(64),
                                        TextInput::make('telephone')
                                            ->label(RivoLang::label('Telefon', 'Telephone'))
                                            ->maxLength(64),
                                        TextInput::make('street')
                                            ->label(RivoLang::label('Straße & Hausnummer', 'Street'))
                                            ->maxLength(255),
                                        TextInput::make('zip')
                                            ->label(RivoLang::label('PLZ', 'ZIP / Postal Code'))
                                            ->maxLength(32),
                                        TextInput::make('city')
                                            ->label(RivoLang::label('Stadt', 'City'))
                                            ->maxLength(64),
                                        TextInput::make('country')
                                            ->label(RivoLang::label('Land (ISO-Code, z. B. DE)', 'Country (ISO code, e.g. DE)'))
                                            ->maxLength(2),
                                    ]),
                            ]),

                        Tab::make(RivoLang::label('Sprache & Design', 'Language & Theme'))
                            ->icon(Heroicon::OutlinedPaintBrush)
                            ->schema([
                                Section::make(RivoLang::label('Oberfläche & Darstellung', 'Interface & Appearance'))
                                    ->description(RivoLang::label('Wähle deine bevorzugte Sprache und das Farbschema für das Panel.', 'Choose your preferred language and color theme for the panel.'))
                                    ->compact()
                                    ->columns(2)
                                    ->schema([
                                        Select::make('language')
                                            ->label(RivoLang::label('Sprache (28 Locales)', 'Interface Language (28 locales)'))
                                            ->options(self::availableLanguages())
                                            ->searchable()
                                            ->required(),
                                        Select::make('theme')
                                            ->label(RivoLang::label('UI-Theme', 'UI Theme'))
                                            ->options(collect(PanelTheme::themes())->mapWithKeys(fn (array $meta, string $key): array => [
                                                $key => $meta['label'] . ' — ' . $meta['description'],
                                            ])->all())
                                            ->required(),
                                    ]),
                            ]),

                        Tab::make(RivoLang::label('Passwort', 'Password'))
                            ->icon(Heroicon::OutlinedKey)
                            ->schema([
                                Section::make(RivoLang::label('Passwort ändern', 'Change Password'))
                                    ->description(RivoLang::label('Leer lassen, um das aktuelle Passwort beizubehalten.', 'Leave blank to keep your current password.'))
                                    ->compact()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('current_password')
                                            ->label(RivoLang::label('Aktuelles Passwort', 'Current Password'))
                                            ->password()
                                            ->revealable()
                                            ->autocomplete('current-password')
                                            ->helperText(RivoLang::label('Erforderlich, wenn du ein neues Passwort setzen möchtest.', 'Required when setting a new password.'))
                                            ->columnSpanFull(),
                                        TextInput::make('new_password')
                                            ->label(RivoLang::label('Neues Passwort', 'New Password'))
                                            ->password()
                                            ->revealable()
                                            ->autocomplete('new-password')
                                            ->minLength(8)
                                            ->same('new_password_confirmation'),
                                        TextInput::make('new_password_confirmation')
                                            ->label(RivoLang::label('Neues Passwort bestätigen', 'Confirm New Password'))
                                            ->password()
                                            ->revealable()
                                            ->autocomplete('new-password'),
                                    ]),
                            ]),

                        Tab::make(RivoLang::label('Git & Repositories', 'Git & Repositories'))
                            ->icon(Heroicon::OutlinedCodeBracketSquare)
                            ->visible(fn (): bool => app(ModuleRegistry::class)->isEnabled('github'))
                            ->schema([
                                Livewire::make(GitConnectionsManager::class)
                                    ->key('user-profile-git-connections'),
                            ]),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        /** @var RivoUser $user */
        $user = Auth::user();

        if (! empty($state['new_password'])) {
            $currentPassword = (string) ($state['current_password'] ?? '');
            if ($currentPassword === '' || ! $this->verifyCurrentPassword($user, $currentPassword)) {
                Notification::make()
                    ->title(RivoLang::label('Aktuelles Passwort ungültig', 'Current password is invalid'))
                    ->body(RivoLang::label('Bitte gib dein aktuelles Passwort korrekt ein, um es zu ändern.', 'Please enter your current password to change it.'))
                    ->danger()
                    ->send();

                return;
            }

            $hashed = Hash::make($state['new_password']);
            $user->passwort = $hashed;

            if ((int) $user->client_id > 0) {
                Client::where('client_id', (int) $user->client_id)
                    ->update(['password' => $hashed]);
            }
        }

        $user->language = $state['language'] ?: 'en';

        $email = strtolower(trim((string) ($state['email'] ?? '')));
        $displayName = trim((string) ($state['display_name'] ?? ''));

        if (DbSchema::hasColumn('sys_user', 'email')) {
            $user->email = $email;
        }
        if (DbSchema::hasColumn('sys_user', 'display_name')) {
            $user->display_name = $displayName;
        }

        $user->save();

        if ((int) $user->client_id > 0) {
            $clientUpdate = ['email' => $email];
            if ($this->hasClientRecord) {
                $clientUpdate['company_name'] = trim((string) ($state['company_name'] ?? ''));
                $clientUpdate['contact_name'] = trim((string) ($state['contact_name'] ?? ''));
                $clientUpdate['telephone'] = trim((string) ($state['telephone'] ?? ''));
                $clientUpdate['street'] = trim((string) ($state['street'] ?? ''));
                $clientUpdate['zip'] = trim((string) ($state['zip'] ?? ''));
                $clientUpdate['city'] = trim((string) ($state['city'] ?? ''));
                $clientUpdate['country'] = strtoupper(trim((string) ($state['country'] ?? '')));
            }
            Client::where('client_id', (int) $user->client_id)->update($clientUpdate);
        }

        session()->put('rivocp_locale', $user->language);
        app()->setLocale($user->language);

        $theme = (string) ($state['theme'] ?? PanelTheme::DEFAULT_THEME);
        if (in_array($theme, PanelTheme::keys(), true)) {
            session()->put(PanelTheme::COOKIE_NAME, $theme);
            Cookie::queue(cookie(
                name: PanelTheme::COOKIE_NAME,
                value: $theme,
                minutes: 60 * 24 * 365,
                path: '/',
                domain: null,
                secure: request()->isSecure(),
                httpOnly: true,
                raw: false,
                sameSite: 'lax',
            ));
        }

        Notification::make()
            ->title(RivoLang::label('Profil gespeichert', 'Profile updated'))
            ->body(RivoLang::label('Profil, E-Mail-Adresse, Sprache und UI-Theme wurden übernommen.', 'Profile, email address, language, and UI theme have been saved.'))
            ->success()
            ->send();

        $this->redirect(static::getUrl(), navigate: false);
    }

    private function verifyCurrentPassword(RivoUser $user, string $plain): bool
    {
        $stored = (string) $user->passwort;
        if ($stored === '') {
            return false;
        }

        if (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$2a$') || str_starts_with($stored, '$argon2')) {
            return Hash::check($plain, $stored);
        }

        return hash_equals($stored, crypt($plain, $stored));
    }

    public function startTotpSetup(): void
    {
        /** @var RivoUser $user */
        $user = Auth::user();
        $totp = app(TotpService::class);
        $this->pendingTotpSecret = $totp->generateSecret();
        $this->pendingTotpUrl = $totp->otpAuthUrl($user, $this->pendingTotpSecret);
        $this->totpConfirmCode = '';
        $this->recoveryCodes = [];
    }

    public function confirmTotpSetup(): void
    {
        /** @var RivoUser $user */
        $user = Auth::user();
        $totp = app(TotpService::class);

        if ($this->pendingTotpSecret === '' || ! $totp->verifyCode($this->pendingTotpSecret, $this->totpConfirmCode)) {
            Notification::make()
                ->title(RivoLang::label('Ungültiger 6-stelliger Code', 'Invalid 6-digit code'))
                ->body(RivoLang::label('Bitte gib den aktuellen 6-stelligen Code aus deiner Authenticator-App ein.', 'Please enter the current 6-digit code from your authenticator app.'))
                ->danger()
                ->send();

            return;
        }

        $this->recoveryCodes = $totp->enableForUser($user, $this->pendingTotpSecret);
        $this->totpEnabled = true;
        $this->pendingTotpSecret = '';
        $this->pendingTotpUrl = '';
        $this->totpConfirmCode = '';

        Notification::make()
            ->title(RivoLang::label('Zwei-Faktor-Authentifizierung (TOTP) aktiviert', 'Two-Factor Authentication (TOTP) enabled'))
            ->body(RivoLang::label('Bewahre deine 8 Einmal-Wiederherstellungscodes sicher auf.', 'Save your 8 single-use recovery codes in a safe place.'))
            ->success()
            ->send();
    }

    public function disableTotp(): void
    {
        /** @var RivoUser $user */
        $user = Auth::user();
        app(TotpService::class)->disableForUser($user);

        $this->totpEnabled = false;
        $this->pendingTotpSecret = '';
        $this->pendingTotpUrl = '';
        $this->recoveryCodes = [];

        Notification::make()
            ->title(RivoLang::label('Zwei-Faktor-Authentifizierung deaktiviert', 'Two-Factor Authentication disabled'))
            ->warning()
            ->send();
    }
}
