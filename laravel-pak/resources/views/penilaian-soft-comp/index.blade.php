@extends('layouts.app')

@section('title', 'Status Tugas Penilaian Soft Competency - PAK Laravel')

@section('page-title', 'Status Tugas Penilaian Soft Competency (KKJ)')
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
            <div>
                <button type="button" class="btn-primary" onclick="loadTugas();">Cari</button>
            </div>
        </div>
        <div id="pesanHalaman" class="mb-3"></div>
        <div id="kontrolTugas"></div>
        <div class="overflow-x-auto">
        <table class="table-modern" style="width:100%">
            <thead><tr><th>NIK</th><th>Nama</th><th>Jabatan</th><th>Status</th><th class="w-44">Aksi</th></tr></thead>
            <tbody id="bodyTugas"></tbody>
        </table>
        </div>
        <div id="navTugas"></div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const ROUTE = {
    data: "{{ route('penilaian-soft-comp.data') }}",
    mulai: "{{ route('penilaian-soft-comp.mulai') }}",
    showBase: "{{ url('/penilaian-soft-comp') }}",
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
    return '<span class="badge-info">Siap Dinilai</span>';
}

const tabelTugas = pakTabel({
    body: 'bodyTugas',
    kontrol: 'kontrolTugas',
    navigasi: 'navTugas',
    kolom: 5,
    kosong: 'Tidak ada yang perlu dinilai',
    baris: function(t){
        var tr = document.createElement('tr');
        tr.innerHTML =
            '<td>'+t.nik+'</td>' +
            '<td>'+escapeHtml(t.nama)+'</td>' +
            '<td>'+escapeHtml(t.jabatan)+'</td>' +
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
        }else{
            var btnMulai = document.createElement('button');
            btnMulai.className = 'btn-success btn-aksi'; btnMulai.innerHTML = pakIcon(LucideIcons.SquarePen) + ' Lakukan Penilaian';
            btnMulai.onclick = function(){ mulai(t.nik); };
            aksi.appendChild(btnMulai);
        }
        return tr;
    },
});

function loadTugas(){
    kosongkanPesan('pesanHalaman');
    var periode = document.getElementById('cariPeriode').value;
    fetch(ROUTE.data + '?periode=' + periode, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            tabelTugas.set(res.pesan === 'berhasil' ? res.data : []);
        });
}

function mulai(nik){
    var body = new URLSearchParams();
    body.append('nik', nik);
    body.append('periode', document.getElementById('cariPeriode').value);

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
