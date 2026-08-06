@extends('layouts.app')

@section('title', 'Profil Saya - PAK Laravel')

@section('page-title', 'Profil Saya')
@section('page-actions')
    <a href="{{ route('dashboard') }}" class="btn-secondary btn-sm">Kembali ke Dashboard</a>
@endsection

@section('content')
@if(session('status'))
<div class="alert alert-success mb-6">{{ session('status') }}</div>
@endif

@if($errors->any() && !$errors->has('password_lama'))
<div class="alert alert-danger mb-6">{{ $errors->first() }}</div>
@endif

<div class="card mb-6">
    <div class="card-header">Informasi Akun</div>
    <div class="card-body">
        <form method="POST" action="{{ route('profile.update') }}" class="space-y-4" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="flex items-center gap-5">
                @if($user->foto)
                <img src="{{ asset('storage/fotoProfil/'.$user->foto) }}" alt="Foto profil {{ $user->nama }}" class="w-16 h-16 rounded-full object-cover shrink-0">
                @else
                <div class="employee-avatar-fallback">{{ strtoupper(substr($user->nama, 0, 1)) }}</div>
                @endif
                <div>
                    <label class="form-label mb-1">Foto Profil</label>
                    <input class="form-input" name="foto" type="file" accept="image/png,image/jpeg">
                    <p class="text-xs text-slate-500 mt-1">Format JPG/PNG, maksimum 5MB.</p>
                </div>
            </div>
            <div>
                <label class="form-label">NIK</label>
                <div class="form-input bg-slate-50 text-slate-500 cursor-not-allowed">{{ $user->nik }}</div>
            </div>
            <div>
                <label class="form-label">Nama</label>
                <input class="form-input" id="nama" name="nama" type="text" value="{{ old('nama', $user->nama) }}" required>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="form-label">Jabatan</label>
                    <div class="form-input bg-slate-50 text-slate-500 cursor-not-allowed">{{ $user->jabatan ?? 'Belum diatur' }}</div>
                </div>
                <div>
                    <label class="form-label">Departemen</label>
                    <div class="form-input bg-slate-50 text-slate-500 cursor-not-allowed">{{ $user->departemen ?? 'Belum diatur' }}</div>
                </div>
            </div>
            <button type="submit" class="btn-primary">Simpan Perubahan</button>
        </form>
    </div>
</div>

<div class="card mb-6">
    <div class="card-header">Ganti Password</div>
    <div class="card-body">
        <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
            @csrf
            @method('PUT')
            <input type="hidden" name="nama" value="{{ $user->nama }}">
            @if($errors->has('password_lama'))
            <div class="alert alert-danger">{{ $errors->first('password_lama') }}</div>
            @endif
            <div>
                <label class="form-label">Password Lama</label>
                <input class="form-input" name="password_lama" type="password" autocomplete="current-password">
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="form-label">Password Baru</label>
                    <input class="form-input" name="password_baru" type="password" autocomplete="new-password">
                </div>
                <div>
                    <label class="form-label">Konfirmasi Password Baru</label>
                    <input class="form-input" name="password_baru_confirmation" type="password" autocomplete="new-password">
                </div>
            </div>
            <button type="submit" class="btn-primary">Ganti Password</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">Keluar dari Akun</div>
    <div class="card-body">
        <p class="text-sm text-slate-500 mb-3">Anda akan keluar dari sesi saat ini di perangkat ini.</p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn-danger">Logout</button>
        </form>
    </div>
</div>
@endsection
