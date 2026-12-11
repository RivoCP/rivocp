<?php

namespace RivoCP\Mail;

use App\Contracts\RivoModule;
use App\Models\MailUser;
use App\Observers\MailUserObserver;
use Filament\Panel;
use RivoCP\Mail\Filament\Pages\ManageWebmailPage;
use RivoCP\Mail\Filament\Resources\MailAppPasswordResource;
use RivoCP\Mail\Filament\Resources\MailDomainSecurityResource;

class MailModule implements RivoModule
{
    public function getId(): string
    {
        return $this->id();
    }

    public function id(): string
    {
        return 'mail';
    }

    public function name(): string
    {
        return 'Mail Server';
    }

    public function description(): string
    {
        return 'Postfix, Dovecot, Sieve & Rspamd mail domains, mailboxes, aliases, spamfilter policies, fetchmail & routing.';
    }

    public function version(): string
    {
        return '1.0.0';
    }

    public function serverCapabilities(): array
    {
        return ['mail_server'];
    }

    public function apiPrefix(): string
    {
        return 'mail';
    }

    public function apiRoutesPath(): ?string
    {
        return __DIR__ . '/routes/api.php';
    }

    public function registerObservers(): void
    {
        MailUser::observe(MailUserObserver::class);
    }

    public function register(Panel $panel): void
    {
        $panel->resources([
            MailDomainSecurityResource::class,
            MailAppPasswordResource::class,
        ])->pages([
            ManageWebmailPage::class,
        ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
