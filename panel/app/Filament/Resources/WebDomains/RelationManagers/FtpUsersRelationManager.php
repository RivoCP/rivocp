<?php

namespace App\Filament\Resources\WebDomains\RelationManagers;

use App\Filament\Resources\FtpUsers\Schemas\FtpUserForm;
use App\Filament\Resources\FtpUsers\Tables\FtpUsersTable;
use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class FtpUsersRelationManager extends RelationManager
{
    protected static string $relationship = 'ftpUsers';

    protected static ?string $title = 'FTP-Zugänge';

    public function form(Schema $schema): Schema
    {
        return FtpUserForm::configure($schema);
    }

    public function table(Table $table): Table
    {
        return FtpUsersTable::configure($table)
            ->modelLabel(\App\Support\RivoLang::label('FTP-Zugang', 'FTP Account'))
            ->pluralModelLabel(\App\Support\RivoLang::label('FTP-Zugänge', 'FTP Accounts'))
            ->emptyStateHeading(\App\Support\RivoLang::label('Keine FTP-Zugänge vorhanden', 'No FTP accounts yet'))
            ->headerActions([
                CreateAction::make(),
            ]);
    }
}
