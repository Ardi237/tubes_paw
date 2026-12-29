<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table): void {
            $table->string('order_mode', 16)->default('direct');
            $table->string('whatsapp_number', 20)->nullable()->index();
            $table->text('job_note')->nullable();
            $table->dateTime('pickup_due_at')->nullable();
            $table->dateTime('accepted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table): void {
            $table->dropIndex(['whatsapp_number']);
            $table->dropColumn([
                'order_mode',
                'whatsapp_number',
                'job_note',
                'pickup_due_at',
                'accepted_at',
            ]);
        });
    }
};
