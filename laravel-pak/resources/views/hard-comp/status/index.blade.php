@extends('layouts.app')

@section('title', 'Status Pengerjaan Ujian - PAK Laravel')

@section('page-title', 'Status Pengerjaan Ujian')
@section('page-subtitle', 'Pantau siapa yang sudah, sedang, dan belum mengerjakan tiap set soal.')
@section('page-actions')
    <a href="{{ route('hard-comp.index') }}" class="btn-secondary btn-sm">Kembali ke Hard Competency</a>
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <div class="flex flex-wrap items-end gap-3 mb-5">
            <div>
                <label class="form-label">Periode</label>
                <input class="form-input w-32" id="cariPeriode" type="number" value="{{ $periodeAktif }}">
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
                <button type="button" class="btn-primary" onclick="loadStatus();">Cari</button>
            </div>
        </div>

        <div id="ringkasan" class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-5"></div>

        <div id="pesanStatus" class="mb-3"></div>
        <div id="kontrolStatus"></div>
        <div class="overflow-x-auto">
        <table class="table-modern" style="width:100%">
            <thead><tr><th>NIK</th><th>Nama</th><th>Departemen</th><th>Set Soal</th><th>Status</th><th>Dijawab</th><th>Nilai</th></tr></thead>
            <tbody id="bodyStatus"></tbody>
        </table>
        </div>
        <div id="navStatus"></div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const ROUTE_DATA = "{{ route('hard-comp.status.data') }}";

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

function badgeStatus(status){
    if(status === 'disimpan') return '<span class="badge-success">Selesai</span>';
    if(status === 'proses') return '<span class="badge-warning">Sedang dikerjakan</span>';
    return '<span class="badge-secondary">Belum mengerjakan</span>';
}

const tabelStatus = pakTabel({
    body: 'bodyStatus',
    kontrol: 'kontrolStatus',
    navigasi: 'navStatus',
    kolom: 7,
    kosong: 'Tidak ada pegawai pada filter ini',
    baris: function(r){
        var tr = document.createElement('tr');
        tr.innerHTML =
            '<td>'+r.nik+'</td>' +
            '<td>'+escapeHtml(r.nama)+'</td>' +
            '<td>'+escapeHtml(r.departemen)+'</td>' +
            '<td>'+escapeHtml(r.tipe)+'</td>' +
            '<td>'+badgeStatus(r.status)+'</td>' +
            '<td>'+r.jml_dijawab+'</td>' +
            '<td>'+(r.nilai_kkj === null ? '<span class="text-slate-400">—</span>' : '<strong>'+r.nilai_kkj.toFixed(2)+'</strong> <span class="text-slate-400 text-xs">('+r.total_nilai.toFixed(0)+')</span>')+'</td>';
        return tr;
    },
});

function kartuRingkasan(label, nilai, kelas){
    return '<div class="rounded-lg border p-3 ' + kelas + '">' +
           '<p class="text-xs">' + label + '</p>' +
           '<p class="text-xl font-bold">' + nilai + '</p></div>';
}

function loadStatus(){
    kosongkanPesan('pesanStatus');
    var periode = document.getElementById('cariPeriode').value;
    var departemen = document.getElementById('cariDepartemen').value;

    fetch(ROUTE_DATA + '?periode=' + periode + '&departemen=' + encodeURIComponent(departemen), { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.pesan !== 'berhasil'){ tabelStatus.set([]); return; }
            tabelStatus.set(res.data);
            var s = res.ringkasan;
            document.getElementById('ringkasan').innerHTML =
                kartuRingkasan('Total baris', s.total, 'border-slate-200 bg-slate-50 text-slate-700') +
                kartuRingkasan('Selesai', s.disimpan, 'border-emerald-200 bg-emerald-50 text-emerald-700') +
                kartuRingkasan('Sedang dikerjakan', s.proses, 'border-amber-200 bg-amber-50 text-amber-700') +
                kartuRingkasan('Belum mengerjakan', s.belum, 'border-slate-200 bg-slate-50 text-slate-600');
        });
}

document.addEventListener('DOMContentLoaded', loadStatus);
</script>
@endsection
