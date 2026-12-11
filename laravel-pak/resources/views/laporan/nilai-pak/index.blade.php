@extends('layouts.app')

@section('title', 'Laporan Penilaian Gabungan - PAK Laravel')

@section('page-title', 'Laporan Penilaian Gabungan (PAK)')
@section('page-subtitle', 'Nilai akhir kinerja tiap karyawan: KPI Individu (70%) + Soft Comp (20%) + Hard Comp (10%), skala 0-4.')
@section('page-actions')
    <a href="{{ route('dashboard') }}" class="btn-secondary btn-sm">Kembali ke Dashboard</a>
@endsection

@section('content')
@include('laporan.nilai-pak._sebaran-kategori', ['cardClass' => 'mb-6'])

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
            <div class="ml-auto flex flex-wrap gap-2">
                <button type="button" id="btnJustifikasiPimpinan" class="btn-secondary" onclick="bukaJustifikasiPimpinan();">Justifikasi SVP &amp; VP</button>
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
                <th>KPI</th><th>Soft Comp</th><th>Hard Comp</th><th>Nilai PAK</th><th>Justifikasi</th><th>Kategori</th>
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
@include('laporan.nilai-pak._panel-justifikasi', [
    'containerId' => 'isiDetail',
    'simpanUrl' => route('laporan.nilai-pak.penyesuaian'),
    'isAdmin' => true,
    'bukaUrl' => route('laporan.nilai-pak.justifikasi.buka'),
    'bukaKembaliUrl' => route('laporan.nilai-pak.justifikasi.buka-kembali'),
    'tutupUrl' => route('laporan.nilai-pak.justifikasi.tutup'),
])
<script>
const ROUTE = {
    rekap: "{{ route('laporan.nilai-pak.data') }}",
    detail: "{{ route('laporan.nilai-pak.detail') }}",
    exportPdf: "{{ route('laporan.nilai-pak.export.pdf') }}",
    exportExcel: "{{ route('laporan.nilai-pak.export.excel') }}",
};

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

const tabelRekap = pakTabel({
    body: 'bodyRekap',
    kontrol: 'kontrolRekap',
    navigasi: 'navRekap',
    kolom: 10,
    kosong: 'Belum ada karyawan pada periode/departemen ini',
    baris: function(r){
        var tr = document.createElement('tr');
        var katAkhir = r.kategori_akhir || r.kategori;
        var disesuaikan = r.penyesuaian && Math.abs(r.penyesuaian) > 1e-9;
        tr.innerHTML =
            '<td>'+r.nik+'</td>' +
            '<td>'+PakJustifikasi.escapeHtml(r.nama)+'</td>' +
            '<td>'+PakJustifikasi.escapeHtml(r.jabatan || '-')+'</td>' +
            '<td>'+PakJustifikasi.escapeHtml(r.departemen || '-')+'</td>' +
            '<td>'+(r.kpi_persen !== null ? r.kpi_persen.toFixed(1)+'%' : '-')+'</td>' +
            '<td>'+(r.soft_nilai_kkj !== null ? r.soft_nilai_kkj.toFixed(2) : '-')+'</td>' +
            '<td>'+(r.hard_nilai_kkj !== null ? r.hard_nilai_kkj.toFixed(2) : '-')+'</td>' +
            '<td><span class="text-teal-700 font-bold cursor-pointer hover:underline" onclick="bukaDetail(\''+r.nik+'\')">'+(r.nilai_pak !== null ? r.nilai_pak.toFixed(2) : 'Belum Final')+'</span></td>' +
            '<td>'+tombolJustifikasi(r)+'</td>' +
            '<td>'+PakJustifikasi.badgeKategori(katAkhir)+(disesuaikan ? '<div class="text-[11px] text-slate-500 mt-0.5">disesuaikan</div>' : '')+'</td>';
        return tr;
    },
});

var dataRekap = [];
var justifikasiDibukaSet = new Set();
var justifikasiSelesaiMap = {};
var justifikasiPimpinanDibuka = false;
var justifikasiPimpinanSelesai = null;

/* Sebaran kategori A-D staf 1 departemen (tanpa pimpinan SVP/VP) berdasarkan NILAI AKHIR.
   Hanya yang sudah punya nilai final dihitung; yang belum final / belum ada data dipisah. */
function hitungSebaran(departemen){
    var s = { A: [], B: [], C: [], D: [], belumFinal: 0, belumData: 0 };
    dataRekap.forEach(function(r){
        if(r.departemen !== departemen || PakJustifikasi.adalahPimpinan(r)) return;
        if(!PakJustifikasi.punyaData(r)){ s.belumData++; return; }
        var nilaiAkhir = r.nilai_akhir !== undefined ? r.nilai_akhir : r.nilai_pak;
        if(nilaiAkhir === null){ s.belumFinal++; return; }
        var katAkhir = r.kategori_akhir || r.kategori;
        s[katAkhir.huruf].push(r.nama);
    });
    return s;
}

function hitungSebaranPimpinan(sumber){
    var s = { A: [], B: [], C: [], D: [], belumFinal: 0, belumData: 0 };
    sumber.forEach(function(r){
        if(!PakJustifikasi.adalahPimpinan(r)) return;
        if(!PakJustifikasi.punyaData(r)){ s.belumData++; return; }
        var nilaiAkhir = r.nilai_akhir !== undefined ? r.nilai_akhir : r.nilai_pak;
        if(nilaiAkhir === null){ s.belumFinal++; return; }
        var katAkhir = r.kategori_akhir || r.kategori;
        s[katAkhir.huruf].push(r.nama);
    });
    return s;
}

function updateTombolJustifikasiPimpinan(){
    var btn = document.getElementById('btnJustifikasiPimpinan');
    if(!btn) return;
    if(document.getElementById('cariDepartemen').value !== ''){
        btn.className = 'btn-secondary';
        btn.textContent = 'Justifikasi SVP & VP';
        return;
    }
    var sebaran = hitungSebaranPimpinan(dataRekap);
    var total = sebaran.A.length + sebaran.B.length + sebaran.C.length + sebaran.D.length;
    var kosong = total === 0 ? [] : kategoriKosong(sebaran);
    btn.className = total === 0 ? 'btn-secondary' : (kosong.length === 0 ? 'btn-outline-success' : 'btn-outline-warning');
    btn.textContent = 'Justifikasi SVP & VP' + (kosong.length ? ' !' : '');
}

function kategoriKosong(s){ return ['A','B','C','D'].filter(function(h){ return s[h].length === 0; }); }

function tombolJustifikasi(r){
    if(!PakJustifikasi.adalahSvp(r)) return '<span class="text-slate-400">-</span>';
    var sebaran = hitungSebaran(r.departemen);
    var total = sebaran.A.length + sebaran.B.length + sebaran.C.length + sebaran.D.length;
    var kosong = total === 0 ? [] : kategoriKosong(sebaran);
    var kelas = total === 0 ? 'btn-secondary' : (kosong.length === 0 ? 'btn-outline-success' : 'btn-outline-warning');
    return '<button type="button" class="' + kelas + ' btn-sm whitespace-nowrap" onclick="bukaJustifikasi(\''+r.nik+'\')">Justifikasi' + (kosong.length ? ' !' : '') + '</button>';
}

function bukaJustifikasi(nik, tanpaScroll, lewatiBukaAkses){
    var svp = dataRekap.find(function(r){ return r.nik === nik; });
    if(!svp) return;

    var periode = parseInt(document.getElementById('cariPeriode').value, 10);

    document.getElementById('panelDetail').style.display = '';
    document.getElementById('judulDetail').textContent = 'Justifikasi Penilaian — ' + svp.departemen;

    PakJustifikasi.render({
        svp: svp,
        periode: periode,
        data: dataRekap,
        dibukaUntukSvp: justifikasiDibukaSet.has(svp.nik),
        selesaiInfo: justifikasiSelesaiMap[svp.nik] || null,
        setelahSimpan: function(svpNik){
            loadRekap(function(){
                bukaJustifikasi(svpNik, true, true);
                tampilkanSukses('pesanJustifikasi', 'Penyesuaian justifikasi berhasil disimpan.');
            });
        },
        setelahUbahStatus: function(dibuka, svpNik, selesaiInfo){
            if(dibuka){
                justifikasiDibukaSet.add(svpNik);
                if(selesaiInfo) justifikasiSelesaiMap[svpNik] = selesaiInfo;
                else delete justifikasiSelesaiMap[svpNik];
            } else {
                justifikasiDibukaSet.delete(svpNik);
                delete justifikasiSelesaiMap[svpNik];
            }
        },
    });

    if(!lewatiBukaAkses){
        PakJustifikasi.ubahAksesSvp(true);
    }

    if(!tanpaScroll){
        document.getElementById('panelDetail').scrollIntoView({ behavior: 'smooth' });
    }
}

function renderPanelPimpinan(sumber, periode, tanpaScroll, lewatiBukaAkses){
    document.getElementById('panelDetail').style.display = '';
    document.getElementById('judulDetail').textContent = 'Justifikasi Penilaian — SVP & VP Seluruh Perusahaan';

    PakJustifikasi.render({
        mode: 'pimpinan',
        periode: periode,
        data: sumber,
        dibuka: justifikasiPimpinanDibuka,
        selesaiInfo: justifikasiPimpinanSelesai,
        setelahSimpan: function(){
            loadRekap(function(){
                bukaJustifikasiPimpinan(true, true);
                tampilkanSukses('pesanJustifikasi', 'Penyesuaian justifikasi berhasil disimpan.');
            });
        },
        setelahUbahStatus: function(dibuka, _svpNik, selesaiInfo){
            justifikasiPimpinanDibuka = !!dibuka;
            justifikasiPimpinanSelesai = dibuka ? (selesaiInfo || null) : null;
        },
    });

    if(!lewatiBukaAkses){
        PakJustifikasi.ubahAkses(true);
    }

    if(!tanpaScroll){
        document.getElementById('panelDetail').scrollIntoView({ behavior: 'smooth' });
    }
}

function bukaJustifikasiPimpinan(tanpaScroll, lewatiBukaAkses){
    var periode = parseInt(document.getElementById('cariPeriode').value, 10);
    if(document.getElementById('cariDepartemen').value === ''){
        renderPanelPimpinan(dataRekap, periode, tanpaScroll, lewatiBukaAkses);
        return;
    }

    fetch(ROUTE.rekap + '?periode=' + encodeURIComponent(periode), { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            var semua = res.pesan === 'berhasil' ? res.data : [];
            justifikasiPimpinanDibuka = !!res.justifikasi_pimpinan_dibuka;
            justifikasiPimpinanSelesai = res.justifikasi_pimpinan_selesai || null;
            renderPanelPimpinan(semua, periode, tanpaScroll, lewatiBukaAkses);
        });
}

function loadRekap(setelahMuat){
    if(!setelahMuat){
        kosongkanPesan('pesanRekap');
        tutupPanel();
    }
    updateLinkExport();
    var periode = parseInt(document.getElementById('cariPeriode').value, 10);
    var depFilter = document.getElementById('cariDepartemen').value;
    var cakupanSebaran = setelahMuat ? undefined : depFilter;
    fetch(ROUTE.rekap + filterSekarang(), { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            dataRekap = res.pesan === 'berhasil' ? res.data : [];
            justifikasiDibukaSet = new Set(Array.isArray(res.justifikasi_dibuka) ? res.justifikasi_dibuka : []);
            justifikasiSelesaiMap = (res.justifikasi_selesai && typeof res.justifikasi_selesai === 'object' && !Array.isArray(res.justifikasi_selesai)) ? res.justifikasi_selesai : {};
            justifikasiPimpinanDibuka = !!res.justifikasi_pimpinan_dibuka;
            justifikasiPimpinanSelesai = res.justifikasi_pimpinan_selesai || null;
            tabelRekap.set(dataRekap);
            updateTombolJustifikasiPimpinan();
            if(depFilter === ''){
                PakSebaranKategori.setDariRekap(dataRekap, periode, cakupanSebaran);
            } else {
                PakSebaranKategori.muatDariServer(periode, cakupanSebaran);
            }
            if(typeof setelahMuat === 'function') setelahMuat();
        });
}

function bukaDetail(nik){
    var periode = document.getElementById('cariPeriode').value;
    document.getElementById('panelDetail').style.display = '';
    document.getElementById('judulDetail').textContent = 'Rincian Nilai PAK — ' + nik;

    fetch(ROUTE.detail + '?nik=' + nik + '&periode=' + periode, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.pesan !== 'berhasil') return;
            var adaPenyesuaian = res.penyesuaian && Math.abs(res.penyesuaian) > 1e-9;
            var katTampil = res.kategori_akhir || res.kategori;
            var html = '<p class="text-sm text-slate-600 mb-3"><strong>'+PakJustifikasi.escapeHtml(res.pegawai.nama)+'</strong> — '+PakJustifikasi.escapeHtml(res.pegawai.jabatan)+' / '+PakJustifikasi.escapeHtml(res.pegawai.departemen)+'</p>';
            html += '<div class="overflow-x-auto"><table class="table-modern"><thead><tr><th>Komponen</th><th>Bobot</th><th>Nilai Mentah</th><th>Skala 0-4</th><th>Kontribusi</th></tr></thead><tbody>';
            html += '<tr><td>KPI Individu</td><td>70%</td><td>'+(res.kpi_persen !== null ? res.kpi_persen.toFixed(1)+'%' : '-')+'</td><td>'+(res.kpi_skala4 !== null ? res.kpi_skala4.toFixed(2) : '-')+'</td><td>'+(res.kpi_kontribusi !== null ? res.kpi_kontribusi.toFixed(2) : '-')+'</td></tr>';
            html += '<tr><td>Soft Comp</td><td>20%</td><td>'+(res.soft_nilai_kkj !== null ? res.soft_nilai_kkj.toFixed(2)+' / 5' : '-')+'</td><td>'+res.soft_skala4.toFixed(2)+'</td><td>'+res.soft_kontribusi.toFixed(2)+'</td></tr>';
            html += '<tr><td>Hard Comp</td><td>10%</td><td>'+(res.hard_nilai_kkj !== null ? res.hard_nilai_kkj.toFixed(2)+' / 4' : '-')+'</td><td>'+(res.hard_nilai_kkj !== null ? res.hard_nilai_kkj.toFixed(2) : '-')+'</td><td>'+res.hard_kontribusi.toFixed(2)+'</td></tr>';
            html += '<tr class="font-bold bg-slate-50"><td colspan="4">NILAI PAK</td><td>'+(res.nilai_pak !== null ? res.nilai_pak.toFixed(2) : 'Belum Final')+'</td></tr>';
            if(adaPenyesuaian){
                html += '<tr><td colspan="4">Penyesuaian justifikasi' + (res.alasan_penyesuaian ? ' <span class="text-xs text-slate-500">(' + PakJustifikasi.escapeHtml(res.alasan_penyesuaian) + ')</span>' : '') + '</td><td class="tabular-nums">' + PakJustifikasi.formatTanda(res.penyesuaian) + '</td></tr>';
                html += '<tr class="font-bold bg-slate-50"><td colspan="4">NILAI AKHIR</td><td class="tabular-nums">' + (res.nilai_akhir !== null ? res.nilai_akhir.toFixed(2) : 'Belum Final') + '</td></tr>';
            }
            html += '</tbody></table></div>';
            if(res.kpi_belum_final){ html += '<p class="text-xs text-amber-600 mt-2">KPI karyawan ini sudah disubmit tapi belum selesai diproses approval -- Nilai PAK belum bisa difinalkan.</p>'; }
            html += '<p class="text-xs text-slate-500 mt-2">Kategori: '+PakJustifikasi.badgeKategori(katTampil)+'</p>';
            document.getElementById('isiDetail').innerHTML = html;
        });
}

document.addEventListener('DOMContentLoaded', loadRekap);
</script>
@endsection
