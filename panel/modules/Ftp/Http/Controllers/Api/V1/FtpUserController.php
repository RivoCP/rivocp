<?php

namespace RivoCP\Ftp\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\FtpUser;
use App\Services\Provisioning\PasswordHasher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RivoCP\Ftp\Models\FileTransferAccount;
use RivoCP\Ftp\Services\FileTransferConfigGenerator;

class FtpUserController extends Controller
{
    /**
     * List legacy Pure-FTPd accounts across file_server or web_server nodes.
     */
    public function index(): JsonResponse
    {
        $users = FtpUser::query()
            ->orderBy('username')
            ->get(['ftp_user_id', 'server_id', 'parent_domain_id', 'username', 'dir', 'quota_size', 'active']);

        return response()->json(['data' => $users]);
    }

    /**
     * Create a legacy Pure-FTPd account on a target file/web node.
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
     * Delete a legacy FTP account.
     */
    public function destroy(int $id): JsonResponse
    {
        $ftp = FtpUser::query()->where('ftp_user_id', $id)->firstOrFail();
        $ftp->delete();

        return response()->json(['deleted' => true]);
    }

    /**
     * List modern FTPS (Pure-FTPd) & SFTP-only (OpenSSH internal-sftp Chroot) accounts.
     */
    public function accounts(): JsonResponse
    {
        return response()->json([
            'data' => FileTransferAccount::query()->orderBy('username')->get(),
        ]);
    }

    /**
     * Create a modern FTPS and/or SFTP-only account (supports SSH-key-only auth & TLS=2).
     */
    public function storeAccount(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'server_id' => ['required', 'integer', 'min:1'],
            'parent_domain_id' => ['sometimes', 'integer', 'min:0'],
            'protocol' => ['required', 'string', 'in:ftps,sftp,both'],
            'username' => ['required', 'string', 'max:64'],
            'password' => ['sometimes', 'nullable', 'string', 'min:8'],
            'ssh_public_key' => ['sometimes', 'nullable', 'string'],
            'password_auth_enabled' => ['sometimes', 'string', 'in:y,n'],
            'require_tls' => ['sometimes', 'string', 'in:y,n'],
            'certificate_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'chroot_dir' => ['required', 'string', 'max:255'],
            'quota_mb' => ['sometimes', 'integer', 'min:-1'],
            'ul_bandwidth_kb' => ['sometimes', 'integer', 'min:-1'],
            'dl_bandwidth_kb' => ['sometimes', 'integer', 'min:-1'],
            'allowed_ips' => ['sometimes', 'nullable', 'string'],
            'active' => ['sometimes', 'string', 'in:y,n'],
        ]);

        $plain = (string) ($validated['password'] ?? '');
        unset($validated['password']);
        if ($plain !== '') {
            $validated['password_hash'] = PasswordHasher::cryptSha512($plain);
        }

        $account = FileTransferAccount::create($validated);

        return response()->json(['data' => $account], 201);
    }

    /**
     * Preview Pure-FTPd FTPS and/or OpenSSH internal-sftp Chroot config + connection URIs.
     */
    public function accountConfig(int $id, FileTransferConfigGenerator $generator): JsonResponse
    {
        $account = FileTransferAccount::query()->where('id', $id)->firstOrFail();

        return response()->json([
            'data' => $generator->describe($account),
        ]);
    }

    /**
     * Delete a modern FTPS/SFTP account.
     */
    public function destroyAccount(int $id): JsonResponse
    {
        FileTransferAccount::query()->where('id', $id)->firstOrFail()->delete();

        return response()->json(['deleted' => true]);
    }
}
