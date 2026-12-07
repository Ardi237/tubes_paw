<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account', function (Blueprint $table) {
            $table->bigIncrements('account_id');
            $table->foreignId('account_type_id')->constrained('account_type', 'account_type_id');
            $table->string('account_name', 100);
            $table->string('account_number', 50)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('sys_user', 'user_id');
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account');
    }
};
