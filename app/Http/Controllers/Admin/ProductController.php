<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
use App\Imports\ProductsImport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::with('category')
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('code', 'like', "%{$search}%")
                      ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.products.index', compact('products'));
    }

    public function create()
    {
        return view('admin.products.form', [
            'product' => new Product(),
            'categories' => Category::orderBy('name')->get(),
            'title' => 'Tambah Barang'
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'nullable|exists:categories,id',
            'code' => 'required|string|max:50|unique:products,code',
            'name' => 'required|string|max:150',
            'price' => 'required|integer|min:0',
            'stock' => 'required|integer|min:0',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')
                ->store('products', 'public');
        }

        Product::create($validated);

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Barang berhasil ditambahkan.');
    }

    public function edit(Product $product)
    {
        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::orderBy('name')->get(),
            'title' => 'Edit Barang'
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'category_id' => 'nullable|exists:categories,id',
            'code' => 'required|string|max:50|unique:products,code,' . $product->id,
            'name' => 'required|string|max:150',
            'price' => 'required|integer|min:0',
            'stock' => 'required|integer|min:0',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        if ($request->hasFile('image')) {
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }

            $validated['image'] = $request->file('image')
                ->store('products', 'public');
        }

        $product->update($validated);

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Barang berhasil diperbarui.');
    }

    /*
    |--------------------------------------------------------------------------
    | IMPORT DATA BARANG DARI EXCEL
    |--------------------------------------------------------------------------
    */

    public function import(Request $request)
    {
        $request->validate([
            'file' => [
                'required',
                'file',
                'mimes:xlsx,xls,csv',
                'max:10240',
            ],
        ]);

        Excel::import(
            new ProductsImport(),
            $request->file('file')
        );

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Data barang berhasil diimport.');
    }

    /*
    |--------------------------------------------------------------------------
    | MENGHAPUS BARANG
    |--------------------------------------------------------------------------
    */

    public function destroy(Product $product)
    {
        $result = DB::transaction(function () use ($product) {
            $product = Product::whereKey($product->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($product->salesDetails()->exists()) {
                return [
                    'blocked' => true,
                    'image' => null,
                ];
            }

            if ($product->purchaseDetails()->exists()) {
                return [
                    'blocked' => true,
                    'image' => null,
                ];
            }

            $imagePath = $product->image;

            $product->delete();

            return [
                'blocked' => false,
                'image' => $imagePath,
            ];
        });

        if ($result['blocked']) {
            return back()->with(
                'error',
                'Barang tidak dapat dihapus karena memiliki riwayat transaksi atau pembelian.'
            );
        }

        if ($result['image']) {
            Storage::disk('public')->delete($result['image']);
        }

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Barang berhasil dihapus.');
    }
}
