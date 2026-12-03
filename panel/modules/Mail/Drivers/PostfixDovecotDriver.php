<?php

namespace RivoCP\Mail\Drivers;

use App\Models\MailDomain;
use App\Models\MailUser;
use RivoCP\Mail\Contracts\MailDriver;

/**
 * Default bare-metal RivoCP Mail Driver:
 * Postfix + Dovecot + Sieve + Rspamd (with ARC, Ed25519/RSA DKIM, MTA-STS, TLS-RPT, DANE, FTS Flatcurve).
 * Provisioning is propagated automatically via `RecordsDatalog` -> `sys_datalog` -> `server.sh`.
 */
class PostfixDovecotDriver implements MailDriver
{
    public function name(): string
    {
        return 'postfix_dovecot';
    }

    public function capabilities(): array
    {
        return [
            'smtp',
            'imap',
            'pop3',
            'sieve',
            'rspamd',
            'dkim_rsa',
            'dkim_ed25519',
            'arc',
            'mta_sts',
            'tls_rpt',
            'dane',
            'fts_flatcurve',
            'app_passwords',
        ];
    }

    public function syncDomain(MailDomain $domain): bool
    {
        // Persistence via Eloquent + RecordsDatalog automatically enqueues sys_datalog for server.sh
        return $domain->exists;
    }

    public function syncMailbox(MailUser $mailbox): bool
    {
        return $mailbox->exists;
    }
}
