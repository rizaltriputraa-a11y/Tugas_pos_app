<?php

namespace App\Http\Controllers;

use App\Exports\SalesReportExport;
use App\Models\SalesMaster;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;

class ReportExportController extends Controller
{
    private function getDateRange(Request $request): array
    {
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        if ($startDate && $endDate) {
            return [$startDate, $endDate];
        }

        $period = $request->query('period', 'all');

        $today = Carbon::today();

        switch ($period) {
            case 'weekly':
                return [
                    $today->copy()->startOfWeek()->toDateString(),
                    $today->copy()->endOfWeek()->toDateString()
                ];

            case 'monthly':
                return [
                    $today->copy()->startOfMonth()->toDateString(),
                    $today->copy()->endOfMonth()->toDateString()
                ];

            case 'quarterly':
                return [
                    $today->copy()->startOfQuarter()->toDateString(),
                    $today->copy()->endOfQuarter()->toDateString()
                ];

            default:
                return [null, null];
        }
    }

    private function getSales(Request $request)
    {
        [$startDate, $endDate] = $this->getDateRange($request);

        $query = SalesMaster::with([
            'cashier',
            'activeDetails.product',
            'payment'
        ])
        ->whereNull('status_hapus')
        ->orderBy('transaction_date', 'desc')
        ->orderBy('id', 'desc');

        if ($startDate && $endDate) {
            $query->whereBetween('transaction_date', [
                $startDate,
                $endDate
            ]);
        }

        return $query->get();
    }

    public function excel(Request $request)
    {
        [$startDate, $endDate] = $this->getDateRange($request);

        return Excel::download(
            new SalesReportExport($startDate, $endDate),
            'laporan-penjualan-' . now()->format('Y-m-d') . '.xlsx'
        );
    }

    public function pdf(Request $request)
    {
        $sales = $this->getSales($request);

        $totalTransactions = $sales->count();

        $totalIncome = $sales->sum(function ($sale) {
            return $sale->payment->grand_total ?? 0;
        });

        $totalItems = $sales->sum(function ($sale) {
            return $sale->activeDetails->sum('quantity');
        });

        $pdf = Pdf::loadView('reports.pdf', [
            'sales' => $sales,
            'totalTransactions' => $totalTransactions,
            'totalIncome' => $totalIncome,
            'totalItems' => $totalItems,
            'startDate' => $this->getDateRange($request)[0],
            'endDate' => $this->getDateRange($request)[1],
        ]);

        $pdf->setPaper('a4', 'landscape');

        return $pdf->download(
            'laporan-penjualan-' . now()->format('Y-m-d') . '.pdf'
        );
    }
}
