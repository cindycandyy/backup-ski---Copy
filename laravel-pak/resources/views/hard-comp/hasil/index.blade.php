@extends('layouts.app')

@section('title', 'Hasil Penilaian Hard Competency - PAK Laravel')

@section('page-title', 'Hasil Penilaian Hard Competency')
@section('page-subtitle', 'Rekap nilai ujian per pegawai. Klik nilai untuk melihat rincian per set soal.')
@section('page-actions')
    <a href="{{ route('hard-comp.index') }}" class="btn-secondary btn-sm">Kembali ke Hard Competency</a>
@endsection

@section('content')
<div class="card mb-6">
    <div class="card-body">
        <div class="flex flex-wrap items-end gap-3 mb-5">
            <div>
                <label class="form-label">Periode</label>
                <input class="form-input w-32" id="cariPeriode" type="number" value="{{ $periodeAktif }}" oninput="updateLinkExport();">
            </div>
            <div class="relative" x-data="pakDropdown('cariDepartemen', 'Semua Departemen')" @click.outside="open = false">
                <label class="form-label">Departemen</label>
                <select class="sr-only" id="cariDepartemen" onchange="updateLinkExport();">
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
            <thead><tr><th>NIK</th><th>Nama</th><th>Jabatan</th><th>Departemen</th><th>Set</th><th>Total</th><th>Nilai KKJ</th><th>PAK</th><th>Kategori</th></tr></thead>
            <tbody id="bodyRekap"></tbody>
        </table>
        </div>
        <div id="navRekap"></div>
        <p class="text-xs text-slate-500 mt-3">
            Nilai KKJ = total nilai &divide; 100 &times; 4, dibatasi maksimal 4. PAK = nilai KKJ &times; 10%.
            Hanya sesi ujian yang sudah disimpan yang ikut dihitung.
        </p>
    </div>
</div>

<div class="card" id="panelDetail" style="display:none;">
    <div class="card-header flex items-center justify-between">
        <span id="judulDetail">Rincian Nilai</span>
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
    rekap: "{{ route('hard-comp.hasil.rekap') }}",
    detail: "{{ route('hard-comp.hasil.detail') }}",
    exportPdf: "{{ route('hard-comp.hasil.export.pdf') }}",
    exportExcel: "{{ route('hard-comp.hasil.export.excel') }}",
};

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

function filterSekarang(){
    return '?periode=' + document.getElementById('cariPeriode').value +
           '&departemen=' + encodeURIComponent(document.getElementById('cariDepartemen').value);
}

/**
 * Dipanggil saat filter berubah, bukan hanya dari loadRekap() -- supaya mengubah filter
 * lalu langsung klik Export tidak mengunduh hasil filter sebelumnya.
 */
function updateLinkExport(){
    var qs = filterSekarang();
    document.getElementById('linkExportPdf').href = ROUTE.exportPdf + qs;
    document.getElementById('linkExportExcel').href = ROUTE.exportExcel + qs;
}

function tutupPanel(){
    document.getElementById('panelDetail').style.display = 'none';
}

function badgeKategori(k){
    var warna = { success: 'badge-success', primary: 'badge-primary', warning: 'badge-warning', danger: 'badge-danger' };
    return '<span class="' + (warna[k.warna] || 'badge-secondary') + '">' + k.huruf + ' (' + k.label + ')</span>';
}

const tabelRekap = pakTabel({
    body: 'bodyRekap',
    kontrol: 'kontrolRekap',
    navigasi: 'navRekap',
    kolom: 9,
    kosong: 'Belum ada hasil ujian pada periode ini',
    baris: function(r){
        var tr = document.createElement('tr');
        tr.innerHTML =
            '<td>'+r.nik+'</td>' +
            '<td>'+escapeHtml(r.nama)+'</td>' +
            '<td>'+escapeHtml(r.jabatan)+'</td>' +
            '<td>'+escapeHtml(r.departemen)+'</td>' +
            '<td>'+r.jml_set+'</td>' +
            '<td>'+r.total_nilai.toFixed(2)+'</td>' +
            '<td><span class="text-teal-700 font-bold cursor-pointer hover:underline" onclick="bukaDetail(\''+r.nik+'\')">'+r.nilai_kkj.toFixed(2)+'</span></td>' +
            '<td>'+r.pak.toFixed(2)+'</td>' +
            '<td>'+badgeKategori(r.kategori)+'</td>';
        return tr;
    },
});

function loadRekap(){
    kosongkanPesan('pesanRekap');
    tutupPanel();
    updateLinkExport();
    fetch(ROUTE.rekap + filterSekarang(), { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => { tabelRekap.set(res.pesan === 'berhasil' ? res.data : []); });
}

function bukaDetail(nik){
    var periode = document.getElementById('cariPeriode').value;
    document.getElementById('panelDetail').style.display = '';
    document.getElementById('judulDetail').textContent = 'Rincian Nilai per Set Soal — ' + nik;

    fetch(ROUTE.detail + '?nik=' + nik + '&periode=' + periode, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.pesan !== 'berhasil') return;
            if(res.items.length === 0){
                document.getElementById('isiDetail').innerHTML = '<p class="text-muted">Pegawai ini belum menyimpan hasil ujian pada periode tersebut.</p>';
                return;
            }
            var html = '<p class="text-sm text-slate-600 mb-3"><strong>'+escapeHtml(res.pegawai.nama)+'</strong> — '+escapeHtml(res.pegawai.jabatan)+' / '+escapeHtml(res.pegawai.departemen)+'</p>';
            html += '<div class="overflow-x-auto"><table class="table-modern"><thead><tr><th>Set Soal</th><th>Total Nilai</th><th>Std</th><th>Nilai KKJ</th><th>Kategori</th></tr></thead><tbody>';
            res.items.forEach(function(s){
                html += '<tr><td>'+escapeHtml(s.tipe)+'</td><td>'+s.total_nilai.toFixed(2)+'</td><td>100</td><td>'+s.nilai_kkj.toFixed(2)+'</td><td>'+badgeKategori(s.kategori)+'</td></tr>';
            });
            html += '<tr class="font-bold bg-slate-50"><td>RATA-RATA</td><td></td><td>100</td><td>'+res.nilai_kkj.toFixed(2)+'</td><td>'+badgeKategori(res.kategori)+'</td></tr>';
            html += '</tbody></table></div>';
            html += '<p class="text-xs text-slate-500 mt-2">Kontribusi ke nilai PAK akhir (bobot 10%): <strong>'+res.pak.toFixed(2)+'</strong></p>';
            document.getElementById('isiDetail').innerHTML = html;
        });
}

document.addEventListener('DOMContentLoaded', loadRekap);
</script>
@endsection
