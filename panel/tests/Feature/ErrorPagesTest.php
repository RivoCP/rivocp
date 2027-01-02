<?php

namespace Tests\Feature;

use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    public function test_all_custom_error_pages_render_cleanly_in_de_and_en(): void
    {
        $codes = [401, 402, 403, 404, 419, 429, 500, 503];

        foreach (['de', 'en'] as $locale) {
            app()->setLocale($locale);

            foreach ($codes as $code) {
                $html = view("errors.{$code}")->render();
                $this->assertStringContainsString("HTTP {$code}", $html);
                $this->assertStringContainsString('RivoCP', $html);
                $this->assertStringContainsString('rivo-ring', $html);
            }
        }
    }
}
