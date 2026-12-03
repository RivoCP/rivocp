<?php

namespace App\Http\Controllers\Api\V1;

use App\Contracts\RivoModule;
use App\Http\Controllers\Controller;
use App\Models\Server;
use App\Services\ModuleRegistry;
use Illuminate\Http\JsonResponse;

class ClusterController extends Controller
{
    /**
     * List all registered RivoCP service modules and their multi-server capabilities.
     */
    public function modules(ModuleRegistry $registry): JsonResponse
    {
        $items = $registry->all()->map(function (RivoModule $module) use ($registry) {
            $servers = $registry->serversForCapabilities($module->serverCapabilities());

            return [
                'id' => $module->id(),
                'name' => $module->name(),
                'description' => $module->description(),
                'version' => $module->version(),
                'enabled' => $registry->isEnabled($module->id()),
                'server_capabilities' => $module->serverCapabilities(),
                'api_base' => '/api/v1/' . $module->apiPrefix(),
                'active_nodes' => $servers->map(fn (Server $s) => [
                    'server_id' => $s->server_id,
                    'server_name' => $s->server_name,
                    'mirror_server_id' => (int) ($s->mirror_server_id ?? 0),
                ])->values(),
            ];
        })->values();

        return response()->json(['data' => $items]);
    }

    /**
     * List all cluster server nodes and their enabled service roles.
     */
    public function servers(): JsonResponse
    {
        $servers = Server::query()
            ->orderBy('server_id')
            ->get([
                'server_id',
                'server_name',
                'active',
                'mirror_server_id',
                'web_server',
                'mail_server',
                'dns_server',
                'file_server',
                'db_server',
                'firewall_server',
            ]);

        return response()->json(['data' => $servers]);
    }
}
