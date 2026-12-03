<?php

namespace Tests\Feature;

use App\Models\IspconfigUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RivoCP\Certificates\Models\Certificate;
use Tests\TestCase;

class FileTransferModuleTest extends TestCase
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
            $table->integer('file_server')->default(1);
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
            $table->char('bind_ftp', 1)->default('y');
            $table->string('fullchain_path', 255)->nullable();
            $table->string('key_path', 255)->nullable();
        });

        Schema::create('rivo_file_transfer_accounts', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('sys_userid')->default(1);
            $table->integer('sys_groupid')->default(1);
            $table->string('sys_perm_user', 5)->default('riud');
            $table->string('sys_perm_group', 5)->default('riud');
            $table->string('sys_perm_other', 5)->default('');
            $table->integer('server_id')->default(1);
            $table->integer('parent_domain_id')->default(0);
            $table->string('protocol', 16)->default('sftp');
            $table->string('username', 64);
            $table->string('password_hash', 255)->default('');
            $table->text('ssh_public_key')->nullable();
            $table->char('password_auth_enabled', 1)->default('y');
            $table->char('require_tls', 1)->default('y');
            $table->integer('certificate_id')->nullable();
            $table->string('chroot_dir', 255);
            $table->integer('quota_mb')->default(-1);
            $table->integer('ul_bandwidth_kb')->default(-1);
            $table->integer('dl_bandwidth_kb')->default(-1);
            $table->text('allowed_ips')->nullable();
            $table->char('active', 1)->default('y');
        });
    }

    public function test_ftps_and_sftp_only_chroot_accounts_and_config_generation(): void
    {
        $admin = new IspconfigUser();
        $admin->forceFill(['username' => 'admin', 'typ' => 'admin', 'active' => 1])->save();

        DB::table('server')->insert([
            'server_id' => 1,
            'server_name' => 'ftp1.rivocp.test',
            'active' => 1,
            'file_server' => 1,
        ]);

        $cert = Certificate::create([
            'server_id' => 1,
            'domain' => 'ftp1.rivocp.test',
            'bind_ftp' => 'y',
            'fullchain_path' => '/etc/rivocp/certs/ftp1.rivocp.test/fullchain.pem',
            'key_path' => '/etc/rivocp/certs/ftp1.rivocp.test/privkey.pem',
        ]);

        // 1. SFTP-only SSH-Key-only account (password auth disabled)
        $sftp = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/ftp/accounts', [
                'server_id' => 1,
                'protocol' => 'sftp',
                'username' => 'deploy_web1',
                'ssh_public_key' => 'ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAITestKey deploy@host',
                'password_auth_enabled' => 'n',
                'chroot_dir' => '/var/www/clients/client1/web1',
            ])
            ->assertCreated()
            ->json('data');

        $this->assertArrayNotHasKey('password_hash', $sftp);

        $sftpCfg = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/ftp/accounts/{$sftp['id']}/config")
            ->assertOk()
            ->json('data');

        $this->assertSame('sftp://deploy_web1@ftp1.rivocp.test:22', $sftpCfg['uris']['sftp']);
        $this->assertStringContainsString('ForceCommand internal-sftp', $sftpCfg['openssh_sftp_block']);
        $this->assertStringContainsString('PasswordAuthentication no', $sftpCfg['openssh_sftp_block']);
        $this->assertNull($sftpCfg['pureftpd_config']);

        // 2. Dual FTPS (TLS=2 + Cert binding) + SFTP account
        $both = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/ftp/accounts', [
                'server_id' => 1,
                'protocol' => 'both',
                'username' => 'media_upload',
                'password' => 'StrongFtpPass123!',
                'require_tls' => 'y',
                'certificate_id' => $cert->id,
                'chroot_dir' => '/var/www/clients/client1/web2',
                'ul_bandwidth_kb' => 5120,
            ])
            ->assertCreated()
            ->json('data');

        $bothCfg = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/ftp/accounts/{$both['id']}/config")
            ->assertOk()
            ->json('data');

        $this->assertSame('ftps://media_upload@ftp1.rivocp.test:21', $bothCfg['uris']['ftps']);
        $this->assertStringContainsString('TLS=2', $bothCfg['pureftpd_config']);
        $this->assertStringContainsString('/etc/rivocp/certs/ftp1.rivocp.test/fullchain.pem', $bothCfg['pureftpd_config']);
        $this->assertStringContainsString('UserUploadBandwidth=5120KB/s', $bothCfg['pureftpd_config']);
        $this->assertStringContainsString('ChrootDirectory /var/www/clients/client1/web2', $bothCfg['openssh_sftp_block']);

        // 3. OpenAPI 3.1 spec exposes new File Transfer endpoints
        $spec = $this->get('/docs/api.json')->assertOk()->json();
        $this->assertArrayHasKey('/v1/ftp/accounts', $spec['paths']);
        $this->assertArrayHasKey('/v1/ftp/accounts/{id}/config', $spec['paths']);
    }
}
