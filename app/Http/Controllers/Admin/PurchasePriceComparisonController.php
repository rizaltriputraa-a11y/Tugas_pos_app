<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PurchaseDetail;
use Illuminate\Http\Request;

class PurchasePriceComparisonController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $search = $request->search;

        $details = PurchaseDetail::with([
            'product',
            'purchase.supplier',
        ])
            ->whereHas('product')
            ->whereHas('purchase.supplier')
            ->when($search, function ($query) use ($search) {
                $query->whereHas('product', function ($productQuery) use ($search) {
                    $productQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->get()
            ->sortByDesc(function ($detail) {
                return $detail->purchase->purchase_date->format('Ymd')
                    . str_pad($detail->purchase_id, 12, '0', STR_PAD_LEFT)
                    . str_pad($detail->id, 12, '0', STR_PAD_LEFT);
            });

        $comparisons = $details
            ->groupBy('product_id')
            ->map(function ($productDetails) {
                $product = $productDetails->first()->product;

                // Ambil satu harga pembelian terakhir
                // dari setiap supplier.
                $supplierPrices = $productDetails
                    ->groupBy(function ($detail) {
                        return $detail->purchase->supplier_id;
                    })
                    ->map(function ($supplierDetails) {
                        $latest = $supplierDetails->first();

                        return [
                            'supplier' => $latest->purchase->supplier->name,
                            'price' => (int) $latest->unit_cost,
                            'date' => $latest->purchase->purchase_date,
                            'invoice' => $latest->purchase->invoice_number,
                        ];
                    })
                    ->values();

                $prices = $supplierPrices->pluck('price')->all();

                $cheapestPrice = min($prices);
                $highestPrice = max($prices);

                $cheapestSupplier = $supplierPrices->firstWhere(
                    'price',
                    $cheapestPrice
                );

                return [
                    'product' => $product,
                    'suppliers' => $supplierPrices,
                    'cheapest_price' => $cheapestPrice,
                    'highest_price' => $highestPrice,
                    'difference' => $highestPrice - $cheapestPrice,
                    'cheapest_supplier' => $cheapestSupplier['supplier'],
                ];
            })

            // HANYA tampilkan produk yang dibeli
            // dari minimal dua supplier berbeda.
            ->filter(function ($item) {
                return $item['suppliers']->count() >= 2;
            })

            ->sortBy(function ($item) {
                return $item['product']->name;
            })
            ->values();

        return view(
            'admin.purchases.price-comparison',
            compact('comparisons', 'search')
        );
    }
}
