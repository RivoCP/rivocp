<?php

namespace RivoCP\PhpMyAdmin\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\RivoUser;
use App\Models\WebDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RivoCP\PhpMyAdmin\Models\PhpMyAdminInstance;
use RivoCP\PhpMyAdmin\Models\PhpMyAdminSsoToken;
use RivoCP\PhpMyAdmin\Services\PhpMyAdminConfigGenerator;
use RivoCP\PhpMyAdmin\Services\PhpMyAdminSsoService;
use RuntimeException;

class PhpMyAdminController extends Controller
{
    public function instances(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        return response()->json([
            'data' => PhpMyAdminInstance::query()->orderBy('instance_id')->get(),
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
            'db_host' => ['sometimes', 'string', 'max:191'],
            'db_port' => ['sometimes', 'integer', 'between:1,65535'],
            'auth_type' => ['sometimes', 'in:signon,cookie'],
            'sso_enabled' => ['sometimes', 'in:y,n'],
            'sso_token_ttl' => ['sometimes', 'integer', 'between:15,300'],
            'sso_endpoint_path' => ['sometimes', 'string', 'max:128'],
            'allow_root_login' => ['sometimes', 'in:y,n'],
            'allow_no_password' => ['sometimes', 'in:y,n'],
            'force_ssl' => ['sometimes', 'in:y,n'],
            'hide_system_databases' => ['sometimes', 'in:y,n'],
            'ip_allowlist' => ['nullable', 'string'],
            'max_upload_mb' => ['sometimes', 'integer', 'between:8,2048'],
            'session_timeout_seconds' => ['sometimes', 'integer', 'between:300,86400'],
            'active' => ['sometimes', 'in:y,n'],
        ]);

        $instance = PhpMyAdminInstance::query()->create(array_merge([
            'server_id' => 1,
            'install_path' => '/usr/share/phpmyadmin',
            'db_host' => '127.0.0.1',
            'db_port' => 3306,
            'auth_type' => 'signon',
            'sso_enabled' => 'y',
            'sso_token_ttl' => 60,
            'sso_endpoint_path' => '/rivocp-signon.php',
            'allow_root_login' => 'n',
            'allow_no_password' => 'n',
            'force_ssl' => 'y',
            'hide_system_databases' => 'y',
            'max_upload_mb' => 128,
            'session_timeout_seconds' => 1440,
            'active' => 'y',
        ], $data));

        return response()->json(['data' => $instance], 201);
    }

    public function updateInstance(Request $request, int $id): JsonResponse
    {
        $this->authorizeAdmin($request);

        $instance = PhpMyAdminInstance::query()->findOrFail($id);
        $data = $request->validate([
            'server_id' => ['sometimes', 'integer', 'min:1'],
            'name' => ['sometimes', 'string', 'max:128'],
            'public_url' => ['sometimes', 'url:http,https', 'max:255'],
            'install_path' => ['sometimes', 'string', 'max:255'],
            'db_host' => ['sometimes', 'string', 'max:191'],
            'db_port' => ['sometimes', 'integer', 'between:1,65535'],
            'auth_type' => ['sometimes', 'in:signon,cookie'],
            'sso_enabled' => ['sometimes', 'in:y,n'],
            'sso_token_ttl' => ['sometimes', 'integer', 'between:15,300'],
            'allow_root_login' => ['sometimes', 'in:y,n'],
            'force_ssl' => ['sometimes', 'in:y,n'],
            'hide_system_databases' => ['sometimes', 'in:y,n'],
            'ip_allowlist' => ['nullable', 'string'],
            'max_upload_mb' => ['sometimes', 'integer', 'between:8,2048'],
            'session_timeout_seconds' => ['sometimes', 'integer', 'between:300,86400'],
            'active' => ['sometimes', 'in:y,n'],
        ]);

        $instance->fill($data)->save();

        return response()->json(['data' => $instance]);
    }

    public function destroyInstance(Request $request, int $id): JsonResponse
    {
        $this->authorizeAdmin($request);

        $instance = PhpMyAdminInstance::query()->findOrFail($id);
        $instance->delete();

        return response()->json(['deleted' => true]);
    }

    public function config(Request $request, int $id, PhpMyAdminConfigGenerator $generator): JsonResponse
    {
        $this->authorizeAdmin($request);

        $instance = PhpMyAdminInstance::query()->findOrFail($id);

        return response()->json([
            'data' => $generator->generateAll($instance),
        ]);
    }

    public function rotateSecrets(Request $request, int $id): JsonResponse
    {
        $this->authorizeAdmin($request);

        $instance = PhpMyAdminInstance::query()->findOrFail($id);
        $instance->rotateSecrets();

        return response()->json([
            'rotated' => true,
            'instance_id' => $instance->instance_id,
        ]);
    }

    public function launchSso(Request $request, int $databaseId, PhpMyAdminSsoService $sso): JsonResponse
    {
        /** @var RivoUser $user */
        $user = $request->user();

        // BelongsToRivoTenant global scope automatically enforces tenant isolation!
        $database = WebDatabase::query()->findOrFail($databaseId);

        try {
            $result = $sso->issueForDatabase($database, $user, $request->ip());
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $result]);
    }

    public function ssoLogs(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        return response()->json([
            'data' => PhpMyAdminSsoToken::query()->orderByDesc('token_id')->limit(100)->get(),
        ]);
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless((bool) $request->user()?->isAdmin(), 403, 'Admin privileges required.');
    }
}
