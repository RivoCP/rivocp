<?php

namespace RivoCP\Ftp\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\FtpUser;
use App\Services\Provisioning\PasswordHasher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FtpUserController extends Controller
{
    /**
     * List FTP accounts across dedicated file_server or web_server nodes.
     */
    public function index(): JsonResponse
    {
        $users = FtpUser::query()
            ->orderBy('username')
            ->get(['ftp_user_id', 'server_id', 'parent_domain_id', 'username', 'dir', 'quota_size', 'active']);

        return response()->json(['data' => $users]);
    }

    /**
     * Create a new FTP account on a target file/web node.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'server_id' => ['required', 'integer', 'min:1'],
            'parent_domain_id' => ['required', 'integer', 'min:1'],
            'username' => ['required', 'string', 'max:64'],
            'password' => ['required', 'string', 'min:8'],
            'dir' => ['required', 'string', 'max:255'],
            'quota_size' => ['sometimes', 'integer', 'min:-1'],
            'active' => ['sometimes', 'string', 'in:y,n'],
        ]);

        $validated['password'] = PasswordHasher::cryptSha512($validated['password']);
        $validated['active'] = $validated['active'] ?? 'y';

        $ftp = FtpUser::create($validated);

        return response()->json(['data' => $ftp->makeHidden(['password'])], 201);
    }

    /**
     * Delete an FTP account.
     */
    public function destroy(int $id): JsonResponse
    {
        $ftp = FtpUser::query()->where('ftp_user_id', $id)->firstOrFail();
        $ftp->delete();

        return response()->json(['deleted' => true]);
    }
}
