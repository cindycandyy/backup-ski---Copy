@extends('layouts.app')

@section('title', 'Permintaan Waktu Khusus - PAK Laravel')

@section('page-title', 'Permintaan Waktu Khusus')
@section('page-subtitle', 'Approve/tolak pengajuan karyawan yang ingin mengerjakan ujian Hard Comp di luar jadwal normal.')
@section('page-actions')
    <a href="{{ route('hard-comp.index') }}" class="btn-secondary btn-sm">Kembali ke Hard Competency</a>
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <div id="pesanHalaman" class="mb-3"></div>
        <div id="kontrolPermintaan"></div>
        <div class="overflow-x-auto">
        <table class="table-modern" style="width:100%">
            <thead>
                <tr>
                    <th>No</th><th>Karyawan</th><th>Tanggal</th><th>Jam Diminta</th>
                    <th>Alasan</th><th>Status</th><th>Catatan Admin</th><th class="w-32">Aksi</th>
                </tr>
            </thead>
            <tbody id="bodyPermintaan"></tbody>
        </table>
        </div>
        <div id="navPermintaan"></div>
    </div>
</div>

<!-- Modal Reject (catatan wajib) -->
<div class="modal" id="modalReject" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Tolak Permintaan</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <form id="formReject" class="space-y-4">
            <input type="hidden" id="reject_id" value="">
            <div>
                <label class="form-label">Alasan Penolakan</label>
                <textarea class="form-input" id="f_catatan_reject" rows="3" required></textarea>
            </div>
        </form>
        <div id="pesanReject" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-danger" onclick="kirimReject();">Tolak Permintaan</button>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const ROUTE = {
    data: "{{ route('hard-comp.permintaan-waktu.data') }}",
    base: "{{ url('/hard-comp/permintaan-waktu') }}",
};

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

function statusBadge(status){
    if(status === 'disetujui') return '<span class="badge-success">Disetujui</span>';
    if(status === 'ditolak') return '<span class="badge-danger">Ditolak</span>';
    return '<span class="badge-warning">Menunggu</span>';
}

const tabelPermintaan = pakTabel({
    body: 'bodyPermintaan',
    kontrol: 'kontrolPermintaan',
    navigasi: 'navPermintaan',
    kolom: 8,
    kosong: 'Belum ada permintaan waktu khusus',
    baris: function(p, i){
        var tr = document.createElement('tr');
        tr.innerHTML =
            '<td>'+(i+1)+'</td>' +
            '<td>'+escapeHtml(p.nama)+' ('+p.nik+')</td>' +
            '<td>'+p.tanggal+'</td>' +
            '<td>'+p.jam_mulai+' - '+p.jam_selesai+'</td>' +
            '<td class="max-w-xs truncate" title="'+escapeHtml(p.alasan)+'">'+escapeHtml(p.alasan)+'</td>' +
            '<td>'+statusBadge(p.status)+'</td>' +
            '<td>'+escapeHtml(p.catatan_admin || '-')+'</td>' +
            '<td></td>';

        var aksi = tr.querySelector('td:last-child');
        aksi.className = 'flex gap-1.5';
        if(p.status === 'menunggu'){
            var btnApprove = document.createElement('button');
            btnApprove.type = 'button';
            btnApprove.className = 'btn-success btn-sm';
            btnApprove.textContent = 'Setujui';
            btnApprove.onclick = function(){ approve(p.id); };

            var btnReject = document.createElement('button');
            btnReject.type = 'button';
            btnReject.className = 'btn-danger btn-sm';
            btnReject.textContent = 'Tolak';
            btnReject.onclick = function(){ bukaReject(p.id); };

            aksi.append(btnApprove, btnReject);
        } else {
            aksi.innerHTML = '<span class="text-muted text-xs">Sudah diproses'+(p.diproses_oleh_nama ? ' oleh '+escapeHtml(p.diproses_oleh_nama) : '')+'</span>';
        }
        return tr;
    },
});

function loadPermintaan(){
    fetch(ROUTE.data, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => { tabelPermintaan.set(res.pesan === 'berhasil' ? res.data : []); });
}

function approve(id){
    kosongkanPesan('pesanHalaman');
    pakKonfirmasi(
        'Setujui permintaan ini? Karyawan bisa mengerjakan ujian di luar jadwal normal, khusus pada tanggal & jam yang diminta.',
        function(){
            tanganiResponse(
                fetch(ROUTE.base + '/' + id + '/approve', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                    body: new URLSearchParams()
                }),
                'pesanHalaman',
                function(res){ loadPermintaan(); }
            );
        },
        { judul: 'Setujui Permintaan', labelSetuju: 'Ya, Setujui', gaya: 'btn-success' }
    );
}

function bukaReject(id){
    document.getElementById('formReject').reset();
    document.getElementById('reject_id').value = id;
    document.getElementById('pesanReject').innerHTML = '';
    pakModalOpen('modalReject');
}

function kirimReject(){
    kosongkanPesan('pesanReject');
    var id = document.getElementById('reject_id').value;
    var body = new URLSearchParams();
    body.append('catatan_admin', document.getElementById('f_catatan_reject').value);

    tanganiResponse(
        fetch(ROUTE.base + '/' + id + '/reject', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanReject',
        function(res){
            pakModalClose('modalReject');
            loadPermintaan();
        }
    );
}

document.addEventListener('DOMContentLoaded', loadPermintaan);
</script>
@endsection
