<?php

namespace App\Filament\Pages;

use App\Models\Client;
use App\Models\IspconfigUser;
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
        /** @var IspconfigUser $user */
        $user = Auth::user();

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

        /** @var IspconfigUser $user */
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
}
