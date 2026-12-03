<?php

namespace RivoCP\Web\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\WebDomain;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RivoCP\Certificates\Models\Certificate;
use RivoCP\Web\Models\WebSiteProfile;
use RivoCP\Web\Services\WebVhostConfigGenerator;

class WebDomainController extends Controller
{
    /**
     * List websites visible to the authenticated user.
     */
    public function index(): JsonResponse
    {
        $domains = WebDomain::query()
            ->where('type', 'vhost')
            ->orderBy('domain')
            ->get(['domain_id', 'server_id', 'domain', 'document_root', 'system_user', 'php', 'server_php_id', 'ssl', 'active']);

        return response()->json(['data' => $domains]);
    }

    /**
     * Provision a new website on a target web_server node.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'server_id' => ['required', 'integer', 'min:1'],
            'domain' => ['required', 'string', 'max:255'],
            'php' => ['sometimes', 'string', 'in:no,php-fpm'],
            'server_php_id' => ['sometimes', 'integer', 'min:0'],
            'ssl' => ['sometimes', 'string', 'in:y,n'],
            'ssl_letsencrypt' => ['sometimes', 'string', 'in:y,n'],
            'active' => ['sometimes', 'string', 'in:y,n'],
        ]);

        $domain = WebDomain::create($validated);
        $domain->refresh();

        return response()->json(['data' => $domain], 201);
    }

    /**
     * Show a single website.
     */
    public function show(int $id): JsonResponse
    {
        $domain = WebDomain::query()->where('domain_id', $id)->firstOrFail();

        return response()->json(['data' => $domain]);
    }

    /**
     * Update a website (e.g. switch PHP-FPM version, SSL, or active status).
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $domain = WebDomain::query()->where('domain_id', $id)->firstOrFail();

        $validated = $request->validate([
            'php' => ['sometimes', 'string', 'in:no,php-fpm'],
            'server_php_id' => ['sometimes', 'integer', 'min:0'],
            'ssl' => ['sometimes', 'string', 'in:y,n'],
            'ssl_letsencrypt' => ['sometimes', 'string', 'in:y,n'],
            'active' => ['sometimes', 'string', 'in:y,n'],
        ]);

        $domain->fill($validated)->save();
        $domain->refresh();

        return response()->json(['data' => $domain]);
    }

    /**
     * Delete a website (queues removal via sys_datalog).
     */
    public function destroy(int $id): JsonResponse
    {
        $domain = WebDomain::query()->where('domain_id', $id)->firstOrFail();
        $domain->delete();

        return response()->json(['deleted' => true]);
    }

    /**
     * Get the web stack & proxy profile (Apache2, NGINX, NGINX->Apache2 Reverse Proxy, App Proxy).
     */
    public function profile(int $id): JsonResponse
    {
        $domain = WebDomain::query()->where('domain_id', $id)->firstOrFail();

        $profile = WebSiteProfile::query()->firstOrCreate(
            ['web_domain_id' => $domain->domain_id],
            [
                'web_stack' => 'nginx_apache_proxy',
                'docroot_subdir' => '',
                'http2_enabled' => 'y',
                'http3_quic_enabled' => 'y',
                'brotli_enabled' => 'y',
                'static_cache_enabled' => 'y',
                'static_cache_ttl' => '30d',
                'apache_backend_host' => '127.0.0.1',
                'apache_backend_port' => 8088,
                'websocket_enabled' => 'n',
                'hsts_enabled' => 'y',
                'security_headers_enabled' => 'y',
            ]
        );

        return response()->json(['data' => $profile]);
    }

    /**
     * Update web stack & NGINX->Apache2 reverse-proxy settings for a website.
     */
    public function updateProfile(Request $request, int $id): JsonResponse
    {
        $domain = WebDomain::query()->where('domain_id', $id)->firstOrFail();

        $validated = $request->validate([
            'web_stack' => ['sometimes', 'string', 'in:apache2,nginx,nginx_apache_proxy,app_proxy'],
            'certificate_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'docroot_subdir' => ['sometimes', 'nullable', 'string', 'max:128'],
            'http2_enabled' => ['sometimes', 'string', 'in:y,n'],
            'http3_quic_enabled' => ['sometimes', 'string', 'in:y,n'],
            'brotli_enabled' => ['sometimes', 'string', 'in:y,n'],
            'static_cache_enabled' => ['sometimes', 'string', 'in:y,n'],
            'static_cache_ttl' => ['sometimes', 'string', 'max:16'],
            'apache_backend_host' => ['sometimes', 'string', 'max:128'],
            'apache_backend_port' => ['sometimes', 'integer', 'min:1', 'max:65535'],
            'upstream_url' => ['sometimes', 'nullable', 'url', 'max:255'],
            'websocket_enabled' => ['sometimes', 'string', 'in:y,n'],
            'hsts_enabled' => ['sometimes', 'string', 'in:y,n'],
            'security_headers_enabled' => ['sometimes', 'string', 'in:y,n'],
        ]);

        if (array_key_exists('docroot_subdir', $validated) && $validated['docroot_subdir'] === null) {
            $validated['docroot_subdir'] = '';
        }

        $profile = WebSiteProfile::query()->updateOrCreate(
            ['web_domain_id' => $domain->domain_id],
            $validated
        );

        return response()->json(['data' => $profile]);
    }

    /**
     * Render a live preview of the generated NGINX / Apache2 reverse-proxy vhost config.
     */
    public function vhostPreview(int $id, WebVhostConfigGenerator $generator): JsonResponse
    {
        $domain = WebDomain::query()->where('domain_id', $id)->firstOrFail();
        $profile = WebSiteProfile::query()->firstOrCreate(
            ['web_domain_id' => $domain->domain_id],
            [
                'web_stack' => 'nginx_apache_proxy',
                'apache_backend_host' => '127.0.0.1',
                'apache_backend_port' => 8088,
            ]
        );

        $cert = $profile->certificate_id
            ? Certificate::query()->where('id', $profile->certificate_id)->first()
            : null;

        return response()->json([
            'data' => $generator->generate($domain, $profile, $cert),
        ]);
    }
}
