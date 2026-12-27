<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rivo_python_apps')) {
            return;
        }

        Schema::create('rivo_python_apps', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('server_id')->default(1)->index();
            $table->unsignedInteger('web_domain_id')->nullable()->index();
            $table->string('name', 128);
            $table->string('slug', 64)->unique();
            $table->string('domain', 255)->index();
            $table->string('app_root', 255)->default('/var/www/python-apps');
            $table->string('system_user', 64)->default('www-data');
            $table->string('python_version', 16)->default('3.12');
            $table->string('server_type', 24)->default('gunicorn');
            $table->string('entrypoint', 128)->default('app:app');
            $table->unsignedSmallInteger('workers')->default(2);
            $table->unsignedInteger('internal_port')->default(8200);
            $table->string('proxy_mode', 16)->default('nginx');
            $table->string('ssl_enabled', 1)->default('y');
            $table->text('env_vars_encrypted')->nullable();
            $table->string('desired_state', 24)->default('running');
            $table->string('status', 32)->default('pending');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rivo_python_apps');
    }
};
