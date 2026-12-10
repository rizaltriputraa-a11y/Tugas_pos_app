
@extends('layouts.app')

@section('title', 'Dashboard POS')
@section('page-title', 'Dashboard')

@section('content')

<div class="mb-4">
    <h4 class="fw-bold">Dashboard</h4>
    <p class="text-muted mb-0">
        Ringkasan aktivitas penjualan dan kondisi stok barang.
    </p>
</div>


{{-- STATISTIK --}}
<div class="row g-3 mb-4">

    {{-- TRANSAKSI HARI INI --}}
    <div class="col-md-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between">
                <div>
                    <p class="text-muted small mb-2">Transaksi Hari Ini</p>
                    <h3 class="fw-bold">{{ $totalTransactions }}</h3>
                </div>

                <div class="stat-icon bg-primary-subtle text-primary">
                    <i class="bi bi-receipt"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- PENDAPATAN HARI INI --}}
    <div class="col-md-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between">
                <div>
                    <p class="text-muted small mb-2">Pendapatan Hari Ini</p>
                    <h4 class="fw-bold">
                        Rp {{ number_format($totalIncome, 0, ',', '.') }}
                    </h4>
                </div>

                <div class="stat-icon bg-success-subtle text-success">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- TOTAL PRODUK --}}
    <div class="col-md-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between">
                <div>
                    <p class="text-muted small mb-2">Total Barang</p>
                    <h3 class="fw-bold">{{ $totalProducts }}</h3>
                </div>

                <div class="stat-icon bg-info-subtle text-info">
                    <i class="bi bi-box-seam"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- STOK MENIPIS --}}
    <div class="col-md-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between">
                <div>
                    <p class="text-muted small mb-2">Stok Menipis</p>
                    <h3 class="fw-bold text-warning">{{ $lowStock }}</h3>
                </div>

                <div class="stat-icon bg-warning-subtle text-warning">
                    <i class="bi bi-exclamation-triangle"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- STOK HABIS --}}
    <div class="col-md-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between">
                <div>
                    <p class="text-muted small mb-2">Stok Habis</p>
                    <h3 class="fw-bold text-danger">{{ $outOfStock }}</h3>
                </div>

                <div class="stat-icon bg-danger-subtle text-danger">
                    <i class="bi bi-x-octagon"></i>
                </div>
            </div>
        </div>
    </div>

</div>

{{-- GRAFIK DAN INFORMASI APLIKASI --}}
<div class="row g-3 mb-4">

    {{-- GRAFIK PENJUALAN 7 HARI --}}
    <div class="col-lg-8">
        <div class="table-card">
            <h6 class="fw-bold mb-3">
                Grafik Pendapatan 7 Hari Terakhir
            </h6>

            <div style="height: 300px;">
                <canvas id="salesChart"></canvas>
            </div>
        </div>
    </div>

    {{-- INFORMASI APLIKASI --}}
    <div class="col-lg-4">
        <div class="table-card h-100">
            <h6 class="fw-bold mb-3">Informasi Aplikasi</h6>

            <div class="mb-3">
                <small class="text-muted">Nama Pengguna</small>
                <div class="fw-bold">{{ auth()->user()->name }}</div>
            </div>

            <div class="mb-3">
                <small class="text-muted">Hak Akses</small>
                <div class="fw-bold">
                    {{ ucfirst(auth()->user()->role) }}
                </div>
            </div>

            <div class="mb-3">
                <small class="text-muted">Tanggal Hari Ini</small>
                <div class="fw-bold">
                    {{ now()->translatedFormat('d F Y') }}
                </div>
            </div>

            <div>
                <small class="text-muted">Status Aplikasi</small>
                <div>
                    <span class="badge bg-success">Aktif</span>
                </div>
            </div>
        </div>
    </div>

</div>


{{-- TRANSAKSI TERBARU --}}
<div class="table-card">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold mb-0">Transaksi Terbaru</h6>
        <span class="text-muted small">5 transaksi terakhir</span>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">

            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nomor Nota</th>
                    <th>Kasir</th>
                    <th>Jumlah Barang</th>
                    <th>Grand Total</th>
                    <th>Tanggal</th>
                </tr>
            </thead>

            <tbody>
                @forelse($recentTransactions as $transaction)
                    <tr>
                        <td>{{ $loop->iteration }}</td>

                        <td class="fw-bold">
                            {{ $transaction->invoice_number }}
                        </td>

                        <td>
                            {{ $transaction->cashier->name ?? '-' }}
                        </td>

                        <td>
                            {{ $transaction->active_items_count }} item
                        </td>

                        <td>
                            Rp {{ number_format(
                                $transaction->payment->grand_total ?? 0,
                                0,
                                ',',
                                '.'
                            ) }}
                        </td>

                        <td>
                            {{ $transaction->transaction_date->format('d/m/Y') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            Belum ada transaksi.
                        </td>
                    </tr>
                @endforelse
            </tbody>

        </table>
    </div>

</div>

@endsection


@push('scripts')

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    const labels = @json($chartLabels);
    const values = @json($chartData);

    const ctx = document.getElementById('salesChart');

    new Chart(ctx, {
        type: 'bar',

        data: {
            labels: labels,

            datasets: [{
                label: 'Pendapatan (Rp)',
                data: values,
                backgroundColor: '#3b82f6',
                borderRadius: 6
            }]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            plugins: {
                legend: {
                    display: false
                }
            },

            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
</script>

@endpush
