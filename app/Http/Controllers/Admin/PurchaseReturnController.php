<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnDetail;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PurchaseReturnController extends Controller
{
    public function index()
    {
        $returns = PurchaseReturn::with([
            'purchase.supplier',
            'user',
            'details.product',
        ])
            ->latest()
            ->paginate(10);

        return view('admin.purchase-returns.index', compact('returns'));
    }

    public function create()
    {
        $purchases = Purchase::with([
            'supplier',
            'details.product',
        ])
            ->latest('purchase_date')
            ->get();

        return view('admin.purchase-returns.create', compact('purchases'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'purchase_id' => ['required', 'exists:purchases,id'],
            'return_date' => ['required', 'date'],
            'products' => ['required', 'array', 'min:1'],
            'products.*.purchase_detail_id' => [
                'required',
                'distinct',
                'exists:purchase_details,id',
            ],
            'products.*.quantity' => [
                'required',
                'integer',
                'min:1',
            ],
            'products.*.reason' => [
                'required',
                'in:rusak,penyok,kedaluwarsa,tidak_sesuai,lainnya',
            ],
            'products.*.note' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($validated) {
            // Mengunci nota pembelian agar retur bersamaan
            // tidak menyebabkan jumlah retur melebihi pembelian.
            $purchase = Purchase::whereKey($validated['purchase_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $totalItems = 0;
            $totalQuantity = 0;
            $returnLines = [];

            foreach ($validated['products'] as $line) {
                $purchaseDetail = $purchase->details()
                    ->whereKey($line['purchase_detail_id'])
                    ->lockForUpdate()
                    ->first();

                if (!$purchaseDetail) {
                    throw ValidationException::withMessages([
                        'products' => 'Produk tidak sesuai dengan nota pembelian.',
                    ]);
                }

                $alreadyReturned = PurchaseReturnDetail::where(
                    'purchase_detail_id',
                    $purchaseDetail->id
                )->sum('quantity');

                $remaining = $purchaseDetail->quantity - $alreadyReturned;

                if ($line['quantity'] > $remaining) {
                    throw ValidationException::withMessages([
                        'products' => 'Jumlah retur produk '
                            . $purchaseDetail->product->name
                            . ' melebihi sisa pembelian. Sisa yang dapat diretur: '
                            . $remaining,
                    ]);
                }

                $product = Product::whereKey($purchaseDetail->product_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($line['quantity'] > $product->stock) {
                    throw ValidationException::withMessages([
                        'products' => 'Stok produk '
                            . $product->name
                            . ' tidak mencukupi untuk retur.',
                    ]);
                }

                $returnLines[] = [
                    'purchase_detail_id' => $purchaseDetail->id,
                    'product_id' => $product->id,
                    'quantity' => $line['quantity'],
                    'reason' => $line['reason'],
                    'note' => $line['note'] ?? null,
                    'product' => $product,
                ];

                $totalItems++;
                $totalQuantity += $line['quantity'];
            }

            // Buat nomor sementara agar tidak terjadi duplikasi.
            $return = PurchaseReturn::create([
                'return_number' => 'TMP-' . Str::random(20),
                'purchase_id' => $purchase->id,
                'user_id' => auth()->id(),
                'return_date' => $validated['return_date'],
                'total_items' => $totalItems,
                'total_quantity' => $totalQuantity,
            ]);

            // Nomor retur berdasarkan ID yang sudah dibuat.
            $return->update([
                'return_number' => 'RT' . str_pad(
                    $return->id,
                    3,
                    '0',
                    STR_PAD_LEFT
                ),
            ]);

            foreach ($returnLines as $line) {
                PurchaseReturnDetail::create([
                    'purchase_return_id' => $return->id,
                    'purchase_detail_id' => $line['purchase_detail_id'],
                    'product_id' => $line['product_id'],
                    'quantity' => $line['quantity'],
                    'reason' => $line['reason'],
                    'note' => $line['note'],
                ]);

                // Kurangi stok otomatis.
                $line['product']->decrement('stock', $line['quantity']);
            }
        });

        return redirect()
            ->route('admin.purchase-returns.index')
            ->with('success', 'Retur pembelian berhasil disimpan dan stok telah diperbarui.');
    }

    public function show(PurchaseReturn $purchaseReturn)
    {
        $purchaseReturn->load([
            'purchase.supplier',
            'user',
            'details.product',
            'details.purchaseDetail',
        ]);

        return view(
            'admin.purchase-returns.show',
            compact('purchaseReturn')
        );
    }
}
