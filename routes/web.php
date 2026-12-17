<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\SupplierController;
use App\Http\Controllers\Admin\PurchaseController;
use App\Http\Controllers\Admin\PurchaseReturnController;
use App\Http\Controllers\Admin\PurchasePriceComparisonController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportExportController;
use App\Http\Controllers\ReportsAnalysisController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\StockReportController;
use App\Http\Controllers\PurchaseReturnReportController;


// =====================================================
// LOGIN
// =====================================================

Route::middleware('guest')->group(function () {

    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.process');

});


// =====================================================
// PENGGUNA YANG SUDAH LOGIN
// =====================================================

Route::middleware('auth')->group(function () {

    // DASHBOARD
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');


    // PROFIL PENGGUNA
    Route::get('/profile', [AuthController::class, 'editProfile'])
        ->name('profile.edit');

    Route::put('/profile', [AuthController::class, 'updateProfile'])
        ->name('profile.update');


    // LOGOUT
    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');


    // =================================================
    // CETAK NOTA ADMIN, KASIR, DAN MANAGER
    // =================================================

    Route::middleware('role:admin,kasir,manager')->group(function () {

        Route::get('/transactions/{sale}/receipt', [TransactionController::class, 'receipt'])
            ->name('transactions.receipt');

    });


    // =================================================
    // MASTER DATA ADMIN
    // =================================================

    Route::middleware('role:admin')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {

            Route::get('/', function () {
                return redirect()->route('dashboard');
            })->name('index');


            // KATEGORI
            Route::resource('categories', CategoryController::class);


            // IMPORT PRODUK EXCEL
            Route::post('products/import', [ProductController::class, 'import'])
                ->name('products.import');


            // PRODUK
            Route::resource('products', ProductController::class)
                ->except(['show']);


            // PENGGUNA
            Route::resource('users', UserController::class);


            // CUSTOMER
            Route::resource('customers', CustomerController::class);


            // SUPPLIER
            Route::resource('suppliers', SupplierController::class);


            // PEMBELIAN BARANG
            Route::resource('purchases', PurchaseController::class);


            // PERBANDINGAN HARGA SUPPLIER
            Route::get(
                '/purchase-price-comparison',
                [PurchasePriceComparisonController::class, 'index']
            )->name('purchase-price-comparison');


            // =================================================
            // RETUR PEMBELIAN
            // =================================================

            Route::resource('purchase-returns', PurchaseReturnController::class)
                ->only(['index', 'create', 'store', 'show']);

        });


    // =================================================
    // TRANSAKSI ADMIN DAN KASIR
    // =================================================

    Route::middleware('role:admin,kasir')
        ->prefix('transactions')
        ->name('transactions.')
        ->group(function () {

            // HALAMAN TRANSAKSI
            Route::get('/', [TransactionController::class, 'index'])
                ->name('index');


            // SIMPAN TRANSAKSI
            Route::post('/', [TransactionController::class, 'store'])
                ->name('store');


            // EDIT TRANSAKSI
            Route::put('/{sale}', [TransactionController::class, 'update'])
                ->name('update');


            // HAPUS TRANSAKSI
            Route::delete('/{sale}', [TransactionController::class, 'destroy'])
                ->name('destroy');

        });


    // =================================================
    // LAPORAN ADMIN DAN MANAGER
    // =================================================

    Route::middleware('role:admin,manager')
        ->prefix('reports')
        ->name('reports.')
        ->group(function () {

            // RIWAYAT TRANSAKSI
            Route::get('/history', [ReportController::class, 'history'])
                ->name('history');


            // PENJUALAN PER KASIR
            Route::get('/sales-by-cashier', [ReportController::class, 'salesByCashier'])
                ->name('sales-by-cashier');


            // LAPORAN STOK MINIMUM
            Route::get('/stock-minimum', [StockReportController::class, 'index'])
                ->name('stock-minimum');


            // LAPORAN RETUR PEMBELIAN
            Route::get('/purchase-returns', [PurchaseReturnReportController::class, 'index'])
                ->name('purchase-returns');


            // AUDIT TRANSAKSI
            Route::get('/audit', [ReportController::class, 'audit'])
                ->name('audit');


            // GRAFIK LAPORAN
            Route::get('/chart', [ReportController::class, 'chart'])
                ->name('chart');


            // GRAFIK PRODUK TERLARIS
            Route::get('/chart-best-selling', [ReportController::class, 'bestSellingChart'])
                ->name('chart.best-selling');


            // GRAFIK PENJUALAN HARIAN
            Route::get('/chart-daily-sales', [ReportController::class, 'dailySalesChart'])
                ->name('chart.daily-sales');


            // GRAFIK KEUNTUNGAN BULANAN
            Route::get('/chart-monthly-profit', [ReportController::class, 'monthlyProfitChart'])
                ->name('chart.monthly-profit');


            // LAPORAN ANALISIS
            Route::get('/analysis', [ReportsAnalysisController::class, 'index'])
                ->name('analysis');


            // EXPORT EXCEL
            Route::get('/export/excel', [ReportExportController::class, 'excel'])
                ->name('export.excel');


            // EXPORT PDF
            Route::get('/export/pdf', [ReportExportController::class, 'pdf'])
                ->name('export.pdf');

        });


    // =================================================
    // MANAGER
    // =================================================

    Route::middleware('role:manager')->group(function () {

        Route::get('/manager', function () {
            return 'Halaman Manager';
        })->name('manager.index');

    });


    // =================================================
    // KASIR
    // =================================================

    Route::middleware('role:kasir')->group(function () {

        Route::get('/kasir', function () {
            return redirect()->route('transactions.index');
        })->name('kasir.index');

    });

});


// =====================================================
// HALAMAN UTAMA
// =====================================================

Route::get('/', function () {
    return redirect()->route('login');
});
