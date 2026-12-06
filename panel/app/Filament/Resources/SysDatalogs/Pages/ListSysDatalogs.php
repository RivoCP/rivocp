<?php

namespace App\Filament\Resources\SysDatalogs\Pages;

use App\Filament\Resources\SysDatalogs\SysDatalogResource;
use App\Models\SysDatalog;
use App\Support\RivoLang;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListSysDatalogs extends ListRecords
{
    protected static string $resource = SysDatalogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('clear_errors')
                ->label(RivoLang::label('Fehlerhafte Einträge löschen', 'Clear Failed Entries'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading(RivoLang::label('Fehlerhafte Aufträge löschen', 'Delete Failed Queue Entries'))
                ->modalDescription(RivoLang::label('Entfernt alle Einträge mit Status "error" oder "failed" aus der Auftrags-Warteschlange.', 'Deletes all entries with status "error" or "failed" from the job queue.'))
                ->action(function (): void {
                    abort_unless((bool) auth()->user()?->isAdmin(), 403);
                    $deleted = SysDatalog::query()
                        ->whereIn('status', ['error', 'failed'])
                        ->delete();

                    Notification::make()
                        ->title(RivoLang::label("{$deleted} fehlerhafte(r) Eintrag/Einträge gelöscht", "{$deleted} failed entry/entries deleted"))
                        ->success()
                        ->send();
                }),
        ];
    }
}
