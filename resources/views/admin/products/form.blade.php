
@extends('layouts.app')

@section('content')
<div class="container-fluid">

    <h3 class="mb-4">{{ $title }}</h3>

    <div class="card border-0 shadow-sm">
        <div class="card-body">

            <form method="POST"
                  enctype="multipart/form-data"
                  action="{{ $product->exists
                    ? route('admin.products.update', $product)
                    : route('admin.products.store') }}">

                @csrf

                @if($product->exists)
                    @method('PUT')
                @endif

                <div class="mb-3">
                    <label class="form-label">Kode Barang</label>
                    <input type="text" name="code"
                           class="form-control"
                           value="{{ old('code', $product->code) }}"
                           required>

                    @error('code')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Nama Barang</label>
                    <input type="text" name="name"
                           class="form-control"
                           value="{{ old('name', $product->name) }}"
                           required>

                    @error('name')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Kategori</label>
                    <select name="category_id" class="form-select">
                        <option value="">-- Tanpa Kategori --</option>

                        @foreach($categories as $category)
                            <option value="{{ $category->id }}"
                                @selected(old('category_id', $product->category_id) == $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>

                    @error('category_id')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Harga Modal (Rupiah)</label>
                    <input type="number" name="cost_price"
                           class="form-control"
                           min="0"
                           step="1"
                           value="{{ old('cost_price', $product->cost_price ?? 0) }}"
                           required>

                    @error('cost_price')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Harga Jual (Rupiah)</label>
                    <input type="number" name="price"
                           class="form-control"
                           min="0"
                           step="1"
                           value="{{ old('price', $product->price) }}"
                           required>

                    @error('price')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Stok</label>
                    <input type="number" name="stock"
                           class="form-control"
                           min="0"
                           step="1"
                           value="{{ old('stock', $product->stock ?? 0) }}"
                           required>

                    @error('stock')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Foto Barang</label>
                    <input type="file" name="image"
                           class="form-control"
                           accept=".jpg,.jpeg,.png,.webp">

                    <small class="text-muted">
                        Format JPG, JPEG, PNG, WEBP. Maksimal 2 MB.
                    </small>

                    @if($product->image)
                        <div class="mt-2">
                            <img src="{{ asset('storage/' . $product->image) }}"
                                 width="100">
                        </div>
                    @endif

                    @error('image')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>

                <button class="btn btn-primary">Simpan Barang</button>

                <a href="{{ route('admin.products.index') }}"
                   class="btn btn-secondary">Kembali</a>

            </form>

        </div>
    </div>
</div>
@endsection
