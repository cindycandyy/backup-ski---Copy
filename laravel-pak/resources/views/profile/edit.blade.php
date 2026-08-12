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

<!-- Kartu ringkasan identitas -- avatar besar + nama/jabatan sekilas, sblm masuk ke form detail -->
<div class="card mb-6">
    <div class="card-body flex items-center gap-5">
        @if($user->foto)
        <img src="{{ asset('storage/fotoProfil/'.$user->foto) }}" alt="Foto profil {{ $user->nama }}" class="w-20 h-20 rounded-full object-cover shrink-0 ring-4 ring-teal-50">
        @else
        <div class="employee-avatar-fallback !w-20 !h-20 !text-3xl ring-4 ring-teal-50">{{ strtoupper(substr($user->nama, 0, 1)) }}</div>
        @endif
        <div class="min-w-0">
            <h2 class="text-xl font-bold text-slate-900 truncate">{{ $user->nama }}</h2>
            <p class="text-sm text-slate-500 mt-0.5">{{ $user->nik }} &middot; {{ $user->jabatan ?? 'Jabatan belum diatur' }}</p>
            <p class="text-sm text-slate-500">{{ $user->departemen ?? 'Departemen belum diatur' }}</p>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="card">
        <div class="card-header flex items-center gap-2">
            <svg class="w-5 h-5 text-teal-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            Informasi Akun
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('profile.update') }}" class="space-y-4" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div>
                    <label class="form-label">Foto Profil</label>
                    <input class="form-input" name="foto" type="file" accept="image/png,image/jpeg">
                    <p class="text-xs text-slate-500 mt-1">Format JPG/PNG, maksimum 5MB.</p>
                </div>
                <div>
                    <label class="form-label">Nama</label>
                    <input class="form-input" id="nama" name="nama" type="text" value="{{ old('nama', $user->nama) }}" required>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">NIK</label>
                        <div class="form-input bg-slate-50 text-slate-500 cursor-not-allowed">{{ $user->nik }}</div>
                    </div>
                    <div>
                        <label class="form-label">Jabatan</label>
                        <div class="form-input bg-slate-50 text-slate-500 cursor-not-allowed">{{ $user->jabatan ?? 'Belum diatur' }}</div>
                    </div>
                </div>
                <div>
                    <label class="form-label">Departemen</label>
                    <div class="form-input bg-slate-50 text-slate-500 cursor-not-allowed">{{ $user->departemen ?? 'Belum diatur' }}</div>
                </div>
                <div class="pt-2 border-t border-slate-100">
                    <button type="submit" class="btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="flex flex-col gap-6">
        <div class="card">
            <div class="card-header flex items-center gap-2">
                <svg class="w-5 h-5 text-teal-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                Ganti Password
            </div>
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
                            <label class="form-label">Konfirmasi</label>
                            <input class="form-input" name="password_baru_confirmation" type="password" autocomplete="new-password">
                        </div>
                    </div>
                    <div class="pt-2 border-t border-slate-100">
                        <button type="submit" class="btn-primary">Ganti Password</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-rose-200">
            <div class="card-header flex items-center gap-2 !text-rose-700">
                <svg class="w-5 h-5 text-rose-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                Keluar dari Akun
            </div>
            <div class="card-body">
                <p class="text-sm text-slate-500 mb-3">Anda akan keluar dari sesi saat ini di perangkat ini.</p>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn-danger">Logout</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
