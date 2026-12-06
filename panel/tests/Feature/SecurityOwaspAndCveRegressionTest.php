<?php

namespace Tests\Feature;

use App\Models\DockerStack;
use App\Models\IntegratedService;
use App\Models\LoginToken;
use App\Models\RivoUser;
use App\Services\IntegratedServiceSso;
use App\Support\ServerConfigIni;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * OWASP Top 10 & Known CVE / Vulnerability Regression Test Suite.
 *
 * Covers:
 * - A01 Broken Access Control (BFLA across all Admin API & NGINX auth_request endpoints)
 * - A02 Cryptographic & Token Security (One-Time Login replay, HMAC-SHA256 webhooks, SSRF URL schemes, hidden secrets)
 * - A03 Injection (SQLi, PHP Object Injection / unserialize CVE class, INI newline injection)
 * - A04 / A07 Rate Limiting & Auth Hardening (Brute-force 429 throttling, TOTP bypass prevention)
 * - A05 Security Headers (nosniff, SAMEORIGIN, Referrer-Policy, Permissions-Policy)
 */
class SecurityOwaspAndCveRegressionTest extends TestCase
{
    private RivoUser $admin;

    private RivoUser $regularUser;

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
            $t->string('email', 255)->default('');
            $t->string('display_name', 128)->default('');
            $t->string('passwort', 255)->default('');
            $t->string('typ', 16)->default('user');
            $t->tinyInteger('active')->default(1);
            $t->unsignedInteger('client_id')->default(0);
            $t->unsignedInteger('default_group')->default(1);
            $t->string('groups', 255)->default('1');
            $t->string('language', 8)->default('en');
            $t->string('otp_type', 16)->default('none');
            $t->text('otp_data')->nullable();
        });

        Schema::create('personal_access_tokens', function (Blueprint $t) {
            $t->id();
            $t->morphs('tokenable');
            $t->string('name');
            $t->string('token', 64)->unique();
            $t->text('abilities')->nullable();
            $t->timestamp('last_used_at')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->timestamps();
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
            $t->string('session_id', 64)->default('');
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

        Schema::create('rivo_docker_stacks', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('server_id')->default(1);
            $t->string('stack_name', 128)->unique();
            $t->string('git_branch', 64)->default('main');
            $t->text('webhook_secret_encrypted')->nullable();
            $t->string('desired_state', 32)->default('running');
            $t->string('status', 32)->default('running');
            $t->timestamps();
        });

        DB::table('server')->insert([
            'server_id' => 1,
            'server_name' => 'node1.test',
            'active' => 1,
        ]);

        $this->admin = RivoUser::query()->forceCreate([
            'username' => 'secadmin',
            'email' => 'secadmin@example.test',
            'passwort' => Hash::make('AdminPass!12345'),
            'typ' => 'admin',
            'active' => 1,
            'client_id' => 0,
            'default_group' => 1,
            'groups' => '1',
            'otp_type' => 'none',
        ]);

        $this->regularUser = RivoUser::query()->forceCreate([
            'username' => 'clientuser',
            'email' => 'client@example.test',
            'passwort' => Hash::make('ClientPass!12345'),
            'typ' => 'user',
            'active' => 1,
            'client_id' => 42,
            'default_group' => 42,
            'groups' => '42',
            'otp_type' => 'none',
        ]);
    }

    public function test_a01_non_admin_user_is_blocked_from_all_admin_api_endpoints(): void
    {
        Sanctum::actingAs($this->regularUser);

        $adminOnlyEndpoints = [
            ['GET', '/api/v1/agent/jobs'],
            ['POST', '/api/v1/agent/jobs/1/ack', ['server_id' => 1, 'status' => 'ok']],
            ['POST', '/api/v1/agent/monitor', ['server_id' => 1]],
            ['POST', '/api/v1/agent/security-audits/1', ['status' => 'completed']],
            ['GET', '/api/v1/monitor/datalog'],
            ['GET', '/api/v1/monitor/logs'],
            ['GET', '/api/v1/operations/servers'],
            ['PUT', '/api/v1/operations/servers/1', ['graceful_reload_web' => 'y']],
            ['GET', '/api/v1/operations/mail-hardening'],
            ['GET', '/api/v1/operations/backup-targets'],
            ['GET', '/api/v1/operations/migrations'],
            ['GET', '/api/v1/extensions'],
            ['POST', '/api/v1/extensions/sync'],
            ['GET', '/api/v1/clients'],
        ];

        foreach ($adminOnlyEndpoints as $entry) {
            $method = $entry[0];
            $uri = $entry[1];
            $payload = $entry[2] ?? [];

            $res = $this->json($method, $uri, $payload);
            $res->assertStatus(403, "Expected 403 for non-admin on {$method} {$uri}, got {$res->status()}");
        }
    }

    public function test_a01_internal_admin_auth_gate_enforces_admin_role(): void
    {
        // Unauthenticated -> 403
        $this->get('/_internal/admin-auth')->assertStatus(403);

        // Regular client user -> 403
        $this->actingAs($this->regularUser)
            ->get('/_internal/admin-auth')
            ->assertStatus(403);

        // Admin -> 204 No Content
        $this->actingAs($this->admin)
            ->get('/_internal/admin-auth')
            ->assertStatus(204);
    }

    public function test_a02_one_time_login_token_rejects_invalid_expired_and_replayed_tokens(): void
    {
        // Invalid format / path traversal / SQLi attempts
        $this->get('/admin/login/token/not-a-valid-hex-token')->assertStatus(403);
        $this->get('/admin/login/token/' . str_repeat('z', 64))->assertStatus(403);

        // Expired token
        $expiredPlain = bin2hex(random_bytes(32));
        LoginToken::query()->create([
            'sys_user_id' => $this->admin->userid,
            'token_hash' => hash('sha256', $expiredPlain),
            'created_by' => $this->admin->userid,
            'expires_at' => now()->subMinute(),
        ]);
        $this->get("/admin/login/token/{$expiredPlain}")->assertStatus(403);

        // Valid single-use token succeeds once, then replay MUST fail with 403
        $validPlain = bin2hex(random_bytes(32));
        LoginToken::query()->create([
            'sys_user_id' => $this->admin->userid,
            'token_hash' => hash('sha256', $validPlain),
            'created_by' => $this->admin->userid,
            'expires_at' => now()->addMinutes(5),
        ]);

        $this->get("/admin/login/token/{$validPlain}")->assertRedirect('/admin');
        $this->get("/admin/login/token/{$validPlain}")->assertStatus(403);
    }

    public function test_a02_github_webhook_rejects_missing_forged_and_empty_hmac_signatures(): void
    {
        $stack = DockerStack::query()->create([
            'server_id' => 1,
            'stack_name' => 'prod-app',
            'git_branch' => 'main',
            'webhook_secret_encrypted' => Crypt::encryptString('super-secret-webhook-key-99'),
            'desired_state' => 'running',
            'status' => 'running',
        ]);

        $body = json_encode(['ref' => 'refs/heads/main']);

        // Missing signature
        $this->call('POST', '/api/v1/webhooks/github/docker/prod-app', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], $body)->assertStatus(403);

        // Forged signature
        $this->call('POST', '/api/v1/webhooks/github/docker/prod-app', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256=' . str_repeat('0', 64),
        ], $body)->assertStatus(403);

        // Valid HMAC-SHA256 signature succeeds
        $validSig = 'sha256=' . hash_hmac('sha256', $body, 'super-secret-webhook-key-99');
        $this->call('POST', '/api/v1/webhooks/github/docker/prod-app', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => $validSig,
        ], $body)->assertStatus(200)->assertJson(['queued' => true]);
    }

    public function test_a02_sso_rejects_ssrf_schemes_non_admin_beszel_and_tampered_payloads(): void
    {
        $sso = app(IntegratedServiceSso::class);

        $svc = new IntegratedService([
            'service_key' => 'beszel',
            'base_url' => 'javascript:alert(1)',
            'enabled' => 'y',
        ]);
        $svc->setPlainSecret(bin2hex(random_bytes(32)));

        // Non-admin blocked from Beszel SSO
        try {
            $sso->issueBeszelSsoUrl($svc, $this->regularUser);
            $this->fail('Expected AuthorizationException for non-admin Beszel SSO');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        // SSRF / XSS scheme blocked
        try {
            $sso->issueBeszelSsoUrl($svc, $this->admin);
            $this->fail('Expected InvalidArgumentException for javascript: scheme');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }

        // Tampered payload rejected
        $secret = bin2hex(random_bytes(32));
        $payload = rtrim(strtr(base64_encode(json_encode(['svc' => 'beszel', 'exp' => time() + 60])), '+/', '-_'), '=');
        $sig = hash_hmac('sha256', $payload, $secret);
        $this->assertNotNull($sso->verifySignedPayload($payload, $sig, $secret));
        $this->assertNull($sso->verifySignedPayload($payload . 'A', $sig, $secret));
        $this->assertNull($sso->verifySignedPayload($payload, str_repeat('a', 64), $secret));
    }

    public function test_a02_user_model_never_serializes_password_or_otp_secrets(): void
    {
        $this->admin->otp_data = json_encode(['secret' => 'TOPSECRETBASE32']);
        $arr = $this->admin->toArray();

        $this->assertArrayNotHasKey('passwort', $arr);
        $this->assertArrayNotHasKey('otp_data', $arr);
    }

    public function test_a03_php_object_injection_in_datalog_unserialize_is_neutralized(): void
    {
        Sanctum::actingAs($this->admin);

        // Crafted PHP Object Injection payload (CVE class: unsafe unserialize)
        $maliciousSerialized = 'a:2:{s:3:"old";a:0:{}s:3:"new";O:8:"stdClass":1:{s:4:"evil";s:5:"pwned";}}';

        DB::table('sys_datalog')->insert([
            'server_id' => 1,
            'dbtable' => 'web_domain',
            'dbidx' => 'domain_id:1',
            'action' => 'u',
            'tstamp' => time(),
            'user' => 'attacker',
            'data' => $maliciousSerialized,
            'status' => 'pending',
        ]);

        $res = $this->getJson('/api/v1/agent/jobs?server_id=1');
        $res->assertOk();
        $jobs = $res->json('jobs');
        $this->assertCount(1, $jobs);
        // Because allowed_classes => false yields __PHP_Incomplete_Class, is_array($decoded['new']) is false -> safe empty object
        $this->assertSame([], $jobs[0]['new']);
    }

    public function test_a03_ini_newline_injection_cannot_create_rogue_sections(): void
    {
        $raw = "[server]\nip_address=127.0.0.1\n";
        $merged = ServerConfigIni::merge($raw, [
            'server' => [
                'ip_address' => "127.0.0.1\r\n[evil]\nbackdoor=y",
            ],
        ]);

        $parsed = ServerConfigIni::parse($merged);
        $this->assertArrayNotHasKey('evil', $parsed);
        $this->assertStringNotContainsString("\n[evil]", $merged);
    }

    public function test_a03_sql_injection_payloads_cannot_bypass_api_auth(): void
    {
        $this->postJson('/api/v1/auth/token', [
            'username' => "' OR 1=1 --",
            'password' => "' OR '1'='1",
        ])->assertStatus(422);
    }

    public function test_a07_totp_enabled_user_cannot_bypass_2fa_via_token_endpoint(): void
    {
        $totpUser = RivoUser::query()->forceCreate([
            'username' => 'totpadmin',
            'passwort' => Hash::make('StrongPass!12345'),
            'typ' => 'admin',
            'active' => 1,
            'otp_type' => 'totp',
        ]);

        $this->postJson('/api/v1/auth/token', [
            'username' => $totpUser->username,
            'password' => 'StrongPass!12345',
        ])->assertStatus(422);
    }

    public function test_a07_auth_token_endpoint_is_rate_limited_against_brute_force(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/auth/token', [
                'username' => 'secadmin',
                'password' => 'WrongPassword' . $i,
            ])->assertStatus(422);
        }

        // 11th rapid attempt must be throttled with 429 Too Many Requests
        $this->postJson('/api/v1/auth/token', [
            'username' => 'secadmin',
            'password' => 'WrongPassword10',
        ])->assertStatus(429);
    }

    public function test_a05_security_headers_are_present_on_responses(): void
    {
        $res = $this->get('/_internal/admin-auth');

        $res->assertHeader('X-Content-Type-Options', 'nosniff');
        $res->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $res->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $res->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
    }
}
