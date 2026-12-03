<?php

namespace App\Filament\Resources\DirectiveSnippets\Pages;

use App\Filament\Resources\DirectiveSnippets\DirectiveSnippetResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDirectiveSnippets extends ListRecords
{
    protected static string $resource = DirectiveSnippetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
