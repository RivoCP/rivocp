<?php

namespace Tests\Feature;

use App\Models\IntegratedService;
use App\Models\RivoUser;
use App\Services\BeszelUserSyncService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BeszelUserSyncTest extends TestCase
{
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
            $t->string('passwort', 128)->default('');
            $t->string('typ', 16)->default('user');
            $t->tinyInteger('active')->default(1);
            $t->unsignedInteger('default_group')->default(1);
            $t->string('groups', 255)->default('1');
        });

        Schema::create('rivo_integrated_services', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('server_id')->default(1);
            $t->string('service_key', 32);
            $t->string('base_url', 255)->default('');
            $t->text('sso_secret_encrypted')->nullable();
            $t->string('enabled', 1)->default('n');
            $t->string('embed_in_panel', 1)->default('y');
            $t->text('config_json')->nullable();
        });
    }

    public function test_beszel_user_sync_locks_registration_syncs_rivo_admins_and_prunes_external_users(): void
    {
        RivoUser::query()->forceCreate([
            'username' => 'admin',
            'passwort' => 'secret',
            'typ' => 'admin',
            'active' => 1,
            'default_group' => 1,
            'groups' => '1',
        ]);

        RivoUser::query()->forceCreate([
            'username' => 'client1',
            'passwort' => 'secret',
            'typ' => 'user',
            'active' => 1,
            'default_group' => 2,
            'groups' => '2',
        ]);

        $svc = new IntegratedService([
            'server_id' => 1,
            'service_key' => 'beszel',
            'base_url' => 'http://127.0.0.1:8090',
            'enabled' => 'y',
            'embed_in_panel' => 'y',
            'config_json' => [
                'superuser_email' => 'rivocp-sync@panel.local',
                'superuser_password_encrypted' => Crypt::encryptString('SuperSecret123!'),
                'disable_registration' => true,
                'prune_non_rivo_users' => true,
            ],
        ]);
        $svc->setPlainSecret(bin2hex(random_bytes(32)));
        $svc->save();

        Http::fake(function (Request $req) {
            $path = parse_url($req->url(), PHP_URL_PATH);
            if ($req->method() === 'POST' && $path === '/api/collections/_superusers/auth-with-password') {
                return Http::response(['token' => 'pb-super-token'], 200);
            }
            if ($req->method() === 'PATCH' && $path === '/api/collections/users') {
                return Http::response(['id' => 'users', 'createRule' => null], 200);
            }
            if ($req->method() === 'GET' && $path === '/api/collections/users/records') {
                return Http::response([
                    'items' => [
                        ['id' => 'ext_99', 'email' => 'stranger@outside.test'],
                    ],
                ], 200);
            }
            if ($req->method() === 'POST' && $path === '/api/collections/users/records') {
                return Http::response(['id' => 'new_1', 'email' => 'admin@localhost'], 200);
            }
            if ($req->method() === 'DELETE' && $path === '/api/collections/users/records/ext_99') {
                return Http::response('', 204);
            }
            return Http::response([], 404);
        });

        $result = app(BeszelUserSyncService::class)->sync($svc, true, true);

        $this->assertTrue($result['ok'], (string) ($result['error'] ?? ''));
        $this->assertTrue($result['registration_locked']);
        $this->assertSame(1, $result['created']);
        $this->assertSame(0, $result['kept']);
        $this->assertSame(1, $result['removed']);

        Http::assertSent(fn (Request $req) => $req->method() === 'PATCH'
            && str_ends_with($req->url(), '/api/collections/users')
            && array_key_exists('createRule', $req->data())
            && $req->data()['createRule'] === null);

        Http::assertSent(fn (Request $req) => $req->method() === 'DELETE'
            && str_ends_with($req->url(), '/api/collections/users/records/ext_99'));
    }
}
