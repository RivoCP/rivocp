<?php

namespace Tests\Unit;

use RivoCP\Mail\Services\MailDeliverabilityAuditService;
use Tests\TestCase;

class MailDeliverabilityAuditTest extends TestCase
{
    public function test_cryptographic_dkim_key_pair_verification_and_bit_detection(): void
    {
        $service = new MailDeliverabilityAuditService();

        $config = [
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];
        foreach ([dirname(PHP_BINARY) . '/extras/ssl/openssl.cnf', 'C:/Program Files/Git/usr/ssl/openssl.cnf'] as $cnf) {
            if (is_file($cnf)) {
                $config['config'] = $cnf;
                break;
            }
        }

        $keyA = openssl_pkey_new($config);
        if ($keyA === false && PHP_OS_FAMILY === 'Windows') {
            $this->markTestSkipped('OpenSSL config not available in local Windows PHP environment.');
        }
        $this->assertNotFalse($keyA);
        openssl_pkey_export($keyA, $privPemA, null, $config);
        $pubPemA = (string) (openssl_pkey_get_details($keyA)['key'] ?? '');
        $b64A = preg_replace('/-----BEGIN [A-Z ]+-----|-----END [A-Z ]+-----|\s+/', '', $pubPemA);

        $keyB = openssl_pkey_new(array_merge($config, ['private_key_bits' => 1024]));
        $this->assertNotFalse($keyB);
        $pubPemB = (string) (openssl_pkey_get_details($keyB)['key'] ?? '');
        $b64B = preg_replace('/-----BEGIN [A-Z ]+-----|-----END [A-Z ]+-----|\s+/', '', $pubPemB);

        $this->assertSame(2048, $service->detectPublicKeyBits($b64A));
        $this->assertSame(1024, $service->detectPublicKeyBits($b64B));
        $this->assertTrue($service->verifyDkimKeyPair($b64A, $privPemA));
        $this->assertFalse($service->verifyDkimKeyPair($b64B, $privPemA));
    }

    public function test_render_html_report_outputs_score_grade_and_checks(): void
    {
        $service = new MailDeliverabilityAuditService();
        $html = $service->renderHtmlReport([
            'domain' => 'example.com',
            'score' => 9.5,
            'grade' => 'A+',
            'server_ip' => '51.77.78.51',
            'helo_host' => 'mail.example.com',
            'ptr_host' => 'mail.example.com',
            'passed' => 9,
            'warnings' => 1,
            'failed' => 0,
            'checks' => [
                [
                    'key' => 'dkim',
                    'label' => 'DKIM (default._domainkey)',
                    'status' => 'pass',
                    'detail' => '2048-Bit RSA · Public ↔ Private key verified',
                    'hint' => null,
                ],
            ],
        ])->toHtml();

        $this->assertStringContainsString('9.5 / 10', $html);
        $this->assertStringContainsString('Grade A+', $html);
        $this->assertStringContainsString('DKIM (default._domainkey)', $html);
        $this->assertStringContainsString('PASS', $html);
    }
}
