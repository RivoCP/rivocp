<?php

namespace Tests\Feature;

use App\Models\IspconfigUser;
use App\Models\MailDomain;
use App\Models\MailUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RivoCP\Certificates\Models\Certificate;
use Tests\TestCase;

class CertificatesAndModernMailTest extends TestCase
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

        Schema::create('sys_user', function (Blueprint $table) {
            $table->increments('userid');
            $table->string('username', 64);
            $table->string('passwort', 255)->default('');
            $table->string('typ', 16)->default('admin');
            $table->integer('active')->default(1);
            $table->integer('client_id')->default(0);
            $table->integer('default_group')->default(1);
            $table->string('groups', 255)->default('1');
            $table->string('language', 8)->default('en');
        });

        Schema::create('server', function (Blueprint $table) {
            $table->increments('server_id');
            $table->string('server_name', 255);
            $table->integer('active')->default(1);
            $table->integer('mail_server')->default(1);
            $table->text('config')->nullable();
        });

        Schema::create('rivo_certificates', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('sys_userid')->default(1);
            $table->integer('sys_groupid')->default(1);
            $table->string('sys_perm_user', 5)->default('riud');
            $table->string('sys_perm_group', 5)->default('riud');
            $table->string('sys_perm_other', 5)->default('');
            $table->integer('server_id')->default(1);
            $table->string('domain', 255);
            $table->text('san_domains')->nullable();
            $table->string('acme_provider', 32)->default('letsencrypt');
            $table->string('challenge_type', 16)->default('http-01');
            $table->string('dns_provider', 64)->nullable();
            $table->string('key_type', 16)->default('ec-256');
            $table->char('bind_web', 1)->default('y');
            $table->char('bind_mail', 1)->default('n');
            $table->char('bind_ftp', 1)->default('n');
            $table->char('auto_renew', 1)->default('y');
            $table->string('status', 32)->default('pending');
            $table->string('cert_path', 255)->nullable();
            $table->string('key_path', 255)->nullable();
            $table->string('fullchain_path', 255)->nullable();
            $table->string('tlsa_spki_sha256', 64)->nullable();
        });

        Schema::create('mail_domain', function (Blueprint $table) {
            $table->increments('domain_id');
            $table->integer('sys_userid')->default(1);
            $table->integer('sys_groupid')->default(1);
            $table->string('sys_perm_user', 5)->default('riud');
            $table->string('sys_perm_group', 5)->default('riud');
            $table->string('sys_perm_other', 5)->default('');
            $table->integer('server_id')->default(1);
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
            $table->integer('server_id')->default(1);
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

        Schema::create('rivo_mail_domain_security', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('sys_userid')->default(1);
            $table->integer('sys_groupid')->default(1);
            $table->string('sys_perm_user', 5)->default('riud');
            $table->string('sys_perm_group', 5)->default('riud');
            $table->string('sys_perm_other', 5)->default('');
            $table->integer('mail_domain_id');
            $table->string('mail_engine', 32)->default('postfix_dovecot');
            $table->integer('certificate_id')->nullable();
            $table->string('dkim_algo', 16)->default('dual');
            $table->string('dkim_ed25519_selector', 64)->default('ed25519');
            $table->char('arc_enabled', 1)->default('y');
            $table->string('mta_sts_mode', 16)->default('testing');
            $table->integer('mta_sts_max_age')->default(604800);
            $table->string('tls_rpt_email', 255)->nullable();
            $table->char('dane_enabled', 1)->default('n');
            $table->string('bimi_svg_url', 255)->nullable();
            $table->string('bimi_vmc_url', 255)->nullable();
            $table->char('fts_enabled', 1)->default('y');
            $table->char('jmap_enabled', 1)->default('n');
            $table->char('caldav_enabled', 1)->default('n');
        });

        Schema::create('rivo_mail_app_passwords', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('sys_userid')->default(1);
            $table->integer('sys_groupid')->default(1);
            $table->string('sys_perm_user', 5)->default('riud');
            $table->string('sys_perm_group', 5)->default('riud');
            $table->string('sys_perm_other', 5)->default('');
            $table->integer('mailuser_id');
            $table->string('label', 128);
            $table->string('scopes', 255)->default('imap,smtp');
            $table->string('password_hash', 255);
            $table->char('active', 1)->default('y');
            $table->dateTime('last_used_at')->nullable();
            $table->dateTime('expires_at')->nullable();
        });
    }

    public function test_shared_ptr_certificate_modern_mail_dns_and_app_passwords(): void
    {
        $admin = new IspconfigUser();
        $admin->forceFill(['username' => 'admin', 'typ' => 'admin', 'active' => 1])->save();

        // Central Mail Server with ONE PTR hostname (mx1.rivocp.com)
        DB::table('server')->insert([
            'server_id' => 1,
            'server_name' => 'mx1.rivocp.com',
            'active' => 1,
            'mail_server' => 1,
        ]);

        // 1. Create shared ACME certificate bound to Web + Mail + FTP
        $cert = Certificate::create([
            'server_id' => 1,
            'domain' => 'mx1.rivocp.com',
            'acme_provider' => 'letsencrypt',
            'challenge_type' => 'dns-01',
            'dns_provider' => 'dns_cf',
            'key_type' => 'ec-256',
            'bind_web' => 'y',
            'bind_mail' => 'y',
            'bind_ftp' => 'y',
            'tlsa_spki_sha256' => str_repeat('ab', 32),
        ]);

        $acmeResp = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/certificates/{$cert->id}/acme-commands")
            ->assertOk()
            ->json('data');

        $this->assertSame(['web', 'mail', 'ftp'], $acmeResp['bound_services']);
        $this->assertStringContainsString('--dns', $acmeResp['issue_command']);
        $this->assertStringContainsString('dns_cf', $acmeResp['issue_command']);
        $this->assertStringContainsString('postfix', $acmeResp['install_command']);
        $this->assertStringContainsString('dovecot', $acmeResp['install_command']);
        $this->assertStringContainsString('pure-ftpd', $acmeResp['install_command']);
        $this->assertSame('_25._tcp.mx1.rivocp.com.', $acmeResp['dane_tlsa']['name']);

        // 2. Two customer mail domains share the SINGLE central PTR (mx1.rivocp.com)
        $alpha = MailDomain::create(['server_id' => 1, 'domain' => 'alpha.example', 'active' => 'y']);
        $beta = MailDomain::create(['server_id' => 1, 'domain' => 'beta.example', 'active' => 'y']);

        foreach ([$alpha, $beta] as $domain) {
            $dns = $this->actingAs($admin, 'sanctum')
                ->getJson("/api/v1/mail/domains/{$domain->domain_id}/security-dns")
                ->assertOk()
                ->json('data');

            $this->assertSame('mx1.rivocp.com', $dns['mail_server_ptr']);
            $this->assertStringContainsString('mx: mx1.rivocp.com', $dns['mta_sts_policy']);
            $this->assertSame('_25._tcp.mx1.rivocp.com.', $dns['shared_ptr_dane_tlsa']['name']);
        }

        // 3. Issue & revoke scoped App Password on a mailbox
        $mailbox = MailUser::create([
            'server_id' => 1,
            'email' => 'ceo@alpha.example',
            'password' => 'MailboxPass123!',
        ]);

        $appPwResp = $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/mail/users/{$mailbox->mailuser_id}/app-passwords", [
                'label' => 'Thunderbird Laptop',
                'scopes' => 'imap,smtp,caldav',
            ])
            ->assertCreated()
            ->json();

        $this->assertNotEmpty($appPwResp['plain_password']);
        $this->assertArrayNotHasKey('password_hash', $appPwResp['data']);
        $this->assertSame('imap,smtp,caldav', $appPwResp['data']['scopes']);

        // Verify OpenAPI 3.1 spec exposes Certificates + Modern Mail endpoints
        $spec = $this->get('/docs/api.json')->assertOk()->json();
        $this->assertArrayHasKey('/v1/certificates', $spec['paths']);
        $this->assertArrayHasKey('/v1/mail/domains/{id}/security', $spec['paths']);
        $this->assertArrayHasKey('/v1/mail/domains/{id}/security-dns', $spec['paths']);
        $this->assertArrayHasKey('/v1/mail/users/{mailuserId}/app-passwords', $spec['paths']);
    }
}
