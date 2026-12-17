
@extends('layouts.app')

@section('title', 'Retur Pembelian')
@section('page-title', 'Retur Pembelian')

@section('content')
<div class="container-fluid">

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="mb-1">Daftar Retur Pembelian</h5>
            <small class="text-muted">Riwayat pengembalian barang kepada supplier.</small>
        </div>

        <a href="{{ route('admin.purchase-returns.create') }}"
           class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Tambah Retur
        </a>
    </div>

    <div class="card">
        <div class="card-body">

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Nomor Retur</th>
                            <th>Tanggal</th>
                            <th>Nota Pembelian</th>
                            <th>Supplier</th>
                            <th>Jenis Barang</th>
                            <th>Total Kuantitas</th>
                            <th>Petugas</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($returns as $return)
                            <tr>
                                <td>{{ $returns->firstItem() + $loop->index }}</td>

                                <td>
                                    <strong>{{ $return->return_number }}</strong>
                                </td>

                                <td>{{ $return->return_date->format('d-m-Y') }}</td>

                                <td>{{ $return->purchase->invoice_number }}</td>

                                <td>{{ $return->purchase->supplier->name }}</td>

                                <td>{{ $return->total_items }}</td>

                                <td>{{ $return->total_quantity }}</td>

                                <td>{{ $return->user->name }}</td>

                                <td>
                                    <a href="{{ route('admin.purchase-returns.show', $return->id) }}"
                                       class="btn btn-sm btn-info text-white">
                                        <i class="bi bi-eye"></i> Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">
                                    Belum ada data retur pembelian.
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
