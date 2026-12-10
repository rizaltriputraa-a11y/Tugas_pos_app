
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Struk {{ $sale->invoice_number }}</title>

    <style>
        * {
            box-sizing: border-box;
        }

        @page {
            size: 80mm auto;
            margin: 3mm;
        }

        body {
            margin: 0;
            padding: 15px;
            background: #eee;
            color: #000;
            font-family: Arial, sans-serif;
            font-size: 11px;
        }

        .receipt {
            width: 74mm;
            max-width: 100%;
            margin: auto;
            padding: 10px;
            background: #fff;
        }

        .center {
            text-align: center;
        }

        .title {
            font-size: 17px;
            font-weight: bold;
            margin: 0 0 5px;
        }

        .subtitle {
            margin: 0;
            font-size: 10px;
        }

        .divider {
            border-top: 1px dashed #000;
            margin: 9px 0;
        }

        .info {
            line-height: 1.6;
        }

        .info-row,
        .summary-row {
            display: flex;
            justify-content: space-between;
            gap: 5px;
        }

        .info-row span:last-child,
        .summary-row span:last-child {
            text-align: right;
        }

        .product {
            margin-bottom: 9px;
        }

        .product-name {
            font-weight: bold;
            overflow-wrap: anywhere;
        }

        .product-detail {
            display: flex;
            justify-content: space-between;
            gap: 5px;
            margin-top: 3px;
        }

        .summary-row {
            margin: 5px 0;
        }

        .grand-total {
            font-size: 13px;
            font-weight: bold;
        }

        .footer {
            line-height: 1.5;
        }

        .print-button {
            display: block;
            margin: 15px auto;
            padding: 10px 22px;
            background: #0d6efd;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
        }

        @media print {
            html,
            body {
                width: 74mm;
                margin: 0;
                padding: 0;
                background: white;
            }

            .receipt {
                width: 74mm;
                max-width: 74mm;
                margin: 0;
                padding: 0;
            }

            .print-button {
                display: none !important;
            }
        }
    </style>
</head>

<body>

@php
    $payment = $sale->payment;

    $rupiah = function ($value) {
        return 'Rp ' . number_format((float) $value, 0, ',', '.');
    };
@endphp

<div class="receipt">

    <div class="center">
        <h2 class="title">NOTA PENJUALAN</h2>
        <p class="subtitle">Terima kasih telah berbelanja</p>
    </div>

    <div class="divider"></div>

    <div class="info">
        <div class="info-row">
            <span>Invoice</span>
            <span>{{ $sale->invoice_number }}</span>
        </div>

        <div class="info-row">
            <span>Tanggal</span>
            <span>
                {{ \Carbon\Carbon::parse($sale->transaction_date)->format('d-m-Y') }}
            </span>
        </div>

        <div class="info-row">
            <span>Kasir</span>
            <span>{{ $sale->cashier->name ?? '-' }}</span>
        </div>

        <div class="info-row">
            <span>Pelanggan</span>
            <span>{{ $sale->customer->name ?? 'Umum' }}</span>
        </div>
    </div>

    <div class="divider"></div>

    <strong>DAFTAR BARANG</strong>

    <div class="divider"></div>

    @forelse ($sale->activeDetails as $detail)
        <div class="product">

            <div class="product-name">
                {{ $detail->product->name ?? 'Produk dihapus' }}
            </div>

            <div class="product-detail">
                <span>
                    {{ $detail->quantity }} x
                    {{ $rupiah($detail->unit_price) }}
                </span>

                <strong>
                    {{ $rupiah($detail->subtotal) }}
                </strong>
            </div>

            @if(($detail->discount_amount ?? 0) > 0)
                <div class="product-detail">
                    <small>Diskon per unit</small>
                    <small>
                        {{ $rupiah($detail->discount_amount) }}
                    </small>
                </div>
            @endif

        </div>
    @empty
        <p class="center">Tidak ada barang.</p>
    @endforelse

    <div class="divider"></div>

    <div class="summary-row">
        <span>Total Barang</span>
        <span>{{ $payment->total_items ?? 0 }}</span>
    </div>

    <div class="summary-row">
        <span>Total Harga</span>
        <span>{{ $rupiah($payment->total_price ?? 0) }}</span>
    </div>

    <div class="summary-row">
        <span>Total Diskon</span>
        <span>{{ $rupiah($payment->discount_amount ?? 0) }}</span>
    </div>

    <div class="divider"></div>

    <div class="summary-row grand-total">
        <span>GRAND TOTAL</span>
        <span>{{ $rupiah($payment->grand_total ?? 0) }}</span>
    </div>

    <div class="summary-row">
        <span>Uang Dibayar</span>
        <span>{{ $rupiah($payment->amount_paid ?? 0) }}</span>
    </div>

    <div class="summary-row">
        <span>Kembalian</span>
        <span>{{ $rupiah($payment->change_amount ?? 0) }}</span>
    </div>

    <div class="divider"></div>

    <div class="center footer">
        <strong>TERIMA KASIH</strong>
        <p>Semoga hari Anda menyenangkan.</p>
        <p>Barang yang sudah dibeli tidak dapat dikembalikan.</p>
    </div>

</div>

<button class="print-button" onclick="window.print()">
    Cetak Struk
</button>

</body>
</html>
