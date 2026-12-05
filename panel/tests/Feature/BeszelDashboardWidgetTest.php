<?php

namespace Tests\Feature;

use App\Filament\Widgets\BeszelLiveStatsWidget;
use App\Models\IntegratedService;
use App\Models\RivoUser;
use App\Services\BeszelApiClient;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BeszelDashboardWidgetTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');
        Cache::flush();

        Schema::create('rivo_integrated_services', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('server_id')->default(1);
            $t->string('service_key', 32);
            $t->string('base_url', 255)->default('');
            $t->text('sso_secret_encrypted')->nullable();
            $t->string('enabled', 1)->default('n');
            $t->string('embed_in_panel', 1)->default('y');
        });
    }

    public function test_beszel_client_returns_live_summary_when_reachable_and_admin_can_view(): void
    {
        IntegratedService::query()->create([
            'server_id' => 1,
            'service_key' => 'beszel',
            'base_url' => 'http://127.0.0.1:8090',
            'enabled' => 'y',
            'embed_in_panel' => 'y',
        ]);

        Http::fake([
            'http://127.0.0.1:8090/api/collections/systems/records*' => Http::response([
                'items' => [
                    ['name' => 'web-1', 'host' => '10.0.0.1', 'status' => 'up', 'info' => ['cpu' => 24.5, 'mp' => 52.0, 'dp' => 41.0, 'b' => 1.5]],
                    ['name' => 'mail-1', 'host' => '10.0.0.2', 'status' => 'up', 'info' => ['cpu' => 15.5, 'mp' => 48.0, 'dp' => 39.0, 'b' => 0.75]],
                ],
            ], 200),
        ]);

        $summary = app(BeszelApiClient::class)->fetchSummary(fresh: true);
        $this->assertTrue($summary['available']);
        $this->assertSame(2, $summary['nodes_online']);
        $this->assertSame(2, $summary['nodes_total']);
        $this->assertSame(20.0, $summary['cpu_pct']);
        $this->assertSame(50.0, $summary['mem_pct']);
        $this->assertSame(40.0, $summary['disk_pct']);
        $this->assertSame(2.25, $summary['net_mb_s']);

        // Admin sees the widget; normal client does not
        $admin = (new RivoUser())->forceFill(['userid' => 1, 'username' => 'admin', 'typ' => 'admin']);
        $this->be($admin);
        $this->assertTrue(BeszelLiveStatsWidget::canView());

        $client = (new RivoUser())->forceFill(['userid' => 2, 'username' => 'client1', 'typ' => 'user']);
        $this->be($client);
        $this->assertFalse(BeszelLiveStatsWidget::canView());
    }

    public function test_beszel_falls_back_cleanly_when_disabled_or_unreachable(): void
    {
        // 1. Not configured at all -> unavailable
        $this->assertFalse(app(BeszelApiClient::class)->fetchSummary(fresh: true)['available']);

        // 2. Enabled, but Hub returns 503 -> unavailable (graceful fallback)
        IntegratedService::query()->create([
            'server_id' => 1,
            'service_key' => 'beszel',
            'base_url' => 'http://127.0.0.1:8090',
            'enabled' => 'y',
        ]);

        Http::fake([
            'http://127.0.0.1:8090/*' => Http::response([], 503),
        ]);

        $summary = app(BeszelApiClient::class)->fetchSummary(fresh: true);
        $this->assertFalse($summary['available']);

        $admin = (new RivoUser())->forceFill(['userid' => 1, 'username' => 'admin', 'typ' => 'admin']);
        $this->be($admin);
        $this->assertFalse(BeszelLiveStatsWidget::canView());
    }
}
