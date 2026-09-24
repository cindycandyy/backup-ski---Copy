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
    ['route' => 'soft-comp.master-soal.index', 'title' => 'Soal & Kategori', 'desc' => 'Kelola kategori kompetensi (Inti/Peran/Pendukung) beserta soal dan pilihan jawabannya.', 'ikon' => 'FileText'],
    ['route' => 'soft-comp.standar.index', 'title' => 'Standar Soft Comp', 'desc' => 'Tentukan nilai standar tiap kompetensi untuk masing-masing jabatan.', 'ikon' => 'ClipboardList'],
    ['route' => 'soft-comp.status.index', 'title' => 'Status Penilaian', 'desc' => 'Pantau kelengkapan penilai per pegawai pada periode berjalan.', 'ikon' => 'ChartColumn'],
    ['route' => 'soft-comp.penilaian.index', 'title' => 'Proses Penilaian', 'desc' => 'Isi penilaian untuk pegawai yang ditugaskan kepada Anda sebagai penilai.', 'ikon' => 'PenLine'],
    ['route' => 'soft-comp.hasil.index', 'title' => 'Hasil Penilaian', 'desc' => 'Rekap nilai Soft Comp per pegawai, termasuk export PDF/Excel.', 'ikon' => 'ChartLine'],
];
@endphp
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
    @foreach($menu as $m)
    <a href="{{ route($m['route']) }}" class="menu-card">
        <span class="menu-icon" data-ikon="{{ $m['ikon'] }}"></span>
        <h3 class="menu-title">{{ $m['title'] }}</h3>
        <p class="menu-desc">{{ $m['desc'] }}</p>
        <span class="menu-arrow ikon-stat" data-ikon="ArrowUpRight"></span>
    </a>
    @endforeach
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-ikon]').forEach(function (el) {
        var node = LucideIcons[el.getAttribute('data-ikon')];
        if (!node) return;
        var ukuran = el.classList.contains('menu-icon') ? 20 : 14;
        el.innerHTML = pakIcon(node, ukuran);
    });
});
</script>
@endsection
