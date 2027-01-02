<?php

namespace App\Providers;

use App\Auth\RivoUserProvider;
use App\Health\Checks\RivoAgentQueueCheck;
use App\Health\Checks\RivoCrowdSecCheck;
use App\Health\Checks\RivoDockerEngineCheck;
use App\Health\Checks\RivoMailDkimCheck;
use App\Health\Checks\RivoPatchStatusCheck;
use App\Health\Checks\RivoPhpRuntimeCheck;
use App\Models\Client;
use App\Models\RivoUser;
use App\Models\Reseller;
use App\Observers\ClientObserver;
use App\Services\ModuleRegistry;
use App\Support\RivoLang;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Spatie\Health\Checks\Checks\CacheCheck;
use Spatie\Health\Checks\Checks\DatabaseCheck;
use Spatie\Health\Checks\Checks\DebugModeCheck;
use Spatie\Health\Checks\Checks\EnvironmentCheck;
use Spatie\Health\Checks\Checks\UsedDiskSpaceCheck;
use Spatie\Health\Facades\Health;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ModuleRegistry::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Auth::provider('rivocp', function ($app, array $config) {
            return new RivoUserProvider($app['hash'], $config['model']);
        });

        // Core observers
        Client::observe(ClientObserver::class);
        Reseller::observe(ClientObserver::class);

        // Module observers (Web, FTP, Database, Mail, DNS & future modules)
        $this->app->make(ModuleRegistry::class)->bootObservers();

        // System Health Checks (Spatie Laravel Health + Filament Health Plugin)
        $healthChecks = [
            DatabaseCheck::new()->label(RivoLang::label('Datenbank (MariaDB)', 'Database (MariaDB)')),
            CacheCheck::new()->label(RivoLang::label('Cache-System', 'Cache Store')),
            RivoPhpRuntimeCheck::new()->label(RivoLang::label('PHP-FPM & Speicherrechte', 'PHP-FPM & Permissions')),
            RivoAgentQueueCheck::new()->label(RivoLang::label('RivoCP Go-Agent (rivocpd)', 'RivoCP Go Agent (rivocpd)')),
            RivoPatchStatusCheck::new()->label(RivoLang::label('RivoCP Micro-Patches', 'RivoCP Micro-Patches')),
            RivoCrowdSecCheck::new()->label(RivoLang::label('CrowdSec IPS (LAPI)', 'CrowdSec IPS (LAPI)')),
            RivoMailDkimCheck::new()->label(RivoLang::label('E-Mail & DKIM', 'Mail & DKIM')),
            EnvironmentCheck::new()->expectEnvironment(app()->environment())->label(RivoLang::label('Umgebung', 'Environment')),
            DebugModeCheck::new()->expectedToBe((bool) config('app.debug'))->label(RivoLang::label('Debug-Modus', 'Debug Mode')),
        ];
        if (PHP_OS_FAMILY !== 'Windows') {
            $healthChecks[] = UsedDiskSpaceCheck::new()
                ->warnWhenUsedSpaceIsAbovePercentage(75)
                ->failWhenUsedSpaceIsAbovePercentage(90)
                ->label(RivoLang::label('Festplattenspeicher', 'Used Disk Space'));
            if (is_executable('/usr/bin/docker') || is_executable('/usr/local/bin/docker') || file_exists('/var/run/docker.sock')) {
                $healthChecks[] = RivoDockerEngineCheck::new()->label('Docker Engine');
            }
        }
        Health::checks($healthChecks);

        // OpenAPI 3.1 metadata, Bearer auth & least-privilege docs gate
        Gate::define('viewApiDocs', function (?RivoUser $user = null): bool {
            return app()->environment(['local', 'testing']) || (bool) $user?->isAdmin();
        });

        Scramble::configure()
            ->withDocumentTransformers(function (OpenApi $openApi) {
                $openApi->info->title = 'RivoCP OpenAPI';
                $openApi->info->version = '1.0.0';
                $openApi->info->description = 'Modular multi-server control plane REST API (Web, FTP, Database, Mail, DNS & Cluster).';
                $openApi->secure(SecurityScheme::http('bearer', 'Bearer'));
            });
    }
}
