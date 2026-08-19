@extends('layouts.app')

@section('title', 'Dashboard - PAK Laravel')

@section('content')
<div class="mb-8">
    <h1 class="text-2xl font-bold text-slate-900">Selamat datang, {{ auth()->user()->nama }}</h1>
    <p class="text-slate-500 mt-1">{{ auth()->user()->jabatan }} &mdash; {{ auth()->user()->departemen }}</p>
</div>

<section class="mb-10">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="card p-5"
             x-data="{ show: false }" x-init="setTimeout(() => show = true, 50)" x-show="show"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-cloak>
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Pencapaian KPI {{ $periode }}</div>
            <div class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($kpiSummary['total_pencapaian'], 1) }}%</div>
            <div class="text-sm text-slate-500 mb-3">dari total bobot {{ number_format($kpiSummary['total_bobot'], 0) }}%</div>
            <div class="kpi-progress-4seg">
                @foreach($kpiCapaianPerKuartal as $q => $c)
                <div class="seg" title="{{ $q }}: {{ $c['nilai'] === null ? 'belum ada data' : $c['nilai'].'%' }}">
                    <div class="seg-fill" style="width:{{ $c['nilai'] ?? 0 }}%;background:{{ $c['warna'] }};"></div>
                </div>
                @endforeach
            </div>
            <div class="kpi-quarter-labels">
                @foreach($kpiCapaianPerKuartal as $q => $c)
                <span>{{ $q }}<br>{{ $c['nilai'] === null ? '-' : $c['nilai'].'%' }}</span>
                @endforeach
            </div>
        </div>

        <div class="card p-5"
             x-data="{ show: false }" x-init="setTimeout(() => show = true, 100)" x-show="show"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-cloak>
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">SKI &mdash; Tugas Penilaian</div>
            <div class="mt-2 text-2xl font-bold text-slate-900">{{ $tugasBelumSelesai }}</div>
            <p class="text-sm text-slate-500 mt-1">
                {{ $tugasBelumSelesai > 0 ? 'penilaian belum Anda selesaikan periode ' . $periode : 'Semua penilaian periode ' . $periode . ' sudah selesai' }}
            </p>
            <a href="{{ route('ski.penilaian.index') }}" class="btn-ghost-accent btn-sm mt-3 inline-block">Lihat Tugas</a>
        </div>

        <div class="card p-5"
             x-data="{ show: false }" x-init="setTimeout(() => show = true, 120)" x-show="show"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-cloak>
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Soft Competency (KKJ) &mdash; Tugas Penilaian</div>
            <div class="mt-2 text-2xl font-bold text-slate-900">{{ $tugasSoftCompBelumSelesai }}</div>
            <p class="text-sm text-slate-500 mt-1">
                {{ $tugasSoftCompBelumSelesai > 0 ? 'penilaian belum Anda selesaikan periode ' . $periode : 'Semua penilaian periode ' . $periode . ' sudah selesai' }}
            </p>
            <a href="{{ route('soft-comp.penilaian.index') }}" class="btn-ghost-accent btn-sm mt-3 inline-block">Lihat Tugas</a>
        </div>

        @if($isApprover)
        <div class="card p-5"
             x-data="{ show: false }" x-init="setTimeout(() => show = true, 150)" x-show="show"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-cloak>
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Menunggu Verifikasi Anda</div>
            <div class="mt-2 text-2xl font-bold text-slate-900">{{ $menungguVerifikasi }}</div>
            <p class="text-sm text-slate-500 mt-1">
                {{ $menungguVerifikasi > 0 ? 'penilaian siap Anda verifikasi sebagai approver' : 'Tidak ada penilaian yang menunggu verifikasi' }}
            </p>
            <a href="{{ route('ski.verifikasi.index') }}" class="btn-ghost-info btn-sm mt-3 inline-block">Lihat Verifikasi</a>
        </div>
        @endif

        @if($isAtasan)
        <div class="card p-5"
             x-data="{ show: false }" x-init="setTimeout(() => show = true, 150)" x-show="show"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-cloak>
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Menunggu Approval KPI Anda</div>
            <div class="mt-2 text-2xl font-bold text-slate-900">{{ $menungguApprovalSaya }}</div>
            <p class="text-sm text-slate-500 mt-1">
                {{ $menungguApprovalSaya > 0 ? 'usulan KPI dari anggota tim menunggu persetujuan Anda' : 'Tidak ada usulan KPI yang menunggu persetujuan' }}
            </p>
            <a href="{{ route('atasan.kpi.index') }}" class="btn-ghost-accent btn-sm mt-3 inline-block">Lihat Dashboard Atasan</a>
        </div>
        @endif
    </div>
</section>

<div class="flex items-center gap-2 text-sm text-slate-500 mb-10">
    <span>Periode penilaian aktif: <strong class="text-slate-700">{{ $periode }}</strong></span>
    <span class="text-slate-400">&middot;</span>
    <span>{{ now()->translatedFormat('d F Y') }}</span>
    <span class="text-slate-400">&middot;</span>
    <span>{{ $hariTersisaTahunIni }} hari tersisa di tahun ini</span>
</div>

@php
$menuIndividu = [
    ['route' => 'kpi.index', 'title' => 'KPI Karyawan', 'desc' => 'Isi dan pantau capaian KPI individu per kuartal.', 'icon' => '📊'],
    ['route' => 'ski.penilaian.index', 'title' => 'SKI', 'desc' => 'Beri penilaian ke rekan kerja dari berbagai peran & jenjang.', 'icon' => '🤝'],
    ['route' => 'soft-comp.penilaian.index', 'title' => 'Soft Competency (KKJ)', 'desc' => 'Beri penilaian kompetensi ke rekan kerja yang ditugaskan kepada Anda.', 'icon' => '✍️'],
    ['title' => 'HardComp', 'desc' => 'Kerjakan soal penilaian dalam batas waktu yang ditentukan.', 'icon' => '📝', 'disabled' => true],
];
$menuUtamaAdmin = [
    ['route' => 'laporan.kpi.index', 'title' => 'KPI', 'desc' => 'Rekap, approve, atur target, dan pantau progres KPI Individu tiap karyawan.', 'icon' => '📊'],
    ['route' => 'ski.hasil.index', 'title' => 'SKI', 'desc' => 'Rekap nilai akhir penilaian rekan kerja per kuartal, export PDF/Excel.', 'icon' => '🤝'],
    ['route' => 'soft-comp.hasil.index', 'title' => 'Soft Competency (KKJ)', 'desc' => 'Rekap nilai akhir KKJ per pegawai, export PDF/Excel.', 'icon' => '📈'],
    ['route' => 'hard-comp.index', 'title' => 'HardComp', 'desc' => 'Kelola set soal ujian, jadwal pengerjaan, status, dan hasil nilai.', 'icon' => '📝'],
];
$menuSki = [
    ['route' => 'ski.master-soal.index', 'title' => 'Master Soal SKI', 'desc' => 'Kelola daftar soal dan skala jawaban penilaian.', 'icon' => '🗂️'],
    ['route' => 'ski.standar.index', 'title' => 'Standar SKI', 'desc' => 'Tetapkan dan setujui standar soal per pegawai.', 'icon' => '📐'],
    ['route' => 'ski.menilai.index', 'title' => 'Assignment Penilai', 'desc' => 'Atur siapa menilai dan menyetujui siapa per periode.', 'icon' => '🧑‍🤝‍🧑'],
    ['route' => 'ski.verifikasi.index', 'title' => 'Verifikasi Penilaian', 'desc' => 'Tinjau dan verifikasi hasil penilaian sebagai approver.', 'icon' => '✅'],
    ['route' => 'ski.hasil.index', 'title' => 'Hasil Penilaian SKI', 'desc' => 'Rekap nilai akhir per kuartal, export PDF/Excel.', 'icon' => '📈'],
];
$menuSoftComp = [
    ['route' => 'soft-comp.master-soal.index', 'title' => 'Master Soal & Kategori', 'desc' => 'Kelola kategori kompetensi beserta soal dan pilihan jawabannya.', 'icon' => '🗂️'],
    ['route' => 'soft-comp.standar.index', 'title' => 'Standar KKJ', 'desc' => 'Tentukan nilai standar tiap kompetensi untuk masing-masing jabatan.', 'icon' => '📐'],
    ['route' => 'master-data.penilai-soft-comp.index', 'title' => 'Assignment Penilai', 'desc' => 'Atur siapa menilai siapa per periode (s.d. 8 penilai).', 'icon' => '🧑‍🤝‍🧑'],
    ['route' => 'soft-comp.status.index', 'title' => 'Status Penilaian', 'desc' => 'Pantau kelengkapan penilai per pegawai pada periode berjalan.', 'icon' => '📊'],
    ['route' => 'soft-comp.hasil.index', 'title' => 'Hasil Penilaian KKJ', 'desc' => 'Rekap nilai akhir per pegawai, export PDF/Excel.', 'icon' => '📈'],
];
$menuAssignment = [
    ['route' => 'master-data.atasan-karyawan.index', 'title' => 'Assignment Atasan-Karyawan', 'desc' => 'Atur siapa jadi atasan siapa untuk approval KPI Individu.', 'icon' => '🧑‍💼'],
    ['route' => 'master-data.reset.index', 'title' => 'Reset Penilaian', 'desc' => 'Reset ulang siklus penilaian SKI/Soft Comp untuk periode tertentu.', 'icon' => '♻️'],
    ['route' => 'master-data.index', 'title' => 'Master Data', 'desc' => 'Kelola Pegawai, Jabatan, Assignment Soft Competency, Reset, dan Setting.', 'icon' => '🗃️'],
];
$menuSegeraHadir = [
    ['title' => 'Laporan Gabungan Soft, Hard & KPI', 'desc' => 'Hasil penilaian akhir dan raport admin lintas komponen.', 'icon' => '📊'],
];
@endphp

@if(auth()->user()->hasRole('admin'))
<section class="mb-10">
    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500 mb-3">Modul Utama</h2>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        @foreach($menuUtamaAdmin as $m)
        <a href="{{ route($m['route']) }}" class="card p-6 hover:shadow-lg hover:border-teal-300 transition">
            <span class="text-3xl">{{ $m['icon'] }}</span>
            <h3 class="mt-3 text-lg font-bold text-slate-900">{{ $m['title'] }}</h3>
            <p class="text-sm text-slate-500 mt-1">{{ $m['desc'] }}</p>
        </a>
        @endforeach
    </div>
</section>
@endif

@unless(auth()->user()->hasRole('admin'))
<section class="mb-10">
    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500 mb-3">Menu Individu</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach($menuIndividu as $m)
        @if(!empty($m['disabled']))
        <div class="card p-5 opacity-60 cursor-not-allowed" title="Fitur ini akan segera hadir">
            <div class="flex items-center justify-between">
                <span class="text-2xl">{{ $m['icon'] }}</span>
                <span class="badge-secondary">Segera Hadir</span>
            </div>
            <h3 class="mt-3 font-semibold text-slate-900">{{ $m['title'] }}</h3>
            <p class="text-sm text-slate-500 mt-1">{{ $m['desc'] }}</p>
        </div>
        @else
        <a href="{{ route($m['route']) }}" class="card p-5 hover:shadow-md hover:border-teal-300 transition">
            <span class="text-2xl">{{ $m['icon'] }}</span>
            <h3 class="mt-3 font-semibold text-slate-900">{{ $m['title'] }}</h3>
            <p class="text-sm text-slate-500 mt-1">{{ $m['desc'] }}</p>
        </a>
        @endif
        @endforeach
    </div>
</section>
@endunless

@if(auth()->user()->hasRole('atasan'))
<section class="mb-10">
    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500 mb-3">Menu Atasan</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <a href="{{ route('atasan.kpi.index') }}" class="card p-5 hover:shadow-md hover:border-teal-300 transition">
            <span class="text-2xl">✅</span>
            <h3 class="mt-3 font-semibold text-slate-900">Dashboard Atasan</h3>
            <p class="text-sm text-slate-500 mt-1">Setujui atau tolak usulan KPI anggota tim, pantau progres, dan lihat riwayat.</p>
        </a>
    </div>
</section>
@endif

@if(auth()->user()->hasRole('admin'))
<section class="mb-10">
    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500 mb-3">SKI</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach($menuSki as $m)
        <a href="{{ route($m['route']) }}" class="card p-5 hover:shadow-md hover:border-teal-300 transition">
            <span class="text-2xl">{{ $m['icon'] }}</span>
            <h3 class="mt-3 font-semibold text-slate-900">{{ $m['title'] }}</h3>
            <p class="text-sm text-slate-500 mt-1">{{ $m['desc'] }}</p>
        </a>
        @endforeach
    </div>
</section>

<section class="mb-10">
    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500 mb-3">Soft Competency (KKJ)</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach($menuSoftComp as $m)
        <a href="{{ route($m['route']) }}" class="card p-5 hover:shadow-md hover:border-teal-300 transition">
            <span class="text-2xl">{{ $m['icon'] }}</span>
            <h3 class="mt-3 font-semibold text-slate-900">{{ $m['title'] }}</h3>
            <p class="text-sm text-slate-500 mt-1">{{ $m['desc'] }}</p>
        </a>
        @endforeach
    </div>
</section>

<section class="mb-10">
    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500 mb-3">Assignment & Pengaturan</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach($menuAssignment as $m)
        <a href="{{ route($m['route']) }}" class="card p-5 hover:shadow-md hover:border-teal-300 transition">
            <span class="text-2xl">{{ $m['icon'] }}</span>
            <h3 class="mt-3 font-semibold text-slate-900">{{ $m['title'] }}</h3>
            <p class="text-sm text-slate-500 mt-1">{{ $m['desc'] }}</p>
        </a>
        @endforeach
    </div>
</section>

<section>
    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500 mb-3">Segera Hadir</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach($menuSegeraHadir as $m)
        <div class="card p-5 opacity-60 cursor-not-allowed" title="Fitur ini akan segera hadir">
            <div class="flex items-center justify-between">
                <span class="text-2xl">{{ $m['icon'] }}</span>
                <span class="badge-secondary">Segera Hadir</span>
            </div>
            <h3 class="mt-3 font-semibold text-slate-900">{{ $m['title'] }}</h3>
            <p class="text-sm text-slate-500 mt-1">{{ $m['desc'] }}</p>
        </div>
        @endforeach
    </div>
</section>
@endif
@endsection
