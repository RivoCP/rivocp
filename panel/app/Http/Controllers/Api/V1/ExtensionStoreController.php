<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\ExtensionCatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class ExtensionStoreController extends Controller
{
    public function index(Request $request, ExtensionCatalogService $catalog): JsonResponse
    {
        $this->authorizeAdmin($request);

        $serverId = (int) $request->integer('server_id', 1);

        return response()->json([
            'data' => $catalog->listAll($serverId),
            'registry_url' => config('rivocp.registry_url'),
        ]);
    }

    public function sync(Request $request, ExtensionCatalogService $catalog): JsonResponse
    {
        $this->authorizeAdmin($request);

        $serverId = (int) $request->integer('server_id', 1);

        return response()->json([
            'synced' => true,
            'registry_url' => config('rivocp.registry_url'),
            'data' => $catalog->listAll($serverId, true),
        ]);
    }

    public function install(Request $request, string $id, ExtensionCatalogService $catalog): JsonResponse
    {
        $this->authorizeAdmin($request);

        return $this->transition($request, $id, 'installed', $catalog);
    }

    public function disable(Request $request, string $id, ExtensionCatalogService $catalog): JsonResponse
    {
        $this->authorizeAdmin($request);

        return $this->transition($request, $id, 'disabled', $catalog);
    }

    public function uninstall(Request $request, string $id, ExtensionCatalogService $catalog): JsonResponse
    {
        $this->authorizeAdmin($request);

        return $this->transition($request, $id, 'uninstalled', $catalog);
    }

    private function transition(Request $request, string $id, string $status, ExtensionCatalogService $catalog): JsonResponse
    {
        $serverId = (int) $request->integer('server_id', 1);

        try {
            $record = $catalog->setStatus($id, $status, $serverId, (int) $request->user()?->userid);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }

        return response()->json(['data' => $record]);
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless((bool) $request->user()?->isAdmin(), 403, 'Admin privileges required.');
    }
}
