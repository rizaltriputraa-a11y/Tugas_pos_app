
@extends('layouts.app')

@section('title', 'Profil Pengguna')
@section('page-title', 'Profil Pengguna')

@section('content')

<div class="container-fluid">

    <div class="mb-4">
        <h3>Profil Pengguna</h3>
        <p class="text-muted mb-0">
            Kelola informasi akun dan password kamu.
        </p>
    </div>

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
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

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">

            <form action="{{ route('profile.update') }}" method="POST">
                @csrf
                @method('PUT')

                <h5 class="mb-3">Informasi Akun</h5>

                <div class="mb-3">
                    <label class="form-label">Nama Pengguna</label>
                    <input type="text"
                           name="name"
                           class="form-control"
                           value="{{ old('name', $user->name) }}"
                           required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Alamat Email</label>
                    <input type="email"
                           name="email"
                           class="form-control"
                           value="{{ old('email', $user->email) }}"
                           required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Role</label>
                    <input type="text"
                           class="form-control"
                           value="{{ ucfirst($user->role) }}"
                           readonly>
                </div>

                <hr class="my-4">

                <h5 class="mb-3">Ubah Password</h5>

                <p class="text-muted small">
                    Kosongkan bagian password jika tidak ingin mengubahnya.
                </p>

                <div class="mb-3">
                    <label class="form-label">Password Lama</label>
                    <input type="password"
                           name="current_password"
                           class="form-control"
                           autocomplete="current-password">
                </div>

                <div class="mb-3">
                    <label class="form-label">Password Baru</label>
                    <input type="password"
                           name="new_password"
                           class="form-control"
                           autocomplete="new-password">
                </div>

                <div class="mb-4">
                    <label class="form-label">Konfirmasi Password Baru</label>
                    <input type="password"
                           name="new_password_confirmation"
                           class="form-control"
                           autocomplete="new-password">
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save"></i>
                    Simpan Perubahan
                </button>

                <a href="{{ route('dashboard') }}"
                   class="btn btn-outline-secondary">
                    Kembali
                </a>

            </form>

        </div>
    </div>

</div>

@endsection
