@extends('layouts.app')

@section('title', 'Panduan Penggunaan - PAK Laravel')

@section('page-title', 'Panduan Penggunaan')
@section('page-subtitle', 'Langkah-langkah singkat menggunakan aplikasi PAK sesuai peran Anda.')
@section('page-actions')
    <a href="{{ route('dashboard') }}" class="btn-secondary btn-sm">Kembali ke Dashboard</a>
@endsection

@section('content')

@php
$langkahKaryawan = [
    ['ikon' => 'ChartColumn', 'judul' => 'Isi target KPI', 'isi' => 'Buka menu KPI Karyawan, tambahkan target KPI Anda per triwulan, lalu ajukan untuk disetujui atasan. Setelah disetujui, unggah bukti capaian tiap kuartal.', 'route' => 'kpi.index'],
    ['ikon' => 'ChartLine', 'judul' => 'Nilai Soft Comp rekan kerja', 'isi' => 'Buka menu Soft Comp untuk melihat daftar rekan kerja yang ditugaskan kepada Anda untuk dinilai. Jawab semua soal lalu simpan secara final.', 'route' => 'soft-comp.penilaian.index'],
    ['ikon' => 'FilePen', 'judul' => 'Kerjakan ujian Hard Comp', 'isi' => 'Buka menu HardComp untuk mengerjakan soal ujian sesuai jadwal yang berlaku. Ujian punya batas waktu, jadi pastikan Anda siap sebelum menekan Mulai.', 'route' => 'hard-comp.kerjakan.index'],
];

$langkahAtasan = [
    ['ikon' => 'ShieldCheck', 'judul' => 'Approve KPI karyawan', 'isi' => 'Buka kartu Approve KPI Karyawan di Dashboard untuk meninjau usulan target KPI rekan kerja di bawah tanggung jawab Anda, lalu setujui, minta revisi, atau tolak.', 'route' => 'atasan.kpi.index', 'params' => ['jenis' => 'target']],
    ['ikon' => 'FilePen', 'judul' => 'Menilai KPI karyawan', 'isi' => 'Buka kartu Menilai KPI Karyawan di Dashboard untuk menilai capaian dan evidence yang sudah rekan kerja unggah tiap kuartal.', 'route' => 'atasan.kpi.index', 'params' => ['jenis' => 'capaian']],
];

$langkahAdmin = [
    ['ikon' => 'ChartColumn', 'judul' => 'Kelola & approve KPI', 'isi' => 'Buka menu KPI untuk melihat rekap seluruh karyawan, mengatur target, dan memberi approval final setelah disetujui oleh atasan.', 'route' => 'laporan.kpi.index'],
    ['ikon' => 'ChartLine', 'judul' => 'Kelola Soft Comp', 'isi' => 'Buka menu Soft Comp untuk mengatur soal & kategori, standar penilaian, memantau status pengerjaan, dan melihat hasil akhir.', 'route' => 'soft-comp.index'],
    ['ikon' => 'FilePen', 'judul' => 'Kelola Hard Comp', 'isi' => 'Buka menu HardComp untuk mengatur set soal ujian, jadwal pengerjaan, memantau status, dan melihat hasil nilai.', 'route' => 'hard-comp.index'],
    ['ikon' => 'Trophy', 'judul' => 'Lihat Penilaian Gabungan (PAK)', 'isi' => 'Buka menu Penilaian Gabungan untuk melihat nilai akhir kinerja tiap karyawan: KPI Individu (70%) + Soft Comp (20%) + Hard Comp (10%), dalam skala 0-4.', 'route' => 'laporan.nilai-pak.index'],
    ['ikon' => 'Database', 'judul' => 'Kelola data induk', 'isi' => 'Buka menu Master Data untuk mengatur data pegawai & jabatan, penetapan atasan-karyawan, relasi kenal karyawan, penugasan penilai Soft Comp, reset data, dan pengaturan sistem.', 'route' => 'master-data.index'],
];
@endphp

@if(auth()->user()->hasRole('admin'))
<div class="bg-white rounded-2xl border border-slate-200 shadow-md p-5 mb-6">
    <h2 class="font-semibold text-slate-900 mb-4">Sebagai Admin</h2>
    <div class="space-y-4">
        @foreach($langkahAdmin as $i => $l)
        <div class="flex items-start gap-4">
            <span class="menu-icon shrink-0" data-ikon="{{ $l['ikon'] }}"></span>
            <div class="min-w-0 flex-1">
                <h3 class="font-semibold text-slate-900">{{ $i + 1 }}. {{ $l['judul'] }}</h3>
                <p class="text-sm text-slate-500 mt-0.5">{{ $l['isi'] }}</p>
                <a href="{{ route($l['route']) }}" class="stat-link !mt-1.5">Buka Halaman <span class="ikon-stat" data-ikon="ArrowRight"></span></a>
            </div>
        </div>
        @endforeach
    </div>
</div>
@endif

@if(auth()->user()->hasRole('atasan'))
<div class="bg-white rounded-2xl border border-slate-200 shadow-md p-5 mb-6">
    <h2 class="font-semibold text-slate-900 mb-4">Sebagai Atasan</h2>
    <div class="space-y-4">
        @foreach($langkahAtasan as $i => $l)
        <div class="flex items-start gap-4">
            <span class="menu-icon shrink-0" data-ikon="{{ $l['ikon'] }}"></span>
            <div class="min-w-0 flex-1">
                <h3 class="font-semibold text-slate-900">{{ $i + 1 }}. {{ $l['judul'] }}</h3>
                <p class="text-sm text-slate-500 mt-0.5">{{ $l['isi'] }}</p>
                <a href="{{ route($l['route'], $l['params'] ?? []) }}" class="stat-link !mt-1.5">Buka Halaman <span class="ikon-stat" data-ikon="ArrowRight"></span></a>
            </div>
        </div>
        @endforeach
    </div>
</div>
@endif

@unless(auth()->user()->hasRole('admin'))
<div class="bg-white rounded-2xl border border-slate-200 shadow-md p-5 mb-6">
    <h2 class="font-semibold text-slate-900 mb-4">Untuk Semua Karyawan</h2>
    <div class="space-y-4">
        @foreach($langkahKaryawan as $i => $l)
        <div class="flex items-start gap-4">
            <span class="menu-icon shrink-0" data-ikon="{{ $l['ikon'] }}"></span>
            <div class="min-w-0 flex-1">
                <h3 class="font-semibold text-slate-900">{{ $i + 1 }}. {{ $l['judul'] }}</h3>
                <p class="text-sm text-slate-500 mt-0.5">{{ $l['isi'] }}</p>
                <a href="{{ route($l['route']) }}" class="stat-link !mt-1.5">Buka Halaman <span class="ikon-stat" data-ikon="ArrowRight"></span></a>
            </div>
        </div>
        @endforeach
    </div>
</div>
@endunless

<div class="bg-white rounded-2xl border border-slate-200 shadow-md p-5">
    <h2 class="font-semibold text-slate-900 mb-3">Butuh bantuan lebih lanjut?</h2>
    <p class="text-sm text-slate-500">
        Kalau ada kendala yang tidak terjawab di panduan ini (misalnya lupa password, data pribadi salah, atau ada tampilan yang bermasalah), hubungi admin SDM & Tata Kelola di perusahaan Anda.
    </p>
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
