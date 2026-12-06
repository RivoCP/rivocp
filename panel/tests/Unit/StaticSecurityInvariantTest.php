<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Static Security & DSGVO Invariant Scanner.
 *
 * Scans the entire `panel/app/` and `panel/resources/views/` trees on every CI run
 * to block dangerous PHP sinks, unsafe deserialization, external CDN leaks, and
 * committed private keys before they can ever reach production.
 */
class StaticSecurityInvariantTest extends TestCase
{
    private function appDir(): string
    {
        return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'app';
    }

    private function viewsDir(): string
    {
        return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'resources' . DIRECTORY_SEPARATOR . 'views';
    }

    /**
     * @return array<int, string>
     */
    private function collectFiles(string $dir, string $extension): array
    {
        if (! is_dir($dir)) {
            return [];
        }

        $files = [];
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
        /** @var SplFileInfo $file */
        foreach ($it as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), $extension)) {
                $files[] = $file->getPathname();
            }
        }

        return $files;
    }

    public function test_no_unsafe_unserialize_calls_without_allowed_classes_false(): void
    {
        $violations = [];
        foreach ($this->collectFiles($this->appDir(), '.php') as $path) {
            $code = (string) file_get_contents($path);
            if (preg_match_all('/\bunserialize\s*\(([^;]+)\)/i', $code, $matches)) {
                foreach ($matches[0] as $call) {
                    if (! preg_match('/allowed_classes[\'"]?\s*=>\s*false/i', $call)) {
                        $violations[] = basename($path) . ': ' . trim($call);
                    }
                }
            }
        }

        $this->assertSame([], $violations, "Unsafe unserialize() without ['allowed_classes' => false] detected:\n" . implode("\n", $violations));
    }

    public function test_no_dangerous_eval_or_create_function_sinks(): void
    {
        $violations = [];
        foreach ($this->collectFiles($this->appDir(), '.php') as $path) {
            $code = (string) file_get_contents($path);
            if (preg_match('/\b(eval|create_function)\s*\(/i', $code, $m)) {
                $violations[] = basename($path) . ': ' . $m[0];
            }
        }

        $this->assertSame([], $violations, "Forbidden dynamic code execution sink detected:\n" . implode("\n", $violations));
    }

    public function test_zero_external_cdn_urls_in_blade_views_for_dsgvo_compliance(): void
    {
        $forbiddenCdns = [
            'cdn.jsdelivr.net',
            'cdnjs.cloudflare.com',
            'fonts.googleapis.com',
            'fonts.gstatic.com',
            'fonts.bunny.net',
            'unpkg.com',
            'ui-avatars.com',
            'code.jquery.com',
            'stackpath.bootstrapcdn.com',
        ];

        $violations = [];
        $files = array_merge(
            $this->collectFiles($this->viewsDir(), '.blade.php'),
            $this->collectFiles($this->appDir(), '.php')
        );

        foreach ($files as $path) {
            $content = (string) file_get_contents($path);
            foreach ($forbiddenCdns as $cdn) {
                $pattern = '#https?://[^\'\"\s>]*' . preg_quote($cdn, '#') . '#i';
                if (preg_match($pattern, $content)) {
                    $violations[] = basename($path) . " references external CDN URL '{$cdn}'";
                }
            }
        }

        $this->assertSame([], $violations, "DSGVO external CDN violation detected:\n" . implode("\n", $violations));
    }

    public function test_no_committed_private_keys_in_application_code(): void
    {
        $violations = [];
        foreach ($this->collectFiles($this->appDir(), '.php') as $path) {
            $content = (string) file_get_contents($path);
            if (preg_match('/-----BEGIN (?:RSA |EC |OPENSSH )?PRIVATE KEY-----/', $content)) {
                $violations[] = basename($path);
            }
        }

        $this->assertSame([], $violations, "Hardcoded private key detected in:\n" . implode("\n", $violations));
    }

    public function test_no_interpolated_variables_inside_raw_sql_expressions(): void
    {
        $violations = [];
        foreach ($this->collectFiles($this->appDir(), '.php') as $path) {
            $content = (string) file_get_contents($path);
            // Detect DB::raw("...$var...") or whereRaw("...$var...") with double-quoted variable interpolation
            if (preg_match_all('/\b(?:DB::raw|whereRaw|orderByRaw|selectRaw|havingRaw)\s*\(\s*"[^"]*\$[a-zA-Z_]/', $content, $matches)) {
                foreach ($matches[0] as $hit) {
                    $violations[] = basename($path) . ': ' . trim($hit);
                }
            }
        }

        $this->assertSame([], $violations, "Potential SQL injection via interpolated raw SQL detected:\n" . implode("\n", $violations));
    }
}
