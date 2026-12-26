<?php

namespace App\Filament\Resources\WebDomains\Tables;

use App\Models\RivoUser;
use App\Models\ServerPhp;
use App\Models\WebDomain;
use App\Support\RivoLang;
use App\Support\WebDomainStatusInspector;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;
use RivoCP\FileManager\Services\FileManagerSsoService;
use RuntimeException;

class WebDomainsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                $relations = ['serverPhp', 'parentDomain'];
                if (Schema::hasTable('rivo_web_site_profiles')) {
                    $relations[] = Schema::hasTable('rivo_certificates')
                        ? 'siteProfile.certificate'
                        : 'siteProfile';
                }

                return $query
                    ->with($relations)
                    ->orderByRaw('COALESCE((SELECT p.domain FROM web_domain AS p WHERE p.domain_id = web_domain.parent_domain_id LIMIT 1), web_domain.domain) ASC')
                    ->orderByRaw("CASE WHEN web_domain.type = 'vhost' THEN 0 ELSE 1 END ASC")
                    ->orderBy('web_domain.domain', 'asc');
            })
            ->columns([
                TextColumn::make('domain')
                    ->label('Domain')
                    ->formatStateUsing(fn ($record): HtmlString => WebDomainStatusInspector::renderDomainCell($record))
                    ->html()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('php_version_label')
                    ->label(RivoLang::label('PHP / Stack', 'PHP / Stack'))
                    ->getStateUsing(function (WebDomain $record): HtmlString {
                        $info = WebDomainStatusInspector::resolvePhpInfo($record);

                        return WebDomainStatusInspector::renderBadge($info['label'], $info['icon'], $info['tone'], $info['tooltip']);
                    })
                    ->html(),
                TextColumn::make('ssl_validity')
                    ->label(RivoLang::label('SSL-Zertifikat', 'SSL Certificate'))
                    ->getStateUsing(function (WebDomain $record): HtmlString {
                        $ssl = WebDomainStatusInspector::resolveSslInfo($record);

                        return WebDomainStatusInspector::renderBadge($ssl['label'], $ssl['icon'], $ssl['tone'], $ssl['tooltip'], $ssl['sublabel']);
                    })
                    ->html(),
                TextColumn::make('active_features')
                    ->label(RivoLang::label('Aktivierte Features', 'Active Features'))
                    ->getStateUsing(function (WebDomain $record): HtmlString {
                        $features = WebDomainStatusInspector::resolveActiveFeatures($record);

                        return WebDomainStatusInspector::renderFeatureList($features);
                    })
                    ->html(),
                TextColumn::make('hd_quota')
                    ->label(RivoLang::label('Speicher', 'Quota'))
                    ->formatStateUsing(function ($state): HtmlString {
                        $text = (int) $state < 0
                            ? RivoLang::label('Unbegrenzt', 'Unlimited')
                            : ($state . ' MB');

                        return WebDomainStatusInspector::renderBadge($text, 'fa-solid fa-hard-drive', 'slate');
                    })
                    ->html()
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
