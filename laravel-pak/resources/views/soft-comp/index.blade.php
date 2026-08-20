@extends('layouts.app')

@section('title', 'Soft Competency - PAK Laravel')

@section('page-title', 'Soft Comp')
@section('page-subtitle', 'Kelola soal & kategori kompetensi, standar Soft Comp per jabatan, dan pantau status penilaian.')
@section('page-actions')
    <a href="{{ route('dashboard') }}" class="btn-secondary btn-sm">Kembali ke Dashboard</a>
@endsection

@section('content')
@php
$menu = [
    ['route' => 'soft-comp.master-soal.index', 'title' => 'Soal & Kategori', 'desc' => 'Kelola kategori kompetensi (Inti/Peran/Pendukung) beserta soal dan pilihan jawabannya.', 'icon' => '📝'],
    ['route' => 'soft-comp.standar.index', 'title' => 'Standar Soft Comp', 'desc' => 'Tentukan nilai standar tiap kompetensi untuk masing-masing jabatan.', 'icon' => '📋'],
    ['route' => 'soft-comp.status.index', 'title' => 'Status Penilaian', 'desc' => 'Pantau kelengkapan penilai per pegawai pada periode berjalan.', 'icon' => '📊'],
    ['route' => 'soft-comp.penilaian.index', 'title' => 'Proses Penilaian', 'desc' => 'Isi penilaian untuk pegawai yang ditugaskan kepada Anda sebagai penilai.', 'icon' => '✍️'],
    ['route' => 'soft-comp.hasil.index', 'title' => 'Hasil Penilaian', 'desc' => 'Rekap nilai Soft Comp per pegawai, termasuk export PDF/Excel.', 'icon' => '📈'],
];
@endphp
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
    @foreach($menu as $m)
    <a href="{{ route($m['route']) }}" class="card p-5 hover:shadow-md hover:border-teal-300 transition">
        <span class="text-2xl">{{ $m['icon'] }}</span>
        <h3 class="mt-3 font-semibold text-slate-900">{{ $m['title'] }}</h3>
        <p class="text-sm text-slate-500 mt-1">{{ $m['desc'] }}</p>
    </a>
    @endforeach
</div>
@endsection
