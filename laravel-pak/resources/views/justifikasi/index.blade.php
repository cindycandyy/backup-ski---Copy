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
        <div id="statusSelesaiJustifikasi" class="mb-4{{ empty($selesaiInfoTerpilih) ? ' hidden' : '' }}" data-readonly="{{ empty($selesaiInfoTerpilih) ? 'false' : 'true' }}">
            @if(!empty($selesaiInfoTerpilih))
            @php
                $olehTampil = $selesaiInfoTerpilih['selesai_oleh_nama'] ?: $selesaiInfoTerpilih['selesai_oleh'];
            @endphp
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900 flex items-start gap-2.5">
                <span class="mt-0.5 shrink-0 text-emerald-700" data-ikon-selesai></span>
                <div>
                    <div class="font-semibold">
                        Justifikasi periode {{ $periodeTerpilih }} sudah dikirim ({{ $selesaiInfoTerpilih['selesai_tanggal'] }}{{ $olehTampil ? ', oleh ' . $olehTampil : '' }})
                    </div>
                    <p class="text-xs text-emerald-800/90 mt-0.5">
                        Hasil justifikasi ditampilkan dalam mode baca saja. Hubungi admin apabila perlu membuka kembali justifikasi.
                    </p>
                </div>
            </div>
            @endif
        </div>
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

function renderStatusSelesai(periode, selesaiInfo) {
    var el = document.getElementById('statusSelesaiJustifikasi');
    if (!el) return;
    if (!selesaiInfo) {
        el.innerHTML = '';
        el.classList.add('hidden');
        el.setAttribute('data-readonly', 'false');
        return;
    }

    var tanggal = selesaiInfo.selesai_tanggal || '';
    var oleh = selesaiInfo.selesai_oleh_nama || selesaiInfo.selesai_oleh || '';
    var rincian = tanggal + (oleh ? ', oleh ' + oleh : '');
    var ikon = (window.pakIcon && window.LucideIcons && window.LucideIcons.CircleCheck)
        ? window.pakIcon(window.LucideIcons.CircleCheck, 18)
        : '';

    el.innerHTML =
        '<div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900 flex items-start gap-2.5">' +
            '<span class="mt-0.5 shrink-0 text-emerald-700">' + ikon + '</span>' +
            '<div>' +
                '<div class="font-semibold">Justifikasi periode ' + PakJustifikasi.escapeHtml(String(periode)) + ' sudah dikirim' +
                    (rincian ? ' (' + PakJustifikasi.escapeHtml(rincian) + ')' : '') +
                '</div>' +
                '<p class="text-xs text-emerald-800/90 mt-0.5">Hasil justifikasi ditampilkan dalam mode baca saja. Hubungi admin apabila perlu membuka kembali justifikasi.</p>' +
            '</div>' +
        '</div>';
    el.classList.remove('hidden');
    el.setAttribute('data-readonly', 'true');
}

function sinkronNavJustifikasi(masihAdaPending) {
    if (masihAdaPending === false) {
        var navLink = document.getElementById('navJustifikasiLink');
        if (navLink) navLink.remove();
    }
}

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
        renderStatusSelesai(res.periode, res.selesai_info || null);
        sinkronNavJustifikasi(res.masih_ada_pending);
        PakJustifikasi.render({
            mode: MODE_JUSTIFIKASI,
            svp: res.svp || null,
            periode: res.periode,
            data: res.data || [],
            readOnly: !!res.read_only,
            selesaiInfo: res.selesai_info || null,
            setelahSimpan: function (_svpNik, simpanRes) {
                sinkronNavJustifikasi(simpanRes ? simpanRes.masih_ada_pending : false);
                muatJustifikasi(function () {
                    tampilkanSukses('pesanJustifikasi', 'Penyesuaian justifikasi berhasil dikirim.');
                });
            },
        });
        if (typeof setelahMuat === 'function') setelahMuat();
    });
}

document.addEventListener('DOMContentLoaded', function () {
    var ikonSelesai = document.querySelector('#statusSelesaiJustifikasi [data-ikon-selesai]');
    if (ikonSelesai && window.pakIcon && window.LucideIcons && window.LucideIcons.CircleCheck) {
        ikonSelesai.innerHTML = pakIcon(LucideIcons.CircleCheck, 18);
    }
    muatJustifikasi();
});
</script>
@endif
@endsection
