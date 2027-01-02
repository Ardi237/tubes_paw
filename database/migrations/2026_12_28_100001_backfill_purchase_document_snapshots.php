<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $store = DB::table('store_profiles')->where('store_key', 'main')->first();

        DB::table('purchases')->whereNull('document_snapshotted_at')
            ->chunkById(100, function ($purchases) use ($store): void {
                DB::transaction(function () use ($purchases, $store): void {
                    foreach ($purchases as $purchase) {
                        $supplier = DB::table('suppliers')->where('supplier_id', $purchase->supplier_id)->first();
                        $user = DB::table('sys_user')->where('user_id', $purchase->user_id)->first();
                        $account = DB::table('account')->where('account_id', $purchase->payment_account_id)->first();
                        $details = DB::table('purchase_details')->where('purchase_id', $purchase->purchase_id)->get();

                        foreach ($details as $detail) {
                            if ($detail->item_name_snapshot !== null) {
                                continue;
                            }

                            $product = DB::table('goods as g')->join('product as p', 'p.product_id', '=', 'g.product_id')
                                ->where('g.goods_id', $detail->goods_id)->select('p.product_code', 'p.product_name')->first();
                            $mapping = DB::table('goods_suppliers')->where('goods_supplier_id', $detail->goods_supplier_id)->first();

                            DB::table('purchase_details')->where('purchase_detail_id', $detail->purchase_detail_id)->update([
                                'product_code_snapshot' => $detail->product_code_snapshot ?? $product?->product_code,
                                'item_name_snapshot' => $product?->product_name ?? 'Barang #'.$detail->goods_id,
                                'supplier_product_code_snapshot' => $detail->supplier_product_code_snapshot ?? $mapping?->supplier_product_code,
                                'supplier_product_name_snapshot' => $detail->supplier_product_name_snapshot ?? $mapping?->supplier_product_name,
                                'purchase_unit_name_snapshot' => $detail->purchase_unit_name_snapshot ?? $mapping?->purchase_unit_name,
                                'stock_unit_name_snapshot' => $detail->stock_unit_name_snapshot ?? $mapping?->stock_unit_name,
                            ]);
                        }

                        // Informasi lama disalin dari master saat migrasi; harga dan konversi lama dipertahankan.
                        DB::table('purchases')->where('purchase_id', $purchase->purchase_id)->update([
                            'po_number' => $purchase->po_number ?? $purchase->purchase_number,
                            'po_issued_at' => $purchase->po_issued_at ?? $purchase->created_at ?? $purchase->purchase_date,
                            'purchase_group_number' => $purchase->purchase_group_number ?? 'GRP-LEGACY-'.str_pad((string) $purchase->purchase_id, 8, '0', STR_PAD_LEFT),
                            'supplier_code_snapshot' => $purchase->supplier_code_snapshot ?? $supplier?->supplier_code,
                            'supplier_name_snapshot' => $purchase->supplier_name_snapshot ?? $supplier?->supplier_name,
                            'supplier_address_snapshot' => $purchase->supplier_address_snapshot ?? $supplier?->address,
                            'supplier_phone_snapshot' => $purchase->supplier_phone_snapshot ?? $supplier?->phone,
                            'store_name_snapshot' => $purchase->store_name_snapshot ?? $store?->name ?? 'Yunus Fotocopy',
                            'store_address_snapshot' => $purchase->store_address_snapshot ?? $store?->address ?? 'Jl. Payakumbuh, RT 05/RW 06, Menteng Atas, Setiabudi, Jakarta Selatan 12960',
                            'created_by_name_snapshot' => $purchase->created_by_name_snapshot ?? $user?->username,
                            'payment_account_name_snapshot' => $purchase->payment_account_name_snapshot ?? $account?->account_name,
                            'document_snapshotted_at' => now(),
                            'document_snapshot_source' => 'backfilled',
                        ]);
                    }
                });
            }, 'purchase_id');
    }

    public function down(): void
    {
        // Identitas dokumen yang sudah diterbitkan tetap disimpan.
    }
};
