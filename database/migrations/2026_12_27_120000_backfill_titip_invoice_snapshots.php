<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $store = DB::table('store_profiles')->where('store_key', 'main')->first();

        DB::table('sales')
            ->where('order_mode', 'titip')
            ->whereNotNull('accepted_at')
            ->where(function ($query): void {
                $query->whereNull('invoice_number')
                    ->orWhereNull('invoice_issued_at')
                    ->orWhereNull('store_name_snapshot')
                    ->orWhereNull('store_address_snapshot');
            })
            ->chunkById(100, function ($sales) use ($store): void {
                foreach ($sales as $sale) {
                    DB::table('sales')->where('sales_id', $sale->sales_id)->update([
                        'invoice_number' => $sale->invoice_number ?? 'INV-'.str_pad((string) $sale->sales_id, 8, '0', STR_PAD_LEFT),
                        'invoice_issued_at' => $sale->invoice_issued_at ?? $sale->accepted_at,
                        'store_profile_id' => $sale->store_profile_id ?? $store?->store_profile_id,
                        'store_name_snapshot' => $sale->store_name_snapshot ?? $store?->name ?? 'Yunus Fotocopy',
                        'store_address_snapshot' => $sale->store_address_snapshot ?? $store?->address ?? 'Jl. Payakumbuh, RT 05/RW 06, Menteng Atas, Setiabudi, Jakarta Selatan 12960',
                    ]);
                }
            }, 'sales_id');
    }

    public function down(): void
    {
        // Nomor dan snapshot invoice yang sudah diterbitkan tetap disimpan.
    }
};
