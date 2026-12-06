<?php

namespace Tests\Feature;

use App\Models\RivoUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Multi-Server Cluster Topology, Mirror Replication & Telemetry Isolation Test Suite.
 *
 * Simulates a 4-node RivoCP cluster:
 * - Node 1: Master Control Plane (DB + Panel)
 * - Node 2: Dedicated Web Slave
 * - Node 3: Web Mirror Slave (mirror_server_id = 2)
 * - Node 4: Dedicated Mail Slave
 */
class MultiServerAgentTopologyTest extends TestCase
{
    private RivoUser $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('sys_user', function (Blueprint $t) {
            $t->increments('userid');
            $t->string('username', 64);
            $t->string('passwort', 255)->default('');
            $t->string('typ', 16)->default('admin');
            $t->tinyInteger('active')->default(1);
            $t->unsignedInteger('client_id')->default(0);
            $t->unsignedInteger('default_group')->default(1);
            $t->string('groups', 255)->default('1');
        });

        Schema::create('server', function (Blueprint $t) {
            $t->increments('server_id');
            $t->string('server_name', 255);
            $t->unsignedInteger('mirror_server_id')->default(0);
            $t->unsignedInteger('updated')->default(0);
            $t->tinyInteger('web_server')->default(0);
            $t->tinyInteger('mail_server')->default(0);
            $t->tinyInteger('dns_server')->default(0);
            $t->tinyInteger('db_server')->default(0);
            $t->tinyInteger('active')->default(1);
        });

        Schema::create('sys_datalog', function (Blueprint $t) {
            $t->increments('datalog_id');
            $t->unsignedInteger('server_id')->default(1);
            $t->string('dbtable', 64);
            $t->string('dbidx', 64);
            $t->string('action', 4);
            $t->unsignedInteger('tstamp')->default(0);
            $t->string('user', 64)->default('admin');
            $t->longText('data')->nullable();
            $t->string('status', 32)->default('pending');
            $t->text('error')->nullable();
        });

        Schema::create('sys_log', function (Blueprint $t) {
            $t->increments('syslog_id');
            $t->unsignedInteger('server_id')->default(1);
            $t->unsignedInteger('datalog_id')->default(0);
            $t->unsignedInteger('loglevel')->default(0);
            $t->unsignedInteger('tstamp')->default(0);
            $t->text('message')->nullable();
        });

        Schema::create('monitor_data', function (Blueprint $t) {
            $t->unsignedInteger('server_id');
            $t->string('type', 64);
            $t->unsignedInteger('created')->default(0);
            $t->longText('data')->nullable();
            $t->string('state', 16)->default('ok');
        });

        Schema::create('rivo_cluster_migrations', function (Blueprint $t) {
            $t->increments('id');
            $t->string('resource_type', 32);
            $t->unsignedInteger('resource_id');
            $t->string('resource_label', 255);
            $t->unsignedInteger('source_server_id');
            $t->unsignedInteger('target_server_id');
            $t->string('status', 32)->default('queued');
            $t->unsignedInteger('progress_percent')->default(0);
            $t->unsignedInteger('requested_by')->default(1);
            $t->timestamps();
        });

        Schema::create('sys_remoteaction', function (Blueprint $t) {
            $t->increments('action_id');
            $t->unsignedInteger('server_id');
            $t->unsignedInteger('tstamp');
            $t->string('action_type', 64);
            $t->text('action_param')->nullable();
            $t->string('action_state', 32)->default('pending');
            $t->text('response')->nullable();
        });

        // Seed 4-node cluster
        DB::table('server')->insert([
            ['server_id' => 1, 'server_name' => 'master.cluster.test', 'mirror_server_id' => 0, 'updated' => 0, 'web_server' => 0, 'mail_server' => 0, 'dns_server' => 1, 'db_server' => 1, 'active' => 1],
            ['server_id' => 2, 'server_name' => 'web1.cluster.test', 'mirror_server_id' => 0, 'updated' => 0, 'web_server' => 1, 'mail_server' => 0, 'dns_server' => 0, 'db_server' => 0, 'active' => 1],
            ['server_id' => 3, 'server_name' => 'web2-mirror.cluster.test', 'mirror_server_id' => 2, 'updated' => 0, 'web_server' => 1, 'mail_server' => 0, 'dns_server' => 0, 'db_server' => 0, 'active' => 1],
            ['server_id' => 4, 'server_name' => 'mail1.cluster.test', 'mirror_server_id' => 0, 'updated' => 0, 'web_server' => 0, 'mail_server' => 1, 'dns_server' => 0, 'db_server' => 0, 'active' => 1],
        ]);

        $this->admin = RivoUser::query()->forceCreate([
            'username' => 'clusteradmin',
            'passwort' => 'x',
            'typ' => 'admin',
            'active' => 1,
            'client_id' => 0,
            'default_group' => 1,
            'groups' => '1',
        ]);
    }

    public function test_multiserver_job_routing_isolation_mirror_replication_and_independent_cursors(): void
    {
        Sanctum::actingAs($this->admin);

        $now = time();
        $empty = serialize(['old' => [], 'new' => ['ok' => 'y']]);

        // Job 1: Global broadcast (server_id = 0) -> ALL nodes must receive it
        $globalId = DB::table('sys_datalog')->insertGetId([
            'server_id' => 0, 'dbtable' => 'server_php', 'dbidx' => 'server_php_id:1', 'action' => 'u', 'tstamp' => $now, 'user' => 'admin', 'data' => $empty, 'status' => 'pending',
        ]);
        // Job 2: Web Slave (server_id = 2) -> Node 2 AND Mirror Node 3 receive it; Node 4 does NOT
        $webId = DB::table('sys_datalog')->insertGetId([
            'server_id' => 2, 'dbtable' => 'web_domain', 'dbidx' => 'domain_id:10', 'action' => 'i', 'tstamp' => $now, 'user' => 'admin', 'data' => $empty, 'status' => 'pending',
        ]);
        // Job 3: Mail Slave (server_id = 4) -> ONLY Node 4 receives it
        $mailId = DB::table('sys_datalog')->insertGetId([
            'server_id' => 4, 'dbtable' => 'mail_domain', 'dbidx' => 'domain_id:20', 'action' => 'i', 'tstamp' => $now, 'user' => 'admin', 'data' => $empty, 'status' => 'pending',
        ]);

        // Node 2 (web1) sees Global + Web, NOT Mail
        $web1Jobs = collect($this->getJson('/api/v1/agent/jobs?server_id=2')->assertOk()->json('jobs'))->pluck('datalog_id')->all();
        $this->assertSame([$globalId, $webId], $web1Jobs);

        // Node 3 (web2-mirror of Node 2) ALSO sees Global + Web, NOT Mail
        $web2MirrorJobs = collect($this->getJson('/api/v1/agent/jobs?server_id=3')->assertOk()->json('jobs'))->pluck('datalog_id')->all();
        $this->assertSame([$globalId, $webId], $web2MirrorJobs);

        // Node 4 (mail1) sees Global + Mail, NOT Web
        $mail1Jobs = collect($this->getJson('/api/v1/agent/jobs?server_id=4')->assertOk()->json('jobs'))->pluck('datalog_id')->all();
        $this->assertSame([$globalId, $mailId], $mail1Jobs);

        // Node 2 acknowledges Web job -> Node 2 cursor advances, but Mirror Node 3 still has pending jobs!
        $this->postJson("/api/v1/agent/jobs/{$webId}/ack", ['server_id' => 2, 'status' => 'ok'])->assertOk();

        $this->assertSame([], $this->getJson('/api/v1/agent/jobs?server_id=2')->assertOk()->json('jobs'));
        $mirrorRemaining = collect($this->getJson('/api/v1/agent/jobs?server_id=3')->assertOk()->json('jobs'))->pluck('datalog_id')->all();
        $this->assertSame([$globalId, $webId], $mirrorRemaining, 'Mirror node must maintain its own independent cursor!');

        // Once Mirror Node 3 acknowledges, its queue drains too
        $this->postJson("/api/v1/agent/jobs/{$webId}/ack", ['server_id' => 3, 'status' => 'ok'])->assertOk();
        $this->assertSame([], $this->getJson('/api/v1/agent/jobs?server_id=3')->assertOk()->json('jobs'));
    }

    public function test_multiserver_telemetry_ingestion_is_strictly_isolated_per_node(): void
    {
        Sanctum::actingAs($this->admin);

        foreach ([1 => '0.15', 2 => '1.42', 3 => '0.88', 4 => '0.33'] as $serverId => $load) {
            $this->postJson('/api/v1/agent/monitor', [
                'server_id' => $serverId,
                'load_1' => (float) $load,
                'os_name' => "NodeOS-{$serverId}",
                'mem_total_bytes' => $serverId * 1024 * 1024 * 1024,
            ])->assertOk()->assertJson(['ingested' => true, 'server_id' => $serverId]);
        }

        // Verify each server has its own untouched monitor_data
        foreach ([1 => '0.15', 2 => '1.42', 3 => '0.88', 4 => '0.33'] as $serverId => $expectedLoad) {
            $row = DB::table('monitor_data')
                ->where('server_id', $serverId)
                ->where('type', 'server_load')
                ->first();
            $this->assertNotNull($row);
            $decoded = unserialize((string) $row->data, ['allowed_classes' => false]);
            $this->assertSame($expectedLoad, (string) $decoded['load_1']);
        }
    }

    public function test_multiserver_live_migration_queues_remoteaction_on_target_node_and_blocks_same_node(): void
    {
        Sanctum::actingAs($this->admin);

        // Same source & target must fail validation (422)
        $this->postJson('/api/v1/operations/migrations', [
            'resource_type' => 'web_domain',
            'resource_id' => 10,
            'resource_label' => 'example.com',
            'source_server_id' => 2,
            'target_server_id' => 2,
        ])->assertStatus(422);

        // Valid migration from Node 2 -> Node 3 queues remoteaction strictly for Node 3
        $res = $this->postJson('/api/v1/operations/migrations', [
            'resource_type' => 'web_domain',
            'resource_id' => 10,
            'resource_label' => 'example.com',
            'source_server_id' => 2,
            'target_server_id' => 3,
        ])->assertStatus(201);

        $migrationId = $res->json('data.id');
        $remoteAction = DB::table('sys_remoteaction')
            ->where('action_type', 'rivo_cluster_migrate')
            ->first();

        $this->assertNotNull($remoteAction);
        $this->assertSame(3, (int) $remoteAction->server_id);
        $this->assertStringContainsString((string) $migrationId, (string) $remoteAction->action_param);
    }
}
