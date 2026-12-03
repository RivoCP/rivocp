<?php

namespace Tests\Feature;

use App\Models\IspconfigUser;
use App\Models\WebDomain;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TenantScopingTest extends TestCase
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
            $table->string('typ', 16)->default('user');
            $table->integer('active')->default(1);
            $table->integer('client_id')->default(0);
            $table->integer('default_group')->default(1);
            $table->string('groups', 255)->default('1');
            $table->string('language', 8)->default('en');
        });

        Schema::create('sys_group', function (Blueprint $table) {
            $table->increments('groupid');
            $table->string('name', 64)->default('');
            $table->integer('client_id')->default(0);
        });

        Schema::create('client', function (Blueprint $table) {
            $table->increments('client_id');
            $table->integer('parent_client_id')->default(0);
            $table->integer('limit_client')->default(0);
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
            $table->char('active', 1)->default('y');
        });
    }

    public function test_clients_only_see_their_own_tenant_records_and_admins_see_all(): void
    {
        $admin = new IspconfigUser();
        $admin->forceFill([
            'username' => 'admin',
            'typ' => 'admin',
            'active' => 1,
            'client_id' => 0,
            'default_group' => 1,
            'groups' => '1',
        ])->save();

        $clientA = new IspconfigUser();
        $clientA->forceFill([
            'username' => 'client_a',
            'typ' => 'user',
            'active' => 1,
            'client_id' => 10,
            'default_group' => 10,
            'groups' => '10',
        ])->save();

        $clientB = new IspconfigUser();
        $clientB->forceFill([
            'username' => 'client_b',
            'typ' => 'user',
            'active' => 1,
            'client_id' => 20,
            'default_group' => 20,
            'groups' => '20',
        ])->save();

        Auth::login($clientA);
        $domainA = WebDomain::create([
            'server_id' => 1,
            'domain' => 'a.rivocp.test',
            'active' => 'y',
        ]);
        $this->assertSame(10, (int) $domainA->sys_groupid);
        $this->assertSame((int) $clientA->userid, (int) $domainA->sys_userid);

        Auth::login($clientB);
        WebDomain::create([
            'server_id' => 1,
            'domain' => 'b.rivocp.test',
            'active' => 'y',
        ]);

        // Client B only sees b.rivocp.test
        $this->assertSame(['b.rivocp.test'], WebDomain::pluck('domain')->all());

        // Client A only sees a.rivocp.test
        Auth::login($clientA);
        $this->assertSame(['a.rivocp.test'], WebDomain::pluck('domain')->all());

        // Admin sees both
        Auth::login($admin);
        $this->assertCount(2, WebDomain::all());
    }
}
