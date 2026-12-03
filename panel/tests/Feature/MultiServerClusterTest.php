<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\DnsRecord;
use App\Models\DnsZone;
use App\Models\IspconfigUser;
use App\Models\MailDomain;
use App\Models\MailUser;
use App\Models\WebDomain;
use App\Services\ModuleRegistry;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RivoCP\Certificates\Models\Certificate;
use RivoCP\Database\Models\DatabaseInstance;
use RivoCP\Ftp\Models\FileTransferAccount;
use Tests\TestCase;

/**
 * Full 7-node Multi-Server Cluster & Daemon Datalog Routing Test:
 * - node 1: master1 (Control Plane)
 * - node 2: web1 (web_server)
 * - node 3: ftp1 (file_server)
 * - node 4: db1 (db_server)
 * - node 5: mail1 (mail_server)
 * - node 6: dns1 (dns_server)
 * - node 7: web2 (mirror of web1: mirror_server_id = 2)
 */
class MultiServerClusterTest extends TestCase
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
            $table->string('server_name', 255);
            $table->integer('active')->default(1);
            $table->integer('mirror_server_id')->default(0);
            $table->integer('web_server')->default(0);
            $table->integer('mail_server')->default(0);
            $table->integer('dns_server')->default(0);
            $table->integer('file_server')->default(0);
            $table->integer('db_server')->default(0);
            $table->integer('firewall_server')->default(0);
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
            $table->string('groups', 255)->default('1');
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
            $table->string('sys_perm_user', 5)->default('riud');
            $table->string('sys_perm_group', 5)->default('riud');
            $table->string('sys_perm_other', 5)->default('');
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
            $table->integer('server_php_id')->default(0);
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

        Schema::create('rivo_file_transfer_accounts', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('sys_userid')->default(1);
            $table->integer('sys_groupid')->default(1);
            $table->string('sys_perm_user', 5)->default('riud');
            $table->string('sys_perm_group', 5)->default('riud');
            $table->string('sys_perm_other', 5)->default('');
            $table->integer('server_id');
            $table->string('protocol', 16)->default('sftp');
            $table->string('username', 64);
            $table->string('chroot_dir', 255);
        });

        Schema::create('rivo_database_instances', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('sys_userid')->default(1);
            $table->integer('sys_groupid')->default(1);
            $table->string('sys_perm_user', 5)->default('riud');
            $table->string('sys_perm_group', 5)->default('riud');
            $table->string('sys_perm_other', 5)->default('');
            $table->integer('server_id');
            $table->string('engine', 32)->default('mariadb');
            $table->string('name', 128);
            $table->string('username', 128);
            $table->integer('port')->default(3306);
        });

        Schema::create('mail_domain', function (Blueprint $table) {
            $table->increments('domain_id');
            $table->integer('sys_userid')->default(1);
            $table->integer('sys_groupid')->default(1);
            $table->string('sys_perm_user', 5)->default('riud');
            $table->string('sys_perm_group', 5)->default('riud');
            $table->string('sys_perm_other', 5)->default('');
            $table->integer('server_id');
            $table->string('domain', 255);
            $table->char('active', 1)->default('y');
        });

        Schema::create('mail_user', function (Blueprint $table) {
            $table->increments('mailuser_id');
            $table->integer('sys_userid')->default(1);
            $table->integer('sys_groupid')->default(1);
            $table->string('sys_perm_user', 5)->default('riud');
            $table->string('sys_perm_group', 5)->default('riud');
            $table->string('sys_perm_other', 5)->default('');
            $table->integer('server_id');
            $table->string('email', 255);
            $table->string('login', 255)->default('');
            $table->string('password', 255)->default('');
            $table->integer('uid')->default(5000);
            $table->integer('gid')->default(5000);
            $table->string('homedir', 255)->default('/var/vmail');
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
            $table->string('sys_perm_user', 5)->default('riud');
            $table->string('sys_perm_group', 5)->default('riud');
            $table->string('sys_perm_other', 5)->default('');
            $table->integer('server_id');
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
            $table->string('sys_perm_user', 5)->default('riud');
            $table->string('sys_perm_group', 5)->default('riud');
            $table->string('sys_perm_other', 5)->default('');
            $table->integer('server_id');
            $table->integer('zone');
            $table->string('name', 255);
            $table->string('type', 16);
            $table->string('data', 255);
            $table->integer('ttl')->default(3600);
            $table->char('active', 1)->default('Y');
        });

        Schema::create('rivo_certificates', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('sys_userid')->default(1);
            $table->integer('sys_groupid')->default(1);
            $table->string('sys_perm_user', 5)->default('riud');
            $table->string('sys_perm_group', 5)->default('riud');
            $table->string('sys_perm_other', 5)->default('');
            $table->integer('server_id');
            $table->string('domain', 255);
            $table->char('bind_mail', 1)->default('y');
        });
    }

    public function test_seven_node_multi_server_datalog_routing_and_mirror_isolation(): void
    {
        DB::table('server')->insert([
            ['server_id' => 1, 'server_name' => 'master1.rivocp.test', 'active' => 1, 'mirror_server_id' => 0, 'web_server' => 0, 'file_server' => 0, 'db_server' => 0, 'mail_server' => 0, 'dns_server' => 0, 'firewall_server' => 1],
            ['server_id' => 2, 'server_name' => 'web1.rivocp.test', 'active' => 1, 'mirror_server_id' => 0, 'web_server' => 1, 'file_server' => 0, 'db_server' => 0, 'mail_server' => 0, 'dns_server' => 0, 'firewall_server' => 1],
            ['server_id' => 3, 'server_name' => 'ftp1.rivocp.test', 'active' => 1, 'mirror_server_id' => 0, 'web_server' => 0, 'file_server' => 1, 'db_server' => 0, 'mail_server' => 0, 'dns_server' => 0, 'firewall_server' => 0],
            ['server_id' => 4, 'server_name' => 'db1.rivocp.test', 'active' => 1, 'mirror_server_id' => 0, 'web_server' => 0, 'file_server' => 0, 'db_server' => 1, 'mail_server' => 0, 'dns_server' => 0, 'firewall_server' => 0],
            ['server_id' => 5, 'server_name' => 'mail1.rivocp.test', 'active' => 1, 'mirror_server_id' => 0, 'web_server' => 0, 'file_server' => 0, 'db_server' => 0, 'mail_server' => 1, 'dns_server' => 0, 'firewall_server' => 1],
            ['server_id' => 6, 'server_name' => 'dns1.rivocp.test', 'active' => 1, 'mirror_server_id' => 0, 'web_server' => 0, 'file_server' => 0, 'db_server' => 0, 'mail_server' => 0, 'dns_server' => 1, 'firewall_server' => 0],
            ['server_id' => 7, 'server_name' => 'web2.rivocp.test', 'active' => 1, 'mirror_server_id' => 2, 'web_server' => 1, 'file_server' => 0, 'db_server' => 0, 'mail_server' => 0, 'dns_server' => 0, 'firewall_server' => 1],
        ]);

        $admin = new IspconfigUser();
        $admin->forceFill(['username' => 'admin', 'typ' => 'admin', 'active' => 1, 'default_group' => 1, 'groups' => '1'])->save();
        Auth::login($admin);

        // Verify role-aware cluster discovery
        $registry = app(ModuleRegistry::class);
        $this->assertSame([2 => 'web1.rivocp.test', 7 => 'web2.rivocp.test'], $registry->serverOptionsForModule('web'));
        $this->assertSame([2 => 'web1.rivocp.test', 3 => 'ftp1.rivocp.test', 7 => 'web2.rivocp.test'], $registry->serverOptionsForModule('ftp'));
        $this->assertSame([4 => 'db1.rivocp.test'], $registry->serverOptionsForModule('database'));
        $this->assertSame([5 => 'mail1.rivocp.test'], $registry->serverOptionsForModule('mail'));
        $this->assertSame([6 => 'dns1.rivocp.test'], $registry->serverOptionsForModule('dns'));

        // Provision a complete multi-server customer workload across 5 dedicated nodes
        $client = Client::create(['username' => 'enterprise', 'password' => 'EntPass123!']);
        $groupId = (int) DB::table('sys_group')->where('client_id', $client->client_id)->value('groupid');

        WebDomain::create(['sys_groupid' => $groupId, 'server_id' => 2, 'domain' => 'cluster.rivocp.test']);
        FileTransferAccount::create(['sys_groupid' => $groupId, 'server_id' => 3, 'protocol' => 'sftp', 'username' => 'ent_sftp', 'chroot_dir' => '/var/www/ent']);
        DatabaseInstance::create(['sys_groupid' => $groupId, 'server_id' => 4, 'engine' => 'valkey', 'name' => 'ent_cache', 'username' => 'ent_acl', 'port' => 6379]);
        MailDomain::create(['sys_groupid' => $groupId, 'server_id' => 5, 'domain' => 'cluster.rivocp.test']);
        MailUser::create(['sys_groupid' => $groupId, 'server_id' => 5, 'email' => 'ops@cluster.rivocp.test', 'password' => 'MailOps123!']);
        Certificate::create(['sys_groupid' => $groupId, 'server_id' => 5, 'domain' => 'mail1.rivocp.test', 'bind_mail' => 'y']);
        $zone = DnsZone::create(['sys_groupid' => $groupId, 'server_id' => 6, 'origin' => 'cluster.rivocp.test', 'ns' => 'ns1.rivocp.test', 'mbox' => 'dns@rivocp.test']);
        DnsRecord::create(['sys_groupid' => $groupId, 'server_id' => 6, 'zone' => $zone->id, 'name' => '@', 'type' => 'A', 'data' => '192.0.2.20']);

        // Simulate each slave daemon polling sys_datalog for its own server_id
        $webJobs = DB::table('sys_datalog')->where('server_id', 2)->pluck('dbtable')->all();
        $ftpJobs = DB::table('sys_datalog')->where('server_id', 3)->pluck('dbtable')->all();
        $dbJobs = DB::table('sys_datalog')->where('server_id', 4)->pluck('dbtable')->all();
        $mailJobs = DB::table('sys_datalog')->where('server_id', 5)->pluck('dbtable')->all();
        $dnsJobs = DB::table('sys_datalog')->where('server_id', 6)->pluck('dbtable')->all();

        $this->assertContains('web_domain', $webJobs);
        $this->assertNotContains('mail_user', $webJobs);

        $this->assertSame(['rivo_file_transfer_accounts'], $ftpJobs);
        $this->assertSame(['rivo_database_instances'], $dbJobs);

        $this->assertContains('mail_domain', $mailJobs);
        $this->assertContains('mail_user', $mailJobs);
        $this->assertContains('rivo_certificates', $mailJobs);
        $this->assertNotContains('dns_soa', $mailJobs);

        $this->assertContains('dns_soa', $dnsJobs);
        $this->assertContains('dns_rr', $dnsJobs);

        // Simulate mirror node web2 (mirror_server_id = 2) pulling mirrored jobs
        $mirrorJobs = DB::table('sys_datalog')->whereIn('server_id', [7, 2])->pluck('dbtable')->all();
        $this->assertContains('web_domain', $mirrorJobs);
    }
}
