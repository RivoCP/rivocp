<?php

namespace Tests\Feature;

use App\Models\TurnstileSetting;
use App\Services\TurnstileService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DynamicTwoFactorAndTurnstileTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('rivo_turnstile_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('enabled', 1)->default('n');
            $table->string('site_key', 128)->default('');
            $table->text('secret_key_encrypted')->nullable();
            $table->string('allowed_hostnames', 512)->default('');
            $table->string('theme', 16)->default('auto');
            $table->string('mode', 24)->default('managed');
            $table->unsignedInteger('updated_by')->nullable();
            $table->dateTime('updated_at')->nullable();
        });
    }

    public function test_turnstile_service_enforces_action_hostname_and_fail_closed(): void
    {
        $ts = new TurnstileSetting();
        $ts->id = 1;
        $ts->enabled = 'y';
        $ts->site_key = '0x4AAAAAATestSiteKey';
        $ts->setSecretKey('0x4AAAAAATestSecretKey');
        $ts->allowed_hostnames = 'panel.drloki.fun, drloki.fun';
        $ts->theme = 'auto';
        $ts->mode = 'managed';
        $ts->save();

        // Secret is encrypted at rest and hidden from serialization
        $fresh = TurnstileSetting::query()->findOrFail(1);
        $this->assertSame('0x4AAAAAATestSecretKey', $fresh->getSecretKey());
        $this->assertArrayNotHasKey('secret_key_encrypted', $fresh->toArray());

        $service = app(TurnstileService::class);
        $this->assertTrue($service->isEnabled());

        // 1. Valid response with matching action & hostname -> passes
        Http::fake([
            TurnstileService::SITEVERIFY_URL => Http::response([
                'success' => true,
                'action' => 'login',
                'hostname' => 'panel.drloki.fun',
            ], 200),
        ]);
        $this->assertTrue($service->verify('valid-token', 'login', '127.0.0.1', 'panel.drloki.fun'));

        // 2. Wrong action -> rejected
        Http::fake([
            TurnstileService::SITEVERIFY_URL => Http::response([
                'success' => true,
                'action' => 'contact',
                'hostname' => 'panel.drloki.fun',
            ], 200),
        ]);
        $this->assertFalse($service->verify('valid-token', 'login', '127.0.0.1', 'panel.drloki.fun'));

        // 3. Unapproved hostname -> rejected
        Http::fake([
            TurnstileService::SITEVERIFY_URL => Http::response([
                'success' => true,
                'action' => 'login',
                'hostname' => 'evil.example.com',
            ], 200),
        ]);
        $this->assertFalse($service->verify('valid-token', 'login', '127.0.0.1', 'panel.drloki.fun'));

        // 4. Empty token -> rejected
        $this->assertFalse($service->verify('', 'login', '127.0.0.1', 'panel.drloki.fun'));

        // 5. Upstream 500 error -> fails closed
        Http::fake([
            TurnstileService::SITEVERIFY_URL => Http::response('error', 500),
        ]);
        $this->assertFalse($service->verify('valid-token', 'login', '127.0.0.1', 'panel.drloki.fun'));
    }

    public function test_login_page_hides_2fa_initially_and_renders_turnstile_when_enabled(): void
    {
        $ts = new TurnstileSetting();
        $ts->id = 1;
        $ts->enabled = 'y';
        $ts->site_key = '0x4AAAAAATestSiteKey';
        $ts->setSecretKey('0x4AAAAAATestSecretKey');
        $ts->allowed_hostnames = 'panel.drloki.fun';
        $ts->save();

        $res = $this->get('/admin/login')->assertOk();
        // 2FA field must NOT be visible on initial load
        $res->assertDontSee('2FA / Recovery Code');
        // Turnstile widget script & sitekey must be rendered
        $res->assertSee('challenges.cloudflare.com/turnstile/v0/api.js', false);
        $res->assertSee('0x4AAAAAATestSiteKey');
    }
}
