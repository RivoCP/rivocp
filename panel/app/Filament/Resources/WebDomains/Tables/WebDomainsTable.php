<?php

namespace App\Filament\Resources\WebDomains\Tables;

use App\Models\ServerPhp;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class WebDomainsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('domain')
                    ->label('Domain')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->badge()
                    ->sortable(),
                TextColumn::make('php')
                    ->label('PHP Mode')
                    ->badge()
                    ->color('info'),
                TextColumn::make('php_version_label')
                    ->label('PHP Version')
                    ->badge()
                    ->getStateUsing(function ($record): string {
                        if ($record->php === 'no') {
                            return 'Disabled';
                        }
                        if ((int) $record->server_php_id === 0) {
                            return 'System Default';
                        }

                        return $record->serverPhp?->name ?? ('PHP #' . $record->server_php_id);
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Disabled' => 'gray',
                        'System Default' => 'warning',
                        default => 'success',
                    }),
                IconColumn::make('ssl')
                    ->label('SSL')
                    ->boolean()
                    ->getStateUsing(fn ($record): bool => $record->ssl === 'y'),
                IconColumn::make('ssl_letsencrypt')
                    ->label("Let's Encrypt")
                    ->boolean()
                    ->getStateUsing(fn ($record): bool => $record->ssl_letsencrypt === 'y'),
                IconColumn::make('active')
                    ->label('Active')
                    ->boolean()
                    ->getStateUsing(fn ($record): bool => $record->active === 'y'),
                TextColumn::make('hd_quota')
                    ->label('Quota (MB)')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->options([
                        'vhost' => 'Website (vhost)',
                        'vhostsubdomain' => 'Vhost Subdomain',
                        'vhostalias' => 'Vhost Alias',
                        'alias' => 'Alias',
                        'subdomain' => 'Subdomain',
                    ]),
                SelectFilter::make('server_php_id')
                    ->label('PHP Version')
                    ->options(fn () => [0 => 'System Default'] + ServerPhp::query()->where('active', 'y')->orderBy('sortprio')->pluck('name', 'server_php_id')->all()),
                SelectFilter::make('active')
                    ->options([
                        'y' => 'Active',
                        'n' => 'Inactive',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
