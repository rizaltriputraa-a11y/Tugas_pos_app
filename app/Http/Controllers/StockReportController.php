<?php

namespace App\Http\Controllers;

use App\Models\Product;

class StockReportController extends Controller
{
    public function index()
    {
        // Barang dengan stok 1 sampai 5
        $lowStockProducts = Product::with('category')
            ->whereBetween('stock', [1, 5])
            ->orderBy('stock', 'asc')
            ->orderBy('name', 'asc')
            ->get();

        // Barang yang stoknya habis
        $outOfStockProducts = Product::with('category')
            ->where('stock', '<=', 0)
            ->orderBy('name', 'asc')
            ->get();

        return view('reports.stock-minimum', compact(
            'lowStockProducts',
            'outOfStockProducts'
        ));
    }
}
