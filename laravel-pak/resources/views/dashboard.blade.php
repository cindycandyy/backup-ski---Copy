@extends('layouts.app')

@section('title', 'Dashboard - PAK Laravel')

@section('content')
<div class="mb-8 flex items-start justify-between gap-4 flex-wrap">
    <div>
        <p class="text-xs font-semibold uppercase tracking-[0.1em] text-teal-700 mb-1.5">{{ now()->translatedFormat('l, d F Y') }}</p>
        <h1 class="text-2xl font-bold text-slate-900">Selamat datang, {{ auth()->user()->nama }}</h1>
        <p class="text-slate-500 mt-1.5">{{ auth()->user()->jabatan }}, {{ auth()->user()->departemen }}</p>
    </div>
    <div class="hidden sm:flex items-center gap-2 text-sm text-slate-500 bg-white border border-slate-200 rounded-full px-4 py-2">
        <span class="ikon-stat text-teal-600" data-ikon="Calendar"></span>
        Periode <strong class="text-slate-700 tabular-nums">{{ $periode }}</strong>
        <span class="text-slate-300">&middot;</span>
        <span class="tabular-nums">{{ $hariTersisaTahunIni }} hari tersisa</span>
    </div>
</div>

@if(auth()->user()->hasRole('admin'))
@php
$barisProgres = [
    ['label' => 'KPI Individu', 'ikon' => 'ChartColumn', 'selesai' => $progresPeriode['kpi']['selesai'], 'total' => $progresPeriode['kpi']['total'], 'satuan' => 'karyawan sudah punya target KPI'],
    ['label' => 'Soft Comp', 'ikon' => 'ChartLine', 'selesai' => $progresPeriode['softComp']['selesai'], 'total' => $progresPeriode['softComp']['total'], 'satuan' => 'penilaian sudah selesai'],
    ['label' => 'Hard Comp', 'ikon' => 'FilePen', 'selesai' => $progresPeriode['hardComp']['selesai'], 'total' => $progresPeriode['hardComp']['total'], 'satuan' => 'sesi ujian sudah selesai'],
];
@endphp
<section class="mb-6">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-md p-5"
         x-data="{ show: false }" x-init="setTimeout(() => show = true, 0)" x-show="show"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-cloak>
        <h2 class="font-semibold text-slate-900 mb-4">Progres Periode {{ $periode }}</h2>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            @foreach($barisProgres as $b)
            @php $persen = $b['total'] > 0 ? round(($b['selesai'] / $b['total']) * 100) : 0; @endphp
            <div>
                <div class="flex items-center gap-2 mb-2">
                    <span class="ikon-stat text-teal-600" data-ikon="{{ $b['ikon'] }}"></span>
                    <span class="text-sm font-semibold text-slate-700">{{ $b['label'] }}</span>
                </div>
                <div class="wizard-progress-track mb-2"><div class="wizard-progress-fill" style="width:{{ $persen }}%"></div></div>
                <p class="text-xs text-slate-500">
                    <span class="font-semibold text-slate-700 tabular-nums">{{ $b['selesai'] }}/{{ $b['total'] }}</span>
                    {{ $b['satuan'] }} ({{ $persen }}%)
                </p>
            </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<section class="mb-10">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        @if(auth()->user()->hasRole('admin'))
        <div class="stat-card"
             x-data="{ show: false }" x-init="setTimeout(() => show = true, 50)" x-show="show"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-cloak>
            <div class="stat-card-head">
                <span class="stat-icon stat-icon-neutral" data-ikon="Users"></span>
                <span class="stat-label">Total Karyawan Aktif</span>
            </div>
            <div class="stat-value">{{ $totalKaryawanAktif }}</div>
            <p class="stat-desc">karyawan aktif (non-admin) &middot; periode {{ $periode }}</p>
            <a href="{{ route('master-data.index') }}" class="stat-link">
                Kelola Master Data <span class="ikon-stat" data-ikon="ArrowRight"></span>
            </a>
        </div>

        <div class="stat-card {{ $menungguApprovalKpiAdmin > 0 ? 'stat-card-alert' : '' }}"
             x-data="{ show: false }" x-init="setTimeout(() => show = true, 100)" x-show="show"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-cloak>
            <div class="stat-card-head">
                <span class="stat-icon {{ $menungguApprovalKpiAdmin > 0 ? 'stat-icon-alert' : 'stat-icon-neutral' }}" data-ikon="ChartColumn"></span>
                <span class="stat-label">KPI Menunggu Approval</span>
                @if($menungguApprovalKpiAdmin > 0)
                <span class="badge-warning ml-auto">Perlu ditindak</span>
                @endif
            </div>
            <div class="stat-value {{ $menungguApprovalKpiAdmin > 0 ? 'text-amber-600' : '' }}">{{ $menungguApprovalKpiAdmin }}</div>
            <p class="stat-desc">
                {{ $menungguApprovalKpiAdmin > 0 ? 'usulan KPI dari karyawan menunggu approval final Anda' : 'Tidak ada usulan KPI yang menunggu approval final' }}
            </p>
            <a href="{{ route('laporan.kpi.index') }}" class="stat-link">
                Lihat KPI <span class="ikon-stat" data-ikon="ArrowRight"></span>
            </a>
        </div>

        <div class="stat-card {{ $menungguApprovalPermintaanWaktuHard > 0 ? 'stat-card-alert' : '' }}"
             x-data="{ show: false }" x-init="setTimeout(() => show = true, 120)" x-show="show"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-cloak>
            <div class="stat-card-head">
                <span class="stat-icon {{ $menungguApprovalPermintaanWaktuHard > 0 ? 'stat-icon-alert' : 'stat-icon-neutral' }}" data-ikon="Clock"></span>
                <span class="stat-label">Permintaan Waktu Ujian</span>
                @if($menungguApprovalPermintaanWaktuHard > 0)
                <span class="badge-warning ml-auto">Perlu ditindak</span>
                @endif
            </div>
            <div class="stat-value {{ $menungguApprovalPermintaanWaktuHard > 0 ? 'text-amber-600' : '' }}">{{ $menungguApprovalPermintaanWaktuHard }}</div>
            <p class="stat-desc">
                {{ $menungguApprovalPermintaanWaktuHard > 0 ? 'pengajuan jam ujian khusus menunggu persetujuan Anda' : 'Tidak ada pengajuan yang menunggu persetujuan' }}
            </p>
            <a href="{{ route('hard-comp.permintaan-waktu.index') }}" class="stat-link">
                Lihat Permintaan <span class="ikon-stat" data-ikon="ArrowRight"></span>
            </a>
        </div>
        @else
        <div class="stat-card"
             x-data="{ show: false }" x-init="setTimeout(() => show = true, 50)" x-show="show"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-cloak>
            <div class="stat-card-head">
                <span class="stat-icon stat-icon-neutral" data-ikon="ChartColumn"></span>
                <span class="stat-label">Total Pencapaian KPI {{ $periode }}</span>
            </div>
            <div class="stat-value">{{ number_format($kpiSummary['total_pencapaian'], 1) }}%</div>
            <p class="stat-desc mb-3">dari total bobot {{ number_format($kpiSummary['total_bobot'], 0) }}%</p>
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

        <div class="stat-card"
             x-data="{ show: false }" x-init="setTimeout(() => show = true, 100)" x-show="show"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-cloak>
            <div class="stat-card-head">
                <span class="stat-icon stat-icon-neutral" data-ikon="FilePen"></span>
                <span class="stat-label">Hard Comp: Tugas Ujian</span>
            </div>
            <div class="stat-value">{{ \App\Models\SesiUjianHard::durasiMenit() }} <span class="text-base font-semibold text-slate-400">menit</span></div>
            <p class="stat-desc">per set soal &middot; kerjakan sebelum jadwal ujian ditutup</p>
            <a href="{{ route('hard-comp.kerjakan.index') }}" class="stat-link">
                Lihat Tugas <span class="ikon-stat" data-ikon="ArrowRight"></span>
            </a>
        </div>

        <div class="stat-card {{ $tugasSoftCompBelumSelesai > 0 ? 'stat-card-alert' : '' }}"
             x-data="{ show: false }" x-init="setTimeout(() => show = true, 120)" x-show="show"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-cloak>
            <div class="stat-card-head">
                <span class="stat-icon {{ $tugasSoftCompBelumSelesai > 0 ? 'stat-icon-alert' : 'stat-icon-neutral' }}" data-ikon="ChartLine"></span>
                <span class="stat-label">Soft Comp: Tugas Penilaian</span>
                @if($tugasSoftCompBelumSelesai > 0)
                <span class="badge-warning ml-auto">Perlu ditindak</span>
                @endif
            </div>
            <div class="stat-value {{ $tugasSoftCompBelumSelesai > 0 ? 'text-amber-600' : '' }}">{{ $tugasSoftCompBelumSelesai }}</div>
            <p class="stat-desc">
                {{ $tugasSoftCompBelumSelesai > 0 ? 'penilaian belum Anda selesaikan periode ' . $periode : 'Semua penilaian periode ' . $periode . ' sudah selesai' }}
            </p>
            <a href="{{ route('soft-comp.penilaian.index') }}" class="stat-link">
                Lihat Tugas <span class="ikon-stat" data-ikon="ArrowRight"></span>
            </a>
        </div>
        @endif

        @if($isAtasan)
        <div class="stat-card md:col-span-3 {{ $menungguApprovalSaya > 0 ? 'stat-card-alert' : '' }}"
             x-data="{ show: false }" x-init="setTimeout(() => show = true, 150)" x-show="show"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-cloak>
            <div class="flex flex-wrap items-center gap-x-8 gap-y-3">
                <div class="flex items-center gap-3 shrink-0">
                    <span class="stat-icon {{ $menungguApprovalSaya > 0 ? 'stat-icon-alert' : 'stat-icon-neutral' }}" data-ikon="ShieldCheck"></span>
                    <div>
                        <span class="stat-label block">Persetujuan KPI Rekan Kerja</span>
                        <span class="stat-value {{ $menungguApprovalSaya > 0 ? 'text-amber-600' : '' }}">{{ $menungguApprovalSaya }}</span>
                    </div>
                </div>
                <p class="stat-desc flex-1 min-w-[12rem] !mt-0">
                    {{ $menungguApprovalSaya > 0 ? 'usulan KPI dari rekan kerja menunggu persetujuan Anda' : 'Tidak ada usulan KPI yang menunggu persetujuan' }}
                </p>
                @if($menungguApprovalSaya > 0)
                <span class="badge-warning shrink-0">Perlu ditindak</span>
                @endif
                <a href="{{ route('atasan.kpi.index') }}" class="stat-link !mt-0 shrink-0">
                    Lihat Persetujuan Kinerja <span class="ikon-stat" data-ikon="ArrowRight"></span>
                </a>
            </div>
        </div>
        @endif
    </div>
</section>

<p class="sm:hidden flex items-center gap-2 text-sm text-slate-500 mb-10">
    Periode penilaian aktif <strong class="text-slate-700">{{ $periode }}</strong>
    <span class="text-slate-400">&middot;</span>
    <span>{{ $hariTersisaTahunIni }} hari tersisa di tahun ini</span>
</p>

@php
$menuIndividu = [
    ['route' => 'kpi.index', 'title' => 'KPI Karyawan', 'desc' => 'Isi dan pantau capaian KPI individu per kuartal.', 'ikon' => 'ChartColumn'],
    ['route' => 'soft-comp.penilaian.index', 'title' => 'Soft Comp', 'desc' => 'Beri penilaian kompetensi ke rekan kerja yang ditugaskan kepada Anda.', 'ikon' => 'ChartLine'],
    ['route' => 'hard-comp.kerjakan.index', 'title' => 'HardComp', 'desc' => 'Kerjakan soal penilaian dalam batas waktu yang ditentukan.', 'ikon' => 'FilePen'],
];
$menuUtamaAdmin = [
    ['route' => 'laporan.kpi.index', 'title' => 'KPI', 'desc' => 'Rekap, approve, atur target, dan pantau progres KPI Individu tiap karyawan.', 'ikon' => 'ChartColumn'],
    ['route' => 'soft-comp.index', 'title' => 'Soft Comp', 'desc' => 'Soal & kategori, standar, status penilaian, dan hasil akhir Soft Comp.', 'ikon' => 'ChartLine'],
    ['route' => 'hard-comp.index', 'title' => 'HardComp', 'desc' => 'Kelola set soal ujian, jadwal pengerjaan, status, dan hasil nilai.', 'ikon' => 'FilePen'],
    ['route' => 'laporan.nilai-pak.index', 'title' => 'Penilaian Gabungan (PAK)', 'desc' => 'Nilai akhir kinerja: KPI Individu (70%) + Soft Comp (20%) + Hard Comp (10%), skala 0-4.', 'ikon' => 'Trophy'],
];
$menuAssignment = [
    ['route' => 'master-data.index', 'title' => 'Master Data', 'desc' => 'Kelola data pegawai, penetapan atasan, relasi kenal karyawan, dan pengaturan sistem.', 'ikon' => 'Database'],
];
@endphp

@if(auth()->user()->hasRole('admin'))
<section class="mb-10">
    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500 mb-3">Modul Utama</h2>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        @foreach($menuUtamaAdmin as $m)
        <a href="{{ route($m['route']) }}" class="menu-card">
            <span class="menu-icon" data-ikon="{{ $m['ikon'] }}"></span>
            <h3 class="menu-title">{{ $m['title'] }}</h3>
            <p class="menu-desc">{{ $m['desc'] }}</p>
            <span class="menu-arrow ikon-stat" data-ikon="ArrowUpRight"></span>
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
        <div class="menu-card menu-card-disabled" title="Fitur ini akan segera hadir">
            <div class="flex items-center justify-between">
                <span class="menu-icon menu-icon-muted" data-ikon="{{ $m['ikon'] }}"></span>
                <span class="badge-secondary">Segera Hadir</span>
            </div>
            <h3 class="menu-title">{{ $m['title'] }}</h3>
            <p class="menu-desc">{{ $m['desc'] }}</p>
        </div>
        @else
        <a href="{{ route($m['route']) }}" class="menu-card">
            <span class="menu-icon" data-ikon="{{ $m['ikon'] }}"></span>
            <h3 class="menu-title">{{ $m['title'] }}</h3>
            <p class="menu-desc">{{ $m['desc'] }}</p>
            <span class="menu-arrow ikon-stat" data-ikon="ArrowUpRight"></span>
        </a>
        @endif
        @endforeach
    </div>
</section>
@endunless


@if(auth()->user()->hasRole('admin'))
<section class="mb-10">
    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500 mb-3">Data & Pengaturan</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach($menuAssignment as $m)
        <a href="{{ route($m['route']) }}" class="menu-card">
            <span class="menu-icon" data-ikon="{{ $m['ikon'] }}"></span>
            <h3 class="menu-title">{{ $m['title'] }}</h3>
            <p class="menu-desc">{{ $m['desc'] }}</p>
            <span class="menu-arrow ikon-stat" data-ikon="ArrowUpRight"></span>
        </a>
        @endforeach
    </div>
</section>
@endif

@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-ikon]').forEach(function (el) {
        var nama = el.getAttribute('data-ikon');
        var node = LucideIcons[nama];
        if (!node) return;
        var ukuran = el.classList.contains('menu-icon') ? 20 : (el.classList.contains('stat-icon') ? 18 : 14);
        el.innerHTML = pakIcon(node, ukuran);
    });
});
</script>
@endsection
