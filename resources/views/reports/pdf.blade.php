<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penjualan POS</title>

    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #222;
        }

        h2 {
            text-align: center;
            margin-bottom: 5px;
        }

        .subtitle {
            text-align: center;
            margin-bottom: 20px;
            color: #555;
        }

        .summary {
            width: 100%;
            margin-bottom: 15px;
        }

        .summary td {
            padding: 5px;
            border: 1px solid #ddd;
        }

        table.report {
            width: 100%;
            border-collapse: collapse;
        }

        table.report th,
        table.report td {
            border: 1px solid #999;
            padding: 6px;
            text-align: center;
        }

        table.report th {
            background-color: #eeeeee;
        }

        .right {
            text-align: right;
        }

        .footer {
            margin-top: 20px;
            text-align: right;
            color: #666;
        }
    </style>
</head>

<body>

    <h2>LAPORAN PENJUALAN</h2>

    <div class="subtitle">
        Aplikasi Point of Sale (POS)
        <br>
        @if($startDate && $endDate)
            Periode:
            {{ \Carbon\Carbon::parse($startDate)->format('d-m-Y') }}
            sampai
            {{ \Carbon\Carbon::parse($endDate)->format('d-m-Y') }}
        @else
            Semua Periode
        @endif
    </div>

    <table class="summary">
        <tr>
            <td><strong>Total Transaksi</strong></td>
            <td>{{ $totalTransactions }}</td>

            <td><strong>Total Barang</strong></td>
            <td>{{ $totalItems }}</td>

            <td><strong>Total Pendapatan</strong></td>
            <td>
                Rp {{ number_format($totalIncome, 0, ',', '.') }}
            </td>
        </tr>
    </table>

    <table class="report">
        <thead>
            <tr>
                <th>No</th>
                <th>Invoice</th>
                <th>Tanggal</th>
                <th>Kasir</th>
                <th>Jumlah Barang</th>
                <th>Total Harga</th>
                <th>Diskon (%)</th>
                <th>Potongan</th>
                <th>Total Bayar</th>
                <th>Uang Dibayar</th>
                <th>Kembalian</th>
            </tr>
        </thead>

        <tbody>
            @forelse($sales as $index => $sale)
                @php
                    $payment = $sale->payment;
                    $jumlahBarang = $sale->activeDetails->sum('quantity');
                @endphp

                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $sale->invoice_number }}</td>
                    <td>
                        {{ $sale->transaction_date
                            ? $sale->transaction_date->format('d-m-Y')
                            : '-' }}
                    </td>
                    <td>{{ $sale->cashier->name ?? '-' }}</td>
                    <td>{{ $jumlahBarang }}</td>
                    <td>
                        Rp {{ number_format($payment->total_price ?? 0, 0, ',', '.') }}
                    </td>
                    <td>{{ $payment->discount_percent ?? 0 }}%</td>
                    <td>
                        Rp {{ number_format($payment->discount_amount ?? 0, 0, ',', '.') }}
                    </td>
                    <td>
                        Rp {{ number_format($payment->grand_total ?? 0, 0, ',', '.') }}
                    </td>
                    <td>
                        Rp {{ number_format($payment->amount_paid ?? 0, 0, ',', '.') }}
                    </td>
                    <td>
                        Rp {{ number_format($payment->change_amount ?? 0, 0, ',', '.') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="11">Belum ada data transaksi.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Dicetak pada:
        {{ now()->format('d-m-Y H:i:s') }}
    </div>

</body>
</html>
