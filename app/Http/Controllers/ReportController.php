<?php

namespace App\Http\Controllers;

use App\Models\SalesMaster;
use App\Models\SalesDetail;
use App\Models\PurchaseDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class ReportController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | RIWAYAT TRANSAKSI
    |--------------------------------------------------------------------------
    */

    public function history(Request $request)
    {
        $request->validate([
            'invoice' => ['nullable', 'string', 'max:30'],
            'customer' => ['nullable', 'string', 'max:100'],
            'cashier' => ['nullable', 'string', 'max:100'],
            'cashier_id' => ['nullable', 'integer', 'exists:users,id'],
            'transaction_date' => ['nullable', 'date'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'period' => ['nullable', 'in:all,daily,weekly,monthly,quarterly,custom'],
        ]);

        $period = $request->input('period', 'all');
        $from = $request->input('from');
        $to = $request->input('to');

        if ($period === 'daily') {
            $from = Carbon::today()->toDateString();
            $to = Carbon::today()->toDateString();
        } elseif ($period === 'weekly') {
            $from = Carbon::now()->startOfWeek()->toDateString();
            $to = Carbon::now()->endOfWeek()->toDateString();
        } elseif ($period === 'monthly') {
            $from = Carbon::now()->startOfMonth()->toDateString();
            $to = Carbon::now()->endOfMonth()->toDateString();
        } elseif ($period === 'quarterly') {
            $from = Carbon::now()->firstOfQuarter()->toDateString();
            $to = Carbon::now()->lastOfQuarter()->toDateString();
        }

        $query = SalesMaster::with([
            'cashier',
            'customer',
            'payment',
            'activeDetails',
        ])
        ->withCount([
            'details as active_items_count' => function ($detail) {
                $detail->whereNull('status_hapus');
            }
        ])
        ->whereNull('status_hapus');

        if ($request->filled('invoice')) {
            $query->where('invoice_number', 'like', '%' . trim($request->invoice) . '%');
        }

        if ($request->filled('customer')) {
            $query->whereHas('customer', function ($customer) use ($request) {
                $customer->where('name', 'like', '%' . trim($request->customer) . '%');
            });
        }

        if ($request->filled('cashier_id')) {
            $query->where('cashier_id', $request->cashier_id);
        }

        if ($request->filled('cashier')) {
            $query->whereHas('cashier', function ($cashier) use ($request) {
                $cashier->where('name', 'like', '%' . trim($request->cashier) . '%');
            });
        }

        if ($request->filled('transaction_date')) {
            $query->whereDate('transaction_date', $request->transaction_date);
        }

        if ($from) {
            $query->whereDate('transaction_date', '>=', $from);
        }

        if ($to) {
            $query->whereDate('transaction_date', '<=', $to);
        }

        $transactions = $query
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $cashiers = DB::table('users')
            ->whereIn(
                'id',
                SalesMaster::whereNotNull('cashier_id')
                    ->distinct()
                    ->pluck('cashier_id')
            )
            ->orderBy('name')
            ->get(['id', 'name']);

        $detailTotals = DB::table('sales_details')
            ->select(
                'sale_id',
                DB::raw('SUM(quantity) as total_quantity')
            )
            ->whereNull('status_hapus')
            ->groupBy('sale_id');

        $cashierSales = DB::table('sales_master')
            ->leftJoin('users', 'sales_master.cashier_id', '=', 'users.id')
            ->leftJoin('payments_master', 'sales_master.id', '=', 'payments_master.sale_id')
            ->leftJoinSub($detailTotals, 'detail_totals', function ($join) {
                $join->on('sales_master.id', '=', 'detail_totals.sale_id');
            })
            ->whereNull('sales_master.status_hapus')
            ->when($from, function ($q) use ($from) {
                $q->whereDate('sales_master.transaction_date', '>=', $from);
            })
            ->when($to, function ($q) use ($to) {
                $q->whereDate('sales_master.transaction_date', '<=', $to);
            })
            ->when($request->filled('transaction_date'), function ($q) use ($request) {
                $q->whereDate('sales_master.transaction_date', $request->transaction_date);
            })
            ->when($request->filled('cashier_id'), function ($q) use ($request) {
                $q->where('sales_master.cashier_id', $request->cashier_id);
            })
            ->when($request->filled('cashier'), function ($q) use ($request) {
                $q->where('users.name', 'like', '%' . trim($request->cashier) . '%');
            })
            ->select(
                'sales_master.cashier_id',
                'users.name as cashier_name',
                DB::raw('COUNT(DISTINCT sales_master.id) as total_transactions'),
                DB::raw('SUM(COALESCE(detail_totals.total_quantity, 0)) as total_quantity'),
                DB::raw('SUM(COALESCE(payments_master.grand_total, 0)) as total_sales')
            )
            ->groupBy('sales_master.cashier_id', 'users.name')
            ->orderByDesc('total_sales')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | PERBANDINGAN HARGA PEMBELIAN ANTAR SUPPLIER
        |--------------------------------------------------------------------------
        */

        $purchaseDetails = PurchaseDetail::with([
            'product',
            'purchase.supplier',
        ])
            ->whereHas('product')
            ->whereHas('purchase.supplier')
            ->get()
            ->sortByDesc(function ($detail) {
                return Carbon::parse($detail->purchase->purchase_date)->format('Ymd')
                    . str_pad($detail->purchase_id, 12, '0', STR_PAD_LEFT)
                    . str_pad($detail->id, 12, '0', STR_PAD_LEFT);
            });

        $purchaseComparisons = $purchaseDetails
            ->groupBy('product_id')
            ->map(function ($productDetails) {
                $product = $productDetails->first()->product;

                $supplierPrices = $productDetails
                    ->groupBy(function ($detail) {
                        return $detail->purchase->supplier_id;
                    })
                    ->map(function ($supplierDetails) {
                        $latest = $supplierDetails->first();

                        return [
                            'supplier_id' => $latest->purchase->supplier_id,
                            'supplier_name' => $latest->purchase->supplier->name,
                            'price' => (int) $latest->unit_cost,
                            'date' => $latest->purchase->purchase_date,
                            'invoice' => $latest->purchase->invoice_number,
                        ];
                    })
                    ->values();

                $prices = $supplierPrices->pluck('price');

                $cheapestPrice = $prices->min();
                $highestPrice = $prices->max();

                return [
                    'product' => $product,
                    'suppliers' => $supplierPrices,
                    'cheapest_price' => $cheapestPrice,
                    'highest_price' => $highestPrice,
                    'difference' => $highestPrice - $cheapestPrice,
                ];
            })
            ->filter(function ($item) {
                return $item['suppliers']->count() >= 2;
            })
            ->sortBy(function ($item) {
                return $item['product']->name;
            })
            ->values();

        return view('reports.history', compact(
            'transactions',
            'period',
            'from',
            'to',
            'cashiers',
            'cashierSales',
            'purchaseComparisons'
        ));
    }


    /*
    |--------------------------------------------------------------------------
    | PENJUALAN PER KASIR
    |--------------------------------------------------------------------------
    */

    public function salesByCashier(Request $request)
    {
        $request->validate([
            'cashier_id' => ['nullable', 'integer', 'exists:users,id'],
            'period' => ['nullable', 'in:all,daily,weekly,monthly,quarterly,custom'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $period = $request->input('period', 'monthly');
        $from = $request->input('from');
        $to = $request->input('to');

        if ($period === 'daily') {
            $from = Carbon::today()->toDateString();
            $to = Carbon::today()->toDateString();
        } elseif ($period === 'weekly') {
            $from = Carbon::now()->startOfWeek()->toDateString();
            $to = Carbon::now()->endOfWeek()->toDateString();
        } elseif ($period === 'monthly') {
            $from = Carbon::now()->startOfMonth()->toDateString();
            $to = Carbon::now()->endOfMonth()->toDateString();
        } elseif ($period === 'quarterly') {
            $from = Carbon::now()->firstOfQuarter()->toDateString();
            $to = Carbon::now()->lastOfQuarter()->toDateString();
        } elseif ($period === 'all') {
            $from = null;
            $to = null;
        }

        $cashiers = DB::table('users')
            ->whereIn(
                'id',
                SalesMaster::whereNotNull('cashier_id')
                    ->distinct()
                    ->pluck('cashier_id')
            )
            ->orderBy('name')
            ->get(['id', 'name']);

        $query = SalesMaster::with([
            'cashier',
            'payment',
            'activeDetails.product',
        ])
        ->whereNull('status_hapus');

        if ($request->filled('cashier_id')) {
            $query->where('cashier_id', $request->cashier_id);
        }

        if ($from) {
            $query->whereDate('transaction_date', '>=', $from);
        }

        if ($to) {
            $query->whereDate('transaction_date', '<=', $to);
        }

        $transactions = $query
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $detailTotals = DB::table('sales_details')
            ->select(
                'sale_id',
                DB::raw('SUM(quantity) as total_quantity')
            )
            ->whereNull('status_hapus')
            ->groupBy('sale_id');

        $summaryQuery = DB::table('sales_master')
            ->leftJoin('payments_master', 'sales_master.id', '=', 'payments_master.sale_id')
            ->leftJoinSub($detailTotals, 'detail_totals', function ($join) {
                $join->on('sales_master.id', '=', 'detail_totals.sale_id');
            })
            ->whereNull('sales_master.status_hapus');

        if ($request->filled('cashier_id')) {
            $summaryQuery->where('sales_master.cashier_id', $request->cashier_id);
        }

        if ($from) {
            $summaryQuery->whereDate('sales_master.transaction_date', '>=', $from);
        }

        if ($to) {
            $summaryQuery->whereDate('sales_master.transaction_date', '<=', $to);
        }

        $summary = $summaryQuery
            ->selectRaw('COUNT(DISTINCT sales_master.id) as total_transactions')
            ->selectRaw('SUM(COALESCE(detail_totals.total_quantity, 0)) as total_quantity')
            ->selectRaw('SUM(COALESCE(payments_master.grand_total, 0)) as total_sales')
            ->first();

        $selectedCashier = null;

        if ($request->filled('cashier_id')) {
            $selectedCashier = DB::table('users')
                ->where('id', $request->cashier_id)
                ->value('name');
        }

        return view('reports.sales-by-cashier', compact(
            'transactions',
            'cashiers',
            'period',
            'from',
            'to',
            'summary',
            'selectedCashier'
        ));
    }


    /*
    |--------------------------------------------------------------------------
    | AUDIT TRANSAKSI
    |--------------------------------------------------------------------------
    */

    public function audit(Request $request)
    {
        $masterQuery = SalesMaster::with('cashier')
            ->where(function ($query) {
                $query->whereNotNull('status_edit')
                    ->orWhereNotNull('status_hapus');
            });

        if ($request->filled('invoice')) {
            $masterQuery->where('invoice_number', 'like', '%' . trim($request->invoice) . '%');
        }

        $masterAudits = $masterQuery
            ->orderByDesc('updated_at')
            ->paginate(10, ['*'], 'master_page')
            ->withQueryString();

        $detailQuery = SalesDetail::with([
            'sale.cashier',
            'product'
        ])
        ->where(function ($query) {
            $query->whereNotNull('status_edit')
                ->orWhereNotNull('status_hapus');
        });

        if ($request->filled('invoice')) {
            $detailQuery->whereHas('sale', function ($sale) use ($request) {
                $sale->where('invoice_number', 'like', '%' . trim($request->invoice) . '%');
            });
        }

        $detailAudits = $detailQuery
            ->orderByDesc('updated_at')
            ->paginate(10, ['*'], 'detail_page')
            ->withQueryString();

        return view('reports.audit', compact(
            'masterAudits',
            'detailAudits'
        ));
    }


    /*
    |--------------------------------------------------------------------------
    | GRAFIK PENJUALAN
    |--------------------------------------------------------------------------
    */

    public function chart(Request $request)
    {
        $request->validate([
            'period' => ['nullable', 'in:weekly,monthly,quarterly,custom'],
            'chart_type' => ['nullable', 'in:bar,line,pie'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $period = $request->input('period', 'monthly');
        $chartType = $request->input('chart_type', 'line');

        $from = $request->input('from');
        $to = $request->input('to');

        if ($period === 'weekly') {
            $startDate = Carbon::now()->startOfWeek();
            $endDate = Carbon::now()->endOfWeek();
        } elseif ($period === 'quarterly') {
            $startDate = Carbon::now()->firstOfQuarter();
            $endDate = Carbon::now()->lastOfQuarter();
        } elseif ($period === 'custom') {
            $startDate = $from
                ? Carbon::parse($from)->startOfDay()
                : Carbon::now()->startOfMonth();

            $endDate = $to
                ? Carbon::parse($to)->endOfDay()
                : Carbon::now()->endOfDay();
        } else {
            $startDate = Carbon::now()->startOfMonth();
            $endDate = Carbon::now()->endOfMonth();
        }

        if ($startDate->gt($endDate)) {
            return back()->withErrors([
                'from' => 'Tanggal awal tidak boleh melebihi tanggal akhir.'
            ])->withInput();
        }

        $start = $startDate->toDateString();
        $end = $endDate->toDateString();

        $sales = SalesMaster::with('payment')
            ->whereNull('status_hapus')
            ->whereBetween('transaction_date', [$start, $end])
            ->get();

        $saleIds = $sales->pluck('id');

        $labels = [];
        $incomeData = [];
        $transactionData = [];
        $itemData = [];

        $totalIncome = 0;
        $totalTransactions = $sales->count();
        $totalItems = 0;

        $dailyItems = SalesDetail::query()
            ->join('sales_master', 'sales_details.sale_id', '=', 'sales_master.id')
            ->whereIn('sales_details.sale_id', $saleIds)
            ->whereNull('sales_details.status_hapus')
            ->whereNull('sales_master.status_hapus')
            ->select(
                'sales_master.transaction_date',
                DB::raw('SUM(sales_details.quantity) as total_quantity')
            )
            ->groupBy('sales_master.transaction_date')
            ->pluck('total_quantity', 'transaction_date');

        $datePeriod = CarbonPeriod::create(
            $startDate->copy()->startOfDay(),
            $endDate->copy()->startOfDay()
        );

        foreach ($datePeriod as $date) {
            $dateString = $date->toDateString();

            $dailySales = $sales->filter(function ($sale) use ($dateString) {
                return Carbon::parse($sale->transaction_date)->toDateString() === $dateString;
            });

            $dailyIncome = (int) $dailySales->sum(function ($sale) {
                return $sale->payment->grand_total ?? 0;
            });

            $dailyTransactions = $dailySales->count();
            $dailyQuantity = (int) ($dailyItems[$dateString] ?? 0);

            $labels[] = $date->format('d/m/Y');
            $incomeData[] = $dailyIncome;
            $transactionData[] = $dailyTransactions;
            $itemData[] = $dailyQuantity;

            $totalIncome += $dailyIncome;
            $totalItems += $dailyQuantity;
        }

        $bestSellingProducts = SalesDetail::query()
            ->join('sales_master', 'sales_details.sale_id', '=', 'sales_master.id')
            ->join('products', 'sales_details.product_id', '=', 'products.id')
            ->whereNull('sales_master.status_hapus')
            ->whereNull('sales_details.status_hapus')
            ->whereBetween('sales_master.transaction_date', [$start, $end])
            ->select(
                'products.code',
                'products.name',
                DB::raw('SUM(sales_details.quantity) as total_quantity')
            )
            ->groupBy('products.id', 'products.code', 'products.name')
            ->orderByDesc('total_quantity')
            ->limit(10)
            ->get();

        $bestProductLabels = $bestSellingProducts->map(fn ($item) => $item->name)->values();
        $bestProductData = $bestSellingProducts->map(fn ($item) => (int) $item->total_quantity)->values();

        $monthlyRevenue = DB::table('sales_master')
            ->leftJoin('payments_master', 'sales_master.id', '=', 'payments_master.sale_id')
            ->whereNull('sales_master.status_hapus')
            ->whereBetween('sales_master.transaction_date', [$start, $end])
            ->select(
                DB::raw("DATE_FORMAT(sales_master.transaction_date, '%Y-%m') as month_key"),
                DB::raw('SUM(COALESCE(payments_master.grand_total, 0)) as revenue')
            )
            ->groupBy('month_key')
            ->pluck('revenue', 'month_key');

        $monthlyCost = DB::table('sales_details')
            ->join('sales_master', 'sales_details.sale_id', '=', 'sales_master.id')
            ->whereNull('sales_master.status_hapus')
            ->whereNull('sales_details.status_hapus')
            ->whereBetween('sales_master.transaction_date', [$start, $end])
            ->select(
                DB::raw("DATE_FORMAT(sales_master.transaction_date, '%Y-%m') as month_key"),
                DB::raw('SUM(sales_details.cost_price * sales_details.quantity) as total_cost')
            )
            ->groupBy('month_key')
            ->pluck('total_cost', 'month_key');

        $profitLabels = [];
        $profitData = [];

        $monthPeriod = CarbonPeriod::create(
            $startDate->copy()->startOfMonth(),
            '1 month',
            $endDate->copy()->startOfMonth()
        );

        foreach ($monthPeriod as $month) {
            $monthKey = $month->format('Y-m');
            $revenue = (int) ($monthlyRevenue[$monthKey] ?? 0);
            $cost = (int) ($monthlyCost[$monthKey] ?? 0);

            $profitLabels[] = $month->format('M Y');
            $profitData[] = $revenue - $cost;
        }

        $stockProducts = DB::table('products')
            ->select('name', 'stock')
            ->orderByDesc('stock')
            ->limit(15)
            ->get();

        $stockLabels = $stockProducts->map(fn ($item) => $item->name)->values();
        $stockData = $stockProducts->map(fn ($item) => (int) $item->stock)->values();

        $categorySales = DB::table('sales_details')
            ->join('sales_master', 'sales_details.sale_id', '=', 'sales_master.id')
            ->join('products', 'sales_details.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->whereNull('sales_master.status_hapus')
            ->whereNull('sales_details.status_hapus')
            ->whereBetween('sales_master.transaction_date', [$start, $end])
            ->select(
                DB::raw("COALESCE(categories.name, 'Tanpa Kategori') as category_name"),
                DB::raw('SUM(sales_details.subtotal) as category_revenue')
            )
            ->groupBy('category_name')
            ->orderByDesc('category_revenue')
            ->get();

        $categoryLabels = $categorySales->map(fn ($item) => $item->category_name)->values();
        $categoryData = $categorySales->map(fn ($item) => (int) $item->category_revenue)->values();

        return view('reports.chart', compact(
            'period',
            'chartType',
            'from',
            'to',
            'start',
            'end',
            'labels',
            'incomeData',
            'transactionData',
            'itemData',
            'totalIncome',
            'totalTransactions',
            'totalItems',
            'bestProductLabels',
            'bestProductData',
            'profitLabels',
            'profitData',
            'stockLabels',
            'stockData',
            'categoryLabels',
            'categoryData'
        ));
    }


    /*
    |--------------------------------------------------------------------------
    | GRAFIK PRODUK TERLARIS LAMA
    |--------------------------------------------------------------------------
    */

    public function bestSellingChart()
    {
        $bestSellingProducts = DB::table('sales_details')
            ->join('sales_master', 'sales_details.sale_id', '=', 'sales_master.id')
            ->join('products', 'sales_details.product_id', '=', 'products.id')
            ->whereNull('sales_master.status_hapus')
            ->whereNull('sales_details.status_hapus')
            ->select(
                'products.code',
                'products.name',
                DB::raw('SUM(sales_details.quantity) as total_quantity')
            )
            ->groupBy('products.id', 'products.code', 'products.name')
            ->orderByDesc('total_quantity')
            ->limit(10)
            ->get();

        $bestProductLabels = $bestSellingProducts->pluck('name')->values();
        $bestProductData = $bestSellingProducts->pluck('total_quantity')
            ->map(fn ($quantity) => (int) $quantity)
            ->values();

        return view('reports.chart-best-selling', compact(
            'bestSellingProducts',
            'bestProductLabels',
            'bestProductData'
        ));
    }


    /*
    |--------------------------------------------------------------------------
    | GRAFIK PENJUALAN HARIAN LAMA
    |--------------------------------------------------------------------------
    */

    public function dailySalesChart()
    {
        $startDate = Carbon::today()->subDays(29);
        $endDate = Carbon::today();

        $dailySales = DB::table('sales_master')
            ->leftJoin('payments_master', 'sales_master.id', '=', 'payments_master.sale_id')
            ->whereNull('sales_master.status_hapus')
            ->whereBetween('sales_master.transaction_date', [
                $startDate->toDateString(),
                $endDate->toDateString()
            ])
            ->select(
                'sales_master.transaction_date',
                DB::raw('COUNT(DISTINCT sales_master.id) as total_transactions'),
                DB::raw('SUM(COALESCE(payments_master.grand_total, 0)) as total_income')
            )
            ->groupBy('sales_master.transaction_date')
            ->get()
            ->keyBy(function ($item) {
                return Carbon::parse($item->transaction_date)->toDateString();
            });

        $labels = [];
        $incomeData = [];
        $transactionData = [];

        $totalIncome = 0;
        $totalTransactions = 0;

        $datePeriod = CarbonPeriod::create($startDate->copy(), $endDate->copy());

        foreach ($datePeriod as $date) {
            $dateString = $date->toDateString();
            $daily = $dailySales->get($dateString);

            $income = (int) ($daily->total_income ?? 0);
            $transactions = (int) ($daily->total_transactions ?? 0);

            $labels[] = $date->format('d/m');
            $incomeData[] = $income;
            $transactionData[] = $transactions;

            $totalIncome += $income;
            $totalTransactions += $transactions;
        }

        return view('reports.chart-daily-sales', compact(
            'labels',
            'incomeData',
            'transactionData',
            'totalIncome',
            'totalTransactions',
            'startDate',
            'endDate'
        ));
    }


    /*
    |--------------------------------------------------------------------------
    | GRAFIK KEUNTUNGAN BULANAN LAMA
    |--------------------------------------------------------------------------
    */

    public function monthlyProfitChart()
    {
        $startDate = Carbon::now()->subMonths(11)->startOfMonth();
        $endDate = Carbon::now()->endOfMonth();

        $monthlyRevenue = DB::table('sales_master')
            ->leftJoin('payments_master', 'sales_master.id', '=', 'payments_master.sale_id')
            ->whereNull('sales_master.status_hapus')
            ->whereBetween('sales_master.transaction_date', [
                $startDate->toDateString(),
                $endDate->toDateString()
            ])
            ->select(
                DB::raw("DATE_FORMAT(sales_master.transaction_date, '%Y-%m') as month_key"),
                DB::raw('SUM(COALESCE(payments_master.grand_total, 0)) as revenue')
            )
            ->groupBy('month_key')
            ->pluck('revenue', 'month_key');

        $monthlyCost = DB::table('sales_details')
            ->join('sales_master', 'sales_details.sale_id', '=', 'sales_master.id')
            ->whereNull('sales_master.status_hapus')
            ->whereNull('sales_details.status_hapus')
            ->whereBetween('sales_master.transaction_date', [
                $startDate->toDateString(),
                $endDate->toDateString()
            ])
            ->select(
                DB::raw("DATE_FORMAT(sales_master.transaction_date, '%Y-%m') as month_key"),
                DB::raw('SUM(sales_details.cost_price * sales_details.quantity) as total_cost')
            )
            ->groupBy('month_key')
            ->pluck('total_cost', 'month_key');

        $profitLabels = [];
        $revenueData = [];
        $costData = [];
        $profitData = [];

        $totalRevenue = 0;
        $totalCost = 0;
        $totalProfit = 0;

        $monthPeriod = CarbonPeriod::create(
            $startDate->copy(),
            '1 month',
            $endDate->copy()->startOfMonth()
        );

        foreach ($monthPeriod as $month) {
            $monthKey = $month->format('Y-m');

            $revenue = (int) ($monthlyRevenue[$monthKey] ?? 0);
            $cost = (int) ($monthlyCost[$monthKey] ?? 0);
            $profit = $revenue - $cost;

            $profitLabels[] = $month->translatedFormat('M Y');
            $revenueData[] = $revenue;
            $costData[] = $cost;
            $profitData[] = $profit;

            $totalRevenue += $revenue;
            $totalCost += $cost;
            $totalProfit += $profit;
        }

        return view('reports.chart-monthly-profit', compact(
            'profitLabels',
            'revenueData',
            'costData',
            'profitData',
            'totalRevenue',
            'totalCost',
            'totalProfit',
            'startDate',
            'endDate'
        ));
    }
}
