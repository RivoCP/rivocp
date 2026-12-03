<?php

namespace RivoCP\Database\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\WebDatabase;
use App\Services\Provisioning\PasswordHasher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RivoCP\Database\Models\DatabaseInstance;
use RivoCP\Database\Services\DatabaseEngineProvisioner;

class DatabaseController extends Controller
{
    /**
     * List legacy SQL databases across db_server nodes.
     */
    public function index(): JsonResponse
    {
        $dbs = WebDatabase::query()
            ->orderBy('database_name')
            ->get(['database_id', 'server_id', 'parent_domain_id', 'type', 'database_name', 'database_user_id', 'remote_access', 'active']);

        return response()->json(['data' => $dbs]);
    }

    /**
     * Create a new SQL database on a target db_server node.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'server_id' => ['required', 'integer', 'min:1'],
            'parent_domain_id' => ['sometimes', 'integer', 'min:0'],
            'type' => ['sometimes', 'string', 'in:mysql,postgresql'],
            'database_name' => ['required', 'string', 'max:64'],
            'database_user_id' => ['required', 'integer', 'min:1'],
            'remote_access' => ['sometimes', 'string', 'in:y,n'],
            'active' => ['sometimes', 'string', 'in:y,n'],
        ]);

        $validated['type'] = $validated['type'] ?? 'mysql';
        $validated['active'] = $validated['active'] ?? 'y';

        $db = WebDatabase::create($validated);

        return response()->json(['data' => $db], 201);
    }

    /**
     * Delete a SQL database.
     */
    public function destroy(int $id): JsonResponse
    {
        $db = WebDatabase::query()->where('database_id', $id)->firstOrFail();
        $db->delete();

        return response()->json(['deleted' => true]);
    }

    /**
     * List multi-engine database instances (MariaDB, MySQL, PostgreSQL, Valkey, Redis, MongoDB).
     */
    public function instances(): JsonResponse
    {
        return response()->json([
            'data' => DatabaseInstance::query()->orderBy('engine')->orderBy('name')->get(),
        ]);
    }

    /**
     * Create a multi-engine database instance (MariaDB/MySQL, PostgreSQL, Valkey/Redis, MongoDB).
     * Multiple engines (e.g. MariaDB + Valkey/Redis + MongoDB) can run side-by-side on the same website or dedicated nodes.
     */
    public function storeInstance(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'server_id' => ['required', 'integer', 'min:1'],
            'parent_domain_id' => ['sometimes', 'integer', 'min:0'],
            'engine' => ['required', 'string', 'in:mariadb,mysql,postgresql,valkey,redis,mongodb'],
            'name' => ['required', 'string', 'max:128'],
            'username' => ['required', 'string', 'max:128'],
            'password' => ['required', 'string', 'min:8'],
            'port' => ['sometimes', 'integer', 'min:1', 'max:65535'],
            'certificate_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'require_tls' => ['sometimes', 'string', 'in:y,n'],
            'remote_access' => ['sometimes', 'string', 'in:y,n'],
            'remote_ips' => ['sometimes', 'nullable', 'string'],
            'memory_limit_mb' => ['sometimes', 'integer', 'min:16'],
            'eviction_policy' => ['sometimes', 'string', 'in:allkeys-lru,volatile-lru,noeviction'],
            'pg_extensions' => ['sometimes', 'nullable', 'string', 'max:255'],
            'mongo_role' => ['sometimes', 'string', 'in:readWrite,read,dbAdmin'],
            'backup_enabled' => ['sometimes', 'string', 'in:y,n'],
            'active' => ['sometimes', 'string', 'in:y,n'],
        ]);

        $plainPassword = $validated['password'];
        unset($validated['password']);
        $validated['password_hash'] = PasswordHasher::cryptSha512($plainPassword);
        $validated['port'] = $validated['port'] ?? DatabaseEngineProvisioner::defaultPort($validated['engine']);

        $instance = DatabaseInstance::create($validated);

        return response()->json(['data' => $instance], 201);
    }

    /**
     * Get connection URI, provisioning statements & backup command for a database instance.
     */
    public function instanceConnection(int $id, DatabaseEngineProvisioner $provisioner): JsonResponse
    {
        $instance = DatabaseInstance::query()->where('id', $id)->firstOrFail();

        return response()->json([
            'data' => $provisioner->describe($instance),
        ]);
    }

    /**
     * Delete a multi-engine database instance.
     */
    public function destroyInstance(int $id): JsonResponse
    {
        DatabaseInstance::query()->where('id', $id)->firstOrFail()->delete();

        return response()->json(['deleted' => true]);
    }
}
