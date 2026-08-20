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
    ['route' => 'master-data.pegawai.index', 'title' => 'Data Pegawai & Jabatan', 'desc' => 'Kelola data induk pegawai sekaligus daftar jabatan beserta jenjang senioritasnya.', 'icon' => '👤'],
    ['route' => 'master-data.atasan-karyawan.index', 'title' => 'Assignment Atasan-Karyawan', 'desc' => 'Atur siapa jadi atasan siapa untuk approval KPI Individu.', 'icon' => '🧑‍💼'],
    ['route' => 'master-data.kenal-karyawan.index', 'title' => 'Relasi Kenal Karyawan', 'desc' => 'Catat pasangan karyawan lintas departemen yang saling kenal, syarat jadi penilai Soft Comp.', 'icon' => '🤝'],
    ['route' => 'master-data.penilai-soft-comp.index', 'title' => 'Assignment Soft Comp', 'desc' => 'Atur sampai 8 penilai per pegawai untuk penilaian Soft Comp.', 'icon' => '🧑‍🤝‍🧑'],
    ['route' => 'master-data.reset.index', 'title' => 'Reset Penilaian', 'desc' => 'Hapus data penilaian Soft Comp untuk periode/departemen tertentu.', 'icon' => '♻️'],
    ['route' => 'master-data.setting.index', 'title' => 'Setting', 'desc' => 'Atur periode & kuartal aktif, lengkap dengan ringkasan halaman yang terpengaruh.', 'icon' => '⚙️'],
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
