<?php

namespace RivoCP\Ftp\Filament\Resources\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use RivoCP\Ftp\Filament\Resources\FileTransferAccountResource;

class ListFileTransferAccounts extends ListRecords
{
    protected static string $resource = FileTransferAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
