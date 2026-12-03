<?php

namespace RivoCP\Web\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ServerPhp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RivoCP\Web\Services\PhpVersionAutoConfigService;

class PhpVersionController extends Controller
{
    /**
     * List available PHP-FPM versions (optionally filtered by web server_id).
     */
    public function index(Request $request, PhpVersionAutoConfigService $autoConfig): JsonResponse
    {
        $query = ServerPhp::query()
            ->where('active', 'y')
            ->orderBy('server_id')
            ->orderBy('sortprio')
            ->orderBy('name');

        if ($request->filled('server_id')) {
            $query->where('server_id', (int) $request->input('server_id'));
        }

        return response()->json([
            'data' => $query->get([
                'server_php_id',
                'server_id',
                'name',
                'php_fpm_init_script',
                'php_fpm_ini_dir',
                'php_fpm_pool_dir',
                'php_fpm_socket_dir',
                'php_cli_binary',
                'active',
                'sortprio',
            ]),
            'supported_presets' => $autoConfig->supportedVersions(),
        ]);
    }

    /**
     * Auto-detect locally installed PHP-FPM versions or auto-configure standard presets without manual path entry (Admin only).
     */
    public function autoConfigure(Request $request, PhpVersionAutoConfigService $autoConfig): JsonResponse
    {
        abort_unless((bool) $request->user()?->isAdmin(), 403, 'Admin privileges required.');

        $validated = $request->validate([
            'server_id' => ['required', 'integer', 'min:1'],
            'mode' => ['sometimes', 'string', 'in:detect,presets'],
            'os_family' => ['sometimes', 'string', 'in:debian,rhel'],
            'versions' => ['sometimes', 'array', 'min:1'],
            'versions.*' => ['string', 'regex:/^[0-9]+\.[0-9]+$/'],
        ]);

        $serverId = (int) $validated['server_id'];
        $mode = $validated['mode'] ?? (isset($validated['versions']) ? 'presets' : 'detect');

        if ($mode === 'presets') {
            $versions = $validated['versions'] ?? ['8.5', '8.4', '8.3', '8.2'];
            $osFamily = $validated['os_family'] ?? 'debian';
            $result = $autoConfig->provisionPresets($serverId, $versions, $osFamily);

            return response()->json(['data' => $result]);
        }

        $result = $autoConfig->autoDetectAndSync($serverId);

        return response()->json(['data' => $result]);
    }
}
