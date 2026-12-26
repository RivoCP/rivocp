<?php

namespace App\Filament\Resources\MailDomains\Tables;

use App\Models\MailDomain;
use App\Support\RivoLang;
use App\Support\WebDomainStatusInspector;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use RivoCP\Mail\Services\AutoMailDnsProvisioner;
use RivoCP\Mail\Services\MailDeliverabilityAuditService;

class MailDomainsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('domain')
                    ->label(\App\Support\RivoLang::label('E-Mail-Domain', 'Mail Domain'))
                    ->searchable()
                    ->sortable(),
                IconColumn::make('dkim')
                    ->label('DKIM')
                    ->boolean()
                    ->getStateUsing(fn ($record): bool => $record->dkim === 'y' && trim((string) $record->dkim_public) !== '')
                    ->tooltip(fn ($record): string => match (true) {
                        $record->dkim === 'y' && trim((string) $record->dkim_public) !== '' => 'DKIM aktiv (2048-Bit Schlüssel vorhanden)',
                        $record->dkim === 'y' => 'DKIM aktiviert, aber Public/Private Key fehlt — bitte „Auto DKIM & DNS“ oder Bearbeiten → „DKIM-Schlüssel generieren“ klicken',
                        default => 'DKIM deaktiviert',
                    }),
                TextColumn::make('mail_ssl')
                    ->label(RivoLang::label('SSL / Mail-TLS', 'SSL / Mail TLS'))
                    ->getStateUsing(function (MailDomain $record): HtmlString {
                        $ssl = WebDomainStatusInspector::resolveMailSslInfo($record);

                        return WebDomainStatusInspector::renderBadge($ssl['label'], $ssl['icon'], $ssl['tone'], $ssl['tooltip'], $ssl['sublabel']);
                    })
                    ->html(),
                TextColumn::make('mta_sts')
                    ->label('MTA-STS')
                    ->badge()
                    ->getStateUsing(fn ($record): string => (string) ($record?->security?->mta_sts_mode ?: 'off'))
                    ->color(fn (string $state): string => match ($state) {
                        'enforce' => 'success',
                        'testing' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('dkim_selector')
                    ->label('DKIM Selector')
                    ->toggleable(),
                IconColumn::make('active')
                    ->label(RivoLang::label('Aktiv', 'Active'))
                    ->boolean()
                    ->getStateUsing(fn ($record): bool => $record->active === 'y'),
                TextColumn::make('server_id')
                    ->label('Server ID')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('deliverability_score')
                    ->label(RivoLang::label('Score', 'Score'))
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('gray')
                    ->modalWidth('3xl')
                    ->modalHeading(fn (MailDomain $record): string => RivoLang::label(
                        "Mail-Deliverability-Audit: {$record->domain}",
                        "Mail Deliverability Audit: {$record->domain}"
                    ))
                    ->modalContent(function (MailDomain $record): HtmlString {
                        $svc = app(MailDeliverabilityAuditService::class);

                        return $svc->renderHtmlReport($svc->audit($record));
                    })
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(RivoLang::label('Schließen', 'Close')),
                Action::make('enable_mta_sts')
                    ->label('MTA-STS')
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->color('success')
                    ->modalHeading('1-Klick MTA-STS & TLS-RPT (RFC 8461)')
                    ->modalDescription('Erstellt automatisch DNS-Records (mta-sts CNAME, _mta-sts TXT, _smtp._tls TXT), synchronisiert Cloudflare (falls gebunden) und provisioniert https://mta-sts.<domain>/.well-known/mta-sts.txt inkl. SSL via rivocpd.')
                    ->form([
                        Select::make('mode')
                            ->label('MTA-STS Modus')
                            ->options([
                                'testing' => 'Testing (Empfohlen zum Start — nur Reporting)',
                                'enforce' => 'Enforce (Striktes TLS erzwingen)',
                                'none' => 'Deaktivieren (none)',
                            ])
                            ->default(fn (MailDomain $record): string => (string) ($record->security?->mta_sts_mode ?: 'testing'))
                            ->required(),
                        TextInput::make('tls_rpt_email')
                            ->label('TLS-RPT Report-E-Mail (optional)')
                            ->placeholder(fn (MailDomain $record): string => 'postmaster@' . $record->domain)
                            ->default(fn (MailDomain $record): ?string => $record->security?->tls_rpt_email)
                            ->email(),
                    ])
                    ->action(function (MailDomain $record, array $data) {
                        $res = app(AutoMailDnsProvisioner::class)->enableMtaSts(
                            domain: $record,
                            mode: (string) ($data['mode'] ?? 'testing'),
                            reportEmail: $data['tls_rpt_email'] ?? null,
                        );

                        Notification::make()
                            ->title("MTA-STS ({$res['mode']}) aktiviert")
                            ->body("Policy: {$res['policy_url']} · DNS: {$res['local_dns_upserted']} · Cloudflare: {$res['cloudflare_synced']}")
                            ->success()
                            ->send();
                    }),
                Action::make('auto_provision_dns')
                    ->label('Auto DKIM & DNS')
                    ->icon(Heroicon::OutlinedSparkles)
                    ->color('info')
                    ->requiresConfirmation()
                    ->modalDescription('Generates a 2048-bit DKIM keypair (if missing) and provisions MX (central PTR), SPF, DKIM, DMARC, MTA-STS & TLS-RPT into DNS (and pushes to Cloudflare if bound).')
                    ->action(function (MailDomain $record) {
                        $res = app(AutoMailDnsProvisioner::class)->provision($record);

                        Notification::make()
                            ->title('Mail DNS & DKIM provisioned')
                            ->body("PTR: {$res['mail_server_ptr']} · Local DNS: {$res['local_dns_upserted']} · Cloudflare synced: {$res['cloudflare_synced']}")
                            ->success()
                            ->send();
                    }),
                Action::make('check_dkim_dns')
                    ->label('Check DKIM DNS')
                    ->icon(Heroicon::OutlinedMagnifyingGlassCircle)
                    ->color('gray')
                    ->action(function (MailDomain $record) {
                        $selector = $record->dkim_selector ?: 'default';
                        $host = "{$selector}._domainkey.{$record->domain}";
                        $records = @dns_get_record($host, DNS_TXT);
                        $found = is_array($records) && collect($records)->contains(fn ($r) => str_contains((string) ($r['txt'] ?? ''), 'v=DKIM1'));

                        if ($found) {
                            Notification::make()->title("DKIM DNS OK ({$host})")->success()->send();
                        } else {
                            Notification::make()->title("DKIM DNS Missing ({$host})")->body('No valid v=DKIM1 TXT record resolved via public DNS.')->warning()->send();
                        }
                    }),
                EditAction::make(),
            ]);
    }
}
