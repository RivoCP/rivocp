<?php

namespace Tests\Feature;

use App\Filament\Pages\OnboardingWizardPage;
use App\Filament\Widgets\OnboardingBannerWidget;
use App\Models\RivoUser;
use App\Services\OnboardingStatusService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class OnboardingWizardTest extends TestCase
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
            $table->string('otp_type', 16)->default('none');
        });

        Schema::create('rivo_dns_providers', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('sys_userid')->default(1);
            $table->integer('sys_groupid')->default(1);
            $table->string('sys_perm_user', 5)->default('riud');
            $table->string('sys_perm_group', 5)->default('riud');
            $table->string('sys_perm_other', 5)->default('');
            $table->string('name', 128);
            $table->string('driver', 32);
            $table->text('api_token_enc')->nullable();
            $table->text('api_token_encrypted')->nullable();
            $table->string('account_id', 128)->nullable();
            $table->string('default_proxied', 1)->default('n');
            $table->string('active', 1)->default('y');
            $table->timestamps();
        });

        app(OnboardingStatusService::class)->reset();
    }

    protected function tearDown(): void
    {
        app(OnboardingStatusService::class)->reset();
        parent::tearDown();
    }

    public function test_onboarding_wizard_is_admin_only_saves_cloudflare_and_marks_completed(): void
    {
        $client = new RivoUser();
        $client->forceFill(['username' => 'client1', 'typ' => 'user', 'active' => 1])->save();
        $this->actingAs($client);

        $this->assertFalse(OnboardingWizardPage::canAccess());
        $this->assertFalse(OnboardingBannerWidget::canView());

        $admin = new RivoUser();
        $admin->forceFill(['username' => 'admin', 'typ' => 'admin', 'active' => 1])->save();
        $this->actingAs($admin);

        $this->assertTrue(OnboardingWizardPage::canAccess());
        $this->assertTrue(OnboardingBannerWidget::canView());

        Http::fake([
            'https://api.cloudflare.com/client/v4/user/tokens/verify' => Http::response([
                'success' => true,
                'result' => ['status' => 'active'],
            ], 200),
        ]);

        Livewire::test(OnboardingWizardPage::class)
            ->set('cfProviderName', 'Cloudflare Main')
            ->set('cfApiToken', 'cf_live_test_token_12345')
            ->set('cfAccountId', 'acc_999')
            ->call('saveCloudflareProvider')
            ->call('completeOnboarding')
            ->assertRedirect('/admin');

        $this->assertDatabaseHas('rivo_dns_providers', [
            'name' => 'Cloudflare Main',
            'driver' => 'cloudflare',
            'account_id' => 'acc_999',
            'active' => 'y',
        ]);

        $this->assertTrue(app(OnboardingStatusService::class)->isCompleted());
        $this->assertFalse(OnboardingBannerWidget::canView());
    }
}
