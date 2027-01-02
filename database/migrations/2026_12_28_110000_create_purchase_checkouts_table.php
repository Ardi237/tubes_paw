<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_checkouts', function (Blueprint $table): void {
            $table->uuid('checkout_key')->primary();
            $table->foreignId('user_id')->constrained('sys_user', 'user_id');
            $table->char('payload_hash', 64);
            $table->string('purchase_group_number', 50)->unique();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_checkouts');
    }
};
