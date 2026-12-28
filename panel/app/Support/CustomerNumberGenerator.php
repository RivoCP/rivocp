<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Formats and issues modern sequential customer numbers from RivoCP's `sys_ini` template.
 *
 * Supported placeholders:
 * - [YEAR]           -> 4-digit year (e.g. 2026)
 * - [YY]             -> 2-digit year (e.g. 26)
 * - [MONTH]          -> 2-digit month (e.g. 12)
 * - [CUSTOMER_NO]    -> raw sequential number (e.g. 1 or 10001)
 * - [CUSTOMER_NO:N]  -> zero-padded to N digits (e.g. [CUSTOMER_NO:4] -> 0001)
 */
final class CustomerNumberGenerator
{
    public const DEFAULT_TEMPLATE = 'KD-[YEAR]-[CUSTOMER_NO:4]';

    /**
     * @return array<string, string>
     */
    public static function presets(): array
    {
        $year = date('Y');

        return [
            'KD-[YEAR]-[CUSTOMER_NO:4]' => RivoLang::label(
                "Modern Hosting / ERP — KD-{$year}-0001 (Empfohlen)",
                "Modern Hosting / ERP — KD-{$year}-0001 (Recommended)"
            ),
            'KD-[CUSTOMER_NO:5]' => RivoLang::label(
                'Klassisch 5-stellig ab 10001 — KD-10001',
                'Classic 5-digit from 10001 — KD-10001'
            ),
            'CUS-[YEAR]-[CUSTOMER_NO:4]' => RivoLang::label(
                "International / SaaS — CUS-{$year}-0001",
                "International / SaaS — CUS-{$year}-0001"
            ),
            'C[CUSTOMER_NO]' => RivoLang::label(
                'Kompakt / Legacy — C1',
                'Compact / Legacy — C1'
            ),
            'custom' => RivoLang::label('Eigene Vorlage (Benutzerdefiniert)', 'Custom Template'),
        ];
    }

    public static function format(string $template, int $number, ?DateTimeInterface $now = null): string
    {
        $tpl = trim($template) !== '' ? trim($template) : self::DEFAULT_TEMPLATE;
        $date = $now ?? now();
        $num = max(0, $number);

        $out = str_replace(
            ['[YEAR]', '[YY]', '[MONTH]'],
            [$date->format('Y'), $date->format('y'), $date->format('m')],
            $tpl
        );

        $out = (string) preg_replace_callback(
            '/\[CUSTOMER_NO:(\d{1,2})\]/',
            static fn (array $m): string => str_pad((string) $num, max(1, min(12, (int) $m[1])), '0', STR_PAD_LEFT),
            $out
        );

        return str_replace('[CUSTOMER_NO]', (string) $num, $out);
    }

    /**
     * Preview the next N generated customer numbers without mutating the counter.
     *
     * @return array<int, string>
     */
    public static function preview(string $template, int $start, int $counter, int $count = 3): array
    {
        $first = max(max(1, $start), $counter + 1);
        $items = [];
        for ($i = 0; $i < max(1, $count); $i++) {
            $items[] = self::format($template, $first + $i);
        }

        return $items;
    }

    /**
     * Issue the next customer number and persist the incremented counter in `sys_ini`.
     */
    public static function nextAndIncrement(): string
    {
        $template = self::DEFAULT_TEMPLATE;
        $start = 1;
        $counter = 0;

        if (! Schema::hasTable('sys_ini')) {
            return self::format($template, 1);
        }

        $raw = (string) (DB::table('sys_ini')->where('sysini_id', 1)->value('config') ?? '');
        $parsed = ServerConfigIni::parse($raw);

        $template = trim((string) ($parsed['misc']['customer_no_template'] ?? '')) ?: self::DEFAULT_TEMPLATE;
        $start = max(1, (int) ($parsed['misc']['customer_no_start'] ?? 1));
        $counter = max(0, (int) ($parsed['misc']['customer_no_counter'] ?? 0));

        $next = max($start, $counter + 1);
        $updatedRaw = ServerConfigIni::merge($raw, [
            'misc' => ['customer_no_counter' => (string) $next],
        ]);

        DB::table('sys_ini')
            ->where('sysini_id', 1)
            ->update(['config' => $updatedRaw]);

        return self::format($template, $next);
    }
}
