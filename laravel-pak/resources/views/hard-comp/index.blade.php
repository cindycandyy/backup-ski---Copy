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
    ['route' => 'hard-comp.master-soal.index', 'title' => 'Soal & Set Soal', 'desc' => 'Kelola set soal beserta pertanyaan dan pilihan jawabannya.', 'icon' => '📝'],
    ['route' => 'hard-comp.jadwal.index', 'title' => 'Jadwal Ujian', 'desc' => 'Atur tanggal dan jam pengerjaan ujian oleh karyawan.', 'icon' => '🗓️'],
    ['route' => 'hard-comp.status.index', 'title' => 'Status Pengerjaan', 'desc' => 'Pantau siapa yang sudah, sedang, dan belum mengerjakan ujian.', 'icon' => '📊'],
    ['route' => 'hard-comp.hasil.index', 'title' => 'Hasil Penilaian', 'desc' => 'Rekap nilai per pegawai, bisa diunduh sebagai PDF atau Excel.', 'icon' => '📈'],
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

    {{-- Ditampilkan nonaktif, bukan disembunyikan: supaya jelas layar pengerjaan ujian
         memang belum dibangun, bukan hilang atau terlewat. --}}
    <div class="card p-5 opacity-60 cursor-not-allowed" title="Layar pengerjaan ujian oleh karyawan belum dibangun">
        <div class="flex items-center justify-between">
            <span class="text-2xl">⏱️</span>
            <span class="badge-secondary">Segera Hadir</span>
        </div>
        <h3 class="mt-3 font-semibold text-slate-900">Pengerjaan Ujian</h3>
        <p class="text-sm text-slate-500 mt-1">Layar karyawan mengerjakan soal dengan timer 15 menit dan simpan otomatis. Belum dibangun.</p>
    </div>
</div>
@endsection
