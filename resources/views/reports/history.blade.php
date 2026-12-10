
@extends('layouts.app')

@section('title', 'Riwayat Transaksi')
@section('page-title', 'Riwayat Transaksi')

@section('content')

<div class="container-fluid">

    <div class="mb-4">
        <h3>Riwayat Transaksi</h3>
        <p class="text-muted mb-0">
            Cari transaksi dan lihat rekap penjualan berdasarkan kasir dan periode.
        </p>
    </div>

    {{-- FILTER TRANSAKSI --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">

            <form method="GET" action="{{ route('reports.history') }}">
                <div class="row g-3">

                    <div class="col-md-3">
                        <label class="form-label">Nomor Invoice</label>
                        <input type="text"
                               name="invoice"
                               class="form-control"
                               value="{{ request('invoice') }}"
                               placeholder="Contoh N001">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Nama Pelanggan</label>
                        <input type="text"
                               name="customer"
                               class="form-control"
                               value="{{ request('customer') }}"
                               placeholder="Cari nama pelanggan">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Pilih Kasir</label>
                        <select name="cashier_id" class="form-select">
                            <option value="">Semua Kasir</option>

                            @foreach($cashiers as $cashier)
                                <option value="{{ $cashier->id }}"
                                    @selected(request('cashier_id') == $cashier->id)>
                                    {{ $cashier->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Tanggal Transaksi</label>
                        <input type="date"
                               name="transaction_date"
                               class="form-control"
                               value="{{ request('transaction_date') }}">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Periode Penjualan</label>
                        <select name="period"
                                id="period"
                                class="form-select">

                            <option value="all" @selected($period === 'all')>
                                Semua Periode
                            </option>

                            <option value="daily" @selected($period === 'daily')>
                                Harian
                            </option>

                            <option value="weekly" @selected($period === 'weekly')>
                                Mingguan
                            </option>

                            <option value="monthly" @selected($period === 'monthly')>
                                Bulanan
                            </option>

                            <option value="quarterly" @selected($period === 'quarterly')>
                                Triwulan
                            </option>

                            <option value="custom" @selected($period === 'custom')>
                                Rentang Tanggal
                            </option>

                        </select>
                    </div>

                    <div class="col-md-3 custom-date">
                        <label class="form-label">Dari Tanggal</label>
                        <input type="date"
                               name="from"
                               class="form-control"
                               value="{{ request('from') }}">
                    </div>

                    <div class="col-md-3 custom-date">
                        <label class="form-label">Sampai Tanggal</label>
                        <input type="date"
                               name="to"
                               class="form-control"
                               value="{{ request('to') }}">
                    </div>

                    <div class="col-md-3 d-flex align-items-end gap-2">
                        <button type="submit" class="btn btn-primary flex-fill">
                            <i class="bi bi-search"></i> Cari
                        </button>

                        <a href="{{ route('reports.history') }}"
                           class="btn btn-outline-secondary">
                            Reset
                        </a>
                    </div>

                </div>
            </form>

        </div>
    </div>


    {{-- REKAP PENJUALAN PER KASIR --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">

            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                <div>
                    <h5 class="mb-1">Rekap Penjualan per Kasir</h5>
                    <p class="text-muted mb-0">
                        Ringkasan penjualan berdasarkan periode yang dipilih.
                    </p>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Nama Kasir</th>
                            <th>Jumlah Transaksi</th>
                            <th>Total Barang Terjual</th>
                            <th>Total Penjualan</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($cashierSales as $index => $sale)

                            <tr>
                                <td>{{ $index + 1 }}</td>

                                <td class="fw-semibold">
                                    {{ $sale->cashier_name ?? 'Kasir tidak ditemukan' }}
                                </td>

                                <td>
                                    {{ number_format($sale->total_transactions, 0, ',', '.') }}
                                </td>

                                <td>
                                    {{ number_format($sale->total_quantity, 0, ',', '.') }}
                                </td>

                                <td class="fw-bold text-primary">
                                    Rp {{ number_format($sale->total_sales, 0, ',', '.') }}
                                </td>
                            </tr>

                        @empty

                            <tr>
                                <td colspan="5" class="text-center text-muted py-3">
                                    Belum ada penjualan pada periode ini.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>
                </table>
            </div>

        </div>
    </div>


    {{-- DAFTAR TRANSAKSI --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body">

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">

                <div>
                    <h5 class="mb-1">Daftar Penjualan</h5>
                    <span class="badge bg-primary">
                        {{ $transactions->total() }} Transaksi
                    </span>
                </div>

                <div class="d-flex flex-wrap gap-2">

                    <a href="{{ route('reports.export.excel', request()->query()) }}"
                       class="btn btn-success">
                        <i class="bi bi-file-earmark-excel"></i>
                        Export Excel
                    </a>

                    <a href="{{ route('reports.export.pdf', request()->query()) }}"
                       class="btn btn-danger">
                        <i class="bi bi-file-earmark-pdf"></i>
                        Export PDF
                    </a>

                </div>

            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Invoice</th>
                            <th>Tanggal</th>
                            <th>Pelanggan</th>
                            <th>Kasir</th>
                            <th>Total Barang</th>
                            <th>Kuantitas</th>
                            <th>Total Harga</th>
                            <th>Diskon</th>
                            <th>Grand Total</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($transactions as $index => $transaction)

                            <tr>

                                <td>
                                    {{ $transactions->firstItem() + $index }}
                                </td>

                                <td>
                                    <strong>{{ $transaction->invoice_number }}</strong>
                                </td>

                                <td>
                                    {{ $transaction->transaction_date->format('d/m/Y') }}
                                </td>

                                <td>
                                    {{ $transaction->customer->name ?? '-' }}
                                </td>

                                <td>
                                    {{ $transaction->cashier->name ?? '-' }}
                                </td>

                                <td>
                                    {{ $transaction->activeDetails->count() }}
                                </td>

                                <td>
                                    {{ $transaction->payment->total_items ?? 0 }}
                                </td>

                                <td>
                                    Rp {{ number_format($transaction->payment->total_price ?? 0, 0, ',', '.') }}
                                </td>

                                <td>
                                    <div>
                                        <strong>
                                            Rp {{ number_format($transaction->payment->discount_amount ?? 0, 0, ',', '.') }}
                                        </strong>
                                    </div>

                                    <small class="text-muted">
                                        Diskon transaksi:
                                        {{ number_format($transaction->payment->discount_percent ?? 0, 2, ',', '.') }}%
                                    </small>
                                </td>

                                <td class="fw-bold text-primary">
                                    Rp {{ number_format($transaction->payment->grand_total ?? 0, 0, ',', '.') }}
                                </td>

                                <td>
                                    <div class="d-flex gap-1 flex-wrap">

                                        <a href="{{ route('transactions.index', ['invoice_number' => $transaction->invoice_number]) }}"
                                           class="btn btn-sm btn-primary">
                                            <i class="bi bi-eye"></i>
                                            Detail
                                        </a>

                                        <a href="{{ route('transactions.receipt', $transaction->id) }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="btn btn-sm btn-outline-dark">
                                            <i class="bi bi-printer"></i>
                                            Cetak Nota
                                        </a>

                                    </div>
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="11" class="text-center text-muted py-4">
                                    Belum ada transaksi ditemukan.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>
                </table>
            </div>

            {{-- PAGINATION --}}
            <div class="mt-3">
                {{ $transactions->links('pagination::bootstrap-5') }}
            </div>

        </div>
    </div>

</div>

@endsection


@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {

    const period = document.getElementById('period');
    const customDates = document.querySelectorAll('.custom-date');

    function toggleCustomDates() {
        const show = period.value === 'custom';

        customDates.forEach(function (element) {
            element.style.display = show ? 'block' : 'none';
        });
    }

    period.addEventListener('change', toggleCustomDates);

    toggleCustomDates();

});
</script>
@endpush
