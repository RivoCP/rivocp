<?php

namespace App\Observers;

use App\Models\MailUser;
use App\Services\Provisioning\PasswordHasher;
use App\Services\Provisioning\QuotaService;
use App\Services\Provisioning\ServerConfigHelper;

class MailUserObserver
{
    public function creating(MailUser $mailUser): void
    {
        app(QuotaService::class)->assertWithinLimit('limit_mailbox', 'mail_user');

        $email = strtolower(trim((string) $mailUser->email));
        $mailUser->email = $email;

        if (empty($mailUser->login)) {
            $mailUser->login = $email;
        }

        if (! empty($mailUser->password)) {
            $mailUser->password = PasswordHasher::cryptSha512((string) $mailUser->password);
        }

        $mailConfig = app(ServerConfigHelper::class)->section((int) ($mailUser->server_id ?: 1), 'mail');
        $homedir = rtrim($mailConfig['homedir_path'] ?? '/var/vmail', '/');
        $uid = (int) ($mailConfig['mailuser_uid'] ?? 5000);
        $gid = (int) ($mailConfig['mailuser_gid'] ?? 5000);
        $format = $mailConfig['maildir_format'] ?? 'maildir';

        $mailUser->homedir = $mailUser->homedir ?: $homedir;
        $mailUser->uid = $mailUser->uid ?: $uid;
        $mailUser->gid = $mailUser->gid ?: $gid;
        $mailUser->maildir_format = $mailUser->maildir_format ?: $format;

        if (empty($mailUser->maildir) && str_contains($email, '@')) {
            [$local, $domain] = explode('@', $email, 2);
            $mailUser->maildir = "{$homedir}/{$domain}/{$local}";
        }

        $mailUser->postfix = $mailUser->postfix ?: 'y';
        $mailUser->access = $mailUser->access ?: 'y';
        $mailUser->disableimap = $mailUser->disableimap ?: 'n';
        $mailUser->disablepop3 = $mailUser->disablepop3 ?: 'n';
        $mailUser->disablesmtp = $mailUser->disablesmtp ?: 'n';
        $mailUser->quota = $mailUser->quota ?? 0;
    }

    public function updating(MailUser $mailUser): void
    {
        if ($mailUser->isDirty('password') && ! empty($mailUser->password)) {
            $mailUser->password = PasswordHasher::cryptSha512((string) $mailUser->password);
        }
    }
}
