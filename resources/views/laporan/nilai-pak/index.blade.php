@extends('layouts.app')

@section('title', 'Laporan Penilaian Gabungan - PAK Laravel')

@section('page-title', 'Laporan Penilaian Gabungan (PAK)')
@section('page-subtitle', 'Nilai akhir kinerja tiap karyawan: KPI Individu (70%) + Soft Comp (20%) + Hard Comp (10%), skala 0-4.')
@section('page-actions')
    <a href="{{ route('dashboard') }}" class="btn-secondary btn-sm">Kembali ke Dashboard</a>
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
        <table class="table-modern">
            <thead><tr>
                <th>NIK</th><th>Nama</th><th>Jabatan</th><th>Departemen</th>
                <th>KPI</th><th>Soft Comp</th><th>Hard Comp</th><th>Nilai PAK</th><th>Kategori</th>
            </tr></thead>
            <tbody id="bodyRekap"></tbody>
        </table>
        </div>
        <div id="navRekap"></div>
        <p class="text-xs text-slate-500 mt-3">
            Nilai PAK = (KPI &times; 70%) + (Soft Comp &times; 20%) + (Hard Comp &times; 10%), skala akhir 0-4.
            KPI diskalakan dari persentase pencapaian (0-100%) ke 0-4. Soft Comp diskalakan dari 0-5 ke 0-4
            sebelum dikali bobot. Klik Nilai PAK untuk lihat rincian kontribusi tiap komponen.
        </p>
    </div>
</div>

<div class="card" id="panelDetail" style="display:none;">
    <div class="card-header flex items-center justify-between">
        <span id="judulDetail">Rincian Nilai PAK</span>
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
    rekap: "{{ route('laporan.nilai-pak.data') }}",
    detail: "{{ route('laporan.nilai-pak.detail') }}",
    exportPdf: "{{ route('laporan.nilai-pak.export.pdf') }}",
    exportExcel: "{{ route('laporan.nilai-pak.export.excel') }}",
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
    kosong: 'Belum ada karyawan pada periode/departemen ini',
    baris: function(r){
        var tr = document.createElement('tr');
        tr.innerHTML =
            '<td>'+r.nik+'</td>' +
            '<td>'+escapeHtml(r.nama)+'</td>' +
            '<td>'+escapeHtml(r.jabatan || '-')+'</td>' +
            '<td>'+escapeHtml(r.departemen || '-')+'</td>' +
            '<td>'+(r.kpi_persen !== null ? r.kpi_persen.toFixed(1)+'%' : '-')+'</td>' +
            '<td>'+(r.soft_nilai_kkj !== null ? r.soft_nilai_kkj.toFixed(2) : '-')+'</td>' +
            '<td>'+(r.hard_nilai_kkj !== null ? r.hard_nilai_kkj.toFixed(2) : '-')+'</td>' +
            '<td><span class="text-teal-700 font-bold cursor-pointer hover:underline" onclick="bukaDetail(\''+r.nik+'\')">'+(r.nilai_pak !== null ? r.nilai_pak.toFixed(2) : 'Belum Final')+'</span></td>' +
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
    document.getElementById('judulDetail').textContent = 'Rincian Nilai PAK — ' + nik;

    fetch(ROUTE.detail + '?nik=' + nik + '&periode=' + periode, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.pesan !== 'berhasil') return;
            var html = '<p class="text-sm text-slate-600 mb-3"><strong>'+escapeHtml(res.pegawai.nama)+'</strong> — '+escapeHtml(res.pegawai.jabatan)+' / '+escapeHtml(res.pegawai.departemen)+'</p>';
            html += '<div class="overflow-x-auto"><table class="table-modern"><thead><tr><th>Komponen</th><th>Bobot</th><th>Nilai Mentah</th><th>Skala 0-4</th><th>Kontribusi</th></tr></thead><tbody>';
            html += '<tr><td>KPI Individu</td><td>70%</td><td>'+(res.kpi_persen !== null ? res.kpi_persen.toFixed(1)+'%' : '-')+'</td><td>'+(res.kpi_skala4 !== null ? res.kpi_skala4.toFixed(2) : '-')+'</td><td>'+(res.kpi_kontribusi !== null ? res.kpi_kontribusi.toFixed(2) : '-')+'</td></tr>';
            html += '<tr><td>Soft Comp</td><td>20%</td><td>'+(res.soft_nilai_kkj !== null ? res.soft_nilai_kkj.toFixed(2)+' / 5' : '-')+'</td><td>'+res.soft_skala4.toFixed(2)+'</td><td>'+res.soft_kontribusi.toFixed(2)+'</td></tr>';
            html += '<tr><td>Hard Comp</td><td>10%</td><td>'+(res.hard_nilai_kkj !== null ? res.hard_nilai_kkj.toFixed(2)+' / 4' : '-')+'</td><td>'+(res.hard_nilai_kkj !== null ? res.hard_nilai_kkj.toFixed(2) : '-')+'</td><td>'+res.hard_kontribusi.toFixed(2)+'</td></tr>';
            html += '<tr class="font-bold bg-slate-50"><td colspan="4">NILAI PAK</td><td>'+(res.nilai_pak !== null ? res.nilai_pak.toFixed(2) : 'Belum Final')+'</td></tr>';
            html += '</tbody></table></div>';
            if(res.kpi_belum_final){ html += '<p class="text-xs text-amber-600 mt-2">KPI karyawan ini sudah disubmit tapi belum selesai diproses approval -- Nilai PAK belum bisa difinalkan.</p>'; }
            html += '<p class="text-xs text-slate-500 mt-2">Kategori: '+badgeKategori(res.kategori)+'</p>';
            document.getElementById('isiDetail').innerHTML = html;
        });
}

document.addEventListener('DOMContentLoaded', loadRekap);
</script>
@endsection
