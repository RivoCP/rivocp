<?php

namespace Tests\Feature;

use App\Models\LoginToken;
use App\Models\RivoUser;
use App\Models\WebDomain;
use App\Support\ServerConfigIni;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Stress, Bulk Volume, DoS-Cap & Concurrency Test Suite.
 *
 * Detects bottlenecks, N+1 queries, memory bloat, pagination DoS caps,
 * multi-tenant isolation under load, and single-use token double-spend bugs.
 */
class StressAndPerformanceTest extends TestCase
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
            $t->string('typ', 16)->default('user');
            $t->tinyInteger('active')->default(1);
            $t->unsignedInteger('client_id')->default(0);
            $t->unsignedInteger('default_group')->default(1);
            $t->string('groups', 255)->default('1');
        });

        Schema::create('sys_group', function (Blueprint $t) {
            $t->increments('groupid');
            $t->string('name', 64)->default('');
            $t->unsignedInteger('client_id')->default(0);
        });

        Schema::create('client', function (Blueprint $t) {
            $t->increments('client_id');
            $t->unsignedInteger('parent_client_id')->default(0);
            $t->integer('limit_client')->default(0);
        });

        Schema::create('server', function (Blueprint $t) {
            $t->increments('server_id');
            $t->string('server_name', 255);
            $t->unsignedInteger('mirror_server_id')->default(0);
            $t->unsignedInteger('updated')->default(0);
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

        Schema::create('web_domain', function (Blueprint $t) {
            $t->increments('domain_id');
            $t->unsignedInteger('sys_userid')->default(1);
            $t->unsignedInteger('sys_groupid')->default(1);
            $t->unsignedInteger('server_id')->default(1);
            $t->string('domain', 255);
            $t->string('type', 32)->default('vhost');
            $t->string('active', 1)->default('y');
        });

        Schema::create('rivo_login_tokens', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('sys_user_id');
            $t->string('token_hash', 64)->unique();
            $t->unsignedInteger('created_by')->default(1);
            $t->timestamp('expires_at');
            $t->timestamp('used_at')->nullable();
            $t->timestamps();
        });

        DB::table('server')->insert([
            'server_id' => 1,
            'server_name' => 'stress-node.test',
            'active' => 1,
        ]);

        $this->admin = RivoUser::query()->forceCreate([
            'username' => 'stressadmin',
            'passwort' => 'x',
            'typ' => 'admin',
            'active' => 1,
            'client_id' => 0,
            'default_group' => 1,
            'groups' => '1',
        ]);
    }

    public function test_stress_1000_datalog_jobs_poll_cap_and_full_drain_under_budget(): void
    {
        Sanctum::actingAs($this->admin);

        // Bulk-insert 1,000 pending jobs in chunks
        $now = time();
        $payload = serialize(['old' => [], 'new' => ['domain' => 'stress.example', 'active' => 'y']]);
        for ($chunk = 0; $chunk < 10; $chunk++) {
            $rows = [];
            for ($i = 1; $i <= 100; $i++) {
                $idx = $chunk * 100 + $i;
                $rows[] = [
                    'server_id' => 1,
                    'dbtable' => 'web_domain',
                    'dbidx' => "domain_id:{$idx}",
                    'action' => 'u',
                    'tstamp' => $now,
                    'user' => 'stressadmin',
                    'data' => $payload,
                    'status' => 'pending',
                ];
            }
            DB::table('sys_datalog')->insert($rows);
        }

        $start = microtime(true);
        $seenIds = [];
        $afterId = 0;

        // Request an excessive limit=99999 to verify DoS cap at 100 per page
        for ($batch = 0; $batch < 10; $batch++) {
            $res = $this->getJson("/api/v1/agent/jobs?server_id=1&after_id={$afterId}&limit=99999");
            $res->assertOk();
            $jobs = $res->json('jobs');
            $this->assertCount(100, $jobs, 'Agent jobs endpoint must cap batch size at 100');

            foreach ($jobs as $job) {
                $seenIds[] = $job['datalog_id'];
            }
            $afterId = end($jobs)['datalog_id'];

            // Ack the tail of each batch
            $this->postJson("/api/v1/agent/jobs/{$afterId}/ack", [
                'server_id' => 1,
                'status' => 'ok',
            ])->assertOk();
        }

        $elapsed = microtime(true) - $start;

        // Next poll must return 0 remaining jobs
        $emptyRes = $this->getJson("/api/v1/agent/jobs?server_id=1&after_id={$afterId}");
        $emptyRes->assertOk();
        $this->assertCount(0, $emptyRes->json('jobs'));

        // All 1,000 unique IDs drained with zero duplicates/drops
        $this->assertCount(1000, array_unique($seenIds));
        $this->assertLessThan(3.0, $elapsed, "1,000-job drain took {$elapsed}s (budget: 3.0s)");
    }

    public function test_stress_500_domains_across_20_tenants_zero_leakage_and_fast_scoping(): void
    {
        $tenants = [];
        for ($t = 1; $t <= 20; $t++) {
            $groupId = 100 + $t;
            DB::table('client')->insert(['client_id' => $t, 'parent_client_id' => 0, 'limit_client' => 0]);
            DB::table('sys_group')->insert(['groupid' => $groupId, 'name' => "client{$t}", 'client_id' => $t]);

            $tenants[$t] = RivoUser::query()->forceCreate([
                'username' => "tenant{$t}",
                'passwort' => 'x',
                'typ' => 'user',
                'active' => 1,
                'client_id' => $t,
                'default_group' => $groupId,
                'groups' => (string) $groupId,
            ]);

            $rows = [];
            for ($d = 1; $d <= 25; $d++) {
                $rows[] = [
                    'sys_userid' => $tenants[$t]->userid,
                    'sys_groupid' => $groupId,
                    'server_id' => 1,
                    'domain' => "site{$d}.tenant{$t}.test",
                    'type' => 'vhost',
                    'active' => 'y',
                ];
            }
            DB::table('web_domain')->insert($rows);
        }

        $start = microtime(true);

        foreach ($tenants as $t => $user) {
            $groupIds = $user->accessibleGroupIds();
            $domains = WebDomain::query()
                ->whereIn('sys_groupid', $groupIds)
                ->pluck('domain')
                ->all();

            $this->assertCount(25, $domains);
            foreach ($domains as $domain) {
                $this->assertStringEndsWith(".tenant{$t}.test", $domain, "Cross-tenant leak detected for tenant {$t}!");
            }
        }

        $elapsed = microtime(true) - $start;
        $this->assertLessThan(1.0, $elapsed, "20-tenant x 500-domain scoping check took {$elapsed}s (budget: 1.0s)");
    }

    public function test_stress_2500_key_server_config_ini_lossless_merge_under_250ms(): void
    {
        $lines = [];
        for ($s = 1; $s <= 50; $s++) {
            $lines[] = "[section_{$s}]";
            for ($k = 1; $k <= 50; $k++) {
                $lines[] = "key_{$k}=value_{$s}_{$k}";
            }
            $lines[] = '';
        }
        $raw = implode("\n", $lines);

        $updates = [];
        for ($s = 1; $s <= 10; $s++) {
            for ($k = 1; $k <= 10; $k++) {
                $updates["section_{$s}"]["key_{$k}"] = "updated_{$s}_{$k}";
            }
        }

        $start = microtime(true);
        $merged = ServerConfigIni::merge($raw, $updates);
        $reparsed = ServerConfigIni::parse($merged);
        $elapsed = microtime(true) - $start;

        $this->assertCount(50, $reparsed);
        $this->assertSame('updated_10_10', $reparsed['section_10']['key_10']);
        $this->assertSame('value_50_50', $reparsed['section_50']['key_50']);
        $this->assertLessThan(0.25, $elapsed, "2,500-key INI merge+parse took {$elapsed}s (budget: 0.25s)");
    }

    public function test_stress_one_time_login_token_burst_replay_allows_strictly_one_use_per_token(): void
    {
        // Temporarily bypass route throttle middleware to stress-test 100 burst requests against atomic token claim
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);

        $tokens = [];
        for ($i = 0; $i < 50; $i++) {
            $plain = bin2hex(random_bytes(32));
            LoginToken::query()->create([
                'sys_user_id' => $this->admin->userid,
                'token_hash' => hash('sha256', $plain),
                'created_by' => $this->admin->userid,
                'expires_at' => now()->addMinutes(5),
            ]);
            $tokens[] = $plain;
        }

        $accepted = 0;
        $rejected = 0;

        foreach ($tokens as $plain) {
            $first = $this->get("/admin/login/token/{$plain}");
            $second = $this->get("/admin/login/token/{$plain}");

            if ($first->status() === 302) {
                $accepted++;
            }
            if ($second->status() === 403) {
                $rejected++;
            }
        }

        $this->assertSame(50, $accepted);
        $this->assertSame(50, $rejected);
    }
}
