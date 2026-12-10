<?php

namespace App\Exports;

use App\Models\SalesMaster;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class SalesReportExport implements
    FromCollection,
    WithHeadings,
    WithMapping,
    ShouldAutoSize
{
    protected $startDate;
    protected $endDate;

    public function __construct($startDate = null, $endDate = null)
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
    }

    public function collection(): Collection
    {
        $query = SalesMaster::with([
            'cashier',
            'activeDetails.product',
            'payment'
        ])
        ->whereNull('status_hapus')
        ->orderBy('transaction_date', 'desc')
        ->orderBy('id', 'desc');

        if ($this->startDate && $this->endDate) {
            $query->whereBetween('transaction_date', [
                $this->startDate,
                $this->endDate
            ]);
        }

        return $query->get();
    }

    public function headings(): array
    {
        return [
            'No',
            'Nomor Invoice',
            'Tanggal Transaksi',
            'Nama Kasir',
            'Jumlah Barang',
            'Total Harga',
            'Diskon (%)',
            'Potongan Diskon',
            'Total Pembayaran',
            'Uang Dibayar',
            'Kembalian'
        ];
    }

    public function map($sale): array
    {
        static $number = 0;
        $number++;

        $payment = $sale->payment;

        return [
            $number,
            $sale->invoice_number,
            $sale->transaction_date
                ? $sale->transaction_date->format('d-m-Y')
                : '-',
            $sale->cashier->name ?? '-',
            $sale->activeDetails->sum('quantity'),
            $payment->total_price ?? 0,
            $payment->discount_percent ?? 0,
            $payment->discount_amount ?? 0,
            $payment->grand_total ?? 0,
            $payment->amount_paid ?? 0,
            $payment->change_amount ?? 0
        ];
    }
}
