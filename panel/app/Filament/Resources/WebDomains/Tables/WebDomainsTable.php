<?php

namespace App\Filament\Resources\WebDomains\Tables;

use App\Models\RivoUser;
use App\Models\ServerPhp;
use App\Models\WebDomain;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use RivoCP\FileManager\Services\FileManagerSsoService;
use RuntimeException;

class WebDomainsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('domain')
                    ->label('Domain')
                    ->url(fn ($record): string => 'https://' . ltrim((string) ($record?->domain ?? ''), '/'), shouldOpenInNewTab: true)
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->iconPosition('after')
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
                    ->formatStateUsing(fn ($state): string => (int) $state < 0 ? \App\Support\RivoLang::label('Unbegrenzt', 'Unlimited') : ($state . ' MB'))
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
                Action::make('open_filemanager')
                    ->label('File Manager')
                    ->icon(Heroicon::OutlinedFolderOpen)
                    ->color('info')
                    ->action(function (WebDomain $record) {
                        /** @var RivoUser|null $user */
                        $user = auth()->user();
                        if (! $user) {
                            return null;
                        }
                        try {
                            $sso = app(FileManagerSsoService::class)->issueForDomain($record, $user, request()->ip());

                            return redirect()->away($sso['launch_url']);
                        } catch (RuntimeException $e) {
                            Notification::make()
                                ->title('File Manager not configured')
                                ->body($e->getMessage())
                                ->warning()
                                ->send();
                        }
                    }),
                EditAction::make(),
            ]);
    }
}
