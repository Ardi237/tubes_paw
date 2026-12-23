<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class ServiceVariantController extends Controller
{
    public function store(Request $request, Product $product)
    {
        abort_unless($product->product_type === 'service', 404);

        $data = $request->validate([
            'variant_name' => 'required|string|max:100',
            'selling_price' => 'required|numeric|decimal:0,2|min:0',
        ]);

        $service = $product->service()->firstOrFail();

        $service->serviceVariants()->create([
            'variant_name' => $data['variant_name'],
            'selling_price' => $data['selling_price'],
            'is_active' => true,
        ]);

        return back()->with('success', 'Varian jasa berhasil ditambahkan.');
    }

    public function update(
        Request $request,
        Product $product,
        int $variantId
    ) {
        abort_unless($product->product_type === 'service', 404);

        $data = $request->validate([
            'variant_name' => 'required|string|max:100',
            'selling_price' => 'required|numeric|decimal:0,2|min:0',
            'is_active' => 'sometimes|boolean',
        ]);

        $variant = $product->service
            ->serviceVariants()
            ->findOrFail($variantId);

        $variant->update([
            'variant_name' => $data['variant_name'],
            'selling_price' => $data['selling_price'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Varian jasa berhasil diperbarui.');
    }

    public function destroy(Product $product, int $variantId)
    {
        abort_unless($product->product_type === 'service', 404);

        $variant = $product->service
            ->serviceVariants()
            ->findOrFail($variantId);

        $variant->update(['is_active' => false]);

        return back()->with('success', 'Varian jasa berhasil dinonaktifkan.');
    }
}
