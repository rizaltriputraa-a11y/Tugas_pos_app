
@extends('layouts.app')

@section('title', 'Grafik Laporan')
@section('page-title', 'Grafik Laporan')

@section('content')

@php
    $selectedGraph = request('graph', 'daily');

    $graphOptions = [
        'daily' => 'Grafik Penjualan Harian',
        'best' => 'Grafik Produk Terlaris',
        'profit' => 'Grafik Keuntungan Bulanan',
        'stock' => 'Grafik Stok Barang',
        'category' => 'Grafik Penjualan per Kategori',
    ];

    if (!array_key_exists($selectedGraph, $graphOptions)) {
        $selectedGraph = 'daily';
    }
@endphp

<div class="container-fluid">

    <div class="mb-4">
        <h3>Grafik Laporan</h3>
        <p class="text-muted mb-0">
            Pilih jenis grafik yang ingin ditampilkan.
        </p>
    </div>

    {{-- PILIH GRAFIK DAN FILTER --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">

            <form method="GET" action="{{ route('reports.chart') }}">

                <div class="row g-3">

                    <div class="col-md-4">
                        <label class="form-label">Pilih Jenis Grafik</label>

                        <select name="graph"
                                id="graph"
                                class="form-select">

                            @foreach($graphOptions as $key => $label)
                                <option value="{{ $key }}"
                                    @selected($selectedGraph === $key)>
                                    {{ $label }}
                                </option>
                            @endforeach

                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Periode</label>

                        <select name="period"
                                id="period"
                                class="form-select">

                            <option value="weekly"
                                @selected($period === 'weekly')>
                                Mingguan
                            </option>

                            <option value="monthly"
                                @selected($period === 'monthly')>
                                Bulanan
                            </option>

                            <option value="quarterly"
                                @selected($period === 'quarterly')>
                                Triwulan
                            </option>

                            <option value="custom"
                                @selected($period === 'custom')>
                                Tanggal Khusus
                            </option>

                        </select>
                    </div>

                    <div class="col-md-3 custom-date">
                        <label class="form-label">Dari Tanggal</label>

                        <input type="date"
                               name="from"
                               class="form-control"
                               value="{{ $period === 'custom' ? request('from') : '' }}">
                    </div>

                    <div class="col-md-3 custom-date">
                        <label class="form-label">Sampai Tanggal</label>

                        <input type="date"
                               name="to"
                               class="form-control"
                               value="{{ $period === 'custom' ? request('to') : '' }}">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Tampilan Grafik Penjualan</label>

                        <select name="chart_type" class="form-select">

                            <option value="line"
                                @selected($chartType === 'line')>
                                Garis
                            </option>

                            <option value="bar"
                                @selected($chartType === 'bar')>
                                Batang
                            </option>

                        </select>
                    </div>

                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-bar-chart"></i>
                            Tampilkan Grafik
                        </button>

                        <a href="{{ route('reports.chart') }}"
                           class="btn btn-outline-secondary">
                            Reset
                        </a>
                    </div>

                </div>

            </form>

        </div>
    </div>

    {{-- RINGKASAN KHUSUS PENJUALAN HARIAN --}}
    @if($selectedGraph === 'daily')

        <div class="row g-3 mb-4">

            <div class="col-md-4">
                <div class="stat-card">
                    <p class="text-muted mb-1">Total Pendapatan</p>
                    <h4 class="fw-bold mb-0">
                        Rp {{ number_format($totalIncome, 0, ',', '.') }}
                    </h4>
                </div>
            </div>

            <div class="col-md-4">
                <div class="stat-card">
                    <p class="text-muted mb-1">Jumlah Transaksi</p>
                    <h4 class="fw-bold mb-0">
                        {{ number_format($totalTransactions, 0, ',', '.') }}
                    </h4>
                </div>
            </div>

            <div class="col-md-4">
                <div class="stat-card">
                    <p class="text-muted mb-1">Total Barang Terjual</p>
                    <h4 class="fw-bold mb-0">
                        {{ number_format($totalItems, 0, ',', '.') }}
                    </h4>
                </div>
            </div>

        </div>

    @endif

    {{-- SATU GRAFIK SAJA --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">

            <h5 class="mb-1">
                {{ $graphOptions[$selectedGraph] }}
            </h5>

            <p class="text-muted small mb-4">

                @if($selectedGraph === 'daily')
                    Pendapatan penjualan berdasarkan tanggal transaksi.

                @elseif($selectedGraph === 'best')
                    Maksimal 10 produk berdasarkan jumlah penjualan terbanyak.

                @elseif($selectedGraph === 'profit')
                    Keuntungan dari pendapatan setelah diskon dikurangi HPP.

                @elseif($selectedGraph === 'stock')
                    Jumlah stok dari maksimal 15 produk.

                @elseif($selectedGraph === 'category')
                    Perbandingan pendapatan berdasarkan kategori produk.
                @endif

            </p>

            <div style="height: 430px; position: relative;">
                <canvas id="reportChart"></canvas>
            </div>

        </div>
    </div>

    {{-- RINCIAN KHUSUS PENJUALAN HARIAN --}}
    @if($selectedGraph === 'daily')

        <div class="card border-0 shadow-sm">
            <div class="card-body">

                <h5 class="mb-3">Rincian Penjualan per Hari</h5>

                <div class="table-responsive">

                    <table class="table table-bordered table-hover align-middle">

                        <thead class="table-light">
                            <tr>
                                <th>No</th>
                                <th>Tanggal</th>
                                <th>Transaksi</th>
                                <th>Barang Terjual</th>
                                <th>Pendapatan</th>
                            </tr>
                        </thead>

                        <tbody>

                            @forelse($labels as $index => $label)

                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $label }}</td>
                                    <td>
                                        {{ number_format($transactionData[$index], 0, ',', '.') }}
                                    </td>
                                    <td>
                                        {{ number_format($itemData[$index], 0, ',', '.') }}
                                    </td>
                                    <td class="fw-semibold">
                                        Rp {{ number_format($incomeData[$index], 0, ',', '.') }}
                                    </td>
                                </tr>

                            @empty

                                <tr>
                                    <td colspan="5" class="text-center text-muted">
                                        Belum ada data penjualan.
                                    </td>
                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

            </div>
        </div>

    @endif

</div>

@endsection

@push('scripts')

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const graph = @json($selectedGraph);
    const chartType = @json($chartType);

    const dailyLabels = @json($labels);
    const dailyData = @json($incomeData);

    const bestLabels = @json($bestProductLabels);
    const bestData = @json($bestProductData);

    const profitLabels = @json($profitLabels);
    const profitData = @json($profitData);

    const stockLabels = @json($stockLabels);
    const stockData = @json($stockData);

    const categoryLabels = @json($categoryLabels);
    const categoryData = @json($categoryData);

    let labels = [];
    let values = [];
    let title = '';
    let type = 'bar';
    let horizontal = false;
    let isRupiah = false;

    switch (graph) {

        case 'daily':
            labels = dailyLabels;
            values = dailyData;
            title = 'Pendapatan';
            type = chartType;
            isRupiah = true;
            break;

        case 'best':
            labels = bestLabels;
            values = bestData;
            title = 'Jumlah Terjual';
            type = 'bar';
            horizontal = true;
            break;

        case 'profit':
            labels = profitLabels;
            values = profitData;
            title = 'Keuntungan';
            type = 'line';
            isRupiah = true;
            break;

        case 'stock':
            labels = stockLabels;
            values = stockData;
            title = 'Jumlah Stok';
            type = 'bar';
            horizontal = true;
            break;

        case 'category':
            labels = categoryLabels;
            values = categoryData;
            title = 'Pendapatan Kategori';
            type = 'pie';
            isRupiah = true;
            break;
    }

    function formatRupiah(value) {
        return 'Rp ' + new Intl.NumberFormat('id-ID')
            .format(value || 0);
    }

    const isPie = type === 'pie';

    const options = {
        responsive: true,
        maintainAspectRatio: false,

        indexAxis: horizontal ? 'y' : 'x',

        plugins: {
            legend: {
                display: true,
                position: isPie ? 'bottom' : 'top'
            },

            tooltip: {
                callbacks: {
                    label: function(context) {
                        const value = context.raw || 0;

                        if (isRupiah) {
                            return context.dataset.label + ': ' +
                                formatRupiah(value);
                        }

                        return context.dataset.label + ': ' +
                            new Intl.NumberFormat('id-ID').format(value);
                    }
                }
            }
        }
    };

    if (!isPie) {
        options.scales = {
            y: {
                beginAtZero: true,

                ticks: {
                    callback: function(value) {
                        return isRupiah
                            ? formatRupiah(value)
                            : new Intl.NumberFormat('id-ID').format(value);
                    }
                }
            }
        };

        if (horizontal) {
            options.scales.x = {
                beginAtZero: true,
                ticks: {
                    precision: 0
                }
            };
            delete options.scales.y;
        }
    }

    new Chart(document.getElementById('reportChart'), {

        type: type,

        data: {
            labels: labels,

            datasets: [{
                label: title,
                data: values,
                borderWidth: 2,
                borderRadius: type === 'bar' ? 4 : 0,
                tension: 0.3,
                fill: false
            }]
        },

        options: options

    });

    // Tampilkan tanggal khusus hanya jika dipilih.
    const periodSelect = document.getElementById('period');
    const customDates = document.querySelectorAll('.custom-date');

    function toggleCustomDates() {
        const show = periodSelect.value === 'custom';

        customDates.forEach(function(element) {
            element.style.display = show ? '' : 'none';
        });
    }

    periodSelect.addEventListener('change', toggleCustomDates);
    toggleCustomDates();

});
</script>

@endpush
