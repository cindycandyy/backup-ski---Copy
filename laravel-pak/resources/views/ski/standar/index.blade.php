@extends('layouts.app')

@section('title', 'Standar KPI SoftComp - PAK Laravel')

@section('page-title', 'Standar KPI SoftComp')
@section('page-actions')
    <a href="{{ route('dashboard') }}" class="btn-secondary btn-sm">Kembali ke Dashboard</a>
@endsection

@section('content')
<div class="card">
    <div class="card-header">Cari Standar KPI SoftComp Pegawai</div>
    <div class="card-body">
        <div class="flex flex-wrap gap-3 items-end">
            <div>
                <label class="form-label">NIK</label>
                <input class="form-input" id="cariNik" type="text" value="{{ request('nik', 'TP18366') }}">
            </div>
            <div>
                <label class="form-label">Periode</label>
                <input class="form-input" id="cariPeriode" type="number" value="{{ now()->year }}">
            </div>
            <div>
                <button type="button" class="btn-primary" onclick="cari();">Cari</button>
            </div>
        </div>
    </div>
</div>

<div class="card mt-6">
    <div class="card-header flex items-center justify-between">
        <span>Daftar Standar</span>
        <div class="flex gap-2">
            <button type="button" class="btn-success btn-sm" onclick="approve();" id="btnApprove">Approve</button>
            <button type="button" class="btn-danger btn-sm" onclick="unapprove();" id="btnUnapprove">UnApprove</button>
        </div>
    </div>
    <div class="card-body">
        <div id="pesanHalaman" class="mb-3"></div>
        <div id="kontrolStandar" class="hidden"></div>
        <div class="overflow-x-auto">
        <table class="table-modern" style="width:100%">
            <thead><tr><th>No</th><th>Jabatan</th><th>Soal</th><th>Tipe</th><th>Status</th><th class="w-28">Aksi</th></tr></thead>
            <tbody id="bodyStandar"><tr><td colspan="6" class="text-center text-muted">Cari NIK dan periode dulu</td></tr></tbody>
        </table>
        </div>
        <div id="navStandar" class="hidden"></div>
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
        ? '<span class="badge-success">Approved</span>'
        : '<span class="badge-warning">Belum Approve</span>';
}

const tabelStandar = pakTabel({
    body: 'bodyStandar',
    kontrol: 'kontrolStandar',
    navigasi: 'navStandar',
    kolom: 6,
    kosong: 'Data belum dibuat',
    baris: function(s, i){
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
            btnHapus.className = 'btn-danger btn-aksi'; btnHapus.innerHTML = pakIcon(LucideIcons.Trash2) + ' Hapus';
            btnHapus.onclick = function(){ hapusStandar(s.id); };
            aksi.appendChild(btnHapus);
        }
        return tr;
    },
});

function cari(){
    var nik = document.getElementById('cariNik').value;
    var periode = document.getElementById('cariPeriode').value;
    fetch(ROUTE.data + '?nik=' + encodeURIComponent(nik) + '&periode=' + encodeURIComponent(periode), {
        headers: { 'Accept': 'application/json' }
    })
    .then(r => r.json())
    .then(res => {
        // Kontrol pagination baru ditampilkan setelah pencarian dijalankan --
        // sebelum itu tabel cuma berisi ajakan "Cari NIK dan periode dulu".
        document.getElementById('kontrolStandar').classList.remove('hidden');
        document.getElementById('navStandar').classList.remove('hidden');
        tabelStandar.set(res.pesan === 'berhasil' ? res.data : []);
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

document.addEventListener('DOMContentLoaded', function(){
    document.getElementById('btnApprove').innerHTML = pakIcon(LucideIcons.Check) + ' Approve';
    document.getElementById('btnUnapprove').innerHTML = pakIcon(LucideIcons.X) + ' UnApprove';
    cari();
});
</script>
@endsection
