<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\IspconfigUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    /**
     * List clients (Admins see all; Resellers see their own sub-clients).
     */
    public function index(Request $request): JsonResponse
    {
        /** @var IspconfigUser $user */
        $user = $request->user();
        abort_unless($user->isAdmin() || $user->isReseller(), 403);

        $query = Client::query()->where('limit_client', 0)->orderBy('client_id');
        if (! $user->isAdmin()) {
            $query->where('parent_client_id', (int) $user->client_id);
        }

        return response()->json([
            'data' => $query->get(['client_id', 'company_name', 'contact_name', 'username', 'email', 'language', 'canceled']),
        ]);
    }

    /**
     * Create a new client (automatically provisions sys_group & sys_user).
     */
    public function store(Request $request): JsonResponse
    {
        /** @var IspconfigUser $user */
        $user = $request->user();
        abort_unless($user->isAdmin() || $user->isReseller(), 403);

        $validated = $request->validate([
            'company_name' => ['sometimes', 'nullable', 'string', 'max:64'],
            'contact_name' => ['required', 'string', 'max:64'],
            'username' => ['required', 'string', 'max:64'],
            'password' => ['required', 'string', 'min:8'],
            'email' => ['required', 'email', 'max:255'],
            'language' => ['sometimes', 'string', 'size:2'],
        ]);

        $validated['limit_client'] = 0;
        $client = Client::create($validated);

        return response()->json(['data' => $client->makeHidden(['password'])], 201);
    }

    /**
     * Delete a client and its linked sys_group / sys_user.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        /** @var IspconfigUser $user */
        $user = $request->user();
        abort_unless($user->isAdmin() || $user->isReseller(), 403);

        $query = Client::query()->where('client_id', $id)->where('limit_client', 0);
        if (! $user->isAdmin()) {
            $query->where('parent_client_id', (int) $user->client_id);
        }

        $client = $query->firstOrFail();
        $client->delete();

        return response()->json(['deleted' => true]);
    }
}
