<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\DnsRecord;
use App\Models\DnsZone;
use App\Models\MailUser;
use App\Models\WebDomain;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProvisioningLogicTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('sys_datalog', function (Blueprint $table) {
            $table->increments('datalog_id');
            $table->integer('server_id')->default(0);
            $table->string('dbtable', 64);
            $table->string('dbidx', 255);
            $table->char('action', 1);
            $table->integer('tstamp');
            $table->string('user', 64);
            $table->text('data');
            $table->string('status', 16)->default('pending');
            $table->text('error')->nullable();
            $table->string('session_id', 64)->default('');
        });

        Schema::create('server', function (Blueprint $table) {
            $table->increments('server_id');
            $table->string('server_name', 255)->default('server1.test');
            $table->text('config')->nullable();
        });

        Schema::create('sys_group', function (Blueprint $table) {
            $table->increments('groupid');
            $table->string('name', 64);
            $table->string('description', 255)->default('');
            $table->integer('client_id')->default(0);
        });

        Schema::create('sys_user', function (Blueprint $table) {
            $table->increments('userid');
            $table->integer('sys_userid')->default(1);
            $table->integer('sys_groupid')->default(1);
            $table->string('sys_perm_user', 5)->default('riud');
            $table->string('sys_perm_group', 5)->default('riud');
            $table->string('sys_perm_other', 5)->default('');
            $table->string('username', 64);
            $table->string('passwort', 255)->default('');
            $table->string('modules', 255)->default('');
            $table->string('startmodule', 64)->default('dashboard');
            $table->string('app_theme', 64)->default('default');
            $table->string('typ', 16)->default('user');
            $table->integer('active')->default(1);
            $table->string('language', 8)->default('en');
            $table->string('groups', 255)->default('');
            $table->integer('default_group')->default(1);
            $table->integer('client_id')->default(0);
            $table->text('id_rsa')->nullable();
            $table->text('ssh_rsa')->nullable();
        });

        Schema::create('client', function (Blueprint $table) {
            $table->increments('client_id');
            $table->integer('sys_userid')->default(1);
            $table->integer('sys_groupid')->default(1);
            $table->integer('parent_client_id')->default(0);
            $table->string('username', 64)->default('');
            $table->string('password', 255)->default('');
            $table->string('language', 8)->default('en');
            $table->char('canceled', 1)->default('n');
            $table->integer('limit_client')->default(0);
            $table->date('added_date')->nullable();
            $table->string('added_by', 64)->nullable();
        });

        Schema::create('web_domain', function (Blueprint $table) {
            $table->increments('domain_id');
            $table->integer('sys_userid')->default(1);
            $table->integer('sys_groupid')->default(1);
            $table->integer('server_id')->default(1);
            $table->string('domain', 255);
            $table->string('type', 32)->default('vhost');
            $table->string('vhost_type', 32)->default('name');
            $table->string('ip_address', 39)->default('*');
            $table->string('ipv6_address', 255)->default('');
            $table->string('document_root', 255)->nullable();
            $table->string('system_user', 255)->nullable();
            $table->string('system_group', 255)->nullable();
            $table->string('php', 32)->default('php-fpm');
            $table->string('pm', 32)->default('ondemand');
            $table->integer('pm_max_children')->default(10);
            $table->integer('pm_process_idle_timeout')->default(10);
            $table->integer('pm_max_requests')->default(0);
            $table->integer('hd_quota')->default(-1);
            $table->integer('traffic_quota')->default(-1);
            $table->string('stats_type', 32)->default('goaccess');
            $table->string('allow_override', 64)->default('All');
            $table->char('active', 1)->default('y');
            $table->date('added_date')->nullable();
            $table->string('added_by', 64)->nullable();
        });

        Schema::create('mail_user', function (Blueprint $table) {
            $table->increments('mailuser_id');
            $table->integer('sys_userid')->default(1);
            $table->integer('sys_groupid')->default(1);
            $table->integer('server_id')->default(1);
            $table->string('email', 255);
            $table->string('login', 255)->default('');
            $table->string('password', 255)->default('');
            $table->integer('uid')->default(5000);
            $table->integer('gid')->default(5000);
            $table->string('homedir', 255)->default('');
            $table->string('maildir', 255)->default('');
            $table->string('maildir_format', 32)->default('maildir');
            $table->integer('quota')->default(0);
            $table->char('postfix', 1)->default('y');
            $table->char('access', 1)->default('y');
            $table->char('disableimap', 1)->default('n');
            $table->char('disablepop3', 1)->default('n');
            $table->char('disablesmtp', 1)->default('n');
        });

        Schema::create('dns_soa', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('sys_userid')->default(1);
            $table->integer('sys_groupid')->default(1);
            $table->integer('server_id')->default(1);
            $table->string('origin', 255);
            $table->string('ns', 255);
            $table->string('mbox', 255);
            $table->integer('serial')->default(0);
            $table->integer('refresh')->default(7200);
            $table->integer('retry')->default(540);
            $table->integer('expire')->default(604800);
            $table->integer('minimum')->default(3600);
            $table->integer('ttl')->default(3600);
            $table->char('active', 1)->default('Y');
        });

        Schema::create('dns_rr', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('sys_userid')->default(1);
            $table->integer('sys_groupid')->default(1);
            $table->integer('server_id')->default(1);
            $table->integer('zone');
            $table->string('name', 255);
            $table->string('type', 16);
            $table->string('data', 255);
            $table->integer('ttl')->default(3600);
            $table->char('active', 1)->default('Y');
        });
    }

    public function test_client_website_mailbox_and_dns_provisioning_observers(): void
    {
        // 1. Client creation provisions sys_group + sys_user with hashed password
        $client = Client::create([
            'username' => 'acme_corp',
            'password' => 'SecretPass123!',
            'language' => 'de',
        ]);

        $group = DB::table('sys_group')->where('client_id', $client->client_id)->first();
        $user = DB::table('sys_user')->where('client_id', $client->client_id)->first();
        $this->assertNotNull($group);
        $this->assertSame('client' . $client->client_id, $group->name);
        $this->assertNotNull($user);
        $this->assertSame('acme_corp', $user->username);
        $this->assertStringStartsWith('$6$', $user->passwort);

        // 2. Website creation stamps system_user, system_group, document_root
        $web = WebDomain::create([
            'sys_groupid' => $group->groupid,
            'server_id' => 1,
            'domain' => 'acme.rivocp.test',
        ]);
        $web->refresh();
        $this->assertSame('web' . $web->domain_id, $web->system_user);
        $this->assertSame('client' . $client->client_id, $web->system_group);
        $this->assertSame("/var/www/clients/client{$client->client_id}/web{$web->domain_id}", $web->document_root);

        // 3. Mailbox creation computes maildir, homedir, uid/gid & Dovecot SHA512-CRYPT hash
        $mail = MailUser::create([
            'server_id' => 1,
            'email' => 'Info@Acme.RivoCP.Test',
            'password' => 'MailSecret123!',
        ]);
        $this->assertSame('info@acme.rivocp.test', $mail->email);
        $this->assertSame('/var/vmail/acme.rivocp.test/info', $mail->maildir);
        $this->assertSame(5000, $mail->uid);
        $this->assertStringStartsWith('$6$', $mail->password);

        // 4. DNS Zone normalizes trailing dots & DNS Record creation bumps SOA serial
        $zone = DnsZone::create([
            'server_id' => 1,
            'origin' => 'acme.rivocp.test',
            'ns' => 'ns1.rivocp.test',
            'mbox' => 'hostmaster@rivocp.test',
        ]);
        $this->assertSame('acme.rivocp.test.', $zone->origin);
        $this->assertSame('hostmaster.rivocp.test.', $zone->mbox);
        $initialSerial = (int) $zone->serial;
        $this->assertGreaterThan(2026000000, $initialSerial);

        DnsRecord::create([
            'server_id' => 1,
            'zone' => $zone->id,
            'name' => 'www',
            'type' => 'A',
            'data' => '192.0.2.10',
        ]);
        $zone->refresh();
        $this->assertSame($initialSerial + 1, (int) $zone->serial);
    }
}
