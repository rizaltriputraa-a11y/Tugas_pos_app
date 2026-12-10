<?php

namespace App\Http\Controllers;

use App\Models\SalesMaster;
use App\Models\PaymentsMaster;
use App\Models\Product;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();

        // Jumlah transaksi hari ini
        $totalTransactions = SalesMaster::whereDate(
            'transaction_date',
            $today
        )
        ->whereNull('status_hapus')
        ->count();

        // Pendapatan hari ini
        $totalIncome = PaymentsMaster::whereHas('sale', function ($query) use ($today) {
            $query->whereDate('transaction_date', $today)
                ->whereNull('status_hapus');
        })->sum('grand_total');

        // Jumlah seluruh produk
        $totalProducts = Product::count();

        // Jumlah produk dengan stok menipis (1 sampai 5)
        $lowStock = Product::whereBetween('stock', [1, 5])->count();

        // Jumlah produk yang stoknya habis
        $outOfStock = Product::where('stock', '<=', 0)->count();

        // Daftar produk stok menipis
        $lowStockProducts = Product::whereBetween('stock', [1, 5])
            ->orderBy('stock', 'asc')
            ->get();

        // Daftar produk stok habis
        $outOfStockProducts = Product::where('stock', '<=', 0)
            ->orderBy('name', 'asc')
            ->get();

        // Transaksi terbaru
        $recentTransactions = SalesMaster::with([
            'cashier',
            'payment'
        ])
        ->withCount([
            'activeDetails as active_items_count'
        ])
        ->whereNull('status_hapus')
        ->orderByDesc('id')
        ->limit(5)
        ->get();

        // Grafik penjualan tujuh hari
        $chartLabels = [];
        $chartData = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);

            $chartLabels[] = $date->format('d/m');

            $income = PaymentsMaster::whereHas('sale', function ($query) use ($date) {
                $query->whereDate('transaction_date', $date)
                    ->whereNull('status_hapus');
            })->sum('grand_total');

            $chartData[] = (int) $income;
        }

        return view('dashboard.index', compact(
            'totalTransactions',
            'totalIncome',
            'totalProducts',
            'lowStock',
            'outOfStock',
            'lowStockProducts',
            'outOfStockProducts',
            'recentTransactions',
            'chartLabels',
            'chartData'
        ));
    }
}
