<?php

namespace RivoCP\Mail\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\MailDomain;
use App\Models\MailForwarding;
use App\Models\MailUser;
use App\Models\SpamfilterPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MailController extends Controller
{
    /**
     * List mail domains across mail_server nodes.
     */
    public function domains(): JsonResponse
    {
        $domains = MailDomain::query()
            ->orderBy('domain')
            ->get(['domain_id', 'server_id', 'domain', 'dkim', 'dkim_selector', 'active']);

        return response()->json(['data' => $domains]);
    }

    /**
     * Create a mail domain on a target mail_server node.
     */
    public function storeDomain(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'server_id' => ['required', 'integer', 'min:1'],
            'domain' => ['required', 'string', 'max:255'],
            'active' => ['sometimes', 'string', 'in:y,n'],
        ]);

        $validated['active'] = $validated['active'] ?? 'y';
        $domain = MailDomain::create($validated);

        return response()->json(['data' => $domain], 201);
    }

    /**
     * List mailboxes.
     */
    public function users(): JsonResponse
    {
        $users = MailUser::query()
            ->orderBy('email')
            ->get(['mailuser_id', 'server_id', 'email', 'login', 'maildir', 'quota', 'postfix', 'access']);

        return response()->json(['data' => $users]);
    }

    /**
     * Create a mailbox (automatically computes maildir, uid/gid & SHA512-CRYPT hash).
     */
    public function storeUser(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'server_id' => ['required', 'integer', 'min:1'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8'],
            'quota' => ['sometimes', 'integer', 'min:0'],
        ]);

        $user = MailUser::create($validated);

        return response()->json(['data' => $user->makeHidden(['password'])], 201);
    }

    /**
     * Delete a mail domain.
     */
    public function destroyDomain(int $id): JsonResponse
    {
        MailDomain::query()->where('domain_id', $id)->firstOrFail()->delete();

        return response()->json(['deleted' => true]);
    }

    /**
     * Delete a mailbox.
     */
    public function destroyUser(int $id): JsonResponse
    {
        MailUser::query()->where('mailuser_id', $id)->firstOrFail()->delete();

        return response()->json(['deleted' => true]);
    }

    /**
     * List email aliases & forwardings.
     */
    public function forwardings(): JsonResponse
    {
        return response()->json([
            'data' => MailForwarding::query()->orderBy('source')->get(),
        ]);
    }

    /**
     * List Rspamd spamfilter policies.
     */
    public function spamfilterPolicies(): JsonResponse
    {
        return response()->json([
            'data' => SpamfilterPolicy::query()->orderBy('policy_name')->get(),
        ]);
    }
}
