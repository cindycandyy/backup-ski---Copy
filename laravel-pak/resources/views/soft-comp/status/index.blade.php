@extends('layouts.app')

@section('title', 'Status Penilaian Soft Comp - PAK Laravel')

@section('page-title', 'Status Penilaian Soft Comp')
@section('page-subtitle', 'Pantau kelengkapan penilai yang ditugaskan untuk tiap pegawai pada periode berjalan.')
@section('page-actions')
    <a href="{{ route('soft-comp.index') }}" class="btn-secondary btn-sm">Kembali ke Soft Comp</a>
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <div id="pesanHalaman" class="mb-3"></div>

        <div class="flex flex-wrap items-end gap-4 mb-4">
            <div>
                <label class="form-label">Periode</label>
                <input class="form-input w-32" id="f_periode" type="number" value="{{ $periodeAktif }}" oninput="muatData();">
            </div>
            <div class="relative min-w-64" x-data="pakDropdown('f_departemen_id', '-- Semua Departemen --')" @click.outside="open = false">
                <label class="form-label">Departemen</label>
                <select class="sr-only" id="f_departemen_id" onchange="muatData();">
                    <option value="">-- Semua Departemen --</option>
                    @foreach($departemenList as $dep)
                        <option value="{{ $dep->id }}">{{ $dep->nama }}</option>
                    @endforeach
                </select>
                <button type="button" class="form-select flex items-center justify-between" @click="toggle()">
                    <span :class="{ 'form-select-placeholder': !label }" x-text="label || placeholder"></span>
                </button>
                <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                    <template x-for="opt in options" :key="opt.value">
                        <li class="dropdown-option" :class="{ active: opt.value === value }"
                            @click="pilih(opt.value); muatData();" x-text="opt.text"></li>
                    </template>
                </ul>
            </div>
            <div class="ml-auto flex gap-2">
                <a id="linkExportPdf" href="#" class="btn-outline-danger" target="_blank">Export PDF</a>
                <a id="linkExportExcel" href="#" class="btn-outline-success">Export Excel</a>
            </div>
        </div>

        <div id="kontrolStatus"></div>
        <div class="overflow-x-auto">
        <table class="table-modern" style="width:100%">
            <thead><tr><th>No</th><th>Pegawai</th><th>Jabatan</th><th>Departemen</th><th class="w-48">Kelengkapan Penilai</th><th>Status</th></tr></thead>
            <tbody id="bodyStatus"></tbody>
        </table>
        </div>
        <div id="navStatus"></div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const ROUTE = {
    data: "{{ route('soft-comp.status.data') }}",
    exportPdf: "{{ route('soft-comp.status.export.pdf') }}",
    exportExcel: "{{ route('soft-comp.status.export.excel') }}",
};

// Link export selalu mengikuti filter yang sedang aktif, supaya isi file sama dengan layar.
function updateLinkExport(){
    var params = new URLSearchParams();
    params.append('periode', document.getElementById('f_periode').value);
    var dep = document.getElementById('f_departemen_id').value;
    if(dep){ params.append('departemen_id', dep); }
    var qs = '?' + params.toString();
    document.getElementById('linkExportPdf').href = ROUTE.exportPdf + qs;
    document.getElementById('linkExportExcel').href = ROUTE.exportExcel + qs;
}

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

const tabelStatus = pakTabel({
    body: 'bodyStatus',
    kontrol: 'kontrolStatus',
    navigasi: 'navStatus',
    kolom: 6,
    kosong: 'Belum ada data pegawai',
    baris: function(p, i){
        var tr = document.createElement('tr');
        var badge = p.status === 'siap'
            ? '<span class="badge-success whitespace-nowrap">Siap dinilai</span>'
            : '<span class="badge-warning whitespace-nowrap">Belum diatur</span>';
        var persen = p.jumlah_penilai > 0 ? Math.round((p.sudah_menilai / p.jumlah_penilai) * 100) : 0;
        var kelengkapan = p.jumlah_penilai > 0
            ? '<div class="wizard-progress-track mb-1"><div class="wizard-progress-fill" style="width:'+persen+'%"></div></div>' +
              '<span class="text-xs text-slate-500">'+p.sudah_menilai+' dari '+p.jumlah_penilai+' penilai submit</span>'
            : '<span class="text-xs text-slate-400">Belum ada penilai diatur</span>';
        tr.innerHTML =
            '<td>'+(i+1)+'</td>' +
            '<td><div class="font-medium">'+escapeHtml(p.nama)+'</div><div class="text-xs text-slate-500">'+escapeHtml(p.nik)+'</div></td>' +
            '<td>'+escapeHtml(p.jabatan)+'</td>' +
            '<td>'+escapeHtml(p.departemen)+'</td>' +
            '<td>'+kelengkapan+'</td>' +
            '<td>'+badge+'</td>';
        return tr;
    },
});

let timerMuat = null;

function muatData(){
    // Link export diperbarui langsung (tidak ikut debounce), supaya mengubah filter lalu
    // segera klik Export tidak mengunduh hasil filter sebelumnya.
    updateLinkExport();
    clearTimeout(timerMuat);
    timerMuat = setTimeout(jalankanMuat, 300);
}

function jalankanMuat(){
    updateLinkExport();
    var periode = document.getElementById('f_periode').value;
    if(!periode){ tabelStatus.set([]); return; }

    var params = new URLSearchParams();
    params.append('periode', periode);
    var dep = document.getElementById('f_departemen_id').value;
    if(dep){ params.append('departemen_id', dep); }

    tanganiResponse(
        fetch(ROUTE.data + '?' + params.toString(), { headers: { 'Accept': 'application/json' } }),
        'pesanHalaman',
        function(res){
            kosongkanPesan('pesanHalaman');
            tabelStatus.set(res.pesan === 'berhasil' ? res.data : []);
        }
    );
}

document.addEventListener('DOMContentLoaded', jalankanMuat);
</script>
@endsection
