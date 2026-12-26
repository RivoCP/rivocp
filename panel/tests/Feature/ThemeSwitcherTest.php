<?php

namespace Tests\Feature;

use App\Models\RivoUser;
use App\Support\PanelTheme;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ThemeSwitcherTest extends TestCase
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
            $table->string('typ', 16)->default('admin');
            $table->integer('active')->default(1);
            $table->integer('client_id')->default(0);
            $table->integer('default_group')->default(1);
            $table->string('groups', 255)->default('1');
            $table->string('language', 8)->default('en');
        });
    }

    public function test_authenticated_user_can_switch_between_brisk_nord_and_shadcn_themes(): void
    {
        $this->assertSame(['shadcn', 'brisk', 'nord'], PanelTheme::keys());
        $this->assertSame('shadcn', PanelTheme::DEFAULT_THEME);

        $admin = new RivoUser();
        $admin->forceFill(['username' => 'admin', 'typ' => 'admin', 'active' => 1])->save();

        // Guest is rejected as unauthorized
        $this->postJson('/admin/theme', ['theme' => 'nord'])
            ->assertUnauthorized();

        // Switch to Nord
        $this->actingAs($admin)
            ->from('/admin')
            ->post('/admin/theme', ['theme' => 'nord'])
            ->assertRedirect('/admin')
            ->assertSessionHas(PanelTheme::COOKIE_NAME, 'nord')
            ->assertCookie(PanelTheme::COOKIE_NAME, 'nord');

        // Switch to Brisk
        $this->actingAs($admin)
            ->from('/admin')
            ->post('/admin/theme', ['theme' => 'brisk'])
            ->assertRedirect('/admin')
            ->assertSessionHas(PanelTheme::COOKIE_NAME, 'brisk')
            ->assertCookie(PanelTheme::COOKIE_NAME, 'brisk');

        // Invalid theme rejected
        $this->actingAs($admin)
            ->from('/admin')
            ->post('/admin/theme', ['theme' => 'nonexistent'])
            ->assertSessionHasErrors('theme');
    }
}
