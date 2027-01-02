<?php

namespace App\Filament\Pages\Auth;

use App\Models\RivoUser;
use App\Services\RivoAuthLogService;
use App\Services\TotpService;
use App\Services\TurnstileService;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class Login extends BaseLogin
{
    public bool $requiresTwoFactor = false;

    public string $turnstileToken = '';

    public function form(Schema $schema): Schema
    {
        $turnstile = app(TurnstileService::class);

        return $schema
            ->components([
                $this->getEmailFormComponent()
                    ->visible(fn (): bool => ! $this->requiresTwoFactor),
                $this->getPasswordFormComponent()
                    ->visible(fn (): bool => ! $this->requiresTwoFactor),
                View::make('filament.pages.auth.turnstile-widget')
                    ->viewData([
                        'enabled' => $turnstile->isEnabled(),
                        'siteKey' => $turnstile->siteKey(),
                        'theme' => $turnstile->theme(),
                    ])
                    ->visible(fn (): bool => ! $this->requiresTwoFactor && $turnstile->isEnabled()),
                TextInput::make('totp_code')
                    ->label('2FA / Recovery Code')
                    ->helperText('Enter the 6-digit code from your authenticator app or a single-use recovery code.')
                    ->placeholder('123456')
                    ->autocomplete('one-time-code')
                    ->required(fn (): bool => $this->requiresTwoFactor)
                    ->autofocus()
                    ->visible(fn (): bool => $this->requiresTwoFactor),
                $this->getRememberFormComponent()
                    ->visible(fn (): bool => ! $this->requiresTwoFactor),
            ]);
    }

    public function cancelTwoFactor(): void
    {
        session()->forget(['rivocp.2fa.pending_user_id', 'rivocp.2fa.remember', 'rivocp.2fa.expires_at']);
        $this->requiresTwoFactor = false;
        $this->data['totp_code'] = '';
        $this->dispatch('reset-turnstile');
    }

    public function authenticate(): ?LoginResponse
    {
        // Step 2: Verify 2FA code for the authenticated pending user
        if ($this->requiresTwoFactor) {
            $pendingUserId = (int) session('rivocp.2fa.pending_user_id', 0);
            $expiresAt = (int) session('rivocp.2fa.expires_at', 0);
            $remember = (bool) session('rivocp.2fa.remember', false);

            if ($pendingUserId <= 0 || $expiresAt < time()) {
                $this->cancelTwoFactor();
                throw ValidationException::withMessages([
                    'data.username' => 'Your 2FA verification session expired. Please sign in again.',
                ]);
            }

            $user = RivoUser::query()->find($pendingUserId);
            $state = $this->form->getState();
            $code = trim((string) ($state['totp_code'] ?? ''));

            if (! $user || $code === '' || ! app(TotpService::class)->verifyForUser($user, $code)) {
                app(RivoAuthLogService::class)->logFailedTwoFactor(
                    $user ? (string) $user->username : 'unknown',
                    request(),
                    'invalid_2fa_code'
                );
                throw ValidationException::withMessages([
                    'data.totp_code' => 'Invalid 6-digit 2FA or recovery code.',
                ]);
            }

            session()->forget(['rivocp.2fa.pending_user_id', 'rivocp.2fa.remember', 'rivocp.2fa.expires_at']);
            Auth::login($user, $remember);
            session()->regenerate();

            return app(LoginResponse::class);
        }

        // Step 1: Verify Cloudflare Turnstile (if enabled) before credential check
        $turnstile = app(TurnstileService::class);
        if ($turnstile->isEnabled()) {
            $verified = $turnstile->verify(
                $this->turnstileToken,
                'login',
                request()->ip(),
                request()->getHost()
            );

            $this->dispatch('reset-turnstile');

            if (! $verified) {
                throw ValidationException::withMessages([
                    'data.username' => 'Bot verification failed. Please complete the Cloudflare Turnstile check and try again.',
                ]);
            }
        }

        // Validate username + password without leaking whether 2FA is enabled beforehand
        $data = $this->form->getState();
        $credentials = $this->getCredentialsFromFormData($data);
        $provider = Auth::getProvider();
        $user = $provider->retrieveByCredentials($credentials);

        if (! ($user instanceof RivoUser) || ! $provider->validateCredentials($user, $credentials)) {
            app(RivoAuthLogService::class)->logFailedLogin(
                (string) ($credentials['username'] ?? 'unknown'),
                request(),
                'invalid_credentials'
            );
            $this->throwFailureValidationException();
        }

        $otpType = strtolower(trim((string) ($user->otp_type ?? 'none')));
        if ($otpType !== '' && $otpType !== 'none') {
            // Account has 2FA enabled -> dynamically transition to Step 2
            session([
                'rivocp.2fa.pending_user_id' => (int) $user->userid,
                'rivocp.2fa.remember' => (bool) ($data['remember'] ?? false),
                'rivocp.2fa.expires_at' => time() + 300,
            ]);
            $this->requiresTwoFactor = true;
            $this->data['totp_code'] = '';

            return null;
        }

        // No 2FA configured -> sign in immediately
        Auth::login($user, (bool) ($data['remember'] ?? false));
        session()->regenerate();

        return app(LoginResponse::class);
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('username')
            ->label(\App\Support\RivoLang::label('Benutzername', 'Username'))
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
