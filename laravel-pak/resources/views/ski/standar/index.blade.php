@extends('layouts.app')

@section('title', 'Standar SKI - PAK Laravel')

@section('content')
<div class="card shadow-sm">
    <div class="card-header"><h5 class="mb-0">Cari Standar SKI Pegawai</h5></div>
    <div class="card-body">
        <div class="row g-2 align-items-end">
            <div class="col-auto">
                <label class="form-label">NIK</label>
                <input class="form-control" id="cariNik" type="text" value="1234567890">
            </div>
            <div class="col-auto">
                <label class="form-label">Periode</label>
                <input class="form-control" id="cariPeriode" type="number" value="{{ now()->year }}">
            </div>
            <div class="col-auto">
                <button type="button" class="btn btn-primary" onclick="cari();">Cari</button>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm mt-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Daftar Standar</h5>
        <div>
            <button type="button" class="btn btn-success btn-sm" onclick="approve();">Approve</button>
            <button type="button" class="btn btn-danger btn-sm" onclick="unapprove();">UnApprove</button>
        </div>
    </div>
    <div class="card-body">
        <div id="pesanHalaman" class="mb-3"></div>
        <div class="table-responsive">
        <table class="table table-hover" style="width:100%">
            <thead><tr><th>No</th><th>Jabatan</th><th>Soal</th><th>Tipe</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody id="bodyStandar"><tr><td colspan="6" class="text-center text-muted">Cari NIK dan periode dulu</td></tr></tbody>
        </table>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const ROUTE = {
    data: "{{ route('ski.standar.data') }}",
    approve: "{{ route('ski.standar.approve') }}",
    unapprove: "{{ route('ski.standar.unapprove') }}",
    destroyBase: "{{ url('/ski/standar') }}",
};

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

function renderStatus(app){
    return app === 'y'
        ? '<span class="badge bg-success">Approved</span>'
        : '<span class="badge bg-warning text-dark">Belum Approve</span>';
}

function cari(){
    var nik = document.getElementById('cariNik').value;
    var periode = document.getElementById('cariPeriode').value;
    fetch(ROUTE.data + '?nik=' + encodeURIComponent(nik) + '&periode=' + encodeURIComponent(periode), {
        headers: { 'Accept': 'application/json' }
    })
    .then(r => r.json())
    .then(res => {
        var body = document.getElementById('bodyStandar');
        body.innerHTML = '';
        if(res.pesan !== 'berhasil' || res.data.length === 0){
            body.innerHTML = '<tr><td colspan="6" class="text-center text-muted">Data belum dibuat</td></tr>';
            return;
        }
        res.data.forEach(function(s, i){
            var tr = document.createElement('tr');
            tr.innerHTML =
                '<td>'+(i+1)+'</td>' +
                '<td>'+escapeHtml(s.nama_jabatan || '-')+'</td>' +
                '<td>'+escapeHtml(s.soal)+'</td>' +
                '<td>'+escapeHtml(s.tipe)+'</td>' +
                '<td>'+renderStatus(s.app)+'</td>' +
                '<td></td>';
            var aksi = tr.querySelector('td:last-child');
            if(s.app !== 'y'){
                var btnHapus = document.createElement('button');
                btnHapus.className = 'btn btn-sm btn-danger'; btnHapus.textContent = 'Hapus';
                btnHapus.onclick = function(){ hapusStandar(s.id); };
                aksi.appendChild(btnHapus);
            }
            body.appendChild(tr);
        });
    });
}

function approve(){ ubahStatus(ROUTE.approve); }
function unapprove(){ ubahStatus(ROUTE.unapprove); }

function ubahStatus(url){
    kosongkanPesan('pesanHalaman');
    var nik = document.getElementById('cariNik').value;
    var periode = document.getElementById('cariPeriode').value;
    var body = new URLSearchParams();
    body.append('nik', nik);
    body.append('periode', periode);
    tanganiResponse(
        fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanHalaman',
        function(res){
            tampilkanSukses('pesanHalaman', 'Status berhasil diubah.');
            cari();
        }
    );
}

function hapusStandar(id){
    if(!confirm('Yakin ingin menghapus standar ini?')) return;
    kosongkanPesan('pesanHalaman');
    tanganiResponse(
        fetch(ROUTE.destroyBase + '/' + id, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' }
        }),
        'pesanHalaman',
        function(res){ cari(); }
    );
}

document.addEventListener('DOMContentLoaded', cari);
</script>
@endsection
