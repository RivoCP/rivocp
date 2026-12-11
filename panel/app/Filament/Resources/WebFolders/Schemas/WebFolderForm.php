<?php

namespace App\Filament\Resources\WebFolders\Schemas;

use App\Models\WebDomain;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class WebFolderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('parent_domain_id')
                ->label('Website')
                ->options(fn () => WebDomain::query()->where('type', 'vhost')->pluck('domain', 'domain_id'))
                ->searchable()
                ->required(),
            TextInput::make('path')->label('Path (relative to web root, e.g. /admin)')->required()->maxLength(255),
            Select::make('active')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->options(['y' => 'Yes', 'n' => 'No'])->default('y'),
        ]);
    }
}
