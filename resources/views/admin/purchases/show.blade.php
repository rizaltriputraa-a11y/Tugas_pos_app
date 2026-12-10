
@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>Detail Pembelian</h4>
        <a href="{{ route('admin.purchases.index') }}" class="btn btn-secondary">
            Kembali
        </a>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <p><strong>Invoice:</strong> {{ $purchase->invoice_number }}</p>
                    <p><strong>Tanggal:</strong> {{ $purchase->purchase_date }}</p>
                </div>
                <div class="col-md-6">
                    <p><strong>Supplier:</strong> {{ $purchase->supplier->name ?? '-' }}</p>
                    <p><strong>Petugas:</strong> {{ $purchase->user->name ?? '-' }}</p>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Produk</th>
                        <th>Jumlah</th>
                        <th>Harga Modal</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($purchase->details as $detail)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $detail->product->name ?? '-' }}</td>
                            <td>{{ $detail->quantity }}</td>
                            <td>Rp {{ number_format($detail->unit_cost, 0, ',', '.') }}</td>
                            <td>Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="2" class="text-end">Total</th>
                        <th>{{ $purchase->total_items }}</th>
                        <th></th>
                        <th>Rp {{ number_format($purchase->total_price, 0, ',', '.') }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
