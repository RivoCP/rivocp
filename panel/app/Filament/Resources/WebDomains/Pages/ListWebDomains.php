<?php

namespace App\Filament\Resources\WebDomains\Pages;

use App\Filament\Resources\WebDomains\WebDomainResource;
use App\Models\WebDomain;
use App\Support\RivoLang;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use RivoCP\Web\Models\WebSiteProfile;

class ListWebDomains extends ListRecords
{
    protected static string $resource = WebDomainResource::class;

    public function getTabs(): array
    {
        $proxyIds = Schema::hasTable('rivo_web_site_profiles')
            ? WebSiteProfile::query()->where('web_stack', 'app_proxy')->pluck('web_domain_id')->all()
            : [];

        return [
            'all' => Tab::make(RivoLang::label('Alle Websites', 'All Sites'))
                ->badge(fn (): int => WebDomain::query()->count()),
            'php' => Tab::make(RivoLang::label('PHP / Web', 'PHP / Web'))
                ->badge(fn (): int => WebDomain::query()->where('type', 'vhost')->whereNotIn('domain_id', $proxyIds ?: [0])->count())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('type', 'vhost')->whereNotIn('domain_id', $proxyIds ?: [0])),
            'proxy' => Tab::make('Proxy')
                ->badge(fn (): int => count($proxyIds))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('domain_id', $proxyIds ?: [0])),
            'subdomains' => Tab::make(RivoLang::label('Subdomains & Aliase', 'Subdomains & Aliases'))
                ->badge(fn (): int => WebDomain::query()->where('type', '!=', 'vhost')->count())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('type', '!=', 'vhost')),
        ];
    }

    protected function getHeaderActions(): array
    {
        $nginxVer = self::detectNginxVersion();

        return [
            CreateAction::make(),
            Action::make('node_apps_shortcut')
                ->label('Node.js Apps')
                ->icon(Heroicon::OutlinedCommandLine)
                ->color('gray')
                ->url('/admin/node-apps'),
            Action::make('nginx_status_pill')
                ->label($nginxVer ?: 'NGINX Proxy')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('gray')
                ->tooltip(RivoLang::label('PHP-Versionen & Webserver-Einstellungen', 'PHP versions & web server settings'))
                ->url('/admin/server-phps')
                ->visible(fn (): bool => (bool) auth()->user()?->isAdmin()),
        ];
    }

    private static function detectNginxVersion(): ?string
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return null;
        }

        foreach (['/usr/sbin/nginx', '/usr/bin/nginx'] as $bin) {
            if (is_executable($bin)) {
                $out = @shell_exec(escapeshellarg($bin) . ' -v 2>&1');
                if (is_string($out) && preg_match('/nginx\/(\d+\.\d+\.\d+)/i', $out, $m)) {
                    return 'NGINX ' . $m[1];
                }
            }
        }

        return null;
    }
}
