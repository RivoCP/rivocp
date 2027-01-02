<?php

namespace Tests\Feature;

use App\Services\RivoAuthLogService;
use Illuminate\Http\Request;
use Tests\TestCase;

class CrowdSecAuthLogTest extends TestCase
{
    public function test_auth_log_service_writes_crowdsec_compatible_json_lines(): void
    {
        $tmpLog = storage_path('logs/test-rivocp-auth-' . uniqid('', true) . '.log');
        config(['logging.rivocp_auth_log' => $tmpLog]);

        try {
            $svc = new RivoAuthLogService();
            $req = Request::create('/admin/login', 'POST', [], [], [], ['REMOTE_ADDR' => '203.0.113.55']);

            $svc->logFailedLogin("admin\nInjected", $req);
            $svc->logFailedTwoFactor('admin', $req);
            $svc->logFailedApiAuth('enrollment', Request::create('/api/v1/crowdsec/api/agents/enroll', 'POST', [], [], [], ['REMOTE_ADDR' => '198.51.100.77']));

            $this->assertFileExists($tmpLog);
            $lines = array_values(array_filter(array_map('trim', file($tmpLog) ?: [])));
            $this->assertCount(3, $lines);

            $first = json_decode($lines[0], true);
            $this->assertSame('rivocp', $first['service']);
            $this->assertSame('failed_login', $first['event']);
            $this->assertSame('203.0.113.55', $first['source_ip']);
            $this->assertSame('adminInjected', $first['target_user']);
            $this->assertSame('/admin/login', $first['path']);

            $second = json_decode($lines[1], true);
            $this->assertSame('failed_2fa', $second['event']);

            $third = json_decode($lines[2], true);
            $this->assertSame('failed_api_auth', $third['event']);
            $this->assertSame('198.51.100.77', $third['source_ip']);
        } finally {
            @unlink($tmpLog);
        }
    }
}
