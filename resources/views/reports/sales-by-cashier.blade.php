
@extends('layouts.app')

@section('title', 'Penjualan per Kasir')
@section('page-title', 'Penjualan per Kasir')

@section('content')

<div class="container-fluid">

    <div class="mb-4">
        <h4 class="fw-bold mb-1">Penjualan per Kasir</h4>
        <p class="text-muted mb-0">
            Lihat rincian transaksi dan hasil penjualan setiap kasir.
        </p>
    </div>

    {{-- FILTER LAPORAN --}}
    <div class="table-card mb-4">
        <form action="{{ route('reports.sales-by-cashier') }}" method="GET">
            <div class="row g-3 align-items-end">

                <div class="col-md-3">
                    <label class="form-label fw-semibold">Pilih Kasir</label>
                    <select name="cashier_id" class="form-select">
                        <option value="">Semua Kasir</option>
                        @foreach($cashiers as $cashier)
                            <option value="{{ $cashier->id }}"
                                {{ request('cashier_id') == $cashier->id ? 'selected' : '' }}>
                                {{ $cashier->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label fw-semibold">Periode</label>
                    <select name="period" id="period" class="form-select">
                        <option value="daily" {{ $period === 'daily' ? 'selected' : '' }}>Harian</option>
                        <option value="weekly" {{ $period === 'weekly' ? 'selected' : '' }}>Mingguan</option>
                        <option value="monthly" {{ $period === 'monthly' ? 'selected' : '' }}>Bulanan</option>
                        <option value="quarterly" {{ $period === 'quarterly' ? 'selected' : '' }}>Triwulan</option>
                        <option value="custom" {{ $period === 'custom' ? 'selected' : '' }}>Rentang Tanggal</option>
                        <option value="all" {{ $period === 'all' ? 'selected' : '' }}>Semua Periode</option>
                    </select>
                </div>

                {{-- PILIH TANGGAL HARIAN --}}
                <div class="col-md-2 date-field" id="dailyDate">
                    <label class="form-label fw-semibold">Pilih Tanggal</label>
                    <input type="date"
                           name="date"
                           class="form-control"
                           value="{{ request('date', now()->toDateString()) }}">
                </div>

                {{-- RENTANG TANGGAL --}}
                <div class="col-md-2 date-field" id="customFrom">
                    <label class="form-label fw-semibold">Dari Tanggal</label>
                    <input type="date"
                           name="from"
                           class="form-control"
                           value="{{ $from }}">
                </div>

                <div class="col-md-2 date-field" id="customTo">
                    <label class="form-label fw-semibold">Sampai Tanggal</label>
                    <input type="date"
                           name="to"
                           class="form-control"
                           value="{{ $to }}">
                </div>

                <div class="col-md-1">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search"></i>
                    </button>
                </div>

            </div>
        </form>
    </div>

    {{-- RINGKASAN --}}
    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small mb-2">Total Transaksi</div>
                        <h3 class="fw-bold mb-0">
                            {{ number_format($summary->total_transactions ?? 0, 0, ',', '.') }}
                        </h3>
                    </div>
                    <div class="stat-icon bg-primary-subtle text-primary">
                        <i class="bi bi-receipt"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small mb-2">Total Kuantitas Barang</div>
                        <h3 class="fw-bold mb-0">
                            {{ number_format($summary->total_quantity ?? 0, 0, ',', '.') }}
                        </h3>
                    </div>
                    <div class="stat-icon bg-success-subtle text-success">
                        <i class="bi bi-box-seam"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small mb-2">Total Penjualan</div>
                        <h3 class="fw-bold mb-0">
                            Rp {{ number_format($summary->total_sales ?? 0, 0, ',', '.') }}
                        </h3>
                    </div>
                    <div class="stat-icon bg-warning-subtle text-warning">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                </div>
            </div>
        </div>

    </div>

    {{-- INFORMASI FILTER --}}
    <div class="mb-3">

        @if($selectedCashier)
            <span class="badge bg-primary">
                Kasir: {{ $selectedCashier }}
            </span>
        @else
            <span class="badge bg-secondary">
                Semua Kasir
            </span>
        @endif

        @if($from && $to)
            <span class="badge bg-info text-dark">
                {{ \Carbon\Carbon::parse($from)->format('d/m/Y') }}
                -
                {{ \Carbon\Carbon::parse($to)->format('d/m/Y') }}
            </span>
        @else
            <span class="badge bg-info text-dark">Semua Periode</span>
        @endif

    </div>

    {{-- DAFTAR TRANSAKSI --}}
    <div class="table-card">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5 class="fw-bold mb-1">Rincian Transaksi Kasir</h5>
                <small class="text-muted">
                    Klik tombol Detail untuk melihat barang dalam setiap nota.
                </small>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle">

                <thead class="table-light">
                    <tr>
                        <th width="50">No</th>
                        <th>Nomor Invoice</th>
                        <th>Tanggal</th>
                        <th>Kasir</th>
                        <th class="text-center">Jenis Barang</th>
                        <th class="text-center">Kuantitas</th>
                        <th class="text-end">Grand Total</th>
                        <th class="text-center">Detail</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($transactions as $index => $sale)

                        @php
                            $details = $sale->activeDetails;
                            $payment = $sale->payment;
                            $collapseId = 'sale-detail-' . $sale->id;
                            $totalQuantity = $details->sum('quantity');
                        @endphp

                        <tr>
                            <td>
                                {{ $transactions->firstItem() + $index }}
                            </td>

                            <td class="fw-semibold">
                                {{ $sale->invoice_number }}
                            </td>

                            <td>
                                {{ \Carbon\Carbon::parse($sale->transaction_date)->format('d/m/Y') }}
                            </td>

                            <td>
                                {{ $sale->cashier->name ?? '-' }}
                            </td>

                            <td class="text-center">
                                {{ $details->count() }}
                            </td>

                            <td class="text-center">
                                {{ number_format($totalQuantity, 0, ',', '.') }}
                            </td>

                            <td class="text-end fw-semibold">
                                Rp {{ number_format($payment->grand_total ?? 0, 0, ',', '.') }}
                            </td>

                            <td class="text-center">
                                <button class="btn btn-sm btn-outline-primary"
                                        type="button"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#{{ $collapseId }}">
                                    <i class="bi bi-eye"></i>
                                    Detail
                                </button>
                            </td>
                        </tr>

                        {{-- DETAIL BARANG --}}
                        <tr class="collapse" id="{{ $collapseId }}">
                            <td colspan="8">
                                <div class="p-3 bg-light rounded">

                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <strong>Invoice:</strong>
                                            {{ $sale->invoice_number }}
                                        </div>

                                        <div class="col-md-6">
                                            <strong>Kasir:</strong>
                                            {{ $sale->cashier->name ?? '-' }}
                                        </div>
                                    </div>

                                    <h6 class="fw-bold">Barang yang Dijual</h6>

                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered bg-white">

                                            <thead>
                                                <tr>
                                                    <th>No</th>
                                                    <th>Nama Barang</th>
                                                    <th class="text-center">Jumlah</th>
                                                    <th class="text-end">Harga</th>
                                                    <th class="text-end">Subtotal</th>
                                                </tr>
                                            </thead>

                                            <tbody>
                                                @forelse($details as $detailIndex => $detail)
                                                    <tr>
                                                        <td>{{ $detailIndex + 1 }}</td>

                                                        <td>
                                                            {{ $detail->product->name ?? 'Barang tidak tersedia' }}
                                                        </td>

                                                        <td class="text-center">
                                                            {{ number_format($detail->quantity, 0, ',', '.') }}
                                                        </td>

                                                        <td class="text-end">
                                                            Rp {{ number_format($detail->unit_price, 0, ',', '.') }}
                                                        </td>

                                                        <td class="text-end">
                                                            Rp {{ number_format($detail->subtotal, 0, ',', '.') }}
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="5" class="text-center text-muted">
                                                            Tidak ada rincian barang.
                                                        </td>
                                                    </tr>
                                                @endforelse
                                            </tbody>

                                        </table>
                                    </div>

                                    {{-- RINGKASAN PEMBAYARAN --}}
                                    <div class="row justify-content-end">
                                        <div class="col-md-5">

                                            <table class="table table-sm mb-0">

                                                <tr>
                                                    <th>Total Kuantitas</th>
                                                    <td class="text-end">
                                                        {{ number_format($payment->total_items ?? $totalQuantity, 0, ',', '.') }}
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <th>Total Harga</th>
                                                    <td class="text-end">
                                                        Rp {{ number_format($payment->total_price ?? $details->sum('subtotal'), 0, ',', '.') }}
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <th>Diskon</th>
                                                    <td class="text-end">
                                                        Rp {{ number_format($payment->discount_amount ?? 0, 0, ',', '.') }}
                                                    </td>
                                                </tr>

                                                <tr class="fw-bold">
                                                    <th>Grand Total</th>
                                                    <td class="text-end">
                                                        Rp {{ number_format($payment->grand_total ?? 0, 0, ',', '.') }}
                                                    </td>
                                                </tr>

                                            </table>

                                        </div>
                                    </div>

                                </div>
                            </td>
                        </tr>

                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                Belum ada transaksi pada periode dan kasir yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

            </table>
        </div>

        <div class="mt-3">
            {{ $transactions->links('pagination::bootstrap-5') }}
        </div>

    </div>

</div>

@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {

        const period = document.getElementById('period');

        const dailyDate = document.getElementById('dailyDate');
        const customFrom = document.getElementById('customFrom');
        const customTo = document.getElementById('customTo');

        function toggleDateFields() {

            const selectedPeriod = period.value;

            // Tampilkan kalender untuk periode harian
            dailyDate.style.display =
                selectedPeriod === 'daily' ? '' : 'none';

            // Tampilkan dua kalender untuk rentang tanggal
            customFrom.style.display =
                selectedPeriod === 'custom' ? '' : 'none';

            customTo.style.display =
                selectedPeriod === 'custom' ? '' : 'none';
        }

        period.addEventListener('change', toggleDateFields);

        toggleDateFields();

    });
</script>
@endpush
