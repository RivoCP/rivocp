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
     * Clean bilingual German/English label helper for Filament model, plural & navigation labels.
     */
    public static function label(string $de, string $en): string
    {
        return app()->getLocale() === 'de' ? $de : $en;
    }

    /**
     * Navigation group helper with optional DE/EN fallback labels.
     */
    public static function nav(string $id, string $de = '', string $en = ''): string
    {
        $resolved = self::group($id);
        if ($resolved !== $id) {
            return $resolved;
        }

        if ($de !== '' || $en !== '') {
            return self::label($de !== '' ? $de : $en, $en !== '' ? $en : $de);
        }

        return $id;
    }

    /**
     * Map of canonical RivoCP navigation group identifiers to rivocp.php keys + fallbacks.
     */
    public static function group(string $id): string
    {
        return match ($id) {
            'clients' => self::t('Clients', 'Clients & Resellers'),
            'sites' => self::label('Hosting & Domains', 'Hosting & Domains'),
            'databases' => self::label('Datenbanken', 'Databases'),
            'docker' => self::label('Docker & Apps', 'Docker & Apps'),
            'email', 'mail' => self::t('Email', 'Email'),
            'dns' => self::t('DNS', 'DNS'),
            'security' => self::t('Security', 'Security'),
            'monitor' => self::t('Monitoring', 'Monitor'),
            'tools' => self::t('Tools', 'Tools'),
            'system' => self::t('System', 'System'),
            default => $id,
        };
    }
}
