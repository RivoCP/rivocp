<?php

namespace App\Filament\Pages;

use App\Models\Client;
use App\Models\RivoUser;
use App\Services\TotpService;
use App\Support\RivoLang;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use UnitEnum;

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
        return RivoLang::t('Password and Language', 'Profile & Language');
    }

    protected string $view = 'filament.pages.user-profile';

    public ?array $data = [];

    public bool $totpEnabled = false;

    public string $pendingTotpSecret = '';

    public string $pendingTotpUrl = '';

    public string $totpConfirmCode = '';

    /** @var array<int, string> */
    public array $recoveryCodes = [];

    public static function availableLanguages(): array
    {
        return [
            'en' => 'English (en)',
            'de' => 'Deutsch (de)',
            'fr' => 'Français (fr)',
            'es' => 'Español (es)',
            'it' => 'Italiano (it)',
            'nl' => 'Nederlands (nl)',
            'pl' => 'Polski (pl)',
            'pt' => 'Português (pt)',
            'br' => 'Português (BR)',
            'ru' => 'Русский (ru)',
            'cz' => 'Čeština (cz)',
            'sk' => 'Slovenčina (sk)',
            'dk' => 'Dansk (dk)',
            'se' => 'Svenska (se)',
            'fi' => 'Suomi (fi)',
            'hu' => 'Magyar (hu)',
            'ro' => 'Română (ro)',
            'bg' => 'Български (bg)',
            'hr' => 'Hrvatski (hr)',
            'el' => 'Ελληνικά (el)',
            'tr' => 'Türkçe (tr)',
            'ar' => 'العربية (ar)',
            'ca' => 'Català (ca)',
            'id' => 'Bahasa Indonesia (id)',
            'cn' => '中文 (cn)',
            'ja' => '日本語 (ja)',
            'jp' => '日本語 (jp)',
            'ti' => 'Tigrinya (ti)',
        ];
    }

    public function mount(): void
    {
        /** @var RivoUser $user */
        $user = Auth::user();
        $this->totpEnabled = strtolower((string) ($user->otp_type ?? 'none')) === 'totp';

        $this->form->fill([
            'username' => $user->username,
            'language' => $user->language ?: 'en',
            'new_password' => '',
            'new_password_confirmation' => '',
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Language & Interface')
                    ->columns(2)
                    ->schema([
                        TextInput::make('username')
                            ->label('Username')
                            ->disabled(),
                        Select::make('language')
                            ->label('Interface Language (28 locales)')
                            ->options(self::availableLanguages())
                            ->searchable()
                            ->required(),
                    ]),
                Section::make('Change Password')
                    ->description('Leave blank to keep your current password.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('new_password')
                            ->label('New Password')
                            ->password()
                            ->revealable()
                            ->minLength(8)
                            ->same('new_password_confirmation'),
                        TextInput::make('new_password_confirmation')
                            ->label('Confirm New Password')
                            ->password()
                            ->revealable(),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        /** @var RivoUser $user */
        $user = Auth::user();
        $user->language = $state['language'] ?: 'en';

        if (! empty($state['new_password'])) {
            $hashed = Hash::make($state['new_password']);
            $user->passwort = $hashed;

            if ((int) $user->client_id > 0) {
                Client::where('client_id', (int) $user->client_id)
                    ->update(['password' => $hashed]);
            }
        }

        $user->save();

        session()->put('rivocp_locale', $user->language);
        app()->setLocale($user->language);

        Notification::make()
            ->title('Profile updated')
            ->body('Language preference and account settings have been saved.')
            ->success()
            ->send();

        $this->redirect(static::getUrl());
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
                ->title('Invalid 6-digit code')
                ->body('Please enter the current 6-digit code from your authenticator app.')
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
            ->title('Two-Factor Authentication (TOTP) enabled')
            ->body('Save your 8 single-use recovery codes in a safe place.')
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
            ->title('Two-Factor Authentication disabled')
            ->warning()
            ->send();
    }
}
