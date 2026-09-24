@extends('layouts.app')

@section('title', 'Hard Competency - PAK Laravel')

@section('page-title', 'Hard Competency (Ujian)')
@section('page-subtitle', 'Kelola set soal ujian, atur jadwal pengerjaan, pantau status, dan lihat hasil nilai.')
@section('page-actions')
    <a href="{{ route('dashboard') }}" class="btn-secondary btn-sm">Kembali ke Dashboard</a>
@endsection

@section('content')
@php
$menu = [
    ['route' => 'hard-comp.master-soal.index', 'title' => 'Soal & Set Soal', 'desc' => 'Kelola set soal beserta pertanyaan dan pilihan jawabannya.', 'ikon' => 'FileText'],
    ['route' => 'hard-comp.jadwal.index', 'title' => 'Jadwal Ujian', 'desc' => 'Atur tanggal dan jam pengerjaan ujian oleh karyawan.', 'ikon' => 'Calendar'],
    ['route' => 'hard-comp.status.index', 'title' => 'Status Pengerjaan', 'desc' => 'Pantau siapa yang sudah, sedang, dan belum mengerjakan ujian.', 'ikon' => 'ChartColumn'],
    ['route' => 'hard-comp.hasil.index', 'title' => 'Hasil Penilaian', 'desc' => 'Rekap nilai per pegawai, bisa diunduh sebagai PDF atau Excel.', 'ikon' => 'ChartLine'],
    ['route' => 'hard-comp.kerjakan.index', 'title' => 'Pengerjaan Ujian', 'desc' => 'Layar karyawan mengerjakan soal dengan timer dan simpan otomatis.', 'ikon' => 'Timer'],
    ['route' => 'hard-comp.permintaan-waktu.index', 'title' => 'Permintaan Waktu Khusus', 'desc' => 'Approve/tolak pengajuan karyawan yang ingin ujian di luar jadwal normal.', 'ikon' => 'Clock'],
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
