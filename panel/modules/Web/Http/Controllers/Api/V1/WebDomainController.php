<?php

namespace RivoCP\Web\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\WebDomain;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
            ->get(['domain_id', 'server_id', 'domain', 'document_root', 'system_user', 'php', 'ssl', 'active']);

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
     * Delete a website (queues removal via sys_datalog).
     */
    public function destroy(int $id): JsonResponse
    {
        $domain = WebDomain::query()->where('domain_id', $id)->firstOrFail();
        $domain->delete();

        return response()->json(['deleted' => true]);
    }
}
