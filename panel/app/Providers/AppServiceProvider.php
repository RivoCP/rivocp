<?php

namespace App\Providers;

use App\Auth\IspconfigUserProvider;
use App\Models\Client;
use App\Models\IspconfigUser;
use App\Models\Reseller;
use App\Observers\ClientObserver;
use App\Services\ModuleRegistry;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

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
        Auth::provider('ispconfig', function ($app, array $config) {
            return new IspconfigUserProvider($app['hash'], $config['model']);
        });

        // Core observers
        Client::observe(ClientObserver::class);
        Reseller::observe(ClientObserver::class);

        // Module observers (Web, FTP, Database, Mail, DNS & future modules)
        $this->app->make(ModuleRegistry::class)->bootObservers();

        // OpenAPI 3.1 metadata, Bearer auth & least-privilege docs gate
        Gate::define('viewApiDocs', function (?IspconfigUser $user = null): bool {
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
