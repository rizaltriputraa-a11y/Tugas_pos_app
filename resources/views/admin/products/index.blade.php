
@extends('layouts.app')

@section('title', 'Data Barang')
@section('page-title', 'Data Barang')

@section('content')
<div class="container-fluid">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h3>Data Barang</h3>
            <p class="text-muted mb-0">
                Kelola barang, kategori, dan stok penjualan.
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">

            <a href="{{ route('admin.categories.index') }}"
               class="btn btn-outline-primary">
                <i class="bi bi-tags"></i>
                Kelola Kategori
            </a>

            <a href="{{ route('admin.products.create') }}"
               class="btn btn-primary">
                <i class="bi bi-plus-lg"></i>
                Tambah Barang
            </a>

        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- IMPORT EXCEL --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <h5 class="mb-3">Import Data Barang dari Excel</h5>

            <form action="{{ route('admin.products.import') }}"
                  method="POST"
                  enctype="multipart/form-data">
                @csrf

                <div class="row align-items-end">
                    <div class="col-md-8 mb-3">
                        <label for="excel_file" class="form-label">
                            Pilih File Excel
                        </label>

                        <input type="file"
                               name="file"
                               id="excel_file"
                               class="form-control"
                               accept=".xlsx,.xls,.csv"
                               required>

                        <small class="text-muted">
                            Format file yang didukung: XLSX, XLS, atau CSV.
                        </small>
                    </div>

                    <div class="col-md-4 mb-3">
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-upload"></i>
                            Import Excel
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- DAFTAR BARANG --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body">

            <form method="GET" class="mb-3">
                <div class="input-group">
                    <input type="text"
                           name="search"
                           class="form-control"
                           placeholder="Cari kode atau nama barang..."
                           value="{{ request('search') }}">

                    <button class="btn btn-dark" type="submit">
                        <i class="bi bi-search"></i> Cari
                    </button>

                    <a href="{{ route('admin.products.index') }}"
                       class="btn btn-secondary">
                        Reset
                    </a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Foto</th>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th>Kategori</th>
                            <th>Harga</th>
                            <th>Stok</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($products as $product)
                            <tr>
                                <td>
                                    {{ $products->firstItem() + $loop->index }}
                                </td>

                                <td>
                                    @if($product->image)
                                        <img src="{{ asset('storage/' . $product->image) }}"
                                             width="55"
                                             height="55"
                                             style="object-fit:cover">
                                    @else
                                        <span class="text-muted">Tidak ada foto</span>
                                    @endif
                                </td>

                                <td>{{ $product->code }}</td>
                                <td>{{ $product->name }}</td>
                                <td>{{ $product->category->name ?? '-' }}</td>

                                <td>
                                    Rp {{ number_format($product->price, 0, ',', '.') }}
                                </td>

                                <td>
                                    @if($product->stock <= 0)
                                        <span class="badge bg-danger">Habis</span>
                                    @elseif($product->stock <= 5)
                                        <span class="badge bg-warning text-dark">
                                            {{ $product->stock }}
                                        </span>
                                    @else
                                        <span class="badge bg-success">
                                            {{ $product->stock }}
                                        </span>
                                    @endif
                                </td>

                                <td>
                                    <a href="{{ route('admin.products.edit', $product) }}"
                                       class="btn btn-warning btn-sm">
                                        <i class="bi bi-pencil"></i> Edit
                                    </a>

                                    <form action="{{ route('admin.products.destroy', $product) }}"
                                          method="POST"
                                          class="d-inline"
                                          onsubmit="return confirm('Hapus barang ini?')">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                                class="btn btn-danger btn-sm">
                                            <i class="bi bi-trash"></i> Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-4">
                                    Belum ada data barang.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $products->links('pagination::bootstrap-5') }}

        </div>
    </div>

</div>
@endsection
