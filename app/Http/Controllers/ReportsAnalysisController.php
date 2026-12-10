<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\SalesDetail;
use App\Models\SalesMaster;
use App\Models\PaymentsMaster;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportsAnalysisController extends Controller
{
    public function index(Request $request)
    {
        $month = $request->input('month', now()->format('Y-m'));

        try {
            $selectedMonth = Carbon::createFromFormat('Y-m', $month);
        } catch (\Throwable $e) {
            $selectedMonth = now()->startOfMonth();
            $month = $selectedMonth->format('Y-m');
        }

        $startDate = $selectedMonth->copy()->startOfMonth()->toDateString();
        $endDate = $selectedMonth->copy()->endOfMonth()->toDateString();

        // PRODUK TERLARIS BULANAN
        $bestSellingProducts = SalesDetail::query()
            ->join('sales_master', 'sales_details.sale_id', '=', 'sales_master.id')
            ->join('products', 'sales_details.product_id', '=', 'products.id')
            ->whereNull('sales_master.status_hapus')
            ->whereNull('sales_details.status_hapus')
            ->whereBetween('sales_master.transaction_date', [
                $startDate,
                $endDate,
            ])
            ->select(
                'products.id',
                'products.code',
                'products.name',
                DB::raw('SUM(sales_details.quantity) as total_quantity'),
                DB::raw('SUM(sales_details.subtotal) as total_sales')
            )
            ->groupBy(
                'products.id',
                'products.code',
                'products.name'
            )
            ->orderByDesc('total_quantity')
            ->limit(10)
            ->get();

        // FREKUENSI TRANSAKSI CUSTOMER BULANAN
        $customerTransactions = SalesMaster::query()
            ->join('customers', 'sales_master.customer_id', '=', 'customers.id')
            ->leftJoin('payments_master', 'sales_master.id', '=', 'payments_master.sale_id')
            ->whereNull('sales_master.status_hapus')
            ->whereBetween('sales_master.transaction_date', [
                $startDate,
                $endDate,
            ])
            ->select(
                'customers.id',
                'customers.name as customer_name',
                DB::raw('COUNT(sales_master.id) as transaction_count'),
                DB::raw('COALESCE(SUM(payments_master.grand_total), 0) as total_spent')
            )
            ->groupBy(
                'customers.id',
                'customers.name'
            )
            ->orderByDesc('transaction_count')
            ->limit(10)
            ->get();

        // KEUNTUNGAN BULANAN 12 BULAN TERAKHIR
        $monthlyProfits = collect();

        for ($i = 11; $i >= 0; $i--) {
            $period = now()->startOfMonth()->subMonths($i);

            $salesTotal = PaymentsMaster::query()
                ->whereHas('sale', function ($query) use ($period) {
                    $query->whereNull('status_hapus')
                        ->whereYear('transaction_date', $period->year)
                        ->whereMonth('transaction_date', $period->month);
                })
                ->sum('grand_total');

            $costTotal = SalesDetail::query()
                ->whereNull('status_hapus')
                ->whereHas('sale', function ($query) use ($period) {
                    $query->whereNull('status_hapus')
                        ->whereYear('transaction_date', $period->year)
                        ->whereMonth('transaction_date', $period->month);
                })
                ->selectRaw('COALESCE(SUM(quantity * cost_price), 0) as total_cost')
                ->value('total_cost');

            $monthlyProfits->push([
                'month' => $period->format('M Y'),
                'sales' => (int) $salesTotal,
                'cost' => (int) $costTotal,
                'profit' => (int) $salesTotal - (int) $costTotal,
            ]);
        }

        // LAPORAN STOK
        $stockProducts = Product::with('category')
            ->orderBy('name')
            ->get();

        // NILAI PERSEDIAAN
        $inventoryValue = Product::query()
            ->selectRaw('COALESCE(SUM(stock * cost_price), 0) as total_value')
            ->value('total_value');

        // PRODUK KURANG LAKU: PENJUALAN 7 HARI TERAKHIR DI BAWAH 5
        $weekStart = now()->subDays(6)->startOfDay();
        $weekEnd = now()->endOfDay();

        $weeklySales = SalesDetail::query()
            ->join('sales_master', 'sales_details.sale_id', '=', 'sales_master.id')
            ->whereNull('sales_master.status_hapus')
            ->whereNull('sales_details.status_hapus')
            ->whereBetween('sales_master.transaction_date', [
                $weekStart->toDateString(),
                $weekEnd->toDateString(),
            ])
            ->select(
                'sales_details.product_id',
                DB::raw('SUM(sales_details.quantity) as weekly_sold')
            )
            ->groupBy('sales_details.product_id');

        $unsoldProducts = Product::query()
            ->leftJoinSub($weeklySales, 'weekly_sales', function ($join) {
                $join->on('products.id', '=', 'weekly_sales.product_id');
            })
            ->select(
                'products.id',
                'products.code',
                'products.name',
                'products.stock',
                DB::raw('COALESCE(weekly_sales.weekly_sold, 0) as weekly_sold')
            )
            ->whereRaw('COALESCE(weekly_sales.weekly_sold, 0) < 5')
            ->orderBy('weekly_sold')
            ->get();

        return view('reports.analysis', compact(
            'month',
            'bestSellingProducts',
            'customerTransactions',
            'monthlyProfits',
            'stockProducts',
            'inventoryValue',
            'unsoldProducts'
        ));
    }
}
