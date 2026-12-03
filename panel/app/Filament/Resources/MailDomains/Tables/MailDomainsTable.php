<?php

namespace App\Filament\Resources\MailDomains\Tables;

use App\Models\MailDomain;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use RivoCP\Mail\Services\AutoMailDnsProvisioner;

class MailDomainsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('domain')
                    ->label('Mail Domain')
                    ->searchable()
                    ->sortable(),
                IconColumn::make('dkim')
                    ->label('DKIM')
                    ->boolean()
                    ->getStateUsing(fn ($record): bool => $record->dkim === 'y'),
                TextColumn::make('dkim_selector')
                    ->label('DKIM Selector')
                    ->toggleable(),
                IconColumn::make('active')
                    ->label('Active')
                    ->boolean()
                    ->getStateUsing(fn ($record): bool => $record->active === 'y'),
                TextColumn::make('server_id')
                    ->label('Server ID')
                    ->sortable(),
            ])
            ->recordActions([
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
                EditAction::make(),
            ]);
    }
}
