
@extends('layouts.app')

@section('title', 'Perbandingan Harga Supplier')
@section('page-title', 'Perbandingan Harga Supplier')

@section('content')

<div class="container-fluid">

    <div class="card shadow-sm mb-4">
        <div class="card-body">

            <h5 class="mb-2">
                <i class="bi bi-arrow-left-right"></i>
                Perbandingan Harga Pembelian
            </h5>

            <p class="text-muted mb-3">
                Bandingkan harga pembelian barang yang sama
                berdasarkan riwayat pembelian dari setiap supplier.
            </p>

            <form method="GET"
                  action="{{ route('admin.purchase-price-comparison') }}"
                  class="row g-2">

                <div class="col-md-8">
                    <input
                        type="text"
                        name="search"
                        class="form-control"
                        placeholder="Cari nama atau kode barang..."
                        value="{{ $search }}"
                    >
                </div>

                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search"></i>
                        Cari Barang
                    </button>

                    <a href="{{ route('admin.purchase-price-comparison') }}"
                       class="btn btn-secondary">
                        Reset
                    </a>
                </div>

            </form>

        </div>
    </div>

    @if($comparisons->isEmpty())

        <div class="alert alert-info">
            Belum ada riwayat harga pembelian untuk ditampilkan.
        </div>

    @else

        @foreach($comparisons as $comparison)

            <div class="card shadow-sm mb-4">

                <div class="card-header bg-light d-flex
                            justify-content-between align-items-center">

                    <div>
                        <strong>
                            {{ $comparison['product']->name }}
                        </strong>

                        <div class="small text-muted">
                            Kode:
                            {{ $comparison['product']->code }}
                        </div>
                    </div>

                    <span class="badge bg-success">
                        Supplier termurah:
                        {{ $comparison['cheapest_supplier'] }}
                    </span>

                </div>

                <div class="card-body">

                    <div class="row g-3 mb-3">

                        <div class="col-md-4">
                            <div class="border rounded p-3 h-100">
                                <div class="text-muted small">
                                    Harga Termurah
                                </div>

                                <h5 class="text-success mb-0">
                                    Rp{{ number_format(
                                        $comparison['cheapest_price'],
                                        0,
                                        ',',
                                        '.'
                                    ) }}
                                </h5>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="border rounded p-3 h-100">
                                <div class="text-muted small">
                                    Harga Termahal
                                </div>

                                <h5 class="text-danger mb-0">
                                    Rp{{ number_format(
                                        $comparison['highest_price'],
                                        0,
                                        ',',
                                        '.'
                                    ) }}
                                </h5>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="border rounded p-3 h-100">
                                <div class="text-muted small">
                                    Selisih Harga
                                </div>

                                <h5 class="mb-0">
                                    Rp{{ number_format(
                                        $comparison['difference'],
                                        0,
                                        ',',
                                        '.'
                                    ) }}
                                </h5>
                            </div>
                        </div>

                    </div>

                    <div class="table-responsive">

                        <table class="table table-bordered
                                      table-hover align-middle mb-0">

                            <thead class="table-light">
                                <tr>
                                    <th width="5%">No.</th>
                                    <th>Supplier</th>
                                    <th>Harga Beli Terakhir</th>
                                    <th>Tanggal Pembelian</th>
                                    <th>No. Faktur</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>

                            <tbody>

                                @foreach($comparison['suppliers'] as $index => $supplier)

                                    <tr>
                                        <td>{{ $index + 1 }}</td>

                                        <td>
                                            {{ $supplier['supplier'] }}
                                        </td>

                                        <td>
                                            <strong>
                                                Rp{{ number_format(
                                                    $supplier['price'],
                                                    0,
                                                    ',',
                                                    '.'
                                                ) }}
                                            </strong>
                                        </td>

                                        <td>
                                            {{ \Carbon\Carbon::parse(
                                                $supplier['date']
                                            )->format('d-m-Y') }}
                                        </td>

                                        <td>
                                            {{ $supplier['invoice'] }}
                                        </td>

                                        <td>
                                            @if(
                                                $supplier['price']
                                                == $comparison['cheapest_price']
                                            )
                                                <span class="badge bg-success">
                                                    Harga Termurah
                                                </span>
                                            @elseif(
                                                $supplier['price']
                                                == $comparison['highest_price']
                                            )
                                                <span class="badge bg-danger">
                                                    Harga Termahal
                                                </span>
                                            @else
                                                <span class="badge bg-secondary">
                                                    Harga Lainnya
                                                </span>
                                            @endif
                                        </td>
                                    </tr>

                                @endforeach

                            </tbody>

                        </table>

                    </div>

                    @if($comparison['suppliers']->count() < 2)

                        <div class="alert alert-warning mt-3 mb-0">
                            Barang ini baru memiliki riwayat pembelian
                            dari satu supplier. Belum bisa dibandingkan
                            dengan supplier lain.
                        </div>

                    @endif

                </div>

            </div>

        @endforeach

    @endif

</div>

@endsection
