<?php

namespace App\Http\Controllers;

use App\Models\SalesMaster;
use App\Models\SalesDetail;
use App\Models\PaymentsMaster;
use App\Models\Product;
use App\Models\User;
use App\Models\ActivityLog;
use App\Models\Customer;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TransactionController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | MENAMPILKAN HALAMAN TRANSAKSI
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
{
    $sale = null;

    $products = Product::orderBy('name')->get();
    $customers = Customer::orderBy('name')->get();

    $cashiers = User::whereIn('role', ['admin', 'kasir'])
        ->where('is_active', true)
        ->orderBy('name')
        ->get();

    $invoiceNumber = strtoupper(trim(
        (string) $request->query('invoice_number')
    ));

    if ($invoiceNumber !== '') {
        $sale = SalesMaster::with([
            'cashier',
            'customer',
            'activeDetails.product',
            'payment'
        ])
            ->where('invoice_number', $invoiceNumber)
            ->whereNull('status_hapus')
            ->first();

        // Jika invoice tidak ditemukan, sale tetap null.
        // Halaman akan menampilkan form transaksi baru.
    }

    return view('transactions.index', compact(
        'sale',
        'products',
        'customers',
        'cashiers',
        'invoiceNumber'
    ));
}


    /*
    |--------------------------------------------------------------------------
    | VALIDASI DATA TRANSAKSI
    |--------------------------------------------------------------------------
    */

    private function transactionRules(): array
    {
        $rules = [
            'customer_id' => [
                'nullable',
                Rule::exists('customers', 'id'),
            ],

            'transaction_date' => [
                'required',
                'date',
                'after_or_equal:today'
            ],

            'items' => [
                'required',
                'array',
                'min:1'
            ],

            'items.*' => [
                'required',
                'integer',
                'min:1'
            ],

            'item_discounts' => [
                'nullable',
                'array'
            ],

            'item_discounts.*' => [
                'nullable',
                'integer',
                'min:0'
            ],

            'discount_percent' => [
                'required',
                'numeric',
                'min:0',
                'max:100'
            ],

            'amount_paid' => [
                'required',
                'integer',
                'min:0'
            ],
        ];

        if (auth()->user()->role === 'admin') {
            $rules['cashier_id'] = [
                'required',
                Rule::exists('users', 'id')->where(
                    fn ($query) => $query
                        ->whereIn('role', ['admin', 'kasir'])
                        ->where('is_active', true)
                )
            ];
        }

        return $rules;
    }


    /*
    |--------------------------------------------------------------------------
    | MENYIMPAN TRANSAKSI BARU
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $validated = $request->validate(
            $this->transactionRules()
        );

        $cashierId = auth()->user()->role === 'kasir'
            ? auth()->id()
            : $validated['cashier_id'];

        $customerId = $validated['customer_id'] ?? null;

        DB::transaction(function () use (
            $validated,
            $cashierId,
            $customerId
        ) {
            $sale = SalesMaster::create([
                'invoice_number' => null,
                'cashier_id' => $cashierId,
                'customer_id' => $customerId,
                'transaction_date' => $validated['transaction_date'],
            ]);

            // Nomor invoice mengikuti ID transaksi.
            $invoiceNumber = 'N' . str_pad(
                $sale->id,
                3,
                '0',
                STR_PAD_LEFT
            );

            $sale->update([
                'invoice_number' => $invoiceNumber
            ]);

            $totalItems = 0;
            $totalPrice = 0;
            $totalItemDiscount = 0;

            foreach ($validated['items'] as $productId => $quantity) {
                $product = Product::whereKey($productId)
                    ->lockForUpdate()
                    ->first();

                if (!$product) {
                    throw ValidationException::withMessages([
                        'items' => 'Ada barang yang tidak ditemukan.'
                    ]);
                }

                if ($quantity > $product->stock) {
                    throw ValidationException::withMessages([
                        'items' => 'Stok ' . $product->name .
                            ' tidak mencukupi.'
                    ]);
                }

                $unitPrice = (int) $product->price;

                $itemDiscount = (int) (
                    $validated['item_discounts'][$productId] ?? 0
                );

                if ($itemDiscount > $unitPrice) {
                    throw ValidationException::withMessages([
                        'item_discounts.' . $productId =>
                            'Diskon barang tidak boleh melebihi harga satuan.'
                    ]);
                }

                $grossSubtotal = $unitPrice * $quantity;
                $itemDiscountTotal = $itemDiscount * $quantity;

                $subtotal = $grossSubtotal - $itemDiscountTotal;

                SalesDetail::create([
                    'sale_id' => $sale->id,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'cost_price' => $product->cost_price ?? 0,
                    'discount_amount' => $itemDiscount,
                    'subtotal' => $subtotal,
                ]);

                // Kurangi stok.
                $product->decrement('stock', $quantity);

                $totalItems += $quantity;
                $totalPrice += $grossSubtotal;
                $totalItemDiscount += $itemDiscountTotal;
            }

            // Diskon persen transaksi dihitung setelah diskon barang.
            $priceAfterItemDiscount = $totalPrice - $totalItemDiscount;

            $discountPercent = (float) $validated['discount_percent'];

            $transactionDiscount = (int) round(
                $priceAfterItemDiscount * $discountPercent / 100
            );

            // Total diskon = diskon barang + diskon transaksi.
            $discountAmount = $totalItemDiscount + $transactionDiscount;

            $grandTotal = $totalPrice - $discountAmount;

            $amountPaid = (int) $validated['amount_paid'];

            if ($amountPaid < $grandTotal) {
                throw ValidationException::withMessages([
                    'amount_paid' => 'Uang pembayaran belum mencukupi.'
                ]);
            }

            $change = $amountPaid - $grandTotal;

            PaymentsMaster::create([
                'sale_id' => $sale->id,
                'total_items' => $totalItems,
                'total_price' => $totalPrice,
                'discount_percent' => $discountPercent,
                'discount_amount' => $discountAmount,
                'grand_total' => $grandTotal,
                'amount_paid' => $amountPaid,
                'change_amount' => $change,
                'denominations' => $this->calculateDenominations($change),
            ]);

            ActivityLog::create([
                'user_id' => auth()->id(),
                'action' => 'create_transaction',
                'description' => 'Membuat invoice ' . $invoiceNumber,
            ]);
        });

        return redirect()
            ->route('transactions.index')
            ->with('success', 'Transaksi berhasil disimpan.');
    }


    /*
    |--------------------------------------------------------------------------
    | MEMPERBARUI TRANSAKSI
    |--------------------------------------------------------------------------
    */

    public function update(Request $request, SalesMaster $sale)
    {
        $validated = $request->validate(
            $this->transactionRules()
        );

        $cashierId = auth()->user()->role === 'kasir'
            ? $sale->cashier_id
            : $validated['cashier_id'];

        $customerId = $validated['customer_id'] ?? null;

        DB::transaction(function () use (
            $validated,
            $sale,
            $cashierId,
            $customerId
        ) {
            $sale = SalesMaster::whereKey($sale->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($sale->status_hapus !== null) {
                throw ValidationException::withMessages([
                    'invoice' => 'Invoice sudah dihapus.'
                ]);
            }

            $oldDetails = SalesDetail::where('sale_id', $sale->id)
                ->whereNull('status_hapus')
                ->get();

            $oldDetailsByProduct = $oldDetails->keyBy('product_id');

            /*
             * Kembalikan stok detail lama terlebih dahulu.
             */

            foreach ($oldDetails as $detail) {
                $product = Product::whereKey($detail->product_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $product->increment('stock', $detail->quantity);
            }

            /*
             * Tandai detail lama yang dihapus dari keranjang.
             */

            foreach ($oldDetails as $detail) {
                if (!array_key_exists(
                    $detail->product_id,
                    $validated['items']
                )) {
                    $detail->update([
                        'status_hapus' => '*'
                    ]);
                }
            }

            $totalItems = 0;
            $totalPrice = 0;
            $totalItemDiscount = 0;

            /*
             * Simpan detail transaksi yang baru.
             */

            foreach ($validated['items'] as $productId => $quantity) {
                $product = Product::whereKey($productId)
                    ->lockForUpdate()
                    ->first();

                if (!$product) {
                    throw ValidationException::withMessages([
                        'items' => 'Ada barang yang tidak ditemukan.'
                    ]);
                }

                $oldDetail = $oldDetailsByProduct->get($product->id);

                if ($oldDetail) {
                    // Pertahankan harga dan HPP detail lama.
                    $unitPrice = (int) $oldDetail->unit_price;
                    $costPrice = (int) ($oldDetail->cost_price ?? 0);
                } else {
                    // Barang baru menggunakan harga dan HPP saat ini.
                    $unitPrice = (int) $product->price;
                    $costPrice = (int) ($product->cost_price ?? 0);
                }

                $itemDiscount = (int) (
                    $validated['item_discounts'][$productId] ?? 0
                );

                if ($itemDiscount > $unitPrice) {
                    throw ValidationException::withMessages([
                        'item_discounts.' . $productId =>
                            'Diskon barang tidak boleh melebihi harga satuan.'
                    ]);
                }

                if ($quantity > $product->stock) {
                    throw ValidationException::withMessages([
                        'items' => 'Stok ' . $product->name .
                            ' tidak mencukupi.'
                    ]);
                }

                $grossSubtotal = $unitPrice * $quantity;
                $itemDiscountTotal = $itemDiscount * $quantity;

                $subtotal = $grossSubtotal - $itemDiscountTotal;

                if ($oldDetail) {
                    // Tandai perubahan jumlah, diskon, atau subtotal.
                    $detailChanged =
                        (int) $oldDetail->quantity !== (int) $quantity ||
                        (int) ($oldDetail->discount_amount ?? 0) !== $itemDiscount ||
                        (int) $oldDetail->subtotal !== $subtotal;

                    $oldDetail->update([
                        'quantity' => $quantity,
                        'discount_amount' => $itemDiscount,
                        'subtotal' => $subtotal,
                        'status_edit' => $detailChanged
                            ? '*'
                            : $oldDetail->status_edit,
                    ]);
                } else {
                    SalesDetail::create([
                        'sale_id' => $sale->id,
                        'product_id' => $product->id,
                        'quantity' => $quantity,
                        'unit_price' => $unitPrice,
                        'cost_price' => $costPrice,
                        'discount_amount' => $itemDiscount,
                        'subtotal' => $subtotal,
                    ]);
                }

                $product->decrement('stock', $quantity);

                $totalItems += $quantity;
                $totalPrice += $grossSubtotal;
                $totalItemDiscount += $itemDiscountTotal;
            }

            // Diskon persen dihitung setelah diskon per barang.
            $priceAfterItemDiscount = $totalPrice - $totalItemDiscount;

            $discountPercent = (float) $validated['discount_percent'];

            $transactionDiscount = (int) round(
                $priceAfterItemDiscount * $discountPercent / 100
            );

            $discountAmount = $totalItemDiscount + $transactionDiscount;

            $grandTotal = $totalPrice - $discountAmount;

            $amountPaid = (int) $validated['amount_paid'];

            if ($amountPaid < $grandTotal) {
                throw ValidationException::withMessages([
                    'amount_paid' =>
                        'Uang pembayaran belum mencukupi. Silakan sesuaikan pembayaran.'
                ]);
            }

            $change = $amountPaid - $grandTotal;

            $sale->update([
                'cashier_id' => $cashierId,
                'customer_id' => $customerId,
                'transaction_date' => $validated['transaction_date'],
                'status_edit' => '*',
            ]);

            PaymentsMaster::updateOrCreate(
                ['sale_id' => $sale->id],
                [
                    'total_items' => $totalItems,
                    'total_price' => $totalPrice,
                    'discount_percent' => $discountPercent,
                    'discount_amount' => $discountAmount,
                    'grand_total' => $grandTotal,
                    'amount_paid' => $amountPaid,
                    'change_amount' => $change,
                    'denominations' => $this->calculateDenominations($change),
                ]
            );

            ActivityLog::create([
                'user_id' => auth()->id(),
                'action' => 'update_transaction',
                'description' => 'Mengubah invoice ' . $sale->invoice_number,
            ]);
        });

        return redirect()
            ->route('transactions.index')
            ->with('success', 'Transaksi berhasil diperbarui.');
    }


    /*
    |--------------------------------------------------------------------------
    | MENGHAPUS SELURUH INVOICE
    |--------------------------------------------------------------------------
    */

    public function destroy(SalesMaster $sale)
    {
        DB::transaction(function () use ($sale) {
            $sale = SalesMaster::whereKey($sale->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($sale->status_hapus !== null) {
                throw ValidationException::withMessages([
                    'invoice' => 'Invoice sudah dihapus sebelumnya.'
                ]);
            }

            $details = SalesDetail::where('sale_id', $sale->id)
                ->whereNull('status_hapus')
                ->get();

            // Kembalikan stok barang.
            foreach ($details as $detail) {
                $product = Product::whereKey($detail->product_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $product->increment('stock', $detail->quantity);

                // Detail tidak dihapus secara fisik.
                $detail->update([
                    'status_hapus' => '*'
                ]);
            }

            // Invoice tidak dihapus secara fisik.
            $sale->update([
                'status_hapus' => '*'
            ]);

            ActivityLog::create([
                'user_id' => auth()->id(),
                'action' => 'delete_transaction',
                'description' => 'Menghapus invoice ' . $sale->invoice_number,
            ]);
        });

        return redirect()
            ->route('transactions.index')
            ->with('success', 'Invoice berhasil dihapus dan stok dikembalikan.');
    }


    /*
    |--------------------------------------------------------------------------
    | MENGHITUNG PECAHAN UANG KEMBALIAN
    |--------------------------------------------------------------------------
    */

    private function calculateDenominations(int $change): array
    {
        $values = [
            100000,
            50000,
            20000,
            10000,
            5000,
            2000,
            1000,
            500,
            200,
            100
        ];

        $result = [];

        foreach ($values as $value) {
            $quantity = intdiv($change, $value);

            if ($quantity > 0) {
                $result[$value] = $quantity;
                $change %= $value;
            }
        }

        return $result;
    }

    /*
|--------------------------------------------------------------------------
| CETAK NOTA TRANSAKSI
|--------------------------------------------------------------------------
*/
    public function receipt(SalesMaster $sale)
    {
        // Ambil data transaksi beserta relasinya
        $sale->load([
            'cashier',
            'customer',
            'activeDetails.product',
            'payment',
        ]);

        // Transaksi yang sudah dihapus tidak boleh dicetak
        if ($sale->status_hapus !== null) {
            abort(404);
        }

        return view('transactions.receipt', compact('sale'));
    }

}
