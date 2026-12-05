<?php

namespace Tests\Feature;

use App\Models\DnsRecord;
use App\Models\MailDomain;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RivoCP\Mail\Models\MailDomainSecurity;
use RivoCP\Mail\Services\AutoMailDnsProvisioner;
use Tests\TestCase;

class MtaStsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('server', function (Blueprint $t) {
            $t->increments('server_id');
            $t->integer('sys_userid')->default(1);
            $t->integer('sys_groupid')->default(1);
            $t->string('sys_perm_user', 5)->default('riud');
            $t->string('sys_perm_group', 5)->default('riud');
            $t->string('sys_perm_other', 5)->default('');
            $t->string('server_name', 255);
            $t->integer('mail_server')->default(1);
            $t->integer('web_server')->default(1);
            $t->integer('dns_server')->default(1);
            $t->integer('active')->default(1);
        });

        Schema::create('dns_soa', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('sys_userid')->default(1);
            $t->integer('sys_groupid')->default(1);
            $t->string('sys_perm_user', 5)->default('riud');
            $t->string('sys_perm_group', 5)->default('riud');
            $t->string('sys_perm_other', 5)->default('');
            $t->integer('server_id')->default(1);
            $t->string('origin', 255);
            $t->string('ns', 255);
            $t->string('mbox', 255);
            $t->integer('serial')->default(1);
            $t->string('active', 1)->default('Y');
        });

        Schema::create('dns_rr', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('sys_userid')->default(1);
            $t->integer('sys_groupid')->default(1);
            $t->string('sys_perm_user', 5)->default('riud');
            $t->string('sys_perm_group', 5)->default('riud');
            $t->string('sys_perm_other', 5)->default('');
            $t->integer('server_id')->default(1);
            $t->integer('zone');
            $t->string('name', 255);
            $t->string('type', 16);
            $t->text('data');
            $t->integer('aux')->default(0);
            $t->integer('ttl')->default(3600);
            $t->string('active', 1)->default('Y');
        });

        Schema::create('mail_domain', function (Blueprint $t) {
            $t->increments('domain_id');
            $t->integer('sys_userid')->default(1);
            $t->integer('sys_groupid')->default(1);
            $t->string('sys_perm_user', 5)->default('riud');
            $t->string('sys_perm_group', 5)->default('riud');
            $t->string('sys_perm_other', 5)->default('');
            $t->integer('server_id')->default(1);
            $t->string('domain', 255);
            $t->string('dkim', 1)->default('y');
            $t->string('dkim_selector', 63)->default('default');
            $t->string('active', 1)->default('y');
        });

        Schema::create('rivo_mail_domain_security', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('sys_userid')->default(1);
            $t->integer('sys_groupid')->default(1);
            $t->string('sys_perm_user', 5)->default('riud');
            $t->string('sys_perm_group', 5)->default('riud');
            $t->string('sys_perm_other', 5)->default('');
            $t->integer('mail_domain_id');
            $t->string('mta_sts_mode', 16)->default('testing');
            $t->integer('mta_sts_max_age')->default(604800);
            $t->string('tls_rpt_email', 255)->nullable();
        });

        Schema::create('rivo_dns_zone_bindings', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('zone_id');
            $t->integer('provider_id');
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

    public function test_one_click_mta_sts_provisions_security_dns_and_policy_text(): void
    {
        $serverId = (int) DB::table('server')->insertGetId([
            'server_name' => 'mail.drloki.fun',
        ]);

        $zoneId = (int) DB::table('dns_soa')->insertGetId([
            'server_id' => $serverId,
            'origin' => 'drloki.fun.',
            'ns' => 'ns1.drloki.fun.',
            'mbox' => 'hostmaster.drloki.fun.',
            'serial' => 2026120501,
            'active' => 'Y',
        ]);

        $domain = MailDomain::withoutGlobalScopes()->create([
            'server_id' => $serverId,
            'domain' => 'drloki.fun',
            'dkim' => 'y',
            'dkim_selector' => 'default',
            'active' => 'y',
        ]);

        $res = app(AutoMailDnsProvisioner::class)->enableMtaSts($domain, 'enforce');

        $this->assertSame('drloki.fun', $res['domain']);
        $this->assertSame('enforce', $res['mode']);
        $this->assertSame('https://mta-sts.drloki.fun/.well-known/mta-sts.txt', $res['policy_url']);
        $this->assertSame(3, $res['local_dns_upserted']);
        $this->assertStringContainsString("version: STSv1\nmode: enforce\nmx: mail.drloki.fun\nmax_age: 604800", $res['policy_text']);

        $sec = MailDomainSecurity::withoutGlobalScopes()->where('mail_domain_id', $domain->domain_id)->first();
        $this->assertNotNull($sec);
        $this->assertSame('enforce', $sec->mta_sts_mode);
        $this->assertSame('postmaster@drloki.fun', $sec->tls_rpt_email);

        $this->assertTrue(DnsRecord::withoutGlobalScopes()->where('zone', $zoneId)->where('name', 'mta-sts.drloki.fun.')->where('type', 'CNAME')->where('data', 'mail.drloki.fun.')->exists());
        $this->assertTrue(DnsRecord::withoutGlobalScopes()->where('zone', $zoneId)->where('name', '_mta-sts.drloki.fun.')->where('type', 'TXT')->exists());
        $this->assertTrue(DnsRecord::withoutGlobalScopes()->where('zone', $zoneId)->where('name', '_smtp._tls.drloki.fun.')->where('type', 'TXT')->exists());

        // Disabling sets mode=none and deactivates the DNS records
        $off = app(AutoMailDnsProvisioner::class)->enableMtaSts($domain, 'none');
        $this->assertSame('none', $off['mode']);
        $this->assertSame('N', DnsRecord::withoutGlobalScopes()->where('zone', $zoneId)->where('name', '_mta-sts.drloki.fun.')->value('active'));
    }
}
