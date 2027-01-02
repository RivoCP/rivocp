<?php

namespace App\Filament\Resources\WebDatabases\Tables;

use App\Models\RivoUser;
use App\Models\WebDatabase;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use RivoCP\PhpMyAdmin\Services\PhpMyAdminSsoService;
use RuntimeException;

class WebDatabasesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('database_name')->label(\App\Support\RivoLang::label('Datenbankname', 'Database Name'))->searchable()->sortable(),
                TextColumn::make('type')->label(\App\Support\RivoLang::label('Typ', 'Type'))->badge()->sortable(),
                TextColumn::make('database_quota')->label(\App\Support\RivoLang::label('Speicherlimit (MB)', 'Quota (MB)'))->sortable(),
                IconColumn::make('remote_access')->label('Remote')->boolean()->getStateUsing(fn ($record): bool => $record->remote_access === 'y'),
                IconColumn::make('active')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->boolean()->getStateUsing(fn ($record): bool => $record->active === 'y'),
            ])
            ->recordActions([
                Action::make('open_phpmyadmin')
                    ->label('phpMyAdmin')
                    ->icon(Heroicon::OutlinedCircleStack)
                    ->color('info')
                    ->action(function (WebDatabase $record) {
                        /** @var RivoUser|null $user */
                        $user = auth()->user();
                        if (! $user) {
                            return null;
                        }
                        try {
                            $sso = app(PhpMyAdminSsoService::class)->issueForDatabase($record, $user, request()->ip());

                            return redirect()->away($sso['launch_url']);
                        } catch (RuntimeException $e) {
                            Notification::make()
                                ->title('phpMyAdmin not configured')
                                ->body($e->getMessage())
                                ->warning()
                                ->send();
                        }
                    }),
                EditAction::make(),
            ]);
    }
}
