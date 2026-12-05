<?php

namespace App\Filament\Resources\WebDomains\Pages;

use App\Filament\Resources\WebDomains\WebDomainResource;
use App\Models\MailDomain;
use App\Support\RivoLang;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use RivoCP\Mail\Services\AutoMailDnsProvisioner;

class CreateWebDomain extends CreateRecord
{
    protected static string $resource = WebDomainResource::class;

    protected bool $shouldCreateMailDomain = false;

    protected ?int $mailServerId = null;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->shouldCreateMailDomain = (bool) ($data['create_mail_domain'] ?? false);
        $this->mailServerId = isset($data['mail_server_id']) && $data['mail_server_id'] !== ''
            ? (int) $data['mail_server_id']
            : null;

        unset($data['create_mail_domain'], $data['mail_server_id']);

        return $data;
    }

    protected function afterCreate(): void
    {
        if (! $this->shouldCreateMailDomain) {
            return;
        }

        $domain = strtolower(trim((string) ($this->record->domain ?? '')));
        if ($domain === '') {
            return;
        }

        if (MailDomain::query()->where('domain', $domain)->exists()) {
            Notification::make()
                ->title(RivoLang::label('E-Mail-Domain existiert bereits', 'Mail Domain already exists'))
                ->body(RivoLang::label(
                    "Für {$domain} ist bereits eine E-Mail-Domain vorhanden — übersprungen.",
                    "A mail domain for {$domain} already exists — skipped."
                ))
                ->info()
                ->send();

            return;
        }

        $mailServers = app(\App\Services\ModuleRegistry::class)->serverOptionsForModule('mail');
        $fallbackServerId = array_key_first($mailServers) !== null
            ? (int) array_key_first($mailServers)
            : (int) ($this->record->server_id ?: 1);

        $mailDomain = MailDomain::query()->create([
            'server_id' => $this->mailServerId ?: $fallbackServerId,
            'domain' => $domain,
            'active' => 'y',
            'dkim' => 'y',
            'dkim_selector' => 'default',
        ]);

        app(AutoMailDnsProvisioner::class)->ensureDkimKeypair($mailDomain);

        Notification::make()
            ->title(RivoLang::label('E-Mail-Domain mit angelegt', 'Mail Domain created'))
            ->body(RivoLang::label(
                "Die E-Mail-Domain {$domain} wurde automatisch mit DKIM angelegt.",
                "Mail domain {$domain} was automatically created with DKIM enabled."
            ))
            ->success()
            ->send();
    }
}
