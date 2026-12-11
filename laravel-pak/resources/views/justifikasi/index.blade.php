@extends('layouts.app')

@php
    $isPimpinan = ($mode ?? 'staf') === \App\Models\JustifikasiDibuka::JENIS_PIMPINAN;
    $judulHalaman = $isPimpinan ? 'Justifikasi SVP & VP' : 'Justifikasi Nilai PAK';
    $subjudulHalaman = $isPimpinan
        ? 'Justifikasi nilai akhir SVP & VP seluruh perusahaan'
        : 'Penyesuaian nilai akhir kinerja bawahan di departemen ' . ($svp->departemen ?: '-');
    $judulKartu = $isPimpinan
        ? 'Justifikasi Penilaian — SVP & VP Seluruh Perusahaan'
        : 'Justifikasi Penilaian — ' . ($svp->departemen ?: '-');
    $pesanKosong = $isPimpinan
        ? 'Halaman justifikasi SVP & VP akan tampil setelah admin membuka tugas untuk Direksi.'
        : 'Halaman justifikasi Nilai PAK akan tampil setelah admin membuka tugas untuk departemen Anda.';
    $urlData = $isPimpinan ? route('justifikasi.direksi.data') : route('justifikasi.data');
    $urlSimpan = $isPimpinan ? route('justifikasi.direksi.simpan') : route('justifikasi.simpan');
@endphp

@section('title', $judulHalaman . ' - PAK Laravel')

@section('page-title', $judulHalaman)
@section('page-subtitle', $subjudulHalaman)
@section('page-actions')
    <a href="{{ route('dashboard') }}" class="btn-secondary btn-sm">Kembali ke Dashboard</a>
@endsection

@section('content')
@if(empty($daftarPeriode))
<div class="card">
    <div class="card-body py-12 text-center">
        <div id="ikonKosongJustifikasi" class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400 mb-3"></div>
        <h2 class="text-base font-semibold text-slate-800">Belum ada tugas justifikasi dari admin</h2>
        <p class="text-sm text-slate-500 mt-1 max-w-md mx-auto">
            {{ $pesanKosong }}
        </p>
        <div class="mt-5">
            <a href="{{ route('dashboard') }}" class="btn-secondary btn-sm">Kembali ke Dashboard</a>
        </div>
    </div>
</div>
@else
<div class="card">
    <div class="card-header flex flex-wrap items-center justify-between gap-3">
        <span>{{ $judulKartu }}</span>
        @if(count($daftarPeriode) > 1)
        <div class="flex items-center gap-2 text-sm font-normal">
            <label for="pilihPeriodeJustifikasi" class="text-slate-500">Periode</label>
            <select id="pilihPeriodeJustifikasi" class="form-input !w-auto !py-1.5 !text-sm" onchange="muatJustifikasi();">
                @foreach($daftarPeriode as $p)
                <option value="{{ $p }}" {{ $p === $periodeTerpilih ? 'selected' : '' }}>{{ $p }}</option>
                @endforeach
            </select>
        </div>
        @else
        <span class="badge-primary">Periode {{ $periodeTerpilih }}</span>
        <input type="hidden" id="pilihPeriodeJustifikasi" value="{{ $periodeTerpilih }}">
        @endif
    </div>
    <div class="card-body">
        <div id="pesanMuatJustifikasi" class="mb-3"></div>
        <div id="wadahJustifikasi">
            <p class="text-sm text-slate-400 py-6 text-center">Memuat data justifikasi&hellip;</p>
        </div>
    </div>
</div>
@endif

@if($isPimpinan)
@include('laporan.nilai-pak._sebaran-kategori', ['cardClass' => 'mt-6'])
@endif
@endsection

@section('scripts')
@if(empty($daftarPeriode))
<script>
document.addEventListener('DOMContentLoaded', function () {
    var ikon = document.getElementById('ikonKosongJustifikasi');
    if (ikon && window.LucideIcons && window.LucideIcons.Trophy) {
        ikon.innerHTML = pakIcon(LucideIcons.Trophy, 22);
    }
    @if($isPimpinan)
    if (window.PakSebaranKategori) {
        PakSebaranKategori.muatDariServer(@json($periodeAktif ?? now()->year));
    }
    @endif
});
</script>
@else
@include('laporan.nilai-pak._panel-justifikasi', [
    'containerId' => 'wadahJustifikasi',
    'simpanUrl' => $urlSimpan,
    'isAdmin' => false,
])
<script>
const URL_DATA_JUSTIFIKASI = @json($urlData);
const MODE_JUSTIFIKASI = @json($isPimpinan ? 'pimpinan' : 'staf');

function muatJustifikasi(setelahMuat) {
    kosongkanPesan('pesanMuatJustifikasi');
    var periode = parseInt(document.getElementById('pilihPeriodeJustifikasi').value, 10);
    if (MODE_JUSTIFIKASI === 'pimpinan' && window.PakSebaranKategori) {
        PakSebaranKategori.muatDariServer(periode);
    }
    var req = fetch(URL_DATA_JUSTIFIKASI + '?periode=' + encodeURIComponent(periode), {
        headers: { 'Accept': 'application/json' },
    });

    tanganiResponse(req, 'pesanMuatJustifikasi', function (res) {
        PakJustifikasi.render({
            mode: MODE_JUSTIFIKASI,
            svp: res.svp || null,
            periode: res.periode,
            data: res.data || [],
            setelahSimpan: function () {
                muatJustifikasi(function () {
                    tampilkanSukses('pesanJustifikasi', 'Penyesuaian justifikasi berhasil disimpan.');
                });
            },
        });
        if (typeof setelahMuat === 'function') setelahMuat();
    });
}

document.addEventListener('DOMContentLoaded', function () {
    muatJustifikasi();
});
</script>
@endif
@endsection
