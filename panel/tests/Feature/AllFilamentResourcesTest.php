<?php

namespace Tests\Feature;

use App\Filament\Pages\ModulesOverview;
use App\Filament\Pages\SystemConfig;
use App\Filament\Resources\Firewalls\FirewallResource;
use App\Filament\Resources\IspconfigUsers\IspconfigUserResource;
use App\Filament\Resources\Servers\ServerResource;
use App\Models\IspconfigUser;
use Filament\Facades\Filament;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RivoCP\CrowdSec\Filament\Resources\CrowdSecAllowlistResource;
use RivoCP\CrowdSec\Filament\Resources\CrowdSecDecisionResource;
use RivoCP\CrowdSec\Filament\Resources\CrowdSecNodeResource;
use RivoCP\Dns\Filament\Resources\DnsProviderResource;
use Tests\TestCase;

/**
 * Verifies every registered Filament resource & page loads cleanly (icons, groups, labels)
 * and enforces strict least-privilege RBAC for Admin-only resources.
 */
class AllFilamentResourcesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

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

        Schema::create('client', function (Blueprint $table) {
            $table->increments('client_id');
            $table->integer('parent_client_id')->default(0);
            $table->integer('limit_client')->default(0);
        });
    }

    public function test_all_filament_resources_and_admin_rbac_gates(): void
    {
        $panel = Filament::getPanel('admin');
        $resources = $panel->getResources();

        $this->assertGreaterThanOrEqual(42, count($resources));

        foreach ($resources as $res) {
            $this->assertNotNull($res::getNavigationIcon(), "Missing icon on {$res}");
            $this->assertNotEmpty($res::getNavigationLabel(), "Missing label on {$res}");
        }

        // Strict Least-Privilege RBAC: normal client CANNOT access Admin-only resources/pages
        $clientUser = new IspconfigUser();
        $clientUser->forceFill(['username' => 'client1', 'typ' => 'user', 'active' => 1, 'client_id' => 10])->save();
        Auth::login($clientUser);

        $adminOnly = [
            ServerResource::class,
            FirewallResource::class,
            IspconfigUserResource::class,
            DnsProviderResource::class,
            CrowdSecNodeResource::class,
            CrowdSecDecisionResource::class,
            CrowdSecAllowlistResource::class,
            SystemConfig::class,
            ModulesOverview::class,
        ];

        foreach ($adminOnly as $class) {
            $this->assertFalse($class::canAccess(), "Client must NOT have access to {$class}");
        }

        // Admin CAN access all of them
        $admin = new IspconfigUser();
        $admin->forceFill(['username' => 'admin', 'typ' => 'admin', 'active' => 1])->save();
        Auth::login($admin);

        foreach ($adminOnly as $class) {
            $this->assertTrue($class::canAccess(), "Admin MUST have access to {$class}");
        }
    }
}
