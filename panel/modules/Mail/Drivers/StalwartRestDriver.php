<?php

namespace RivoCP\Mail\Drivers;

use App\Models\MailDomain;
use App\Models\MailUser;
use Illuminate\Support\Facades\Http;
use RivoCP\Mail\Contracts\MailDriver;

/**
 * Optional Stalwart Mail Server REST Management API Driver.
 * Enables managing dedicated Stalwart nodes (JMAP, IMAP, SMTP, CalDAV, CardDAV,
 * built-in ACME, ARC, Ed25519-DKIM, MTA-STS, DANE, FTS) directly from RivoCP.
 */
class StalwartRestDriver implements MailDriver
{
    public function __construct(
        private readonly string $baseUrl = '',
        private readonly string $apiToken = '',
    ) {}

    public function name(): string
    {
        return 'stalwart';
    }

    public function capabilities(): array
    {
        return [
            'smtp',
            'imap',
            'pop3',
            'jmap',
            'sieve',
            'caldav',
            'carddav',
            'dkim_rsa',
            'dkim_ed25519',
            'arc',
            'mta_sts',
            'tls_rpt',
            'dane',
            'bimi',
            'fts_native',
            'app_passwords',
        ];
    }

    public function syncDomain(MailDomain $domain): bool
    {
        if ($this->baseUrl === '' || $this->apiToken === '') {
            return false;
        }

        $resp = Http::withToken($this->apiToken)
            ->timeout(10)
            ->post(rtrim($this->baseUrl, '/') . '/api/principal', [
                'type' => 'domain',
                'name' => $domain->domain,
            ]);

        return $resp->successful();
    }

    public function syncMailbox(MailUser $mailbox): bool
    {
        if ($this->baseUrl === '' || $this->apiToken === '') {
            return false;
        }

        $resp = Http::withToken($this->apiToken)
            ->timeout(10)
            ->post(rtrim($this->baseUrl, '/') . '/api/principal', [
                'type' => 'individual',
                'name' => $mailbox->email,
                'emails' => [$mailbox->email],
                'quota' => (int) $mailbox->quota,
            ]);

        return $resp->successful();
    }
}
