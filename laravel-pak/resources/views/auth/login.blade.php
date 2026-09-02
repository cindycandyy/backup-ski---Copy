@extends('layouts.app')

@section('title', 'Login - PAK Laravel')

@section('content')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600&display=swap" rel="stylesheet">

{{-- Breakout dari <main class="max-w-5xl mx-auto"> supaya split-layout ini penuh selebar viewport --}}
<div class="relative left-1/2 right-1/2 -mx-[50vw] w-screen -my-8 min-h-[calc(100vh-1px)] grid lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
    {{-- Panel identitas -- disembunyikan di layar sempit, jadi header ringkas via urutan grid --}}
    <div class="hidden lg:flex flex-col justify-between bg-teal-900 text-teal-50 px-12 py-14 relative overflow-hidden">
        <div class="absolute inset-0 opacity-[0.07]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

        <div class="relative">
            <span class="inline-flex items-center justify-center rounded-lg bg-white px-4 py-3">
                <img src="{{ asset('images/petrosida-logo.png') }}" alt="PT Petrosida Gresik" class="h-7 w-auto">
            </span>
        </div>

        <div class="relative">
            <p class="text-xs font-semibold uppercase tracking-[0.14em] text-teal-300 mb-4">Sistem Internal &middot; PT Petrosida Gresik</p>
            <h1 class="text-4xl xl:text-[2.75rem] leading-[1.08] text-white" style="font-family: 'Fraunces', Georgia, serif; font-weight: 600; text-wrap: balance;">
                Penilaian Akhir Karyawan
            </h1>
            <p class="mt-5 text-teal-200/90 text-[0.95rem] leading-relaxed max-w-[38ch]">
                Isi target KPI, kerjakan penilaian Soft Comp dan Hard Comp,
                lalu pantau hasil akhir tiap periode di satu tempat.
            </p>
        </div>

        <p class="relative text-xs text-teal-300/70">
            Lupa password atau belum punya akun? Hubungi Admin sistem untuk reset password.
        </p>
    </div>

    {{-- Form --}}
    <div class="flex items-center justify-center px-4 py-14 sm:px-6">
        <div class="w-full max-w-[23rem]">
            <div class="lg:hidden text-center mb-8">
                <img src="{{ asset('images/petrosida-logo.png') }}" alt="PT Petrosida Gresik" class="h-9 w-auto mx-auto">
                <h1 class="mt-4 text-xl font-semibold text-slate-900" style="font-family: 'Fraunces', Georgia, serif;">Penilaian Akhir Karyawan</h1>
            </div>

            <div class="mb-7 hidden lg:block">
                <h2 class="text-xl font-semibold text-slate-900">Masuk ke akun Anda</h2>
                <p class="text-sm text-slate-500 mt-1">Gunakan NIK dan password yang terdaftar.</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger mb-5" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="space-y-5" novalidate>
                @csrf
                <div>
                    <label for="nik" class="form-label">Nomor Induk Karyawan</label>
                    <input id="nik" type="text" name="nik" class="form-input" value="{{ old('nik') }}"
                           placeholder="Contoh: TP18366" required autofocus autocomplete="username">
                </div>
                <div>
                    <div class="flex items-baseline justify-between mb-1.5">
                        <label for="password" class="form-label !mb-0">Password</label>
                    </div>
                    <input id="password" type="password" name="password" class="form-input"
                           required autocomplete="current-password">
                </div>
                <button type="submit" class="btn-primary w-full justify-center !py-3 text-[0.95rem]">
                    Masuk
                </button>
            </form>

            <p class="lg:hidden text-center text-xs text-slate-400 mt-8">
                Lupa password atau belum punya akun? Hubungi Admin sistem untuk reset password.
            </p>
        </div>
    </div>
</div>
@endsection
