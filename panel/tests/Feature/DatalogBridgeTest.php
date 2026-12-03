<?php

namespace Tests\Feature;

use App\Models\MailDomain;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatalogBridgeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('sys_datalog', function (Blueprint $table) {
            $table->increments('datalog_id');
            $table->integer('server_id')->default(0);
            $table->string('dbtable', 64);
            $table->string('dbidx', 255);
            $table->char('action', 1);
            $table->integer('tstamp');
            $table->string('user', 64);
            $table->text('data');
            $table->string('status', 16)->default('pending');
            $table->text('error')->nullable();
            $table->string('session_id', 64)->default('');
        });

        Schema::create('mail_domain', function (Blueprint $table) {
            $table->increments('domain_id');
            $table->integer('server_id')->default(1);
            $table->string('domain', 255);
            $table->char('active', 1)->default('y');
        });
    }

    public function test_eloquent_lifecycle_writes_valid_sys_datalog_entries(): void
    {
        $domain = MailDomain::create([
            'server_id' => 1,
            'domain' => 'example.rivocp.test',
            'active' => 'y',
        ]);

        $domain->update(['active' => 'n']);
        $domain->delete();

        $entries = DB::table('sys_datalog')->orderBy('datalog_id')->get();
        $this->assertCount(3, $entries);

        $this->assertSame('i', $entries[0]->action);
        $this->assertSame('mail_domain', $entries[0]->dbtable);
        $this->assertSame('domain_id:'.$domain->domain_id, $entries[0]->dbidx);

        $insertData = unserialize($entries[0]->data, ['allowed_classes' => false]);
        $this->assertSame('example.rivocp.test', $insertData['new']['domain']);
        $this->assertSame([], $insertData['old']);

        $this->assertSame('u', $entries[1]->action);
        $updateData = unserialize($entries[1]->data, ['allowed_classes' => false]);
        $this->assertSame('y', $updateData['old']['active']);
        $this->assertSame('n', $updateData['new']['active']);

        $this->assertSame('d', $entries[2]->action);
        $deleteData = unserialize($entries[2]->data, ['allowed_classes' => false]);
        $this->assertSame([], $deleteData['new']);
        $this->assertSame('example.rivocp.test', $deleteData['old']['domain']);
    }
}
