@extends('layouts.app')

@section('title', 'Hasil Penilaian SoftComp - PAK Laravel')

@section('page-title', 'Hasil Penilaian SoftComp')
@section('page-subtitle', 'Rekap nilai akhir per kuartal')
@section('page-actions')
    <a href="{{ route('dashboard') }}" class="btn-secondary btn-sm">Kembali ke Dashboard</a>
@endsection

@section('content')
<div class="card mb-6">
    <div class="card-body">
        <div class="flex flex-wrap items-end gap-3 mb-5">
            <div>
                <label class="form-label">Periode</label>
                <input class="form-input w-32" id="cariPeriode" type="number" value="{{ now()->year }}">
            </div>
            <div class="relative" x-data="pakDropdown('cariDepartemen', 'Semua Departemen')" @click.outside="open = false">
                <label class="form-label">Departemen</label>
                <select class="sr-only" id="cariDepartemen">
                    <option value="">Semua Departemen</option>
                    @foreach($opsiDepartemen as $dep)
                        <option value="{{ $dep }}">{{ $dep }}</option>
                    @endforeach
                </select>
                <button type="button" class="form-select w-64 flex items-center justify-between" @click="toggle()">
                    <span :class="{ 'form-select-placeholder': !label }" x-text="label || placeholder"></span>
                </button>
                <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                    <template x-for="opt in options" :key="opt.value">
                        <li class="dropdown-option" :class="{ active: opt.value === value }" @click="pilih(opt.value)" x-text="opt.text"></li>
                    </template>
                </ul>
            </div>
            <div>
                <button type="button" class="btn-primary" onclick="loadRekap();">Cari</button>
            </div>
            <div class="ml-auto flex gap-2">
                <a id="linkExportPdf" href="#" class="btn-outline-danger" target="_blank">Export PDF</a>
                <a id="linkExportExcel" href="#" class="btn-outline-success">Export Excel</a>
            </div>
        </div>
        <div id="pesanRekap" class="mb-3"></div>
        <div id="kontrolRekap"></div>
        <div class="overflow-x-auto">
        <table class="table-modern" style="width:100%">
            <thead><tr><th>NIK</th><th>Nama</th><th>Jabatan</th><th>Departemen</th><th>Q1</th><th>Q2</th><th>Q3</th><th>Q4</th><th>Rata2</th></tr></thead>
            <tbody id="bodyRekap"></tbody>
        </table>
        </div>
        <div id="navRekap"></div>
    </div>
</div>

<div class="card" id="panelDetail" style="display:none;">
    <div class="card-header flex items-center justify-between">
        <span id="judulDetail">Detail Nilai</span>
        <button type="button" class="btn-secondary btn-sm" onclick="tutupPanel();">Tutup</button>
    </div>
    <div class="card-body">
        <div id="isiDetail"></div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const ROUTE = {
    rekap: "{{ route('ski.hasil.rekap') }}",
    detailKuartal: "{{ route('ski.hasil.detail-kuartal') }}",
    detailSoal: "{{ route('ski.hasil.detail-soal') }}",
    exportPdf: "{{ route('ski.hasil.export.pdf') }}",
    exportExcel: "{{ route('ski.hasil.export.excel') }}",
};

function updateLinkExport(){
    var periode = document.getElementById('cariPeriode').value;
    var departemen = document.getElementById('cariDepartemen').value;
    var qs = '?periode=' + periode + '&departemen=' + encodeURIComponent(departemen);
    document.getElementById('linkExportPdf').href = ROUTE.exportPdf + qs;
    document.getElementById('linkExportExcel').href = ROUTE.exportExcel + qs;
}
let nikAktif = null;
let periodeAktif = null;

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

function tutupPanel(){
    document.getElementById('panelDetail').style.display = 'none';
}

const tabelRekap = pakTabel({
    body: 'bodyRekap',
    kontrol: 'kontrolRekap',
    navigasi: 'navRekap',
    kolom: 9,
    kosong: 'Tidak ada data hasil penilaian',
    baris: function(r){
        var tr = document.createElement('tr');
        tr.innerHTML =
            '<td>'+r.nik+'</td>' +
            '<td>'+escapeHtml(r.nama)+'</td>' +
            '<td>'+escapeHtml(r.jabatan)+'</td>' +
            '<td>'+escapeHtml(r.departemen)+'</td>' +
            '<td><span class="text-teal-600 font-medium cursor-pointer hover:underline" onclick="bukaDetailSoal(\''+r.nik+'\',\'Q1\')">'+r.q1.toFixed(2)+'</span></td>' +
            '<td><span class="text-teal-600 font-medium cursor-pointer hover:underline" onclick="bukaDetailSoal(\''+r.nik+'\',\'Q2\')">'+r.q2.toFixed(2)+'</span></td>' +
            '<td><span class="text-teal-600 font-medium cursor-pointer hover:underline" onclick="bukaDetailSoal(\''+r.nik+'\',\'Q3\')">'+r.q3.toFixed(2)+'</span></td>' +
            '<td><span class="text-teal-600 font-medium cursor-pointer hover:underline" onclick="bukaDetailSoal(\''+r.nik+'\',\'Q4\')">'+r.q4.toFixed(2)+'</span></td>' +
            '<td><span class="text-teal-700 font-bold cursor-pointer hover:underline" onclick="bukaDetailKuartal(\''+r.nik+'\')">'+r.rata2.toFixed(2)+'</span></td>';
        return tr;
    },
});

function loadRekap(){
    kosongkanPesan('pesanRekap');
    tutupPanel();
    updateLinkExport();
    var periode = document.getElementById('cariPeriode').value;
    var departemen = document.getElementById('cariDepartemen').value;
    fetch(ROUTE.rekap + '?periode=' + periode + '&departemen=' + encodeURIComponent(departemen), { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            tabelRekap.set(res.pesan === 'berhasil' ? res.data : []);
        });
}

function bukaDetailKuartal(nik){
    nikAktif = nik;
    periodeAktif = document.getElementById('cariPeriode').value;
    document.getElementById('panelDetail').style.display = '';
    document.getElementById('judulDetail').textContent = 'Rata-rata per Kuartal — ' + nik;

    fetch(ROUTE.detailKuartal + '?nik=' + nik + '&periode=' + periodeAktif, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.pesan !== 'berhasil') return;
            var html = '<table class="table-modern"><thead><tr><th>Kuartal</th><th>Rata-rata</th></tr></thead><tbody>';
            res.per_kuartal.forEach(function(k){
                html += '<tr><td><span class="text-teal-600 font-medium cursor-pointer hover:underline" onclick="bukaDetailSoal(\''+nik+'\',\''+k.quarter+'\')">'+k.quarter+'</span></td><td>'+k.rata2.toFixed(2)+'</td></tr>';
            });
            html += '<tr class="font-bold bg-slate-50"><td>RATA-RATA TAHUNAN</td><td>'+res.rata_tahunan.toFixed(2)+'</td></tr>';
            html += '</tbody></table><p class="text-muted text-sm mt-2">Klik kuartal untuk melihat rincian per soal.</p>';
            document.getElementById('isiDetail').innerHTML = html;
        });
}

function bukaDetailSoal(nik, quarter){
    nikAktif = nik;
    periodeAktif = document.getElementById('cariPeriode').value;
    document.getElementById('panelDetail').style.display = '';
    document.getElementById('judulDetail').textContent = 'Rincian Nilai ' + quarter + ' — ' + nik;

    fetch(ROUTE.detailSoal + '?nik=' + nik + '&periode=' + periodeAktif + '&quarter=' + quarter, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.pesan !== 'berhasil') return;
            if(res.items.length === 0){
                document.getElementById('isiDetail').innerHTML = '<p class="text-muted">Belum ada nilai terverifikasi untuk kuartal ini.</p>';
                return;
            }
            var html = '<table class="table-modern"><thead><tr><th>Tipe</th><th>Soal</th><th>Nilai</th></tr></thead><tbody>';
            res.items.forEach(function(s){
                html += '<tr><td>'+escapeHtml(s.tipe)+'</td><td>'+escapeHtml(s.soal)+'</td><td>'+s.nilai.toFixed(2)+'</td></tr>';
            });
            html += '<tr class="font-bold bg-slate-50"><td colspan="2">TOTAL / RATA-RATA</td><td>'+res.rata2.toFixed(2)+'</td></tr>';
            html += '</tbody></table>';
            document.getElementById('isiDetail').innerHTML = html;
        });
}

document.addEventListener('DOMContentLoaded', loadRekap);
</script>
@endsection
