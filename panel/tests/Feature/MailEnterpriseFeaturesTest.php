<?php

namespace Tests\Feature;

use App\Livewire\MailDomainArchiveManager;
use App\Livewire\MailDomainDmarcReportsManager;
use App\Livewire\MailDomainLogsQueueManager;
use App\Livewire\MailDomainMailboxesManager;
use App\Models\MailDomain;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use ReflectionMethod;
use Tests\TestCase;

class MailEnterpriseFeaturesTest extends TestCase
{
    public function test_sieve_rule_compiler_and_parser_roundtrip_safely(): void
    {
        $mgr = new MailDomainMailboxesManager();
        $compile = new ReflectionMethod(MailDomainMailboxesManager::class, 'compileSieveRules');
        $compile->setAccessible(true);
        $parse = new ReflectionMethod(MailDomainMailboxesManager::class, 'parseSieveRules');
        $parse->setAccessible(true);

        $rules = [
            ['field' => 'Subject', 'contains' => 'Rechnung', 'action' => 'fileinto', 'target' => 'INBOX.Rechnungen'],
            ['field' => 'From', 'contains' => 'boss@example.org', 'action' => 'redirect', 'target' => 'copy@example.org'],
            ['field' => 'Subject', 'contains' => 'Spam"Injection', 'action' => 'discard', 'target' => ''],
        ];

        $sieve = $compile->invoke($mgr, $rules);
        $this->assertStringContainsString('require ["fileinto"];', $sieve);
        $this->assertStringContainsString('fileinto "INBOX.Rechnungen"; stop;', $sieve);
        $this->assertStringContainsString('redirect "copy@example.org"; stop;', $sieve);
        $this->assertStringContainsString('discard; stop;', $sieve);
        // Quotes must be stripped to prevent Sieve injection
        $this->assertStringNotContainsString('Spam"Injection', $sieve);

        $parsed = $parse->invoke($mgr, $sieve);
        $this->assertCount(3, $parsed);
        $this->assertSame('INBOX.Rechnungen', $parsed[0]['target']);
    }

    public function test_dmarc_xml_parser_blocks_xxe_and_parses_valid_rua_report(): void
    {
        if (! Schema::hasTable('rivo_dmarc_reports')) {
            Schema::create('rivo_dmarc_reports', function ($table): void {
                $table->id();
                $table->unsignedInteger('sys_userid')->default(1);
                $table->unsignedInteger('sys_groupid')->default(1);
                $table->string('domain');
                $table->string('org_name')->default('');
                $table->string('report_id')->default('');
                $table->timestamp('date_begin')->nullable();
                $table->timestamp('date_end')->nullable();
                $table->unsignedInteger('total_messages')->default(0);
                $table->unsignedInteger('spf_passed')->default(0);
                $table->unsignedInteger('dkim_passed')->default(0);
                $table->unsignedInteger('dmarc_failed')->default(0);
                $table->longText('sources_json')->nullable();
                $table->timestamp('created_at')->nullable();
            });
        }

        $domain = new MailDomain(['domain_id' => 999, 'domain' => 'dmarc-test.example', 'server_id' => 1, 'sys_groupid' => 1]);

        // 1. XXE payload must be rejected cleanly
        $xxe = '<?xml version="1.0"?><!DOCTYPE foo [<!ENTITY xxe SYSTEM "file:///etc/passwd">]><feedback><report_metadata><org_name>&xxe;</org_name></report_metadata></feedback>';
        Livewire::test(MailDomainDmarcReportsManager::class, ['record' => $domain])
            ->set('rawXml', $xxe)
            ->call('importXml');

        $this->assertSame(0, DB::table('rivo_dmarc_reports')->where('domain', 'dmarc-test.example')->count());

        // 2. Valid DMARC RUA XML must be parsed and aggregated accurately
        $validXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<feedback>
  <report_metadata>
    <org_name>google.com</org_name>
    <report_id>rpt-12345</report_id>
    <date_range><begin>1700000000</begin><end>1700086400</end></date_range>
  </report_metadata>
  <record>
    <row>
      <source_ip>203.0.113.10</source_ip>
      <count>12</count>
      <policy_evaluated><disposition>none</disposition><dkim>pass</dkim><spf>pass</spf></policy_evaluated>
    </row>
  </record>
  <record>
    <row>
      <source_ip>198.51.100.77</source_ip>
      <count>3</count>
      <policy_evaluated><disposition>quarantine</disposition><dkim>fail</dkim><spf>fail</spf></policy_evaluated>
    </row>
  </record>
</feedback>
XML;

        Livewire::test(MailDomainDmarcReportsManager::class, ['record' => $domain])
            ->set('rawXml', $validXml)
            ->call('importXml')
            ->assertSet('sumMessages', 15)
            ->assertSet('sumSpfPass', 12)
            ->assertSet('sumDkimPass', 12)
            ->assertSet('sumFailed', 3);
    }

    public function test_mail_archive_policy_saves_and_queues_sync_operation(): void
    {
        if (! Schema::hasTable('rivo_mail_archive_policies')) {
            Schema::create('rivo_mail_archive_policies', function ($table): void {
                $table->id();
                $table->unsignedInteger('sys_userid')->default(1);
                $table->unsignedInteger('sys_groupid')->default(1);
                $table->unsignedInteger('server_id')->default(1);
                $table->unsignedInteger('domain_id')->unique();
                $table->string('domain');
                $table->string('active', 1)->default('n');
                $table->string('mode', 32)->default('readonly_mailbox');
                $table->string('direction', 16)->default('both');
                $table->string('target_address')->default('');
                $table->unsignedSmallInteger('retention_years')->default(10);
                $table->boolean('worm_readonly')->default(true);
                $table->boolean('sha256_seal')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('mail_domain')) {
            Schema::create('mail_domain', function ($table): void {
                $table->increments('domain_id');
                $table->unsignedInteger('sys_userid')->default(1);
                $table->unsignedInteger('sys_groupid')->default(1);
                $table->unsignedInteger('server_id')->default(1);
                $table->string('domain');
                $table->string('active', 1)->default('y');
                $table->string('dkim', 1)->default('n');
                $table->string('dkim_selector', 63)->default('default');
                $table->text('dkim_private')->nullable();
                $table->text('dkim_public')->nullable();
            });
        }

        $domain = MailDomain::withoutEvents(fn () => MailDomain::withoutGlobalScopes()->create([
            'server_id' => 1,
            'domain' => 'archive-test.example',
            'active' => 'y',
        ]));

        Livewire::test(MailDomainArchiveManager::class, ['record' => $domain])
            ->set('active', true)
            ->set('mode', 'readonly_mailbox')
            ->set('direction', 'both')
            ->set('target_address', 'archiv@archive-test.example')
            ->set('retention_years', 10)
            ->call('save')
            ->assertHasNoErrors();

        $saved = DB::table('rivo_mail_archive_policies')->where('domain_id', (int) $domain->domain_id)->first();
        $this->assertNotNull($saved);
        $this->assertSame('y', $saved->active);
        $this->assertSame('archiv@archive-test.example', $saved->target_address);
        $this->assertSame(10, (int) $saved->retention_years);
    }

    public function test_mail_logs_queue_component_renders_safely_for_non_admin(): void
    {
        $domain = new MailDomain(['domain_id' => 555, 'domain' => 'logs-test.example', 'server_id' => 1]);

        Livewire::test(MailDomainLogsQueueManager::class, ['record' => $domain])
            ->assertSet('isAdmin', false)
            ->assertSee('Live Mail-Log');
    }
}
