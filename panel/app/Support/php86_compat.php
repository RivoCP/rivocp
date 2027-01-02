<?php

/**
 * PHP 8.6 forward-compatibility & native feature helpers for RivoCP Panel v2.
 *
 * On PHP 8.6+, native C implementations (`clamp()`, `\Time\Duration`) execute directly
 * with zero overhead. On PHP 8.3–8.5, lightweight equivalents preserve full compatibility.
 */

if (! function_exists('clamp')) {
    /**
     * Polyfill for PHP 8.6 native clamp(mixed $value, mixed $min, mixed $max): mixed.
     *
     * @throws \ValueError when $min > $max
     */
    function clamp(mixed $value, mixed $min, mixed $max): mixed
    {
        if ($min > $max) {
            throw new \ValueError('clamp(): Argument #2 ($min) must be smaller than or equal to argument #3 ($max)');
        }

        if ($value < $min) {
            return $min;
        }

        if ($value > $max) {
            return $max;
        }

        return $value;
    }
}

if (! function_exists('rivo_elapsed_ms')) {
    /**
     * High-precision monotonic elapsed time in milliseconds.
     * Uses PHP 8.6's native \Time\Duration when available, falling back to hrtime(true).
     */
    function rivo_elapsed_ms(int $startNs): float
    {
        $elapsedNs = max(0, hrtime(true) - $startNs);

        if (class_exists(\Time\Duration::class) && method_exists(\Time\Duration::class, 'fromNanoseconds')) {
            /** @var object $duration */
            $duration = \Time\Duration::fromNanoseconds($elapsedNs);
            if (method_exists($duration, 'toMilliseconds')) {
                return round((float) $duration->toMilliseconds(), 2);
            }
        }

        return round($elapsedNs / 1_000_000, 2);
    }
}

if (! function_exists('rivo_shell_exec')) {
    /**
     * Safe wrapper around shell_exec() that returns null instead of throwing
     * Error("Call to undefined function shell_exec()") when shell_exec is disabled
     * in PHP-FPM disable_functions.
     */
    function rivo_shell_exec(string $command): ?string
    {
        if (! function_exists('shell_exec')) {
            return null;
        }

        $result = @shell_exec($command);

        return is_string($result) ? $result : null;
    }
}
