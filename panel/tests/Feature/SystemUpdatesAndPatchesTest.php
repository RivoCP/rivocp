<?php

namespace Tests\Feature;

use App\Filament\Pages\SystemUpdatesPage;
use App\Models\RivoUser;
use App\Services\UpdateCatalogService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Tests\TestCase;

class SystemUpdatesAndPatchesTest extends TestCase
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

        Schema::create('rivo_update_jobs', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('server_id')->default(1);
            $t->string('job_type', 32)->default('full_update');
            $t->string('channel', 16)->default('stable');
            $t->string('patch_id', 64)->nullable();
            $t->text('payload_json')->nullable();
            $t->string('status', 24)->default('pending');
            $t->text('output')->nullable();
            $t->string('requested_by', 64)->default('admin');
            $t->timestamp('created_at')->nullable();
            $t->timestamp('completed_at')->nullable();
        });

        Schema::create('sys_datalog', function (Blueprint $t) {
            $t->increments('datalog_id');
            $t->integer('server_id')->default(1);
            $t->string('dbtable', 64);
            $t->string('dbidx', 64);
            $t->string('action', 4);
            $t->integer('tstamp')->default(0);
            $t->string('user', 64)->default('admin');
            $t->text('data')->nullable();
            $t->string('status', 16)->default('pending');
            $t->text('error')->nullable();
            $t->string('session_id', 64)->nullable();
        });
    }

    public function test_queues_signed_hotfix_rollback_and_full_update(): void
    {
        $validSha = str_repeat('a', 64);
        Http::fake([
            UpdateCatalogService::PATCHES_URL => Http::response([
                'schema_version' => 1,
                'patches' => [
                    [
                        'id' => 'HF-2026-12-05-01',
                        'title' => 'Test Hotfix',
                        'files' => [
                            [
                                'target_path' => 'app/Services/Example.php',
                                'url' => 'https://raw.githubusercontent.com/RivoCP/rivocp/main/panel/app/Services/Example.php',
                                'sha256' => $validSha,
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $svc = app(UpdateCatalogService::class);
        $job = $svc->queueHotfix('HF-2026-12-05-01', 1, 'admin');
        $this->assertSame('hotfix_apply', $job->job_type);
        $this->assertSame('HF-2026-12-05-01', $job->patch_id);
        $this->assertTrue(DB::table('sys_datalog')->where('dbtable', 'rivo_update_jobs')->exists());

        $rb = $svc->queueRollback('HF-2026-12-05-01', 1, 'admin');
        $this->assertSame('hotfix_rollback', $rb->job_type);

        $full = $svc->queueFullUpdate('dev', 1, 'admin');
        $this->assertSame('full_update', $full->job_type);
        $this->assertSame('dev', $full->channel);

        // RBAC check
        $this->be((new RivoUser())->forceFill(['userid' => 2, 'username' => 'user1', 'typ' => 'user']));
        $this->assertFalse(SystemUpdatesPage::canAccess());
        $this->be((new RivoUser())->forceFill(['userid' => 1, 'username' => 'admin', 'typ' => 'admin']));
        $this->assertTrue(SystemUpdatesPage::canAccess());
    }

    public function test_rejects_untrusted_patch_url_or_path_traversal(): void
    {
        $svc = app(UpdateCatalogService::class);
        $this->expectException(InvalidArgumentException::class);
        $svc->validatePatch([
            'id' => 'HF-EVIL',
            'files' => [
                [
                    'target_path' => '../../etc/passwd',
                    'url' => 'https://evil.example.com/payload.php',
                    'sha256' => str_repeat('b', 64),
                ],
            ],
        ]);
    }
}
