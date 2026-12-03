<?php

namespace App\Providers;

use App\Auth\IspconfigUserProvider;
use App\Models\Client;
use App\Models\DnsRecord;
use App\Models\DnsZone;
use App\Models\MailUser;
use App\Models\Reseller;
use App\Models\WebDomain;
use App\Observers\ClientObserver;
use App\Observers\DnsRecordObserver;
use App\Observers\DnsZoneObserver;
use App\Observers\MailUserObserver;
use App\Observers\WebDomainObserver;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Auth::provider('ispconfig', function ($app, array $config) {
            return new IspconfigUserProvider($app['hash'], $config['model']);
        });

        Client::observe(ClientObserver::class);
        Reseller::observe(ClientObserver::class);
        WebDomain::observe(WebDomainObserver::class);
        MailUser::observe(MailUserObserver::class);
        DnsZone::observe(DnsZoneObserver::class);
        DnsRecord::observe(DnsRecordObserver::class);
    }
}
