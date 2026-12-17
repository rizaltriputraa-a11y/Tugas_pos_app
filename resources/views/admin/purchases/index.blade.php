
@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>Data Pembelian</h4>
        <a href="{{ route('admin.purchases.create') }}" class="btn btn-primary">
            Tambah Pembelian
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="card">
        <div class="card-body table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Invoice</th>
                        <th>Tanggal</th>
                        <th>Supplier</th>
                        <th>Total Barang</th>
                        <th>Total Pembelian</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($purchases as $purchase)
                        <tr>
                            <td>{{ $purchases->firstItem() + $loop->index }}</td>
                            <td>{{ $purchase->invoice_number }}</td>
                            <td>{{ $purchase->purchase_date }}</td>
                            <td>{{ $purchase->supplier->name ?? '-' }}</td>
                            <td>{{ $purchase->total_items }}</td>
                            <td>
                                Rp {{ number_format($purchase->total_price, 0, ',', '.') }}
                            </td>
                            <td>
                                <a href="{{ route('admin.purchases.show', $purchase) }}"
                                   class="btn btn-info btn-sm">
                                    Detail
                                </a>

                                <form action="{{ route('admin.purchases.destroy', $purchase) }}"
                                      method="POST"
                                      class="d-inline"
                                      onsubmit="return confirm('Apakah Anda yakin akan menghapus Data Pembelian ini?')">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit" class="btn btn-danger btn-sm">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center">
                                Belum ada pembelian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            {{ $purchases->links() }}
        </div>
    </div>
</div>
@endsection
