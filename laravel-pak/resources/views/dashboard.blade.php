@extends('layouts.app')

@section('title', 'Dashboard - PAK Laravel')

@section('content')
<div class="mb-8">
    <h1 class="text-2xl font-bold text-slate-900">Selamat datang, {{ auth()->user()->nama }}</h1>
    <p class="text-slate-500 mt-1">{{ auth()->user()->jabatan }} &mdash; {{ auth()->user()->departemen }}</p>
</div>

@php
$menuIndividu = [
    ['route' => 'kpi.index', 'title' => 'SKI Karyawan', 'desc' => 'Isi dan pantau capaian KPI individu per kuartal.', 'icon' => '📊'],
    ['route' => 'ski.upload.index', 'title' => 'Upload Evidence SKI', 'desc' => 'Unggah bukti dokumen pendukung penilaian SKI.', 'icon' => '📎'],
    ['route' => 'ski.penilaian.index', 'title' => 'Status Tugas Penilaian SKI', 'desc' => 'Lihat dan isi penilaian SKI untuk bawahan Anda.', 'icon' => '📝'],
    ['route' => 'ski.verifikasi.index', 'title' => 'Verifikasi Penilaian SKI', 'desc' => 'Tinjau dan verifikasi hasil penilaian sebagai approver.', 'icon' => '✅'],
];
$menuAdmin = [
    ['route' => 'ski.master-soal.index', 'title' => 'Master Soal SKI', 'desc' => 'Kelola daftar soal dan skala jawaban penilaian.', 'icon' => '🗂️'],
    ['route' => 'ski.standar.index', 'title' => 'Standar SKI', 'desc' => 'Tetapkan dan setujui standar soal per pegawai.', 'icon' => '📐'],
    ['route' => 'ski.menilai.index', 'title' => 'Assignment Penilai SKI', 'desc' => 'Atur siapa menilai dan menyetujui siapa per periode.', 'icon' => '🧑‍🤝‍🧑'],
    ['route' => 'ski.hasil.index', 'title' => 'Hasil Penilaian SKI', 'desc' => 'Rekap nilai akhir per kuartal, export PDF/Excel.', 'icon' => '📈'],
];
@endphp

<section class="mb-10">
    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500 mb-3">Menu Individu</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach($menuIndividu as $m)
        <a href="{{ route($m['route']) }}" class="card p-5 hover:shadow-md hover:border-indigo-300 transition">
            <span class="text-2xl">{{ $m['icon'] }}</span>
            <h3 class="mt-3 font-semibold text-slate-900">{{ $m['title'] }}</h3>
            <p class="text-sm text-slate-500 mt-1">{{ $m['desc'] }}</p>
        </a>
        @endforeach
    </div>
</section>

@if(auth()->user()->hasRole('admin'))
<section>
    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500 mb-3">Menu Admin SKI</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach($menuAdmin as $m)
        <a href="{{ route($m['route']) }}" class="card p-5 hover:shadow-md hover:border-indigo-300 transition">
            <span class="text-2xl">{{ $m['icon'] }}</span>
            <h3 class="mt-3 font-semibold text-slate-900">{{ $m['title'] }}</h3>
            <p class="text-sm text-slate-500 mt-1">{{ $m['desc'] }}</p>
        </a>
        @endforeach
    </div>
</section>
@endif
@endsection
