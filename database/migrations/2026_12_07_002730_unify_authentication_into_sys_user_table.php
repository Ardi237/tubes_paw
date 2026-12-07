<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('sys_user', 'password')) {
            Schema::table('sys_user', function (Blueprint $table) {
                $table->string('password')->after('email');
            });
        }

        if (! Schema::hasColumn('sys_user', 'remember_token')) {
            Schema::table('sys_user', function (Blueprint $table) {
                $table->rememberToken()->after('password');
            });
        }

        Schema::table('sys_user', function (Blueprint $table) {
            $table->string('email', 100)->nullable()->change();
        });

        if (! Schema::hasIndex('sys_user', ['username'], 'unique')) {
            Schema::table('sys_user', function (Blueprint $table) {
                $table->unique('username');
            });
        }

        if (! Schema::hasIndex('sys_user', ['email'], 'unique')) {
            Schema::table('sys_user', function (Blueprint $table) {
                $table->unique('email');
            });
        }

        Schema::dropIfExists('users');
    }

    public function down(): void
    {
        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->timestamp('email_verified_at')->nullable();
                $table->string('password');
                $table->rememberToken();
                $table->timestamps();
            });
        }

        if (Schema::hasIndex('sys_user', ['email'], 'unique')) {
            Schema::table('sys_user', function (Blueprint $table) {
                $table->dropUnique(['email']);
            });
        }

        if (Schema::hasIndex('sys_user', ['username'], 'unique')) {
            Schema::table('sys_user', function (Blueprint $table) {
                $table->dropUnique(['username']);
            });
        }

        Schema::table('sys_user', function (Blueprint $table) {
            $table->string('email', 20)->nullable()->change();
        });

        if (Schema::hasColumn('sys_user', 'remember_token')) {
            Schema::table('sys_user', function (Blueprint $table) {
                $table->dropColumn('remember_token');
            });
        }

        if (Schema::hasColumn('sys_user', 'password')) {
            Schema::table('sys_user', function (Blueprint $table) {
                $table->dropColumn('password');
            });
        }
    }
};
