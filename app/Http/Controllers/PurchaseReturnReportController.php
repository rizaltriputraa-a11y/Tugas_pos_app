<?php

namespace App\Http\Controllers;

use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnDetail;
use Illuminate\Http\Request;

class PurchaseReturnReportController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = $request->from;
        $to = $request->to;

        $returns = PurchaseReturn::with([
            'purchase.supplier',
            'user',
            'details.product',
        ])
            ->when($from, function ($query) use ($from) {
                $query->whereDate('return_date', '>=', $from);
            })
            ->when($to, function ($query) use ($to) {
                $query->whereDate('return_date', '<=', $to);
            })
            ->latest('return_date')
            ->paginate(15)
            ->withQueryString();

        $summaryQuery = PurchaseReturn::query()
            ->when($from, function ($query) use ($from) {
                $query->whereDate('return_date', '>=', $from);
            })
            ->when($to, function ($query) use ($to) {
                $query->whereDate('return_date', '<=', $to);
            });

        $totalReturns = (clone $summaryQuery)->count();

        $totalQuantity = (clone $summaryQuery)
            ->sum('total_quantity');

        return view('reports.purchase-returns.index', compact(
            'returns',
            'from',
            'to',
            'totalReturns',
            'totalQuantity'
        ));
    }
}
