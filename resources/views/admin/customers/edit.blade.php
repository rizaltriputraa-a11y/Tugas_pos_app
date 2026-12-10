@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h4 class="mb-3">Edit Customer</h4>

    <div class="card">
        <div class="card-body">
            <form action="{{ route('admin.customers.update', $customer) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label class="form-label">Nama Customer</label>
                    <input type="text" name="name" class="form-control"
                           value="{{ old('name', $customer->name) }}" required autofocus>
                    @error('name') <div class="text-danger">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Nomor Telepon</label>
                    <input type="text" name="phone" class="form-control"
                           value="{{ old('phone', $customer->phone) }}">
                    @error('phone') <div class="text-danger">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Alamat</label>
                    <textarea name="address" class="form-control" rows="3">{{ old('address', $customer->address) }}</textarea>
                    @error('address') <div class="text-danger">{{ $message }}</div> @enderror
                </div>

                <button class="btn btn-primary">Simpan Perubahan</button>
                <a href="{{ route('admin.customers.index') }}" class="btn btn-secondary">Kembali</a>
            </form>
        </div>
    </div>
</div>
@endsection
