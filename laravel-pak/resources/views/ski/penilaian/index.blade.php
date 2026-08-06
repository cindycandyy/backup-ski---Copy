@extends('layouts.app')

@section('title', 'Status Tugas Penilaian KPI SoftComp - PAK Laravel')

@section('page-title', 'Status Tugas Penilaian KPI SoftComp')
@section('page-actions')
    <a href="{{ route('dashboard') }}" class="btn-secondary btn-sm">Kembali ke Dashboard</a>
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <div class="flex flex-wrap items-end gap-3 mb-5">
            <div>
                <label class="form-label">Periode</label>
                <input class="form-input w-32" id="cariPeriode" type="number" value="{{ now()->year }}">
            </div>
            <div class="relative" x-data="pakDropdown('cariQuarter')" @click.outside="open = false">
                <label class="form-label">Kuartal</label>
                <select class="sr-only" id="cariQuarter">
                    <option value="Q1">Q1</option>
                    <option value="Q2">Q2</option>
                    <option value="Q3">Q3</option>
                    <option value="Q4">Q4</option>
                </select>
                <button type="button" class="form-select flex items-center justify-between" @click="toggle()">
                    <span x-text="label"></span>
                </button>
                <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                    <template x-for="opt in options" :key="opt.value">
                        <li class="dropdown-option" :class="{ active: opt.value === value }" @click="pilih(opt.value)" x-text="opt.text"></li>
                    </template>
                </ul>
            </div>
            <div>
                <button type="button" class="btn-primary" onclick="loadTugas();">Cari</button>
            </div>
        </div>
        <div id="pesanHalaman" class="mb-3"></div>
        <div class="overflow-x-auto">
        <table class="table-modern" style="width:100%">
            <thead><tr><th>NIK</th><th>Nama</th><th>Jabatan</th><th>Evidence</th><th>Status</th><th class="w-44">Aksi</th></tr></thead>
            <tbody id="bodyTugas"></tbody>
        </table>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const ROUTE = {
    data: "{{ route('ski.penilaian.data') }}",
    mulai: "{{ route('ski.penilaian.mulai') }}",
    showBase: "{{ url('/ski/penilaian') }}",
};

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

function renderStatus(t){
    if(t.tersimpan === 'y'){
        return '<span class="badge-success">Selesai Dinilai</span>';
    }
    if(t.idpenilaian){
        return '<span class="badge-warning">Proses Dinilai</span>';
    }
    if(t.siap_dinilai){
        return '<span class="badge-info">Siap Dinilai</span>';
    }
    return '<span class="badge-secondary">Upload '+t.persen_upload+'%</span>';
}

function loadTugas(){
    kosongkanPesan('pesanHalaman');
    var periode = document.getElementById('cariPeriode').value;
    var quarter = document.getElementById('cariQuarter').value;
    fetch(ROUTE.data + '?periode=' + periode + '&quarter=' + quarter, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            var body = document.getElementById('bodyTugas');
            body.innerHTML = '';
            if(res.pesan !== 'berhasil' || res.data.length === 0){
                body.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-6">Tidak ada yang perlu dinilai</td></tr>';
                return;
            }
            res.data.forEach(function(t){
                var tr = document.createElement('tr');
                tr.innerHTML =
                    '<td>'+t.nik+'</td>' +
                    '<td>'+escapeHtml(t.nama)+'</td>' +
                    '<td>'+escapeHtml(t.jabatan)+'</td>' +
                    '<td>'+t.jml_evidence+'/'+t.jml_soal+'</td>' +
                    '<td>'+renderStatus(t)+'</td>' +
                    '<td></td>';
                var aksi = tr.querySelector('td:last-child');

                if(t.tersimpan === 'y'){
                    var span = document.createElement('span');
                    span.className = 'text-muted text-sm'; span.textContent = 'Selesai';
                    aksi.appendChild(span);
                }else if(t.idpenilaian){
                    var btnLanjut = document.createElement('a');
                    btnLanjut.className = 'btn-warning btn-aksi'; btnLanjut.innerHTML = pakIcon(LucideIcons.SquarePen) + ' Lanjutkan Penilaian';
                    btnLanjut.href = ROUTE.showBase + '/' + t.idpenilaian;
                    aksi.appendChild(btnLanjut);
                }else if(t.siap_dinilai){
                    var btnMulai = document.createElement('button');
                    btnMulai.className = 'btn-success btn-aksi'; btnMulai.innerHTML = pakIcon(LucideIcons.SquarePen) + ' Lakukan Penilaian';
                    btnMulai.onclick = function(){ mulai(t.nik); };
                    aksi.appendChild(btnMulai);
                }else{
                    var info = document.createElement('span');
                    info.className = 'text-muted text-sm'; info.textContent = 'Menunggu evidence lengkap';
                    aksi.appendChild(info);
                }
                body.appendChild(tr);
            });
        });
}

function mulai(nik){
    var body = new URLSearchParams();
    body.append('nik', nik);
    body.append('periode', document.getElementById('cariPeriode').value);
    body.append('quarter', document.getElementById('cariQuarter').value);

    tanganiResponse(
        fetch(ROUTE.mulai, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanHalaman',
        function(res){
            window.location.href = ROUTE.showBase + '/' + res.idpenilaian;
        }
    );
}

document.addEventListener('DOMContentLoaded', loadTugas);
</script>
@endsection
