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

    protected static ?string $title = 'FTP Accounts';

    public function form(Schema $schema): Schema
    {
        return FtpUserForm::configure($schema);
    }

    public function table(Table $table): Table
    {
        return FtpUsersTable::configure($table)
            ->headerActions([
                CreateAction::make(),
            ]);
    }
}
