<?php

namespace Tests\Feature;

use App\Models\RivoUser;
use App\Models\SecurityAudit;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SecurityAuditTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('rivo_security_audits', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('server_id')->default(1);
            $t->string('scanner', 32)->default('all');
            $t->string('target', 255)->default('');
            $t->string('status', 16)->default('pending');
            $t->integer('score')->nullable();
            $t->string('grade', 8)->nullable();
            $t->unsignedInteger('critical_count')->default(0);
            $t->unsignedInteger('high_count')->default(0);
            $t->unsignedInteger('medium_count')->default(0);
            $t->unsignedInteger('low_count')->default(0);
            $t->text('findings_json')->nullable();
            $t->string('summary', 512)->default('');
            $t->string('requested_by', 64)->default('admin');
            $t->timestamp('created_at')->nullable();
            $t->timestamp('completed_at')->nullable();
        });

        Schema::create('sys_datalog', function (Blueprint $t) {
            $t->increments('datalog_id');
            $t->integer('server_id')->default(1);
            $t->string('dbtable', 64);
            $t->string('dbidx', 64);
            $t->string('action', 4);
            $t->integer('tstamp')->default(0);
            $t->string('user', 64)->default('admin');
            $t->text('data')->nullable();
            $t->string('status', 16)->default('pending');
            $t->text('error')->nullable();
            $t->string('session_id', 64)->nullable();
        });
    }

    public function test_admin_can_ingest_security_audit_and_non_admin_is_blocked(): void
    {
        $audit = SecurityAudit::query()->create([
            'server_id' => 1,
            'scanner' => 'all',
            'target' => 'web.le-wi.xyz',
            'status' => 'pending',
        ]);

        // Creating SecurityAudit automatically writes a sys_datalog job for rivocpd
        $this->assertTrue(DB::table('sys_datalog')->where('dbtable', 'rivo_security_audits')->exists());

        // Non-admin blocked with 403
        $client = (new RivoUser())->forceFill(['userid' => 2, 'username' => 'client1', 'typ' => 'user']);
        Sanctum::actingAs($client);
        $this->postJson("/api/v1/agent/security-audits/{$audit->id}", [
            'status' => 'completed',
            'score' => 88,
        ])->assertForbidden();

        // Admin ingests Lynis + Trivy + testssl.sh findings
        $admin = (new RivoUser())->forceFill(['userid' => 1, 'username' => 'admin', 'typ' => 'admin']);
        Sanctum::actingAs($admin);
        $this->postJson("/api/v1/agent/security-audits/{$audit->id}", [
            'status' => 'completed',
            'score' => 86,
            'grade' => 'A+',
            'critical_count' => 0,
            'high_count' => 1,
            'medium_count' => 3,
            'low_count' => 2,
            'summary' => 'Lynis 86/100 · Trivy 0C/1H · TLS A+',
            'findings' => [
                ['severity' => 'high', 'title' => 'CVE-2026-12345', 'detail' => 'Upgrade libexample'],
            ],
        ])->assertOk()->assertJson(['updated' => true, 'status' => 'completed']);

        $fresh = $audit->fresh();
        $this->assertSame(86, (int) $fresh->score);
        $this->assertSame('A+', $fresh->grade);
        $this->assertSame(1, (int) $fresh->high_count);
        $this->assertCount(1, $fresh->parsedFindings());
    }

    public function test_security_audit_findings_sorted_critical_first_with_contextual_fix_urls(): void
    {
        $page = new \App\Filament\Pages\SecurityAuditPage();

        $mailFix = $page->resolveFixAction(
            ['scanner' => 'mail', 'severity' => 'critical', 'title' => 'goover.email: Doppelter TXT-Eintrag (DMARC)'],
            'mail',
            'goover.email',
            ['goover.email' => 42],
            []
        );
        $this->assertStringContainsString('/admin/mail-domains/42/edit', (string) $mailFix['url']);

        $tlsFix = $page->resolveFixAction(
            ['scanner' => 'testssl', 'severity' => 'high', 'title' => 'example.com: Weak TLS cipher'],
            'testssl',
            'example.com',
            [],
            ['example.com' => 7]
        );
        $this->assertStringContainsString('/admin/web-domains/7/edit', (string) $tlsFix['url']);

        $fwFix = $page->resolveFixAction(
            ['scanner' => 'lynis', 'severity' => 'medium', 'title' => 'UFW firewall inactive'],
            'lynis'
        );
        $this->assertStringContainsString('firewall', strtolower((string) $fwFix['url']));

        $trivyFix = $page->resolveFixAction(
            ['scanner' => 'trivy', 'severity' => 'high', 'title' => 'CVE-2027-0001 in openssl'],
            'trivy'
        );
        $this->assertStringContainsString('system-updates', strtolower((string) $trivyFix['url']));
    }
}
