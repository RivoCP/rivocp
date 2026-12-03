<?php

namespace App\Filament\Resources\DirectiveSnippets\Pages;

use App\Filament\Resources\DirectiveSnippets\DirectiveSnippetResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDirectiveSnippet extends EditRecord
{
    protected static string $resource = DirectiveSnippetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
