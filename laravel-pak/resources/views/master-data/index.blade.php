@extends('layouts.app')

@section('title', 'Master Data - PAK Laravel')

@section('page-title', 'Master Data')
@section('page-subtitle', 'Kelola data induk pegawai, jabatan, assignment penilai, reset data, dan pengaturan umum sistem.')
@section('page-actions')
    <a href="{{ route('dashboard') }}" class="btn-secondary btn-sm">Kembali ke Dashboard</a>
@endsection

@section('content')
@php
$menu = [
    ['route' => 'master-data.pegawai.index', 'title' => 'Data Pegawai & Jabatan', 'desc' => 'Kelola data induk pegawai sekaligus daftar jabatan beserta jenjang senioritasnya.', 'ikon' => 'User'],
    ['route' => 'master-data.atasan-karyawan.index', 'title' => 'Assignment Atasan-Karyawan', 'desc' => 'Atur siapa jadi atasan siapa untuk approval KPI Individu.', 'ikon' => 'UserCog'],
    ['route' => 'master-data.kenal-karyawan.index', 'title' => 'Relasi Kenal Karyawan', 'desc' => 'Catat pasangan karyawan lintas departemen yang saling kenal, syarat jadi penilai Soft Comp.', 'ikon' => 'Handshake'],
    ['route' => 'master-data.penilai-soft-comp.index', 'title' => 'Assignment Soft Comp', 'desc' => 'Atur sampai 8 penilai per pegawai untuk penilaian Soft Comp.', 'ikon' => 'Users'],
    ['route' => 'master-data.reset.index', 'title' => 'Reset Penilaian', 'desc' => 'Hapus data penilaian Soft Comp untuk periode/departemen tertentu.', 'ikon' => 'RotateCcw'],
    ['route' => 'master-data.kpi-reset.index', 'title' => 'Reset KPI', 'desc' => 'Hapus seluruh data KPI Individu beserta bukti pendukungnya secara permanen.', 'ikon' => 'Trash2'],
    ['route' => 'master-data.setting.index', 'title' => 'Setting', 'desc' => 'Atur periode & triwulan aktif, lengkap dengan ringkasan halaman yang terpengaruh.', 'ikon' => 'Settings'],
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
