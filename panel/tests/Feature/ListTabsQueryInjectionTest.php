<?php

namespace Tests\Feature;

use App\Filament\Resources\WebDomains\Pages\ListWebDomains;
use App\Models\WebDomain;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RivoCP\Database\Filament\Resources\Pages\ListDatabaseInstances;
use RivoCP\Database\Models\DatabaseInstance;
use Tests\TestCase;

class ListTabsQueryInjectionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('web_domain', function (Blueprint $table) {
            $table->increments('domain_id');
            $table->string('domain')->default('');
            $table->string('type')->default('vhost');
            $table->string('active')->default('y');
            $table->integer('sys_userid')->default(1);
            $table->integer('sys_groupid')->default(1);
            $table->string('sys_perm_user')->default('riud');
            $table->string('sys_perm_group')->default('riud');
            $table->string('sys_perm_other')->default('');
        });

        Schema::create('rivo_web_site_profiles', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('web_domain_id')->default(0);
            $table->string('web_stack')->default('nginx_apache_proxy');
        });

        Schema::create('rivo_database_instances', function (Blueprint $table) {
            $table->increments('id');
            $table->string('engine')->default('mariadb');
            $table->string('name')->default('test_db');
        });
    }

    public function test_web_domain_tabs_preserve_eloquent_model_for_nested_filter_queries(): void
    {
        DB::table('web_domain')->insert([
            ['domain_id' => 1, 'domain' => 'php.example.com', 'type' => 'vhost'],
            ['domain_id' => 2, 'domain' => 'proxy.example.com', 'type' => 'vhost'],
            ['domain_id' => 3, 'domain' => 'sub.example.com', 'type' => 'subdomain'],
        ]);
        DB::table('rivo_web_site_profiles')->insert([
            ['web_domain_id' => 2, 'web_stack' => 'app_proxy'],
        ]);

        $page = new ListWebDomains();
        $tabs = $page->getTabs();

        $this->assertSame(['all', 'php', 'redirects', 'proxy', 'subdomains'], array_keys($tabs));

        foreach ($tabs as $key => $tab) {
            $modified = $tab->modifyQuery(WebDomain::query());
            $this->assertInstanceOf(WebDomain::class, $modified->getModel(), "Tab '{$key}' lost its Eloquent model (check modifyQueryUsing parameter name: must be \$query).");

            // Mirrors Filament's HasFilters::applyFiltersToTableQuery() nested closure
            $rows = $modified->where(function (Builder $nested): void {
                $nested->where('active', 'y');
            })->get();

            $this->assertNotNull($rows);
        }

        $this->assertSame(1, $tabs['php']->modifyQuery(WebDomain::query())->count());
        $this->assertSame(1, $tabs['proxy']->modifyQuery(WebDomain::query())->count());
        $this->assertSame(1, $tabs['subdomains']->modifyQuery(WebDomain::query())->count());
    }

    public function test_database_instance_tabs_preserve_eloquent_model_for_nested_filter_queries(): void
    {
        $page = new ListDatabaseInstances();
        $tabs = $page->getTabs();

        foreach ($tabs as $key => $tab) {
            $modified = $tab->modifyQuery(DatabaseInstance::query());
            $this->assertInstanceOf(DatabaseInstance::class, $modified->getModel(), "DB Tab '{$key}' lost its Eloquent model.");
            $this->assertNotNull($modified->where(function (Builder $nested): void {
                $nested->whereNotNull('id');
            })->get());
        }
    }
}
