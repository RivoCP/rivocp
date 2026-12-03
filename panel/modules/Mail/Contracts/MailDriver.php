<?php

namespace RivoCP\Mail\Contracts;

use App\Models\MailDomain;
use App\Models\MailUser;

/**
 * Pluggable Mail Engine Driver contract.
 * Allows RivoCP's Mail module to drive either the native Postfix+Dovecot+Sieve+Rspamd stack
 * OR a dedicated Stalwart Mail Server node via its REST Management API.
 */
interface MailDriver
{
    public function name(): string;

    /**
     * Capabilities supported by this mail engine (e.g. arc, ed25519_dkim, mta_sts, tls_rpt, dane, fts, jmap, caldav, carddav).
     *
     * @return array<int, string>
     */
    public function capabilities(): array;

    public function syncDomain(MailDomain $domain): bool;

    public function syncMailbox(MailUser $mailbox): bool;
}
