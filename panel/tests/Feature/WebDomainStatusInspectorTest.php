<?php

namespace Tests\Feature;

use App\Models\ServerPhp;
use App\Models\WebDomain;
use App\Support\WebDomainStatusInspector;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RivoCP\Web\Models\WebSiteProfile;
use Tests\TestCase;

class WebDomainStatusInspectorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        WebDomainStatusInspector::resetCache();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('server_php', function (Blueprint $table) {
            $table->increments('server_php_id');
            $table->string('name')->default('');
            $table->string('active')->default('y');
            $table->integer('sortprio')->default(0);
        });

        Schema::create('web_domain', function (Blueprint $table) {
            $table->increments('domain_id');
            $table->string('domain')->default('');
            $table->string('type')->default('vhost');
            $table->string('php')->default('php-fpm');
            $table->integer('server_php_id')->default(0);
            $table->string('ssl')->default('n');
            $table->string('ssl_letsencrypt')->default('n');
            $table->text('ssl_cert')->nullable();
            $table->string('rewrite_to_https')->default('n');
            $table->string('active')->default('y');
            $table->string('stats_type')->default('');
            $table->string('backup_interval')->default('none');
            $table->string('redirect_type')->default('');
            $table->string('redirect_path')->default('');
            $table->string('document_root')->default('');
        });

        Schema::create('rivo_web_site_profiles', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('web_domain_id')->default(0);
            $table->string('web_stack')->default('nginx_apache_proxy');
            $table->integer('certificate_id')->nullable();
            $table->string('http2_enabled')->default('y');
            $table->string('http3_quic_enabled')->default('n');
            $table->string('force_http1')->default('n');
            $table->string('brotli_enabled')->default('y');
            $table->string('static_cache_enabled')->default('n');
            $table->string('static_cache_ttl')->default('30d');
            $table->integer('apache_backend_port')->default(8088);
            $table->string('upstream_url')->nullable();
            $table->string('websocket_enabled')->default('n');
            $table->string('hsts_enabled')->default('y');
            $table->string('security_headers_enabled')->default('y');
            $table->string('modsecurity_enabled')->default('n');
        });

        Schema::create('rivo_certificates', function (Blueprint $table) {
            $table->increments('id');
            $table->string('domain')->default('');
            $table->string('cert_path')->nullable();
            $table->string('fullchain_path')->nullable();
            $table->dateTime('expires_at')->nullable();
        });
    }

    private function makeDomain(array $attributes): WebDomain
    {
        $id = DB::table('web_domain')->insertGetId($attributes);

        return WebDomain::withoutGlobalScopes()->findOrFail($id);
    }

    private function makeProfile(array $attributes): WebSiteProfile
    {
        $id = DB::table('rivo_web_site_profiles')->insertGetId($attributes);

        return WebSiteProfile::withoutGlobalScopes()->findOrFail($id);
    }

    public function test_resolves_php_version_and_proxy_modes(): void
    {
        $sysDomain = $this->makeDomain([
            'domain' => 'sys.example.com',
            'php' => 'php-fpm',
            'server_php_id' => 0,
        ]);
        $sysInfo = WebDomainStatusInspector::resolvePhpInfo($sysDomain);
        $this->assertSame('PHP ' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION, $sysInfo['label']);
        $this->assertSame('fa-brands fa-php', $sysInfo['icon']);

        DB::table('server_php')->insert(['server_php_id' => 5, 'name' => '8.4']);
        $customDomain = $this->makeDomain([
            'domain' => 'php84.example.com',
            'php' => 'php-fpm',
            'server_php_id' => 5,
        ]);
        $customInfo = WebDomainStatusInspector::resolvePhpInfo($customDomain);
        $this->assertSame('PHP 8.4', $customInfo['label']);
        $this->assertSame('emerald', $customInfo['tone']);

        $proxyDomain = $this->makeDomain([
            'domain' => 'api.example.com',
            'php' => 'no',
        ]);
        $proxyProfile = $this->makeProfile([
            'web_domain_id' => $proxyDomain->domain_id,
            'web_stack' => 'app_proxy',
            'upstream_url' => 'http://127.0.0.1:3000',
        ]);
        $proxyInfo = WebDomainStatusInspector::resolvePhpInfo($proxyDomain, $proxyProfile);
        $this->assertSame('Proxy :3000', $proxyInfo['label']);
        $this->assertSame('fa-solid fa-shuffle', $proxyInfo['icon']);
    }

    public function test_resolves_ssl_certificate_remaining_days_and_states(): void
    {
        $noSsl = $this->makeDomain(['domain' => 'plain.example.com', 'ssl' => 'n']);
        $this->assertSame('fa-solid fa-lock-open', WebDomainStatusInspector::resolveSslInfo($noSsl)['icon']);

        $valid = $this->makeDomain(['domain' => 'valid.example.com', 'ssl' => 'y', 'ssl_letsencrypt' => 'y']);
        DB::table('rivo_certificates')->insert([
            'domain' => 'valid.example.com',
            'expires_at' => date('Y-m-d H:i:s', time() + (65 * 86400)),
        ]);
        $validSsl = WebDomainStatusInspector::resolveSslInfo($valid);
        $this->assertSame('emerald', $validSsl['tone']);
        $this->assertSame('fa-solid fa-lock', $validSsl['icon']);
        $this->assertGreaterThanOrEqual(64, $validSsl['days_remaining']);

        $expiring = $this->makeDomain(['domain' => 'soon.example.com', 'ssl' => 'y', 'ssl_letsencrypt' => 'y']);
        DB::table('rivo_certificates')->insert([
            'domain' => 'soon.example.com',
            'expires_at' => date('Y-m-d H:i:s', time() + (7 * 86400)),
        ]);
        $soonSsl = WebDomainStatusInspector::resolveSslInfo($expiring);
        $this->assertSame('red', $soonSsl['tone']);
        $this->assertSame('fa-solid fa-triangle-exclamation', $soonSsl['icon']);

        $expired = $this->makeDomain(['domain' => 'old.example.com', 'ssl' => 'y']);
        DB::table('rivo_certificates')->insert([
            'domain' => 'old.example.com',
            'expires_at' => date('Y-m-d H:i:s', time() - (3 * 86400)),
        ]);
        $expiredSsl = WebDomainStatusInspector::resolveSslInfo($expired);
        $this->assertSame('red', $expiredSsl['tone']);
        $this->assertLessThan(0, $expiredSsl['days_remaining']);
    }

    public function test_resolves_and_renders_active_feature_badges_with_fontawesome(): void
    {
        $domain = $this->makeDomain([
            'domain' => 'full.example.com',
            'ssl' => 'y',
            'rewrite_to_https' => 'y',
            'stats_type' => 'goaccess',
            'backup_interval' => 'daily',
        ]);
        $profile = $this->makeProfile([
            'web_domain_id' => $domain->domain_id,
            'http2_enabled' => 'y',
            'http3_quic_enabled' => 'y',
            'brotli_enabled' => 'y',
            'modsecurity_enabled' => 'y',
            'hsts_enabled' => 'y',
            'security_headers_enabled' => 'y',
            'static_cache_enabled' => 'y',
            'websocket_enabled' => 'y',
        ]);

        $features = WebDomainStatusInspector::resolveActiveFeatures($domain, $profile);
        $labels = array_column($features, 'label');

        $this->assertContains('HTTPS', $labels);
        $this->assertContains('HTTP/3', $labels);
        $this->assertNotContains('HTTP/2', $labels); // superseded by HTTP/3
        $this->assertContains('Brotli', $labels);
        $this->assertContains('WAF', $labels);
        $this->assertContains('HSTS', $labels);
        $this->assertContains('Cache', $labels);
        $this->assertContains('WS', $labels);
        $this->assertContains('GoAccess', $labels);
        $this->assertContains('Backup', $labels);

        $html = WebDomainStatusInspector::renderFeatureList($features)->toHtml();
        $this->assertStringContainsString('fa-solid fa-shield-halved', $html);
        $this->assertStringContainsString('rivo-fa-chip', $html);
    }
}
