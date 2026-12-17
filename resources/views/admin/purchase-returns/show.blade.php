
@extends('layouts.app')

@section('title', 'Detail Retur Pembelian')
@section('page-title', 'Detail Retur Pembelian')

@section('content')
<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5>Detail Nota Retur</h5>

        <a href="{{ route('admin.purchase-returns.index') }}"
           class="btn btn-secondary">
            Kembali
        </a>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="row">

                <div class="col-md-6 mb-3">
                    <small class="text-muted">Nomor Retur</small>
                    <h6>{{ $purchaseReturn->return_number }}</h6>
                </div>

                <div class="col-md-6 mb-3">
                    <small class="text-muted">Tanggal Retur</small>
                    <h6>{{ $purchaseReturn->return_date->format('d-m-Y') }}</h6>
                </div>

                <div class="col-md-6 mb-3">
                    <small class="text-muted">Nota Pembelian</small>
                    <h6>{{ $purchaseReturn->purchase->invoice_number }}</h6>
                </div>

                <div class="col-md-6 mb-3">
                    <small class="text-muted">Supplier</small>
                    <h6>{{ $purchaseReturn->purchase->supplier->name }}</h6>
                </div>

                <div class="col-md-6">
                    <small class="text-muted">Petugas</small>
                    <h6>{{ $purchaseReturn->user->name }}</h6>
                </div>

            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <strong>Barang yang Diretur</strong>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Nama Produk</th>
                            <th>Jumlah Retur</th>
                            <th>Alasan</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($purchaseReturn->details as $detail)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $detail->product->name }}</td>
                                <td>{{ $detail->quantity }}</td>
                                <td>{{ ucwords(str_replace('_', ' ', $detail->reason)) }}</td>
                                <td>{{ $detail->note ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>

                    <tfoot class="table-light">
                        <tr>
                            <th colspan="2">Total</th>
                            <th>{{ $purchaseReturn->total_quantity }}</th>
                            <th colspan="2">
                                {{ $purchaseReturn->total_items }} jenis barang
                            </th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection
