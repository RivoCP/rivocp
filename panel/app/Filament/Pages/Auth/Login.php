<?php

namespace App\Filament\Pages\Auth;

use App\Models\IspconfigUser;
use App\Services\TotpService;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class Login extends BaseLogin
{
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getEmailFormComponent(),
                $this->getPasswordFormComponent(),
                TextInput::make('totp_code')
                    ->label('2FA / Recovery Code (if enabled)')
                    ->placeholder('123456')
                    ->autocomplete('one-time-code')
                    ->extraInputAttributes(['tabindex' => 3]),
                $this->getRememberFormComponent(),
            ]);
    }

    public function authenticate(): ?LoginResponse
    {
        $response = parent::authenticate();

        $user = Auth::user();
        if ($user instanceof IspconfigUser) {
            $otpType = strtolower(trim((string) ($user->otp_type ?? 'none')));
            if ($otpType !== '' && $otpType !== 'none') {
                $code = (string) ($this->form->getState()['totp_code'] ?? '');
                $valid = $otpType === 'totp' && $code !== '' && app(TotpService::class)->verifyForUser($user, $code);

                if (! $valid) {
                    Auth::logout();
                    session()->invalidate();
                    session()->regenerateToken();

                    throw ValidationException::withMessages([
                        'data.totp_code' => 'A valid 6-digit 2FA or recovery code is required for this account.',
                    ]);
                }
            }
        }

        return $response;
    }
    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('username')
            ->label('Username')
            ->required()
            ->autocomplete('username')
            ->autofocus()
            ->extraInputAttributes(['tabindex' => 1]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function getCredentialsFromFormData(array $data): array
    {
        return [
            'username' => $data['username'],
            'password' => $data['password'],
        ];
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.username' => __('filament-panels::auth/pages/login.messages.failed'),
        ]);
    }
}
