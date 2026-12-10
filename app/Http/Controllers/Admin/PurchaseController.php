<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseController extends Controller
{
    public function index()
    {
        $purchases = Purchase::with(['supplier', 'user'])
            ->latest()
            ->paginate(10);

        return view('admin.purchases.index', compact('purchases'));
    }

    public function create()
    {
        $suppliers = Supplier::orderBy('name')->get();
        $products = Product::orderBy('name')->get();

        return view('admin.purchases.create', compact(
            'suppliers',
            'products'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'purchase_date' => 'required|date',
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|exists:products,id',
            'products.*.quantity' => 'required|integer|min:1|max:999999',
            'products.*.unit_cost' => 'required|integer|min:0',
        ]);

        DB::transaction(function () use ($validated) {
            $purchase = Purchase::create([
                'invoice_number' => $this->generateInvoiceNumber(),
                'supplier_id' => $validated['supplier_id'],
                'user_id' => auth()->id(),
                'purchase_date' => $validated['purchase_date'],
                'total_items' => 0,
                'total_price' => 0,
            ]);

            $totalItems = 0;
            $totalPrice = 0;
            $productIds = [];

            foreach ($validated['products'] as $item) {
                $product = Product::lockForUpdate()
                    ->findOrFail($item['product_id']);

                $quantity = (int) $item['quantity'];
                $unitCost = (int) $item['unit_cost'];
                $subtotal = $quantity * $unitCost;

                PurchaseDetail::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_cost' => $unitCost,
                    'subtotal' => $subtotal,
                ]);

                $product->increment('stock', $quantity);

                $productIds[] = $product->id;

                $totalItems += $quantity;
                $totalPrice += $subtotal;
            }

            $purchase->update([
                'total_items' => $totalItems,
                'total_price' => $totalPrice,
            ]);

            // Sesuaikan harga modal berdasarkan pembelian terakhir.
            foreach (array_unique($productIds) as $productId) {
                $this->syncProductCostPrice($productId);
            }
        });

        return redirect()
            ->route('admin.purchases.index')
            ->with('success', 'Pembelian berhasil disimpan.');
    }

    public function show(Purchase $purchase)
    {
        $purchase->load([
            'supplier',
            'user',
            'details.product',
        ]);

        return view('admin.purchases.show', compact('purchase'));
    }

    public function edit(Purchase $purchase)
    {
        $purchase->load('details');

        $suppliers = Supplier::orderBy('name')->get();
        $products = Product::orderBy('name')->get();

        return view('admin.purchases.edit', compact(
            'purchase',
            'suppliers',
            'products'
        ));
    }

    public function update(Request $request, Purchase $purchase)
    {
        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'purchase_date' => 'required|date',
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|exists:products,id',
            'products.*.quantity' => 'required|integer|min:1',
            'products.*.unit_cost' => 'required|integer|min:0',
        ]);

        DB::transaction(function () use ($validated, $purchase) {
            $purchase = Purchase::lockForUpdate()
                ->findOrFail($purchase->id);

            $oldDetails = $purchase->details()
                ->lockForUpdate()
                ->get();

            $oldQuantities = [];

            foreach ($oldDetails as $detail) {
                $productId = $detail->product_id;

                $oldQuantities[$productId] =
                    ($oldQuantities[$productId] ?? 0)
                    + (int) $detail->quantity;
            }

            $newQuantities = [];

            foreach ($validated['products'] as $item) {
                $productId = (int) $item['product_id'];

                $newQuantities[$productId] =
                    ($newQuantities[$productId] ?? 0)
                    + (int) $item['quantity'];
            }

            $productIds = array_unique(array_merge(
                array_keys($oldQuantities),
                array_keys($newQuantities)
            ));

            $lockedProducts = Product::whereIn('id', $productIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // Validasi stok sebelum mengubah pembelian.
            foreach ($productIds as $productId) {
                $product = $lockedProducts->get($productId);

                if (!$product) {
                    throw ValidationException::withMessages([
                        'products' => 'Produk pembelian tidak ditemukan.',
                    ]);
                }

                $oldQuantity = $oldQuantities[$productId] ?? 0;
                $newQuantity = $newQuantities[$productId] ?? 0;

                $resultingStock =
                    $product->stock - $oldQuantity + $newQuantity;

                if ($resultingStock < 0) {
                    throw ValidationException::withMessages([
                        'products' =>
                            'Stok ' . $product->name .
                            ' tidak cukup untuk mengurangi jumlah pembelian. ' .
                            'Sebagian barang kemungkinan sudah terjual.',
                    ]);
                }
            }

            // Sesuaikan stok berdasarkan selisih pembelian.
            foreach ($productIds as $productId) {
                $product = $lockedProducts->get($productId);

                $oldQuantity = $oldQuantities[$productId] ?? 0;
                $newQuantity = $newQuantities[$productId] ?? 0;

                $product->stock =
                    $product->stock - $oldQuantity + $newQuantity;

                $product->save();
            }

            // Hapus detail lama.
            $purchase->details()->delete();

            $totalItems = 0;
            $totalPrice = 0;

            // Simpan detail pembelian yang baru.
            foreach ($validated['products'] as $item) {
                $productId = (int) $item['product_id'];
                $quantity = (int) $item['quantity'];
                $unitCost = (int) $item['unit_cost'];
                $subtotal = $quantity * $unitCost;

                PurchaseDetail::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'unit_cost' => $unitCost,
                    'subtotal' => $subtotal,
                ]);

                $totalItems += $quantity;
                $totalPrice += $subtotal;
            }

            $purchase->update([
                'supplier_id' => $validated['supplier_id'],
                'purchase_date' => $validated['purchase_date'],
                'total_items' => $totalItems,
                'total_price' => $totalPrice,
            ]);

            // Perbarui harga modal semua produk yang terdampak.
            foreach ($productIds as $productId) {
                $this->syncProductCostPrice($productId);
            }
        });

        return redirect()
            ->route('admin.purchases.show', $purchase)
            ->with('success', 'Pembelian berhasil diperbarui.');
    }

    public function destroy(Purchase $purchase)
    {
        DB::transaction(function () use ($purchase) {
            $purchase = Purchase::lockForUpdate()
                ->findOrFail($purchase->id);

            $details = $purchase->details()
                ->lockForUpdate()
                ->get();

            $quantities = [];

            foreach ($details as $detail) {
                $productId = $detail->product_id;

                $quantities[$productId] =
                    ($quantities[$productId] ?? 0)
                    + (int) $detail->quantity;
            }

            $products = Product::whereIn(
                'id',
                array_keys($quantities)
            )
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // Validasi stok sebelum menghapus pembelian.
            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);

                if (!$product) {
                    throw ValidationException::withMessages([
                        'purchase' => 'Barang pada pembelian tidak ditemukan.',
                    ]);
                }

                if ($product->stock < $quantity) {
                    throw ValidationException::withMessages([
                        'purchase' =>
                            'Pembelian tidak dapat dihapus karena stok ' .
                            $product->name .
                            ' sudah berkurang akibat transaksi lain.',
                    ]);
                }
            }

            // Kurangi stok sesuai jumlah pembelian yang dihapus.
            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);

                $product->stock -= $quantity;
                $product->save();
            }

            // Hapus detail dan master pembelian.
            $purchase->details()->delete();
            $purchase->delete();

            // Sesuaikan harga modal dengan pembelian terakhir tersisa.
            foreach (array_keys($quantities) as $productId) {
                $this->syncProductCostPrice($productId);
            }
        });

        return redirect()
            ->route('admin.purchases.index')
            ->with(
                'success',
                'Pembelian berhasil dihapus dan stok telah disesuaikan.'
            );
    }

    /**
     * Menyesuaikan harga modal berdasarkan pembelian terakhir
     * yang masih tersimpan.
     */
    private function syncProductCostPrice(int $productId): void
    {
        $latestCost = DB::table('purchase_details')
            ->join(
                'purchases',
                'purchase_details.purchase_id',
                '=',
                'purchases.id'
            )
            ->where('purchase_details.product_id', $productId)
            ->orderByDesc('purchases.purchase_date')
            ->orderByDesc('purchases.id')
            ->orderByDesc('purchase_details.id')
            ->value('purchase_details.unit_cost');

        // Jika belum ada riwayat pembelian tersisa,
        // pertahankan harga modal yang sudah ada.
        if ($latestCost !== null) {
            Product::whereKey($productId)->update([
                'cost_price' => $latestCost,
            ]);
        }
    }

    private function generateInvoiceNumber(): string
    {
        $lastPurchase = Purchase::where(
            'invoice_number',
            'like',
            'P%'
        )
            ->orderByDesc('id')
            ->first();

        $number = 1;

        if (
            $lastPurchase &&
            preg_match(
                '/^P(\d+)$/',
                $lastPurchase->invoice_number,
                $matches
            )
        ) {
            $number = ((int) $matches[1]) + 1;
        }

        do {
            $invoice = 'P' . str_pad(
                $number,
                3,
                '0',
                STR_PAD_LEFT
            );

            $number++;
        } while (
            Purchase::where('invoice_number', $invoice)->exists()
        );

        return $invoice;
    }
}
