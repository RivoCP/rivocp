<?php

namespace Tests\Feature;

use App\Models\NodeApp;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NodeAppsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('rivo_node_apps', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('sys_userid')->default(1);
            $t->integer('sys_groupid')->default(1);
            $t->string('sys_perm_user', 5)->default('riud');
            $t->string('sys_perm_group', 5)->default('riud');
            $t->string('sys_perm_other', 5)->default('');
            $t->integer('server_id')->default(1);
            $t->string('app_name', 64);
            $t->string('domain', 255);
            $t->string('node_version', 16)->default('22');
            $t->string('app_root', 255)->default('');
            $t->string('git_repo', 255)->nullable();
            $t->string('git_branch', 64)->default('main');
            $t->string('build_command', 255)->default('npm ci && npm run build');
            $t->string('start_command', 255)->default('npm start');
            $t->integer('listen_port')->default(3001);
            $t->text('env_vars_encrypted')->nullable();
            $t->string('ssl_enabled', 1)->default('y');
            $t->string('active', 1)->default('y');
            $t->string('status', 24)->default('pending');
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

    public function test_node_app_allocates_ports_encrypts_env_and_records_datalog(): void
    {
        $this->assertSame(3001, NodeApp::nextAvailablePort(1));

        $app = NodeApp::withoutGlobalScopes()->create([
            'server_id' => 1,
            'app_name' => 'rivocp-docs',
            'domain' => 'docs.drloki.fun',
            'node_version' => '22',
            'app_root' => '/var/www/node-apps/rivocp-docs',
            'listen_port' => NodeApp::nextAvailablePort(1),
        ]);
        $app->setPlainEnvVars("NODE_ENV=production\nSECRET_KEY=topsecret123");
        $app->save();

        $this->assertSame(3002, NodeApp::nextAvailablePort(1));
        $this->assertArrayNotHasKey('env_vars_encrypted', $app->fresh()->toArray());
        $this->assertStringContainsString('SECRET_KEY=topsecret123', $app->fresh()->getDecryptedEnvVars());
        $this->assertTrue(DB::table('sys_datalog')->where('dbtable', 'rivo_node_apps')->exists());
    }
}
