@extends('layouts.app')

@section('title', 'Hasil Penilaian Soft Comp - PAK Laravel')

@section('page-title', 'Hasil Penilaian Soft Comp')
@section('page-subtitle', 'Rekap nilai akhir per periode')
@section('page-actions')
    <a href="{{ route('dashboard') }}" class="btn-secondary btn-sm">Kembali ke Dashboard</a>
@endsection

@section('content')
<div class="flex flex-wrap items-end gap-3 mb-5">
    <div>
        <label class="form-label">Periode</label>
        <input class="form-input w-32" id="cariPeriode" type="number" value="{{ \App\Models\Setting::get('periode_aktif', (string) now()->year) }}">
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

{{-- Kartu ringkasan, dihitung client-side dari data rekap yang sama dgn tabel di bawah. --}}
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6" id="kartuRingkasan"></div>

<div class="card mb-6">
    <div class="card-body">
        <div id="kontrolRekap"></div>
        <div class="overflow-x-auto">
        <table class="table-modern">
            <thead><tr><th>NIK</th><th>Nama</th><th>Jabatan</th><th>Departemen</th><th>Rata-rata</th><th>Nilai Soft Comp</th><th>PAK 20%</th><th>Grade</th></tr></thead>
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
    rekap: "{{ route('soft-comp.hasil.rekap') }}",
    detailSoal: "{{ route('soft-comp.hasil.detail-soal') }}",
    exportPdf: "{{ route('soft-comp.hasil.export.pdf') }}",
    exportExcel: "{{ route('soft-comp.hasil.export.excel') }}",
};

function updateLinkExport(){
    var periode = document.getElementById('cariPeriode').value;
    var departemen = document.getElementById('cariDepartemen').value;
    var qs = '?periode=' + periode + '&departemen=' + encodeURIComponent(departemen);
    document.getElementById('linkExportPdf').href = ROUTE.exportPdf + qs;
    document.getElementById('linkExportExcel').href = ROUTE.exportExcel + qs;
}

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

function tutupPanel(){
    document.getElementById('panelDetail').style.display = 'none';
}

function renderRingkasan(data){
    var wadah = document.getElementById('kartuRingkasan');
    if(data.length === 0){
        wadah.innerHTML = '';
        return;
    }

    var rataRata = data.reduce(function(sum, r){ return sum + r.nilai_kkj; }, 0) / data.length;
    var distribusi = { A: 0, B: 0, C: 0, D: 0 };
    data.forEach(function(r){ if(distribusi[r.grade] !== undefined) distribusi[r.grade]++; });

    var warnaGrade = { A: 'bg-emerald-500', B: 'bg-sky-500', C: 'bg-amber-500', D: 'bg-rose-500' };
    var barDistribusi = Object.keys(distribusi).map(function(g){
        var persen = data.length > 0 ? Math.round((distribusi[g] / data.length) * 100) : 0;
        return '<div class="flex items-center gap-2 text-xs">' +
            '<span class="w-4 font-semibold text-slate-600">' + g + '</span>' +
            '<div class="flex-1 h-2 bg-slate-100 rounded-full overflow-hidden">' +
                '<div class="h-full ' + warnaGrade[g] + ' rounded-full" style="width:' + persen + '%"></div>' +
            '</div>' +
            '<span class="w-6 text-right text-slate-500">' + distribusi[g] + '</span>' +
        '</div>';
    }).join('');

    wadah.innerHTML =
        '<div class="card p-5">' +
            '<div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Rata-rata Nilai Soft Comp</div>' +
            '<div class="mt-2 text-3xl font-bold text-slate-900">' + rataRata.toFixed(2) + '</div>' +
            '<p class="text-sm text-slate-500 mt-1">dari skala 0&ndash;5</p>' +
        '</div>' +
        '<div class="card p-5">' +
            '<div class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-3">Distribusi Grade</div>' +
            '<div class="space-y-2">' + barDistribusi + '</div>' +
        '</div>' +
        '<div class="card p-5">' +
            '<div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Pegawai Dinilai</div>' +
            '<div class="mt-2 text-3xl font-bold text-slate-900">' + data.length + '</div>' +
            '<p class="text-sm text-slate-500 mt-1">pada periode & filter saat ini</p>' +
        '</div>';
}

const tabelRekap = pakTabel({
    body: 'bodyRekap',
    kontrol: 'kontrolRekap',
    navigasi: 'navRekap',
    kolom: 8,
    kosong: 'Tidak ada data hasil penilaian',
    baris: function(r){
        var tr = document.createElement('tr');
        tr.innerHTML =
            '<td>'+r.nik+'</td>' +
            '<td>'+escapeHtml(r.nama)+'</td>' +
            '<td>'+escapeHtml(r.jabatan)+'</td>' +
            '<td>'+escapeHtml(r.departemen)+'</td>' +
            '<td>'+r.rata_total.toFixed(2)+'</td>' +
            '<td><span class="text-teal-700 font-bold cursor-pointer hover:underline" onclick="bukaDetailSoal(\''+r.nik+'\')">'+r.nilai_kkj.toFixed(2)+'</span></td>' +
            '<td>'+r.pak_20.toFixed(2)+'</td>' +
            '<td>'+r.grade+'</td>';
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
            var data = res.pesan === 'berhasil' ? res.data : [];
            tabelRekap.set(data);
            renderRingkasan(data);
        });
}

function bukaDetailSoal(nik){
    var periode = document.getElementById('cariPeriode').value;
    document.getElementById('panelDetail').style.display = '';
    document.getElementById('judulDetail').textContent = 'Rincian Nilai — ' + nik;

    fetch(ROUTE.detailSoal + '?nik=' + nik + '&periode=' + periode, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.pesan !== 'berhasil') return;
            if(res.items.length === 0){
                document.getElementById('isiDetail').innerHTML = '<p class="text-muted">Belum ada nilai untuk periode ini.</p>';
                return;
            }
            var html = '<table class="table-modern"><thead><tr><th>Tipe</th><th>Kompetensi</th><th>Std</th><th>Rata-rata</th><th>Nilai Soft Comp</th></tr></thead><tbody>';
            res.items.forEach(function(s){
                html += '<tr><td>'+escapeHtml(s.tipe)+'</td><td>'+escapeHtml(s.kompetensi)+'</td><td>'+s.std+'</td><td>'+s.rerata_soal.toFixed(2)+'</td><td>'+s.kkj_soal.toFixed(2)+'</td></tr>';
            });
            html += '</tbody></table>';
            document.getElementById('isiDetail').innerHTML = html;
        });
}

document.addEventListener('DOMContentLoaded', loadRekap);
</script>
@endsection
