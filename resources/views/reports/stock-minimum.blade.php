
@extends('layouts.app')

@section('title', 'Laporan Stok Minimum')
@section('page-title', 'Laporan Stok Minimum')

@section('content')

<div class="container-fluid">

    <div class="mb-4">
        <h3>Laporan Stok Minimum</h3>
        <p class="text-muted mb-0">
            Pantau barang yang stoknya menipis dan barang yang sudah habis.
        </p>
    </div>

    {{-- RINGKASAN --}}
    <div class="row g-3 mb-4">

        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="text-muted">Stok Menipis</div>
                    <h3 class="text-warning mb-0">
                        {{ $lowStockProducts->count() }} Barang
                    </h3>
                    <small class="text-muted">Stok 1 sampai 5</small>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="text-muted">Stok Habis</div>
                    <h3 class="text-danger mb-0">
                        {{ $outOfStockProducts->count() }} Barang
                    </h3>
                    <small class="text-muted">Stok 0 atau kurang</small>
                </div>
            </div>
        </div>

    </div>


    {{-- STOK MENIPIS --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">

            <h5 class="mb-3">
                <i class="bi bi-exclamation-triangle text-warning"></i>
                Daftar Barang Stok Menipis
            </h5>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Kode Barang</th>
                            <th>Nama Barang</th>
                            <th>Kategori</th>
                            <th>Stok Tersisa</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($lowStockProducts as $index => $product)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $product->code }}</td>
                                <td>{{ $product->name }}</td>
                                <td>{{ $product->category->name ?? '-' }}</td>
                                <td class="fw-bold text-warning">
                                    {{ $product->stock }}
                                </td>
                                <td>
                                    <span class="badge bg-warning text-dark">
                                        Stok Menipis
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6"
                                    class="text-center text-muted py-4">
                                    Tidak ada barang dengan stok minimum.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                </table>
            </div>

        </div>
    </div>


    {{-- STOK HABIS --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body">

            <h5 class="mb-3">
                <i class="bi bi-x-circle text-danger"></i>
                Daftar Barang Stok Habis
            </h5>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Kode Barang</th>
                            <th>Nama Barang</th>
                            <th>Kategori</th>
                            <th>Stok Tersisa</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($outOfStockProducts as $index => $product)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $product->code }}</td>
                                <td>{{ $product->name }}</td>
                                <td>{{ $product->category->name ?? '-' }}</td>
                                <td class="fw-bold text-danger">
                                    {{ $product->stock }}
                                </td>
                                <td>
                                    <span class="badge bg-danger">
                                        Stok Habis
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6"
                                    class="text-center text-muted py-4">
                                    Tidak ada barang yang stoknya habis.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                </table>
            </div>

        </div>
    </div>

</div>

@endsection
