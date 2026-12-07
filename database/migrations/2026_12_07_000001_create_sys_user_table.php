<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sys_user', function (Blueprint $table) {
            $table->bigIncrements('user_id');
            $table->string('username', 100)->unique();
            $table->string('no_telepon', 20);
            $table->string('email', 100)->nullable()->unique();
            $table->string('password');
            $table->rememberToken();
            $table->enum('hak_akses', ['owner', 'karywan']);
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sys_user');
    }
};
