<?php

namespace App\Filament\Resources\DirectiveSnippets\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class DirectiveSnippetForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(255),
            Select::make('type')
                ->label(\App\Support\RivoLang::label('Typ', 'Type'))
                ->options(fn ($record): array => \App\Support\WebServerDetector::directiveSnippetTypeOptions(is_object($record) ? (string) ($record->type ?? '') : null))
                ->selectablePlaceholder(false)
                ->required(),
            Textarea::make('snippet')->rows(10)->extraInputAttributes(['class' => 'font-mono text-xs'])->columnSpanFull(),
            Select::make('customer_viewable')->options(['y' => 'Yes', 'n' => 'No'])->default('n'),
            Select::make('active')->options(['y' => 'Yes', 'n' => 'No'])->default('y'),
        ]);
    }
}
