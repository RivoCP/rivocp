<?php

namespace RivoCP\Database\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\WebDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DatabaseController extends Controller
{
    /**
     * List databases across db_server nodes.
     */
    public function index(): JsonResponse
    {
        $dbs = WebDatabase::query()
            ->orderBy('database_name')
            ->get(['database_id', 'server_id', 'parent_domain_id', 'type', 'database_name', 'database_user_id', 'remote_access', 'active']);

        return response()->json(['data' => $dbs]);
    }

    /**
     * Create a new database on a target db_server node.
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
     * Delete a database.
     */
    public function destroy(int $id): JsonResponse
    {
        $db = WebDatabase::query()->where('database_id', $id)->firstOrFail();
        $db->delete();

        return response()->json(['deleted' => true]);
    }
}
