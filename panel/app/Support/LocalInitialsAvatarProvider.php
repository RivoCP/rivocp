<?php

namespace App\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * 100% DSGVO-compliant local SVG initials avatar provider.
 * Eliminates external requests to ui-avatars.com / gravatar.com.
 */
class LocalInitialsAvatarProvider implements AvatarProvider
{
    public function get(Model|Authenticatable $record): string
    {
        $name = trim((string) ($record->username ?? $record->name ?? 'R'));
        $initials = strtoupper(mb_substr($name !== '' ? $name : 'R', 0, 2));
        $safe = htmlspecialchars($initials, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 64 64">'
            . '<rect width="64" height="64" rx="32" fill="#0f172a"/>'
            . '<text x="50%" y="52%" dominant-baseline="middle" text-anchor="middle" '
            . 'font-family="Inter,system-ui,sans-serif" font-size="24" font-weight="600" fill="#f8fafc">'
            . $safe
            . '</text></svg>';

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}
