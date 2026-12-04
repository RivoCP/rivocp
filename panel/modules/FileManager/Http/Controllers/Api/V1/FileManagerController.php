<?php

namespace RivoCP\FileManager\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\RivoUser;
use App\Models\WebDomain;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RivoCP\FileManager\Models\FileManagerInstance;
use RivoCP\FileManager\Models\FileManagerSsoToken;
use RivoCP\FileManager\Services\FileGatorV8ConfigGenerator;
use RivoCP\FileManager\Services\FileManagerSsoService;
use RuntimeException;

class FileManagerController extends Controller
{
    public function instances(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        return response()->json([
            'data' => FileManagerInstance::query()->orderBy('instance_id')->get(),
        ]);
    }

    public function storeInstance(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $data = $request->validate([
            'server_id' => ['sometimes', 'integer', 'min:1'],
            'name' => ['required', 'string', 'max:128'],
            'public_url' => ['required', 'url:http,https', 'max:255'],
            'install_path' => ['sometimes', 'string', 'max:255'],
            'filegator_version' => ['sometimes', 'string', 'max:32'],
            'base_chroot_path' => ['sometimes', 'string', 'max:255'],
            'sso_enabled' => ['sometimes', 'in:y,n'],
            'sso_token_ttl' => ['sometimes', 'integer', 'between:15,300'],
            'sso_endpoint_path' => ['sometimes', 'string', 'max:128'],
            'allow_upload' => ['sometimes', 'in:y,n'],
            'allow_download' => ['sometimes', 'in:y,n'],
            'allow_archive' => ['sometimes', 'in:y,n'],
            'allow_chmod' => ['sometimes', 'in:y,n'],
            'max_upload_mb' => ['sometimes', 'integer', 'between:8,4096'],
            'blocked_extensions' => ['sometimes', 'string', 'max:255'],
            'ip_allowlist' => ['nullable', 'string'],
            'force_ssl' => ['sometimes', 'in:y,n'],
            'active' => ['sometimes', 'in:y,n'],
        ]);

        $instance = FileManagerInstance::query()->create(array_merge([
            'server_id' => 1,
            'install_path' => '/var/www/rivocp-filemanager',
            'filegator_version' => '8.0.0',
            'base_chroot_path' => '/var/www/clients',
            'sso_enabled' => 'y',
            'sso_token_ttl' => 60,
            'sso_endpoint_path' => '/?r=/rivocp-sso',
            'allow_upload' => 'y',
            'allow_download' => 'y',
            'allow_archive' => 'y',
            'allow_chmod' => 'n',
            'max_upload_mb' => 256,
            'blocked_extensions' => 'exe,bat,cmd,com,msi,scr',
            'force_ssl' => 'y',
            'active' => 'y',
        ], $data));

        return response()->json(['data' => $instance], 201);
    }

    public function updateInstance(Request $request, int $id): JsonResponse
    {
        $this->authorizeAdmin($request);

        $instance = FileManagerInstance::query()->findOrFail($id);
        $data = $request->validate([
            'server_id' => ['sometimes', 'integer', 'min:1'],
            'name' => ['sometimes', 'string', 'max:128'],
            'public_url' => ['sometimes', 'url:http,https', 'max:255'],
            'install_path' => ['sometimes', 'string', 'max:255'],
            'filegator_version' => ['sometimes', 'string', 'max:32'],
            'base_chroot_path' => ['sometimes', 'string', 'max:255'],
            'sso_enabled' => ['sometimes', 'in:y,n'],
            'sso_token_ttl' => ['sometimes', 'integer', 'between:15,300'],
            'allow_upload' => ['sometimes', 'in:y,n'],
            'allow_download' => ['sometimes', 'in:y,n'],
            'allow_archive' => ['sometimes', 'in:y,n'],
            'allow_chmod' => ['sometimes', 'in:y,n'],
            'max_upload_mb' => ['sometimes', 'integer', 'between:8,4096'],
            'blocked_extensions' => ['sometimes', 'string', 'max:255'],
            'ip_allowlist' => ['nullable', 'string'],
            'force_ssl' => ['sometimes', 'in:y,n'],
            'active' => ['sometimes', 'in:y,n'],
        ]);

        $instance->fill($data)->save();

        return response()->json(['data' => $instance]);
    }

    public function destroyInstance(Request $request, int $id): JsonResponse
    {
        $this->authorizeAdmin($request);

        FileManagerInstance::query()->findOrFail($id)->delete();

        return response()->json(['deleted' => true]);
    }

    public function config(Request $request, int $id, FileGatorV8ConfigGenerator $generator): JsonResponse
    {
        $this->authorizeAdmin($request);

        $instance = FileManagerInstance::query()->findOrFail($id);

        return response()->json([
            'data' => $generator->generateAll($instance),
        ]);
    }

    public function rotateSecret(Request $request, int $id): JsonResponse
    {
        $this->authorizeAdmin($request);

        $instance = FileManagerInstance::query()->findOrFail($id);
        $instance->rotateSecret();

        return response()->json([
            'rotated' => true,
            'instance_id' => $instance->instance_id,
        ]);
    }

    public function launchSso(Request $request, int $domainId, FileManagerSsoService $sso): JsonResponse
    {
        /** @var RivoUser $user */
        $user = $request->user();

        // BelongsToRivoTenant global scope enforces tenant isolation automatically!
        $domain = WebDomain::query()->findOrFail($domainId);

        try {
            $result = $sso->issueForDomain($domain, $user, $request->ip());
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $result]);
    }

    public function ssoLogs(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        return response()->json([
            'data' => FileManagerSsoToken::query()->orderByDesc('token_id')->limit(100)->get(),
        ]);
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless((bool) $request->user()?->isAdmin(), 403, 'Admin privileges required.');
    }
}
