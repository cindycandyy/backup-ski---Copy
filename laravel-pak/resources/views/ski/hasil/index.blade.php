@extends('layouts.app')

@section('title', 'Hasil Penilaian SKI - PAK Laravel')

@section('content')
<div class="card shadow-sm mb-3">
    <div class="card-header"><h5 class="mb-0">Hasil Penilaian SKI per Kuartal</h5></div>
    <div class="card-body">
        <div class="row g-2 mb-3 align-items-end">
            <div class="col-auto">
                <label class="form-label">Periode</label>
                <input class="form-control" id="cariPeriode" type="number" value="{{ now()->year }}">
            </div>
            <div class="col-auto">
                <label class="form-label">Departemen</label>
                <input class="form-control" id="cariDepartemen" type="text" placeholder="Kosongkan = semua departemen">
            </div>
            <div class="col-auto">
                <button type="button" class="btn btn-primary" onclick="loadRekap();">Cari</button>
            </div>
            <div class="col-auto ms-auto">
                <a id="linkExportPdf" href="#" class="btn btn-outline-danger" target="_blank">Export PDF</a>
                <a id="linkExportExcel" href="#" class="btn btn-outline-success">Export Excel</a>
            </div>
        </div>
        <div id="pesanRekap" class="mb-3"></div>
        <div class="table-responsive">
        <table class="table table-hover" style="width:100%">
            <thead><tr><th>NIK</th><th>Nama</th><th>Jabatan</th><th>Departemen</th><th>Q1</th><th>Q2</th><th>Q3</th><th>Q4</th><th>Rata2</th></tr></thead>
            <tbody id="bodyRekap"></tbody>
        </table>
        </div>
    </div>
</div>

<div class="card shadow-sm" id="panelDetail" style="display:none;">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0" id="judulDetail">Detail Nilai</h5>
        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="tutupPanel();">Tutup</button>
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

function loadRekap(){
    kosongkanPesan('pesanRekap');
    tutupPanel();
    updateLinkExport();
    var periode = document.getElementById('cariPeriode').value;
    var departemen = document.getElementById('cariDepartemen').value;
    fetch(ROUTE.rekap + '?periode=' + periode + '&departemen=' + encodeURIComponent(departemen), { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            var body = document.getElementById('bodyRekap');
            body.innerHTML = '';
            if(res.pesan !== 'berhasil' || res.data.length === 0){
                body.innerHTML = '<tr><td colspan="9" class="text-center text-muted">Tidak ada data hasil penilaian</td></tr>';
                return;
            }
            res.data.forEach(function(r){
                var tr = document.createElement('tr');
                tr.innerHTML =
                    '<td>'+r.nik+'</td>' +
                    '<td>'+escapeHtml(r.nama)+'</td>' +
                    '<td>'+escapeHtml(r.jabatan)+'</td>' +
                    '<td>'+escapeHtml(r.departemen)+'</td>' +
                    '<td><span class="link-primary" style="cursor:pointer" onclick="bukaDetailSoal(\''+r.nik+'\',\'Q1\')">'+r.q1.toFixed(2)+'</span></td>' +
                    '<td><span class="link-primary" style="cursor:pointer" onclick="bukaDetailSoal(\''+r.nik+'\',\'Q2\')">'+r.q2.toFixed(2)+'</span></td>' +
                    '<td><span class="link-primary" style="cursor:pointer" onclick="bukaDetailSoal(\''+r.nik+'\',\'Q3\')">'+r.q3.toFixed(2)+'</span></td>' +
                    '<td><span class="link-primary" style="cursor:pointer" onclick="bukaDetailSoal(\''+r.nik+'\',\'Q4\')">'+r.q4.toFixed(2)+'</span></td>' +
                    '<td><b><span class="link-primary" style="cursor:pointer" onclick="bukaDetailKuartal(\''+r.nik+'\')">'+r.rata2.toFixed(2)+'</span></b></td>';
                body.appendChild(tr);
            });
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
            var html = '<table class="table"><thead><tr><th>Kuartal</th><th>Rata-rata</th></tr></thead><tbody>';
            res.per_kuartal.forEach(function(k){
                html += '<tr><td><span class="link-primary" style="cursor:pointer" onclick="bukaDetailSoal(\''+nik+'\',\''+k.quarter+'\')">'+k.quarter+'</span></td><td>'+k.rata2.toFixed(2)+'</td></tr>';
            });
            html += '<tr style="font-weight:bold;background:#f8f9fa"><td>RATA-RATA TAHUNAN</td><td>'+res.rata_tahunan.toFixed(2)+'</td></tr>';
            html += '</tbody></table><p class="text-muted small">Klik kuartal untuk melihat rincian per soal.</p>';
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
            var html = '<table class="table"><thead><tr><th>Tipe</th><th>Soal</th><th>Nilai</th></tr></thead><tbody>';
            res.items.forEach(function(s){
                html += '<tr><td>'+escapeHtml(s.tipe)+'</td><td>'+escapeHtml(s.soal)+'</td><td>'+s.nilai.toFixed(2)+'</td></tr>';
            });
            html += '<tr style="font-weight:bold;background:#f8f9fa"><td colspan="2">TOTAL / RATA-RATA</td><td>'+res.rata2.toFixed(2)+'</td></tr>';
            html += '</tbody></table>';
            document.getElementById('isiDetail').innerHTML = html;
        });
}

document.addEventListener('DOMContentLoaded', loadRekap);
</script>
@endsection
