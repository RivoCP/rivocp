<?php

namespace Tests\Feature;

use App\Models\IntegratedService;
use App\Models\RivoUser;
use App\Services\IntegratedServiceSso;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class IntegratedServicesSsoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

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

    public function test_snappymail_sso_signs_and_verifies_and_hides_secret(): void
    {
        $svc = IntegratedService::query()->create([
            'server_id' => 1,
            'service_key' => 'snappymail',
            'base_url' => 'https://panel.drloki.fun/webmail',
            'enabled' => 'y',
        ]);

        $sso = app(IntegratedServiceSso::class);
        $url = $sso->issueSnappyMailSsoUrl($svc, 'info@drloki.fun');

        $this->assertStringStartsWith('https://panel.drloki.fun/webmail/rivocp-sso.php?rivocp_sso=', $url);
        $this->assertArrayNotHasKey('sso_secret_encrypted', $svc->fresh()->toArray());

        parse_str((string) parse_url($url, PHP_URL_QUERY), $q);
        $verified = $sso->verifySignedPayload((string) $q['rivocp_sso'], (string) $q['sig'], $svc->fresh()->getDecryptedSecret());
        $this->assertNotNull($verified);
        $this->assertSame('snappymail', $verified['svc']);
        $this->assertSame('info@drloki.fun', $verified['email']);

        // Tampered signature must fail
        $this->assertNull($sso->verifySignedPayload((string) $q['rivocp_sso'], 'deadbeef', $svc->fresh()->getDecryptedSecret()));
    }

    public function test_beszel_sso_is_strictly_admin_only(): void
    {
        $svc = IntegratedService::query()->create([
            'server_id' => 1,
            'service_key' => 'beszel',
            'base_url' => 'http://web.le-wi.xyz:8090',
            'enabled' => 'y',
            'embed_in_panel' => 'y',
        ]);

        $sso = app(IntegratedServiceSso::class);

        $admin = (new RivoUser())->forceFill(['username' => 'admin', 'typ' => 'admin']);
        $url = $sso->issueBeszelSsoUrl($svc, $admin);
        $this->assertStringStartsWith('http://web.le-wi.xyz:8090?rivocp_sso=', $url);

        $customer = (new RivoUser())->forceFill(['username' => 'client1', 'typ' => 'user']);
        $this->expectException(AuthorizationException::class);
        $sso->issueBeszelSsoUrl($svc, $customer);
    }
}
