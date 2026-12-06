<?php

namespace App\Filament\Resources\MailDomains\Pages;

use App\Filament\Resources\MailDomains\MailDomainResource;
use App\Models\MailForwarding;
use App\Models\MailUser;
use App\Support\RivoLang;
use App\Support\WebDomainStatusInspector;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;
use RivoCP\Mail\Models\MailDomainSecurity;
use RivoCP\Mail\Services\AutoMailDnsProvisioner;

class EditMailDomain extends EditRecord
{
    protected static string $resource = MailDomainResource::class;

    /** @var array<string, mixed> */
    protected array $securityPayload = [];

    public function getTitle(): string | Htmlable
    {
        $domain = trim((string) ($this->record?->domain ?? ''));

        return $domain !== '' ? $domain : parent::getTitle();
    }

    public function getSubheading(): string | Htmlable | null
    {
        if (! $this->record) {
            return null;
        }

        $domain = strtolower(trim((string) $this->record->domain));
        $hasDkim = ($this->record->dkim ?? 'n') === 'y' && filled($this->record->dkim_public);
        $mailboxes = MailUser::query()->where('email', 'like', '%@' . $domain)->count();
        $forwards = MailForwarding::query()
            ->where(fn ($q) => $q->where('source', 'like', '%@' . $domain)->orWhere('source', '@' . $domain))
            ->count();

        $parts = [
            WebDomainStatusInspector::renderBadge(
                $hasDkim ? 'DKIM aktiv' : 'DKIM fehlt',
                $hasDkim ? 'fa-solid fa-key' : 'fa-solid fa-triangle-exclamation',
                $hasDkim ? 'emerald' : 'amber'
            )->toHtml(),
            WebDomainStatusInspector::renderBadge(
                $mailboxes . ' ' . RivoLang::label('Postfächer', 'Mailboxes'),
                'fa-solid fa-inbox',
                'sky'
            )->toHtml(),
            WebDomainStatusInspector::renderBadge(
                $forwards . ' ' . RivoLang::label('Weiterleitungen', 'Forwards'),
                'fa-solid fa-share',
                'slate'
            )->toHtml(),
        ];

        return new HtmlString('<div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin-top:6px;">' . implode('', $parts) . '</div>');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('auto_provision_mail_dns')
                ->label(RivoLang::label('Mail-DNS einrichten', 'Provision Mail DNS'))
                ->icon(Heroicon::OutlinedSparkles)
                ->color('info')
                ->requiresConfirmation()
                ->modalHeading(RivoLang::label('Mail-DNS-Einträge (MX, SPF, DKIM, DMARC) einrichten', 'Provision Mail DNS Records (MX, SPF, DKIM, DMARC)'))
                ->action(function (): void {
                    if (! $this->record) {
                        return;
                    }
                    $res = app(AutoMailDnsProvisioner::class)->provisionForMailDomain($this->record);
                    Notification::make()
                        ->title(RivoLang::label('Mail-DNS aktualisiert', 'Mail DNS updated'))
                        ->body(RivoLang::label(
                            "Angelegt/aktualisiert: " . ($res['created'] ?? 0) . " Einträge.",
                            "Created/updated: " . ($res['created'] ?? 0) . " records."
                        ))
                        ->success()
                        ->send();
                }),
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $sec = Schema::hasTable('rivo_mail_domain_security')
            ? MailDomainSecurity::withoutGlobalScopes()->where('mail_domain_id', (int) $this->record->domain_id)->first()
            : null;

        $data['sec_arc_enabled'] = ($sec?->arc_enabled ?? 'y') === 'y';
        $data['sec_dane_enabled'] = ($sec?->dane_enabled ?? 'n') === 'y';
        $data['sec_mta_sts_mode'] = (string) ($sec?->mta_sts_mode ?? 'testing');
        $data['sec_dmarc_policy'] = (string) ($sec?->dmarc_policy ?? 'quarantine');

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->securityPayload = [
            'arc_enabled' => ! empty($data['sec_arc_enabled']) ? 'y' : 'n',
            'dane_enabled' => ! empty($data['sec_dane_enabled']) ? 'y' : 'n',
            'mta_sts_mode' => (string) ($data['sec_mta_sts_mode'] ?? 'testing'),
            'dmarc_policy' => (string) ($data['sec_dmarc_policy'] ?? 'quarantine'),
        ];

        unset(
            $data['dkim_key_bits'],
            $data['sec_arc_enabled'],
            $data['sec_dane_enabled'],
            $data['sec_mta_sts_mode'],
            $data['sec_dmarc_policy'],
        );

        return $data;
    }

    protected function afterSave(): void
    {
        if (! Schema::hasTable('rivo_mail_domain_security') || $this->securityPayload === []) {
            return;
        }

        MailDomainSecurity::withoutGlobalScopes()->updateOrCreate(
            ['mail_domain_id' => (int) $this->record->domain_id],
            $this->securityPayload
        );
    }
}
