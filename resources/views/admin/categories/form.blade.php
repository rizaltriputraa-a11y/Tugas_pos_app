@extends('layouts.app')

@section('content')
<div class="container-fluid">

    <h3 class="mb-4">{{ $title }}</h3>

    <div class="card border-0 shadow-sm">
        <div class="card-body">

            <form method="POST"
                  action="{{ $category->exists
                    ? route('admin.categories.update', $category)
                    : route('admin.categories.store') }}">

                @csrf

                @if($category->exists)
                    @method('PUT')
                @endif

                <div class="mb-3">
                    <label class="form-label">Nama Kategori</label>
                    <input type="text" name="name"
                           class="form-control"
                           value="{{ old('name', $category->name) }}"
                           required>

                    @error('name')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="description"
                              class="form-control"
                              rows="3">{{ old('description', $category->description) }}</textarea>

                    @error('description')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>

                <button class="btn btn-primary">Simpan</button>

                <a href="{{ route('admin.categories.index') }}"
                   class="btn btn-secondary">Kembali</a>

            </form>

        </div>
    </div>
</div>
@endsection
