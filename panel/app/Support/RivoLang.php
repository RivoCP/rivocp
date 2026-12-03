<?php

namespace App\Support;

use Illuminate\Support\Facades\Lang;

class RivoLang
{
    /**
     * Translate a key from panel/lang/<locale>/rivocp.php with clean fallback.
     */
    public static function t(string $key, string $fallback): string
    {
        $fullKey = 'rivocp.' . $key;

        if (Lang::has($fullKey)) {
            $value = __($fullKey);
            if (is_string($value) && $value !== '' && $value !== $fullKey) {
                return $value;
            }
        }

        return $fallback;
    }

    /**
     * Map of canonical RivoCP navigation group identifiers to rivocp.php keys + fallbacks.
     */
    public static function group(string $id): string
    {
        return match ($id) {
            'clients' => self::t('Clients', 'Clients & Resellers'),
            'sites' => self::t('Websites', 'Sites'),
            'email' => self::t('Email', 'Email'),
            'dns' => self::t('DNS', 'DNS'),
            'monitor' => self::t('Monitoring', 'Monitor'),
            'tools' => self::t('Tools', 'Tools'),
            'system' => self::t('System', 'System'),
            default => $id,
        };
    }
}
