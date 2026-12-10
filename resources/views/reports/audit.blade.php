
@extends('layouts.app')

@section('title', 'Audit Transaksi')
@section('page-title', 'Audit Transaksi')

@section('content')

<div class="container-fluid">

    <div class="mb-4">
        <h3>Audit Transaksi</h3>
        <p class="text-muted mb-0">
            Catatan perubahan dan penghapusan transaksi.
        </p>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">

            <form method="GET" action="{{ route('reports.audit') }}">
                <div class="row g-2">

                    <div class="col-md-5">
                        <input type="text"
                               name="invoice"
                               class="form-control"
                               value="{{ request('invoice') }}"
                               placeholder="Cari nomor invoice">
                    </div>

                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search"></i>
                            Cari
                        </button>
                    </div>

                    <div class="col-md-2">
                        <a href="{{ route('reports.audit') }}"
                           class="btn btn-outline-secondary w-100">
                            Reset
                        </a>
                    </div>

                </div>
            </form>

        </div>
    </div>

    {{-- AUDIT MASTER --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">

            <h5 class="mb-3">Audit Transaksi Utama</h5>

            <div class="table-responsive">
                <table class="table table-bordered align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>Invoice</th>
                            <th>Kasir</th>
                            <th>Tanggal Transaksi</th>
                            <th>Status Edit</th>
                            <th>Status Hapus</th>
                            <th>Waktu Perubahan</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($masterAudits as $audit)
                            <tr>

                                <td>{{ $audit->invoice_number }}</td>

                                <td>{{ $audit->cashier->name ?? '-' }}</td>

                                <td>
                                    {{ $audit->transaction_date->format('d/m/Y') }}
                                </td>

                                <td>
                                    @if($audit->status_edit === '*')
                                        <span class="badge bg-warning text-dark">
                                            * Diubah
                                        </span>
                                    @else
                                        -
                                    @endif
                                </td>

                                <td>
                                    @if($audit->status_hapus === '*')
                                        <span class="badge bg-danger">
                                            * Dihapus
                                        </span>
                                    @else
                                        -
                                    @endif
                                </td>

                                <td>
                                    {{ $audit->updated_at->format('d/m/Y H:i') }}
                                </td>

                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted">
                                    Belum ada audit transaksi utama.
                                </td>
                            </tr>
                        @endforelse

                    </tbody>
                </table>
            </div>

            {{ $masterAudits->links('pagination::bootstrap-5') }}

        </div>
    </div>

    {{-- AUDIT DETAIL --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body">

            <h5 class="mb-3">Audit Detail Barang</h5>

            <div class="table-responsive">
                <table class="table table-bordered align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>Invoice</th>
                            <th>Nama Barang</th>
                            <th>Jumlah</th>
                            <th>Harga Satuan</th>
                            <th>Diskon per Barang</th>
                            <th>Subtotal</th>
                            <th>Status Edit</th>
                            <th>Status Hapus</th>
                            <th>Waktu Perubahan</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($detailAudits as $audit)
                            <tr>

                                <td>
                                    {{ $audit->sale->invoice_number ?? '-' }}
                                </td>

                                <td>
                                    {{ $audit->product->name ?? 'Barang tidak tersedia' }}
                                </td>

                                <td>{{ $audit->quantity }}</td>

                                <td>
                                    Rp {{ number_format($audit->unit_price, 0, ',', '.') }}
                                </td>

                                <td>
                                    Rp {{ number_format($audit->discount_amount ?? 0, 0, ',', '.') }}
                                </td>

                                <td>
                                    Rp {{ number_format($audit->subtotal, 0, ',', '.') }}
                                </td>

                                <td>
                                    @if($audit->status_edit === '*')
                                        <span class="badge bg-warning text-dark">
                                            * Diubah
                                        </span>
                                    @else
                                        -
                                    @endif
                                </td>

                                <td>
                                    @if($audit->status_hapus === '*')
                                        <span class="badge bg-danger">
                                            * Dihapus
                                        </span>
                                    @else
                                        -
                                    @endif
                                </td>

                                <td>
                                    {{ $audit->updated_at->format('d/m/Y H:i') }}
                                </td>

                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted">
                                    Belum ada audit detail barang.
                                </td>
                            </tr>
                        @endforelse

                    </tbody>
                </table>
            </div>

            {{ $detailAudits->links('pagination::bootstrap-5') }}

        </div>
    </div>

</div>

@endsection
