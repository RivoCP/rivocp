<?php

namespace App\Filament\Resources\MailUsers\Tables;

use App\Models\IntegratedService;
use App\Services\IntegratedServiceSso;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MailUsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('email')->label(\App\Support\RivoLang::label('E-Mail', 'Email'))->searchable()->sortable(),
                TextColumn::make('name')->label(\App\Support\RivoLang::label('Anzeigename', 'Real Name'))->searchable()->toggleable(),
                TextColumn::make('quota')
                    ->label(\App\Support\RivoLang::label('Speicherlimit', 'Quota'))
                    ->formatStateUsing(function ($state): string {
                        $bytes = (int) $state;
                        if ($bytes <= 0) {
                            return \App\Support\RivoLang::label('Unbegrenzt', 'Unlimited');
                        }
                        if ($bytes >= 1073741824) {
                            return number_format($bytes / 1073741824, 1, ',', '.') . ' GB';
                        }
                        if ($bytes >= 1048576) {
                            return number_format($bytes / 1048576, 0, ',', '.') . ' MB';
                        }

                        return number_format($bytes / 1024, 0, ',', '.') . ' KB';
                    })
                    ->sortable(),
                IconColumn::make('autoresponder')->label('Autoresponder')->boolean()->getStateUsing(fn ($record): bool => $record->autoresponder === 'y'),
                IconColumn::make('move_junk')->label(\App\Support\RivoLang::label('Spam → Junk', 'Move Junk'))->boolean()->getStateUsing(fn ($record): bool => $record->move_junk === 'y'),
                IconColumn::make('postfix')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->boolean()->getStateUsing(fn ($record): bool => $record->postfix === 'y'),
            ])
            ->recordActions([
                Action::make('snappymail_sso')
                    ->label('Webmail (SSO)')
                    ->icon(Heroicon::OutlinedEnvelopeOpen)
                    ->color('info')
                    ->visible(fn (): bool => IntegratedService::forService('snappymail')?->enabled === 'y')
                    ->url(function ($record): ?string {
                        $svc = IntegratedService::forService('snappymail');
                        if (! $svc || $svc->enabled !== 'y' || empty($record?->email)) {
                            return null;
                        }

                        return app(IntegratedServiceSso::class)->issueSnappyMailSsoUrl($svc, (string) $record->email);
                    }, shouldOpenInNewTab: true),
                EditAction::make(),
            ]);
    }
}
