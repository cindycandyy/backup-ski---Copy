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
                <span class="stat-label">KPI Menunggu Persetujuan</span>
                @if($menungguApprovalKpiAdmin > 0)
                <span class="badge-warning ml-auto">Perlu ditindak</span>
                @endif
            </div>
            <div class="stat-value {{ $menungguApprovalKpiAdmin > 0 ? 'text-amber-600' : '' }}">{{ $menungguApprovalKpiAdmin }}</div>
            <p class="stat-desc">
                {{ $menungguApprovalKpiAdmin > 0 ? 'usulan KPI dari karyawan menunggu persetujuan akhir Anda' : 'Tidak ada usulan KPI yang menunggu persetujuan Anda' }}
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
                {{ $menungguApprovalPermintaanWaktuHard > 0 ? 'pengajuan jam ujian khusus menunggu persetujuan Anda' : 'Tidak ada pengajuan yang menunggu persetujuan Anda' }}
            </p>
            <a href="{{ route('hard-comp.permintaan-waktu.index') }}" class="stat-link">
                Lihat Permintaan <span class="ikon-stat" data-ikon="ArrowRight"></span>
            </a>
        </div>
        @else
        <div class="stat-card md:col-span-3"
             x-data="notifKpiCard()" x-init="setTimeout(() => show = true, 50)" x-show="show"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-cloak>
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <div class="stat-card-head">
                        <span class="stat-icon stat-icon-neutral" data-ikon="ChartColumn"></span>
                        <span class="stat-label">Total Pencapaian KPI {{ $periode }}</span>
                    </div>
                    <div class="stat-value">{{ number_format($kpiSummary['total_pencapaian'], 1) }}%</div>
                    <p class="stat-desc mb-3">dari total bobot {{ number_format($kpiSummary['total_bobot'], 0) }}%</p>
                    <div class="kpi-progress-4seg">
                        @foreach($kpiCapaianPerKuartal as $q => $c)
                        <div class="seg" title="{{ preg_replace('/^Q([1-4])/', 'TW $1', $q) }}: {{ $c['nilai'] === null ? 'belum ada data' : $c['nilai'].'%' }}">
                            <div class="seg-fill" style="width:{{ $c['nilai'] ?? 0 }}%;background:{{ $c['warna'] }};"></div>
                        </div>
                        @endforeach
                    </div>
                    <div class="kpi-quarter-labels">
                        @foreach($kpiCapaianPerKuartal as $q => $c)
                        <span>{{ preg_replace('/^Q([1-4])/', 'TW $1', $q) }}<br>{{ $c['nilai'] === null ? '-' : $c['nilai'].'%' }}</span>
                        @endforeach
                    </div>
                </div>

                <div class="flex gap-2 shrink-0">
                    <button type="button" @click="toggle('hard')"
                            class="stat-notif-toggle" :class="{ 'stat-notif-toggle-active': buka === 'hard' }">
                        <span class="ikon-stat" data-ikon="FilePen"></span>
                        Hard Comp
                        <span x-show="hard.length" x-text="hard.length" x-cloak class="stat-notif-count"></span>
                    </button>
                    <button type="button" @click="toggle('soft')"
                            class="stat-notif-toggle" :class="{ 'stat-notif-toggle-alert': soft.length, 'stat-notif-toggle-active': buka === 'soft' }">
                        <span class="ikon-stat" data-ikon="ChartLine"></span>
                        Soft Comp
                        <span x-show="soft.length" x-text="soft.length" x-cloak class="stat-notif-count"></span>
                    </button>
                </div>
            </div>

            <div x-show="buka === 'hard'" x-transition x-cloak class="stat-notif-panel">
                <div class="stat-notif-panel-head">
                    <span class="stat-label">Tugas Ujian Hard Comp</span>
                    <span class="text-xs text-slate-400" x-show="!loading.hard" x-text="hard.length + ' set soal belum selesai'"></span>
                </div>
                <p class="stat-notif-empty" x-show="!loading.hard && hard.length === 0">Semua set soal sudah dikerjakan &mdash; tidak ada tugas tersisa.</p>
                <p class="stat-notif-empty" x-show="loading.hard">Memuat&hellip;</p>
                <ul class="stat-notif-list">
                    <template x-for="item in hard" :key="item.tipe_hard_comp_id">
                        <li class="stat-notif-item">
                            <span class="stat-notif-item-icon" data-ikon="FilePen"></span>
                            <div class="min-w-0 flex-1">
                                <p class="stat-notif-item-title" x-text="item.nama"></p>
                                <p class="stat-notif-item-desc" x-text="item.jumlah_soal + ' soal' + (item.status === 'proses' ? ' · sedang dikerjakan' : '')"></p>
                            </div>
                            <a :href="hardLink(item)" class="btn-sm" :class="item.status === 'proses' ? 'btn-warning' : 'btn-success'" x-text="item.status === 'proses' ? 'Lanjutkan' : 'Kerjakan'"></a>
                        </li>
                    </template>
                </ul>
                <a href="{{ route('hard-comp.kerjakan.index') }}" class="stat-link">
                    Lihat Semua Tugas <span class="ikon-stat" data-ikon="ArrowRight"></span>
                </a>
            </div>

            <div x-show="buka === 'soft'" x-transition x-cloak class="stat-notif-panel">
                <div class="stat-notif-panel-head">
                    <span class="stat-label">Tugas Penilaian Soft Comp</span>
                    <span class="text-xs text-slate-400" x-show="!loading.soft" x-text="soft.length + ' rekan kerja belum dinilai'"></span>
                </div>
                <p class="stat-notif-empty" x-show="!loading.soft && soft.length === 0">Semua rekan kerja sudah Anda nilai &mdash; tidak ada tugas tersisa.</p>
                <p class="stat-notif-empty" x-show="loading.soft">Memuat&hellip;</p>
                <ul class="stat-notif-list">
                    <template x-for="item in soft" :key="item.nik">
                        <li class="stat-notif-item">
                            <span class="employee-avatar-fallback stat-notif-item-avatar" x-text="(item.nama || '?').trim().charAt(0).toUpperCase()"></span>
                            <div class="min-w-0 flex-1">
                                <p class="stat-notif-item-title" x-text="item.nama"></p>
                                <p class="stat-notif-item-desc" x-text="item.jabatan"></p>
                            </div>
                            <a :href="softLink(item)" class="btn-sm" :class="item.idpenilaian ? 'btn-warning' : 'btn-success'" x-text="item.idpenilaian ? 'Lanjutkan' : 'Nilai'"></a>
                        </li>
                    </template>
                </ul>
                <a href="{{ route('soft-comp.penilaian.index') }}" class="stat-link">
                    Lihat Semua Tugas <span class="ikon-stat" data-ikon="ArrowRight"></span>
                </a>
            </div>
        </div>
        @endif

        @if($isAtasan)
        @php
        $kartuAtasan = [
            ['jenis' => 'target', 'judul' => 'Approve KPI Karyawan', 'ikon' => 'ShieldCheck', 'jumlah' => $menungguTargetKpi,
             'ada' => 'karyawan mengirim usulan target KPI dan menunggu persetujuan Anda', 'kosong' => 'Tidak ada usulan KPI yang menunggu persetujuan Anda', 'link' => 'Lihat Approve KPI'],
            ['jenis' => 'capaian', 'judul' => 'Menilai KPI Karyawan', 'ikon' => 'FilePen', 'jumlah' => $menungguCapaian,
             'ada' => 'karyawan mengunggah capaian dan menunggu penilaian Anda', 'kosong' => 'Tidak ada capaian KPI yang menunggu penilaian Anda', 'link' => 'Lihat Penilaian KPI'],
        ];
        $adaJustifikasiSvp = !empty($periodeJustifikasiSvp);
        $adaJustifikasiDireksi = !empty($periodeJustifikasiDireksi);
        $adaKartuJustifikasi = $adaJustifikasiSvp || $adaJustifikasiDireksi;
        @endphp
        <div class="md:col-span-3 grid grid-cols-1 {{ $adaKartuJustifikasi ? 'md:grid-cols-3' : 'md:grid-cols-2' }} gap-4">
            @foreach($kartuAtasan as $k)
            <div class="stat-card {{ $k['jumlah'] > 0 ? 'stat-card-alert' : '' }}"
                 x-data="{ show: false }" x-init="setTimeout(() => show = true, 150)" x-show="show"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-cloak>
                <div class="stat-card-head">
                    <span class="stat-icon {{ $k['jumlah'] > 0 ? 'stat-icon-alert' : 'stat-icon-neutral' }}" data-ikon="{{ $k['ikon'] }}"></span>
                    <span class="stat-label">{{ $k['judul'] }}</span>
                    @if($k['jumlah'] > 0)
                    <span class="badge-warning ml-auto">Perlu ditindak</span>
                    @endif
                </div>
                <div class="stat-value {{ $k['jumlah'] > 0 ? 'text-amber-600' : '' }}">{{ $k['jumlah'] }}</div>
                <p class="stat-desc">{{ $k['jumlah'] > 0 ? $k['ada'] : $k['kosong'] }}</p>
                <a href="{{ route('atasan.kpi.index', ['jenis' => $k['jenis']]) }}" class="stat-link">
                    {{ $k['link'] }} <span class="ikon-stat" data-ikon="ArrowRight"></span>
                </a>
            </div>
            @endforeach

            @if($adaJustifikasiSvp)
            <div class="stat-card stat-card-alert"
                 x-data="{ show: false }" x-init="setTimeout(() => show = true, 180)" x-show="show"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-cloak>
                <div class="stat-card-head">
                    <span class="stat-icon stat-icon-alert" data-ikon="Trophy"></span>
                    <span class="stat-label">Justifikasi Nilai PAK</span>
                    <span class="badge-warning ml-auto">Perlu ditindak</span>
                </div>
                <div class="stat-value text-amber-600">{{ count($periodeJustifikasiSvp) }}</div>
                <p class="stat-desc">Admin meminta justifikasi nilai PAK periode {{ implode(', ', $periodeJustifikasiSvp) }}</p>
                <a href="{{ route('justifikasi.index') }}" class="stat-link">
                    Buka Justifikasi Nilai PAK <span class="ikon-stat" data-ikon="ArrowRight"></span>
                </a>
            </div>
            @elseif($adaJustifikasiDireksi)
            <div class="stat-card stat-card-alert"
                 x-data="{ show: false }" x-init="setTimeout(() => show = true, 180)" x-show="show"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-cloak>
                <div class="stat-card-head">
                    <span class="stat-icon stat-icon-alert" data-ikon="Trophy"></span>
                    <span class="stat-label">Justifikasi SVP &amp; VP</span>
                    <span class="badge-warning ml-auto">Perlu ditindak</span>
                </div>
                <div class="stat-value text-amber-600">{{ count($periodeJustifikasiDireksi) }}</div>
                <p class="stat-desc">Admin meminta justifikasi nilai PAK SVP &amp; VP periode {{ implode(', ', $periodeJustifikasiDireksi) }}</p>
                <a href="{{ route('justifikasi.direksi.index') }}" class="stat-link">
                    Buka Justifikasi SVP &amp; VP <span class="ikon-stat" data-ikon="ArrowRight"></span>
                </a>
            </div>
            @endif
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
    ['route' => 'kpi.index', 'title' => 'KPI Karyawan', 'desc' => 'Isi dan pantau capaian KPI individu per triwulan.', 'ikon' => 'ChartColumn'],
    ['route' => 'soft-comp.penilaian.index', 'title' => 'Soft Comp', 'desc' => 'Beri penilaian kompetensi ke rekan kerja yang ditugaskan kepada Anda.', 'ikon' => 'ChartLine'],
    ['route' => 'hard-comp.kerjakan.index', 'title' => 'HardComp', 'desc' => 'Kerjakan soal penilaian dalam batas waktu yang ditentukan.', 'ikon' => 'FilePen'],
];
@endphp

{{-- Admin: Modul Utama & Data/Pengaturan sudah pindah ke sidebar (layouts.app), tidak
     diulang di sini lagi supaya halaman ini tidak jadi "kotak-kotak" ganda. --}}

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

@endsection

@section('scripts')
<script>
function renderIkon(root) {
    (root || document).querySelectorAll('[data-ikon]').forEach(function (el) {
        var nama = el.getAttribute('data-ikon');
        var node = LucideIcons[nama];
        if (!node) return;
        var ukuran = el.classList.contains('menu-icon') ? 20 : (el.classList.contains('stat-icon') ? 18 : (el.classList.contains('stat-notif-item-icon') ? 16 : 14));
        el.innerHTML = pakIcon(node, ukuran);
    });
}
document.addEventListener('DOMContentLoaded', function () { renderIkon(); });

function notifKpiCard() {
    return {
        show: false,
        buka: null,
        hard: [],
        soft: [],
        loading: { hard: false, soft: false },
        loaded: { hard: false, soft: false },
        toggle(jenis) {
            this.buka = this.buka === jenis ? null : jenis;
            if (this.buka && !this.loaded[this.buka]) this.load(this.buka);
        },
        load(jenis) {
            this.loading[jenis] = true;
            var url = jenis === 'hard'
                ? "{{ route('hard-comp.kerjakan.data') }}"
                : "{{ route('soft-comp.penilaian.data') }}" + '?periode={{ $periode }}';
            fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(r => r.json())
                .then(res => {
                    var data = res.pesan === 'berhasil' ? res.data : [];
                    if (jenis === 'hard') this.hard = data.filter(i => i.status !== 'disimpan');
                    else this.soft = data.filter(i => i.tersimpan !== 'y');
                    this.loaded[jenis] = true;
                    this.loading[jenis] = false;
                    this.$nextTick(() => renderIkon(this.$el));
                })
                .catch(() => { this.loading[jenis] = false; });
        },
        hardLink(item) {
            return item.sesi_id
                ? "{{ url('/ujian-hard-comp') }}/" + item.sesi_id
                : "{{ route('hard-comp.kerjakan.index') }}";
        },
        softLink(item) {
            return item.idpenilaian
                ? "{{ url('/penilaian-soft-comp') }}/" + item.idpenilaian
                : "{{ route('soft-comp.penilaian.index') }}";
        },
    };
}
</script>
@endsection
