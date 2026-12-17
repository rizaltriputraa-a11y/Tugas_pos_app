
@extends('layouts.app')

@section('title', 'Laporan Retur Pembelian')
@section('page-title', 'Laporan Retur Pembelian')

@section('content')
<div class="container-fluid">

    <div class="card mb-3">
        <div class="card-header">
            <strong>Filter Periode Retur</strong>
        </div>

        <div class="card-body">
            <form method="GET"
                  action="{{ route('reports.purchase-returns') }}">

                <div class="row align-items-end">

                    <div class="col-md-4 mb-2">
                        <label class="form-label">Tanggal Awal</label>
                        <input type="date"
                               name="from"
                               class="form-control"
                               value="{{ $from }}">
                    </div>

                    <div class="col-md-4 mb-2">
                        <label class="form-label">Tanggal Akhir</label>
                        <input type="date"
                               name="to"
                               class="form-control"
                               value="{{ $to }}">
                    </div>

                    <div class="col-md-4 mb-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-search"></i> Tampilkan
                        </button>

                        <a href="{{ route('reports.purchase-returns') }}"
                           class="btn btn-secondary">
                            Reset
                        </a>
                    </div>

                </div>
            </form>
        </div>
    </div>

    <div class="row mb-3">

        <div class="col-md-6 mb-2">
            <div class="card border-primary">
                <div class="card-body">
                    <small class="text-muted">Total Nota Retur</small>
                    <h3 class="mb-0">{{ number_format($totalReturns) }}</h3>
                </div>
            </div>
        </div>

        <div class="col-md-6 mb-2">
            <div class="card border-success">
                <div class="card-body">
                    <small class="text-muted">Total Barang Diretur</small>
                    <h3 class="mb-0">{{ number_format($totalQuantity) }}</h3>
                </div>
            </div>
        </div>

    </div>

    <div class="card">
        <div class="card-header">
            <strong>Data Laporan Retur Pembelian</strong>
        </div>

        <div class="card-body">

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Nomor Retur</th>
                            <th>Nota Pembelian</th>
                            <th>Supplier</th>
                            <th>Produk</th>
                            <th>Jumlah</th>
                            <th>Alasan</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($returns as $return)
                            @foreach($return->details as $detail)
                                <tr>
                                    <td>
                                        {{ $loop->parent->iteration + $returns->firstItem() - 1 }}
                                    </td>

                                    <td>{{ $return->return_date->format('d-m-Y') }}</td>

                                    <td>{{ $return->return_number }}</td>

                                    <td>{{ $return->purchase->invoice_number }}</td>

                                    <td>{{ $return->purchase->supplier->name }}</td>

                                    <td>{{ $detail->product->name }}</td>

                                    <td>{{ $detail->quantity }}</td>

                                    <td>{{ ucwords(str_replace('_', ' ', $detail->reason)) }}</td>

                                    <td>{{ $detail->note ?: '-' }}</td>
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">
                                    Tidak ada data retur pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $returns->links() }}

        </div>
    </div>

</div>
@endsection
