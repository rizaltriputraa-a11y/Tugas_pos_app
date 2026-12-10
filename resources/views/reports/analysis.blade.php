
@extends('layouts.app')

@section('title', 'Laporan Analisis')

@section('content')

<div class="container-fluid">

    {{-- HEADER --}}
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Laporan Analisis</h4>
            <p class="text-muted mb-0">
                Analisis penjualan, pelanggan, keuntungan, dan persediaan barang.
            </p>
        </div>

        <form action="{{ route('reports.analysis') }}" method="GET"
              class="d-flex align-items-end gap-2">

            <div>
                <label for="month" class="form-label mb-1">Bulan Laporan</label>
                <input
                    type="month"
                    name="month"
                    id="month"
                    class="form-control"
                    value="{{ $month }}"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-search"></i>
                Tampilkan
            </button>
        </form>
    </div>


    {{-- RINGKASAN NILAI PERSEDIAAN --}}
    <div class="row mb-4">
        <div class="col-md-6 col-xl-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1">Nilai Persediaan</p>
                            <h4 class="fw-bold mb-0">
                                Rp{{ number_format($inventoryValue, 0, ',', '.') }}
                            </h4>
                        </div>

                        <div class="rounded-circle bg-primary bg-opacity-10 p-3">
                            <i class="bi bi-box-seam text-primary fs-4"></i>
                        </div>
                    </div>

                    <small class="text-muted">
                        Total stok dikalikan harga pokok barang.
                    </small>
                </div>
            </div>
        </div>
    </div>


    {{-- PRODUK TERLARIS --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">
                <i class="bi bi-trophy me-2"></i>
                Produk Terlaris
            </h5>
            <small class="text-muted">
                Produk dengan jumlah penjualan terbanyak pada bulan terpilih.
            </small>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 60px;">No.</th>
                            <th>Kode Produk</th>
                            <th>Nama Produk</th>
                            <th class="text-end">Jumlah Terjual</th>
                            <th class="text-end">Total Penjualan</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($bestSellingProducts as $product)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $product->code }}</td>
                                <td>{{ $product->name }}</td>
                                <td class="text-end">
                                    {{ number_format($product->total_quantity, 0, ',', '.') }}
                                </td>
                                <td class="text-end">
                                    Rp{{ number_format($product->total_sales, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    Belum ada data penjualan pada bulan ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>


    {{-- FREKUENSI TRANSAKSI CUSTOMER --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">
                <i class="bi bi-people me-2"></i>
                Frekuensi Transaksi Customer
            </h5>
            <small class="text-muted">
                Jumlah transaksi dan total belanja customer pada bulan terpilih.
            </small>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 60px;">No.</th>
                            <th>Nama Customer</th>
                            <th class="text-end">Jumlah Transaksi</th>
                            <th class="text-end">Total Belanja</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($customerTransactions as $customer)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $customer->customer_name }}</td>
                                <td class="text-end">
                                    {{ number_format($customer->transaction_count, 0, ',', '.') }}
                                </td>
                                <td class="text-end">
                                    Rp{{ number_format($customer->total_spent, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">
                                    Belum ada transaksi customer pada bulan ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>


    {{-- LABA BULANAN --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">
                <i class="bi bi-graph-up-arrow me-2"></i>
                Laporan Laba Bulanan
            </h5>
            <small class="text-muted">
                Laba dihitung dari total penjualan dikurangi harga pokok barang terjual.
            </small>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 60px;">No.</th>
                            <th>Bulan</th>
                            <th class="text-end">Total Penjualan</th>
                            <th class="text-end">Total HPP</th>
                            <th class="text-end">Laba</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($monthlyProfits as $profit)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $profit['month'] }}</td>
                                <td class="text-end">
                                    Rp{{ number_format($profit['sales'], 0, ',', '.') }}
                                </td>
                                <td class="text-end">
                                    Rp{{ number_format($profit['cost'], 0, ',', '.') }}
                                </td>
                                <td class="text-end fw-bold
                                    {{ $profit['profit'] < 0 ? 'text-danger' : 'text-success' }}">
                                    Rp{{ number_format($profit['profit'], 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    Belum ada data laba bulanan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>


    {{-- LAPORAN STOK DAN NILAI PERSEDIAAN --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">
                <i class="bi bi-boxes me-2"></i>
                Laporan Stok dan Nilai Persediaan
            </h5>
            <small class="text-muted">
                Nilai persediaan dihitung berdasarkan stok dikalikan harga pokok.
            </small>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 60px;">No.</th>
                            <th>Kode</th>
                            <th>Nama Produk</th>
                            <th>Kategori</th>
                            <th class="text-end">Stok</th>
                            <th class="text-end">Harga Pokok</th>
                            <th class="text-end">Nilai Persediaan</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($stockProducts as $product)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $product->code }}</td>
                                <td>{{ $product->name }}</td>
                                <td>{{ $product->category->name ?? '-' }}</td>
                                <td class="text-end">
                                    @if($product->stock <= 5)
                                        <span class="badge bg-danger">
                                            {{ number_format($product->stock, 0, ',', '.') }}
                                        </span>
                                    @else
                                        {{ number_format($product->stock, 0, ',', '.') }}
                                    @endif
                                </td>
                                <td class="text-end">
                                    Rp{{ number_format($product->cost_price, 0, ',', '.') }}
                                </td>
                                <td class="text-end">
                                    Rp{{ number_format($product->stock * $product->cost_price, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    Belum ada data produk.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>


    {{-- PRODUK TIDAK LARIS --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">
                <i class="bi bi-exclamation-triangle me-2"></i>
                Produk Tidak Laris
            </h5>
            <small class="text-muted">
                Produk yang terjual kurang dari 5 unit dalam 7 hari terakhir.
            </small>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 60px;">No.</th>
                            <th>Kode Produk</th>
                            <th>Nama Produk</th>
                            <th class="text-end">Stok Tersedia</th>
                            <th class="text-end">Terjual 7 Hari</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($unsoldProducts as $product)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $product->code }}</td>
                                <td>{{ $product->name }}</td>
                                <td class="text-end">
                                    {{ number_format($product->stock, 0, ',', '.') }}
                                </td>
                                <td class="text-end">
                                    {{ number_format($product->weekly_sold, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    Tidak ada produk dalam kategori ini.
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
