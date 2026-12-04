<?php

namespace RivoCP\Web\Services;

/**
 * Deterministic pretty-formatter for generated NGINX, Apache2, and PHP-FPM configs.
 *
 * Cleans up blank-line spam from empty template conditionals (`conf-custom` / `{tmpl_if}`),
 * normalizes mixed tabs/spaces to clean 4-space indentation, and preserves comments,
 * quoted strings, and directives verbatim.
 */
class VhostConfigFormatter
{
    public static function formatNginx(string $raw): string
    {
        $lines = preg_split('/\r\n|\r|\n/', str_replace("\t", '    ', $raw)) ?: [];
        $out = [];
        $indent = 0;
        $prevBlank = true;

        foreach ($lines as $rawLine) {
            $trimmed = trim($rawLine);

            if ($trimmed === '') {
                if (! $prevBlank && ! empty($out)) {
                    $out[] = '';
                    $prevBlank = true;
                }
                continue;
            }

            // Dedent before closing brace and strip stray blank line right before `}`
            $leadingCloses = 0;
            if (preg_match('/^(\}+)/', $trimmed, $m)) {
                $leadingCloses = strlen($m[1]);
                $indent = max(0, $indent - $leadingCloses);
                while (! empty($out) && end($out) === '') {
                    array_pop($out);
                }
            }

            // Insert a clean visual separator before major block headers
            if (
                ! $prevBlank
                && ! empty($out)
                && preg_match('/^(server|upstream|location|map|limit_req_zone)\b/', $trimmed)
                && ! str_ends_with(end($out), '{')
            ) {
                $out[] = '';
            }

            $out[] = str_repeat('    ', $indent) . $trimmed;
            $prevBlank = false;

            // Count net braces outside comments & quotes for subsequent lines
            $codePart = self::stripNginxCommentAndQuotes($trimmed);
            $opens = substr_count($codePart, '{');
            $closes = substr_count($codePart, '}') - $leadingCloses;
            $indent = max(0, $indent + $opens - max(0, $closes));
        }

        return rtrim(implode("\n", $out)) . "\n";
    }

    public static function formatApache(string $raw): string
    {
        $lines = preg_split('/\r\n|\r|\n/', str_replace("\t", '    ', $raw)) ?: [];
        $out = [];
        $indent = 0;
        $prevBlank = true;

        foreach ($lines as $rawLine) {
            $trimmed = trim($rawLine);

            if ($trimmed === '') {
                if (! $prevBlank && ! empty($out)) {
                    $out[] = '';
                    $prevBlank = true;
                }
                continue;
            }

            $isClosingTag = (bool) preg_match('/^<\/[A-Za-z][A-Za-z0-9_-]*\s*>$/', $trimmed);
            $isOpeningTag = ! $isClosingTag && (bool) preg_match('/^<[A-Za-z][A-Za-z0-9_-]*(\s+[^>]*)?>$/', $trimmed);

            if ($isClosingTag) {
                $indent = max(0, $indent - 1);
                while (! empty($out) && end($out) === '') {
                    array_pop($out);
                }
            }

            // Visual blank line before top-level <VirtualHost> or nested <Directory>/<Location>/<IfModule>
            if (
                $isOpeningTag
                && ! $prevBlank
                && ! empty($out)
                && ! preg_match('/^<[A-Za-z]/', trim((string) end($out)))
            ) {
                $out[] = '';
            }

            $out[] = str_repeat('    ', $indent) . $trimmed;
            $prevBlank = false;

            if ($isOpeningTag) {
                $indent++;
            }
        }

        return rtrim(implode("\n", $out)) . "\n";
    }

    public static function formatIni(string $raw): string
    {
        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $out = [];
        $prevBlank = true;

        foreach ($lines as $rawLine) {
            $trimmed = trim($rawLine);
            if ($trimmed === '') {
                if (! $prevBlank && ! empty($out)) {
                    $out[] = '';
                    $prevBlank = true;
                }
                continue;
            }

            if (str_starts_with($trimmed, '[') && str_ends_with($trimmed, ']') && ! $prevBlank && ! empty($out)) {
                $out[] = '';
            }

            $out[] = $trimmed;
            $prevBlank = false;
        }

        return rtrim(implode("\n", $out)) . "\n";
    }

    private static function stripNginxCommentAndQuotes(string $line): string
    {
        $inSingle = false;
        $inDouble = false;
        $escaped = false;
        $result = '';
        $len = strlen($line);

        for ($i = 0; $i < $len; $i++) {
            $ch = $line[$i];
            if ($escaped) {
                $escaped = false;
                continue;
            }
            if ($ch === '\\' && ($inSingle || $inDouble)) {
                $escaped = true;
                continue;
            }
            if ($ch === "'" && ! $inDouble) {
                $inSingle = ! $inSingle;
                continue;
            }
            if ($ch === '"' && ! $inSingle) {
                $inDouble = ! $inDouble;
                continue;
            }
            if ($ch === '#' && ! $inSingle && ! $inDouble) {
                break;
            }
            if (! $inSingle && ! $inDouble) {
                $result .= $ch;
            }
        }

        return $result;
    }
}
