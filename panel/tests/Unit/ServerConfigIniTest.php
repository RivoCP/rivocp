<?php

namespace Tests\Unit;

use App\Support\ServerConfigIni;
use PHPUnit\Framework\TestCase;

class ServerConfigIniTest extends TestCase
{
    public function test_parse_and_lossless_merge_preserves_untouched_sections_and_keys(): void
    {
        $raw = <<<'INI'
[global]
webserver=nginx
mailserver=postfix

[server]
ip_address=51.89.45.231
loglevel=2
monitor_system_updates=y
custom_untouched_key=keep-me=123

[web]
php_fpm_init_script=php8.5-fpm
enable_sni=y
le_signature_type=ec-256

[rescue]
try_rescue=n
INI;

        $formState = ServerConfigIni::toFormState($raw);

        $this->assertSame('51.89.45.231', $formState['server']['ip_address']);
        $this->assertTrue($formState['server']['monitor_system_updates']);
        $this->assertTrue($formState['web']['enable_sni']);
        $this->assertFalse($formState['rescue']['try_rescue']);
        $this->assertSame('keep-me=123', $formState['server']['custom_untouched_key']);

        $merged = ServerConfigIni::merge($raw, [
            'server' => [
                'loglevel' => '1',
                'monitor_system_updates' => false,
                'backup_time' => '03:30',
            ],
            'rescue' => [
                'try_rescue' => true,
            ],
            'mail' => [
                'content_filter' => 'rspamd',
                'rspamd_dmarc_enforcement' => true,
            ],
        ]);

        $reparsed = ServerConfigIni::parse($merged);

        // Untouched section & keys preserved
        $this->assertSame('nginx', $reparsed['global']['webserver']);
        $this->assertSame('keep-me=123', $reparsed['server']['custom_untouched_key']);
        $this->assertSame('php8.5-fpm', $reparsed['web']['php_fpm_init_script']);

        // Updated & newly appended keys
        $this->assertSame('1', $reparsed['server']['loglevel']);
        $this->assertSame('n', $reparsed['server']['monitor_system_updates']);
        $this->assertSame('03:30', $reparsed['server']['backup_time']);
        $this->assertSame('y', $reparsed['rescue']['try_rescue']);

        // Brand-new section appended cleanly
        $this->assertSame('rspamd', $reparsed['mail']['content_filter']);
        $this->assertSame('y', $reparsed['mail']['rspamd_dmarc_enforcement']);
    }
}
