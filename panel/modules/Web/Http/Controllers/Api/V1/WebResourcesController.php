<?php

namespace RivoCP\Web\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CronJob;
use App\Models\ShellUser;
use App\Services\Provisioning\PasswordHasher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebResourcesController extends Controller
{
    /**
     * List SSH/Shell users.
     */
    public function shellUsers(): JsonResponse
    {
        $items = ShellUser::query()
            ->orderBy('username')
            ->get(['shell_user_id', 'server_id', 'parent_domain_id', 'username', 'chroot', 'quota_size', 'active']);

        return response()->json(['data' => $items]);
    }

    /**
     * Create a new SSH/Shell user.
     */
    public function storeShellUser(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'server_id' => ['required', 'integer', 'min:1'],
            'parent_domain_id' => ['required', 'integer', 'min:1'],
            'username' => ['required', 'string', 'max:64'],
            'password' => ['required', 'string', 'min:8'],
            'chroot' => ['sometimes', 'string', 'in:,jailkit'],
            'active' => ['sometimes', 'string', 'in:y,n'],
        ]);

        $validated['password'] = PasswordHasher::cryptSha512($validated['password']);
        $validated['active'] = $validated['active'] ?? 'y';

        $item = ShellUser::create($validated);

        return response()->json(['data' => $item->makeHidden(['password'])], 201);
    }

    /**
     * List Cron jobs.
     */
    public function cronJobs(): JsonResponse
    {
        $items = CronJob::query()
            ->orderBy('id')
            ->get(['id', 'server_id', 'parent_domain_id', 'run_min', 'run_hour', 'run_mday', 'run_month', 'run_wday', 'command', 'type', 'active']);

        return response()->json(['data' => $items]);
    }

    /**
     * Create a new Cron job.
     */
    public function storeCronJob(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'server_id' => ['required', 'integer', 'min:1'],
            'parent_domain_id' => ['required', 'integer', 'min:1'],
            'run_min' => ['required', 'string', 'max:32'],
            'run_hour' => ['required', 'string', 'max:32'],
            'run_mday' => ['required', 'string', 'max:32'],
            'run_month' => ['required', 'string', 'max:32'],
            'run_wday' => ['required', 'string', 'max:32'],
            'command' => ['required', 'string', 'max:1024'],
            'type' => ['sometimes', 'string', 'in:url,chrooted,full'],
            'active' => ['sometimes', 'string', 'in:y,n'],
        ]);

        $validated['type'] = $validated['type'] ?? 'chrooted';
        $validated['active'] = $validated['active'] ?? 'y';

        $item = CronJob::create($validated);

        return response()->json(['data' => $item], 201);
    }
}
