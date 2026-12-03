<?php

namespace Tests\Feature;

use App\Models\IspconfigUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseEnginesTest extends TestCase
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
            $table->integer('db_server')->default(1);
        });

        Schema::create('rivo_database_instances', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('sys_userid')->default(1);
            $table->integer('sys_groupid')->default(1);
            $table->string('sys_perm_user', 5)->default('riud');
            $table->string('sys_perm_group', 5)->default('riud');
            $table->string('sys_perm_other', 5)->default('');
            $table->integer('server_id')->default(1);
            $table->integer('parent_domain_id')->default(0);
            $table->string('engine', 32)->default('mariadb');
            $table->string('name', 128);
            $table->string('username', 128);
            $table->string('password_hash', 255)->default('');
            $table->integer('port')->default(3306);
            $table->integer('certificate_id')->nullable();
            $table->char('require_tls', 1)->default('n');
            $table->char('remote_access', 1)->default('n');
            $table->text('remote_ips')->nullable();
            $table->integer('memory_limit_mb')->default(256);
            $table->string('eviction_policy', 32)->default('allkeys-lru');
            $table->string('pg_extensions', 255)->nullable();
            $table->string('mongo_role', 32)->default('readWrite');
            $table->char('backup_enabled', 1)->default('y');
            $table->char('active', 1)->default('y');
        });
    }

    public function test_side_by_side_mariadb_postgresql_valkey_and_mongodb_instances(): void
    {
        $admin = new IspconfigUser();
        $admin->forceFill(['username' => 'admin', 'typ' => 'admin', 'active' => 1])->save();

        DB::table('server')->insert([
            'server_id' => 1,
            'server_name' => 'db1.rivocp.test',
            'active' => 1,
            'db_server' => 1,
        ]);

        // 1. MariaDB
        $maria = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/database/instances', [
                'server_id' => 1,
                'parent_domain_id' => 10,
                'engine' => 'mariadb',
                'name' => 'shop_sql',
                'username' => 'shop_user',
                'password' => 'StrongDbPass123!',
                'require_tls' => 'y',
            ])
            ->assertCreated()
            ->json('data');

        $this->assertArrayNotHasKey('password_hash', $maria);
        $this->assertSame(3306, $maria['port']);

        // 2. Valkey / Redis running SIDE-BY-SIDE on the SAME website (parent_domain_id = 10)
        $valkey = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/database/instances', [
                'server_id' => 1,
                'parent_domain_id' => 10,
                'engine' => 'valkey',
                'name' => 'shop_cache',
                'username' => 'shop_cache_acl',
                'password' => 'StrongCachePass123!',
                'require_tls' => 'y',
                'memory_limit_mb' => 512,
                'eviction_policy' => 'allkeys-lru',
            ])
            ->assertCreated()
            ->json('data');

        $this->assertSame(6379, $valkey['port']);
        $valkeyConn = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/database/instances/{$valkey['id']}/connection")
            ->assertOk()
            ->json('data');
        $this->assertStringStartsWith('rediss://', $valkeyConn['connection_uri']);
        $this->assertStringContainsString('ACL SETUSER shop_cache_acl', $valkeyConn['provision_statements'][0]);

        // 3. MongoDB running SIDE-BY-SIDE on the SAME website
        $mongo = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/database/instances', [
                'server_id' => 1,
                'parent_domain_id' => 10,
                'engine' => 'mongodb',
                'name' => 'shop_docs',
                'username' => 'shop_mongo',
                'password' => 'StrongMongoPass123!',
                'mongo_role' => 'readWrite',
            ])
            ->assertCreated()
            ->json('data');

        $this->assertSame(27017, $mongo['port']);
        $mongoConn = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/database/instances/{$mongo['id']}/connection")
            ->assertOk()
            ->json('data');
        $this->assertStringStartsWith('mongodb://', $mongoConn['connection_uri']);
        $this->assertStringContainsString('mongodump', $mongoConn['backup_command']);

        // 4. PostgreSQL with extensions
        $pg = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/database/instances', [
                'server_id' => 1,
                'parent_domain_id' => 10,
                'engine' => 'postgresql',
                'name' => 'shop_analytics',
                'username' => 'shop_pg',
                'password' => 'StrongPgPass123!',
                'pg_extensions' => 'uuid-ossp,pgvector',
            ])
            ->assertCreated()
            ->json('data');

        $this->assertSame(5432, $pg['port']);
        $pgConn = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/database/instances/{$pg['id']}/connection")
            ->assertOk()
            ->json('data');
        $this->assertContains('CREATE EXTENSION IF NOT EXISTS "pgvector";', $pgConn['provision_statements']);

        // All 4 engines coexist cleanly on the same site
        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/database/instances')
            ->assertOk()
            ->assertJsonCount(4, 'data');

        // Verify OpenAPI 3.1 spec exposes new Database Instances endpoints
        $spec = $this->get('/docs/api.json')->assertOk()->json();
        $this->assertArrayHasKey('/v1/database/instances', $spec['paths']);
        $this->assertArrayHasKey('/v1/database/instances/{id}/connection', $spec['paths']);
    }
}
