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
    ['route' => 'master-data.pegawai.index', 'title' => 'Data Pegawai', 'desc' => 'Kelola akun dan data induk pegawai (NIK, nama, jabatan, departemen, foto).', 'icon' => '👤'],
    ['route' => 'master-data.jabatan.index', 'title' => 'Data Jabatan', 'desc' => 'Kelola daftar jabatan per departemen beserta jenjang senioritasnya.', 'icon' => '🏷️'],
    ['route' => 'master-data.penilai-soft-comp.index', 'title' => 'Assignment Soft Competency', 'desc' => 'Atur sampai 8 penilai per pegawai untuk penilaian Soft Competency.', 'icon' => '🧑‍🤝‍🧑'],
    ['route' => 'master-data.reset.index', 'title' => 'Reset Penilaian', 'desc' => 'Hapus data penilaian KPI SoftComp untuk periode/departemen tertentu.', 'icon' => '♻️'],
    ['route' => 'master-data.setting.index', 'title' => 'Setting', 'desc' => 'Atur periode dan kuartal aktif yang berlaku untuk seluruh sistem.', 'icon' => '⚙️'],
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
