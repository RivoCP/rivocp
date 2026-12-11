<?php

namespace App\Filament\Widgets;

use App\Models\SysDatalog;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentDatalogTable extends TableWidget
{
    protected static ?int $sort = 6;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Recent Provisioning & Server Jobs';

    /**
     * Hidden from the main Dashboard — jobs are surfaced cleanly via the
     * topbar PendingJobsIndicator and Monitor -> Auftrags-Warteschlange.
     */
    public static function canView(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                SysDatalog::query()->orderByDesc('datalog_id')->limit(8)
            )
            ->paginated(false)
            ->columns([
                TextColumn::make('datalog_id')
                    ->label('Job #')
                    ->sortable(),
                TextColumn::make('action')
                    ->label(\App\Support\RivoLang::label('Aktion', 'Action'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'i' => 'INSERT',
                        'u' => 'UPDATE',
                        'd' => 'DELETE',
                        default => strtoupper($state),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'i' => 'success',
                        'u' => 'warning',
                        'd' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('dbtable')
                    ->label(\App\Support\RivoLang::label('Zieltabelle', 'Target Table'))
                    ->badge()
                    ->color('info'),
                TextColumn::make('dbidx')
                    ->label(\App\Support\RivoLang::label('Eintrag', 'Record'))
                    ->limit(32),
                TextColumn::make('user')
                    ->label('Triggered By'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'ok' => 'success',
                        'pending' => 'warning',
                        'error' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('tstamp')
                    ->label('Timestamp')
                    ->formatStateUsing(fn ($state): string => $state ? date('Y-m-d H:i:s', (int) $state) : '-'),
            ]);
    }
}
