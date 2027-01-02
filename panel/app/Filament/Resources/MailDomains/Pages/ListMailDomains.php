<?php

namespace App\Filament\Resources\MailDomains\Pages;

use App\Filament\Resources\MailDomains\MailDomainResource;
use App\Filament\Resources\MailForwardings\MailForwardingResource;
use App\Filament\Resources\MailUsers\MailUserResource;
use App\Support\RivoLang;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListMailDomains extends ListRecords
{
    protected static string $resource = MailDomainResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('all_mailboxes')
                ->label(RivoLang::label('Postfächer', 'Mailboxes'))
                ->icon(Heroicon::OutlinedInboxStack)
                ->color('gray')
                ->url(fn (): string => MailUserResource::getUrl('index')),
            Action::make('all_forwardings')
                ->label(RivoLang::label('Weiterleitungen', 'Forwardings'))
                ->icon(Heroicon::OutlinedArrowUturnRight)
                ->color('gray')
                ->url(fn (): string => MailForwardingResource::getUrl('index')),
            CreateAction::make(),
        ];
    }
}
