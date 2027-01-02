<?php

namespace App\Filament\Resources\RivoUsers\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class RivoUserForm
{
    public static function configure(Schema $schema): Schema
    {
        $languages = collect(glob(lang_path('*'), GLOB_ONLYDIR) ?: [])
            ->map(fn (string $path): string => basename($path))
            ->sort()
            ->mapWithKeys(fn (string $code): array => [$code => strtoupper($code)])
            ->all();

        return $schema->components([
            TextInput::make('username')->label(\App\Support\RivoLang::label('Benutzername', 'Username'))->required()->maxLength(64),
            TextInput::make('passwort')
                ->label(\App\Support\RivoLang::label('Passwort (leer lassen zum Beibehalten)', 'Password (leave blank to keep current)'))
                ->password()
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->dehydrateStateUsing(fn (string $state): string => Hash::make($state)),
            Select::make('typ')
                ->label(\App\Support\RivoLang::label('Rolle', 'Role'))
                ->options(['admin' => 'Administrator', 'user' => \App\Support\RivoLang::label('Benutzer / Kunde', 'User / Client')])
                ->default('user')
                ->required(),
            Select::make('language')
                ->label(\App\Support\RivoLang::label('Oberflächensprache', 'Interface Language'))
                ->options($languages ?: ['en' => 'EN', 'de' => 'DE'])
                ->default('en')
                ->searchable(),
            Select::make('otp_type')
                ->label(\App\Support\RivoLang::label('2FA-Methode', '2FA Method'))
                ->options([
                    'none' => \App\Support\RivoLang::label('Deaktiviert', 'Disabled'),
                    'totp' => 'Authenticator App (TOTP)',
                    'email' => \App\Support\RivoLang::label('E-Mail-Code (OTP)', 'Email OTP'),
                ])
                ->default('none'),
            TextInput::make('otp_data')
                ->label('2FA Email Override (#6831, #7037)')
                ->email()
                ->placeholder('admin-personal@example.com')
                ->formatStateUsing(function ($state): ?string {
                    if (! is_string($state) || $state === '') {
                        return null;
                    }
                    $decoded = json_decode($state, true);

                    return is_array($decoded) ? ($decoded['otp_email_override'] ?? null) : null;
                })
                ->dehydrateStateUsing(function (?string $state, $record): ?string {
                    $existing = is_string($record?->otp_data) ? (json_decode($record->otp_data, true) ?: []) : [];
                    if (filled($state)) {
                        $existing['otp_email_override'] = trim($state);
                    } else {
                        unset($existing['otp_email_override']);
                    }

                    return empty($existing) ? null : json_encode($existing, JSON_UNESCAPED_SLASHES);
                }),
            Toggle::make('active')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->default(true),
        ]);
    }
}
