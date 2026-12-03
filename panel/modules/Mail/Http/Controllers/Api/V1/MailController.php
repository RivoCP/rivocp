<?php

namespace RivoCP\Mail\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\MailDomain;
use App\Models\MailForwarding;
use App\Models\MailUser;
use App\Models\Server;
use App\Models\SpamfilterPolicy;
use App\Services\Provisioning\PasswordHasher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RivoCP\Certificates\Models\Certificate;
use RivoCP\Mail\Models\MailAppPassword;
use RivoCP\Mail\Models\MailDomainSecurity;
use RivoCP\Mail\Services\AutoMailDnsProvisioner;
use RivoCP\Mail\Services\MailSecurityDnsGenerator;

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
     * Delete a mail domain.
     */
    public function destroyDomain(int $id): JsonResponse
    {
        MailDomain::query()->where('domain_id', $id)->firstOrFail()->delete();

        return response()->json(['deleted' => true]);
    }

    /**
     * Get modern mail security settings (DKIM, ARC, MTA-STS, TLS-RPT, DANE, BIMI, FTS, JMAP) for a domain.
     */
    public function domainSecurity(int $id): JsonResponse
    {
        $domain = MailDomain::query()->where('domain_id', $id)->firstOrFail();
        $security = MailDomainSecurity::query()->firstOrCreate(
            ['mail_domain_id' => $domain->domain_id],
            [
                'mail_engine' => 'postfix_dovecot',
                'dkim_algo' => 'dual',
                'arc_enabled' => 'y',
                'mta_sts_mode' => 'testing',
                'mta_sts_max_age' => 604800,
                'dane_enabled' => 'n',
                'fts_enabled' => 'y',
            ]
        );

        return response()->json(['data' => $security]);
    }

    /**
     * Update modern mail security settings for a domain.
     */
    public function updateDomainSecurity(Request $request, int $id): JsonResponse
    {
        $domain = MailDomain::query()->where('domain_id', $id)->firstOrFail();

        $validated = $request->validate([
            'mail_engine' => ['sometimes', 'string', 'in:postfix_dovecot,external_rest'],
            'certificate_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'dkim_algo' => ['sometimes', 'string', 'in:rsa2048,ed25519,dual'],
            'arc_enabled' => ['sometimes', 'string', 'in:y,n'],
            'mta_sts_mode' => ['sometimes', 'string', 'in:none,testing,enforce'],
            'mta_sts_max_age' => ['sometimes', 'integer', 'min:86400'],
            'tls_rpt_email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'dane_enabled' => ['sometimes', 'string', 'in:y,n'],
            'bimi_svg_url' => ['sometimes', 'nullable', 'url', 'max:255'],
            'bimi_vmc_url' => ['sometimes', 'nullable', 'url', 'max:255'],
            'fts_enabled' => ['sometimes', 'string', 'in:y,n'],
            'jmap_enabled' => ['sometimes', 'string', 'in:y,n'],
            'caldav_enabled' => ['sometimes', 'string', 'in:y,n'],
        ]);

        $security = MailDomainSecurity::query()->updateOrCreate(
            ['mail_domain_id' => $domain->domain_id],
            $validated
        );

        return response()->json(['data' => $security]);
    }

    /**
     * Generate recommended DNS security records (MX, SPF, DMARC, MTA-STS, TLS-RPT, BIMI)
     * referencing the mail server's single central PTR hostname + shared PTR DANE TLSA record.
     */
    public function domainSecurityDns(int $id, MailSecurityDnsGenerator $generator): JsonResponse
    {
        $domain = MailDomain::query()->where('domain_id', $id)->firstOrFail();
        $security = MailDomainSecurity::query()->where('mail_domain_id', $domain->domain_id)->first();
        $server = Server::query()->where('server_id', $domain->server_id)->first();

        // Single central PTR / MX hostname for this mail server node
        $mailServerPtr = $server?->server_name ?: ('mail.' . $domain->domain);
        $reportEmail = $security?->tls_rpt_email ?: ('postmaster@' . $domain->domain);

        // Shared mail server certificate (explicit override or node-wide bind_mail='y' cert)
        $cert = $security?->certificate_id
            ? Certificate::query()->where('id', $security->certificate_id)->first()
            : Certificate::query()
                ->where('server_id', $domain->server_id)
                ->where('bind_mail', 'y')
                ->first();

        return response()->json([
            'data' => [
                'domain' => $domain->domain,
                'mail_server_ptr' => $mailServerPtr,
                'records' => $generator->recommendedRecords(
                    domain: (string) $domain->domain,
                    mailServerPtr: $mailServerPtr,
                    reportEmail: $reportEmail,
                    bimiSvgUrl: $security?->bimi_svg_url,
                    bimiVmcUrl: $security?->bimi_vmc_url,
                ),
                'mta_sts_policy' => $generator->mtaStsPolicyFile(
                    mailServerPtr: $mailServerPtr,
                    mode: $security?->mta_sts_mode ?: 'testing',
                    maxAge: (int) ($security?->mta_sts_max_age ?: 604800),
                ),
                'shared_ptr_dane_tlsa' => $generator->sharedPtrDaneRecord($cert),
            ],
        ]);
    }

    /**
     * Auto-generate DKIM keypair and provision MX (central PTR), SPF, DKIM, DMARC, MTA-STS & TLS-RPT
     * into local DNS and automatically push to Cloudflare when configured.
     */
    public function autoProvisionDns(int $id, AutoMailDnsProvisioner $provisioner): JsonResponse
    {
        $domain = MailDomain::query()->where('domain_id', $id)->firstOrFail();

        return response()->json([
            'data' => $provisioner->provision($domain),
        ]);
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
     * Delete a mailbox.
     */
    public function destroyUser(int $id): JsonResponse
    {
        MailUser::query()->where('mailuser_id', $id)->firstOrFail()->delete();

        return response()->json(['deleted' => true]);
    }

    /**
     * List scoped app passwords for a mailbox.
     */
    public function appPasswords(int $mailuserId): JsonResponse
    {
        $mailbox = MailUser::query()->where('mailuser_id', $mailuserId)->firstOrFail();

        return response()->json([
            'data' => MailAppPassword::query()
                ->where('mailuser_id', $mailbox->mailuser_id)
                ->orderByDesc('id')
                ->get(),
        ]);
    }

    /**
     * Issue a new scoped app password (e.g. imap,smtp,jmap,caldav,carddav) for a mailbox.
     * The plaintext password is returned ONCE upon creation.
     */
    public function storeAppPassword(Request $request, int $mailuserId): JsonResponse
    {
        $mailbox = MailUser::query()->where('mailuser_id', $mailuserId)->firstOrFail();

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:128'],
            'scopes' => ['sometimes', 'string', 'max:255'],
        ]);

        $rawSecret = implode('-', str_split(bin2hex(random_bytes(10)), 4));

        $appPw = MailAppPassword::create([
            'mailuser_id' => $mailbox->mailuser_id,
            'label' => $validated['label'],
            'scopes' => $validated['scopes'] ?? 'imap,smtp',
            'password_hash' => PasswordHasher::cryptSha512($rawSecret),
            'active' => 'y',
        ]);

        return response()->json([
            'data' => $appPw,
            'plain_password' => $rawSecret,
        ], 201);
    }

    /**
     * Revoke an app password.
     */
    public function destroyAppPassword(int $mailuserId, int $id): JsonResponse
    {
        MailAppPassword::query()
            ->where('mailuser_id', $mailuserId)
            ->where('id', $id)
            ->firstOrFail()
            ->delete();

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
