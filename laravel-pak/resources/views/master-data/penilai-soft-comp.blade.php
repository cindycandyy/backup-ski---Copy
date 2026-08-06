@extends('layouts.app')

@section('title', 'Assignment Soft Competency - PAK Laravel')

@section('page-title', 'Assignment Soft Competency')
@section('page-subtitle', 'Atur sampai 8 penilai per pegawai untuk penilaian Soft Competency (assignment saja -- form isi nilai belum tersedia).')
@section('page-actions')
    <a href="{{ route('master-data.index') }}" class="btn-secondary btn-sm">Kembali ke Master Data</a>
@endsection

@section('content')
<div class="card">
    <div class="card-header flex items-center justify-between">
        <span>Daftar Assignment</span>
        <button type="button" class="btn-success btn-sm" onclick="bukaTambah();">+ Tambah</button>
    </div>
    <div class="card-body">
        <div id="pesanHalaman" class="mb-3"></div>
        <div class="overflow-x-auto">
        <table class="table-modern" style="width:100%">
            <thead>
                <tr>
                    <th>No</th><th>Periode</th><th>Dept.</th><th>Yang Dinilai</th><th>Nama</th>
                    <th>Penilai 1</th><th>Penilai 2</th><th>Penilai 3</th><th>Penilai 4</th>
                    <th>Penilai 5</th><th>Penilai 6</th><th>Penilai 7</th><th>Penilai 8</th>
                    <th class="w-28">Aksi</th>
                </tr>
            </thead>
            <tbody id="bodyPenilai"></tbody>
        </table>
        </div>
    </div>
</div>

<!-- Modal Tambah/Edit -->
<div class="modal" id="modalPenilai" x-data="{ open: false }" x-show="open" x-transition.opacity>
  <div class="modal-dialog modal-lg">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Assignment Soft Competency</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <form id="formPenilai" class="space-y-4">
            <input type="hidden" id="penilai_id" value="">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="form-label">NIK Pegawai yang Dinilai</label>
                    <input class="form-input" id="f_nik" type="text" required>
                </div>
                <div>
                    <label class="form-label">Periode</label>
                    <input class="form-input" id="f_periode" type="number" value="{{ now()->year }}" required>
                </div>
            </div>
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">NIK Penilai (s.d. 8 orang, opsional)</div>
            <div class="grid grid-cols-2 gap-4">
                @for ($i = 1; $i <= 8; $i++)
                <div>
                    <label class="form-label">Penilai {{ $i }}</label>
                    <input class="form-input" id="f_penilai_{{ $i }}" type="text">
                </div>
                @endfor
            </div>
        </form>
        <div id="pesanPenilai" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-success" onclick="simpanPenilai();">Simpan</button>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const ROUTE = {
    data: "{{ route('master-data.penilai-soft-comp.data') }}",
    store: "{{ route('master-data.penilai-soft-comp.store') }}",
    base: "{{ url('/master-data/penilai-soft-comp') }}",
};

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

function loadPenilai(){
    fetch(ROUTE.data, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            var body = document.getElementById('bodyPenilai');
            body.innerHTML = '';
            if(res.pesan !== 'berhasil' || res.data.length === 0){
                body.innerHTML = '<tr><td colspan="14" class="text-center text-muted py-6">Belum ada assignment</td></tr>';
                return;
            }
            res.data.forEach(function(p, i){
                var tr = document.createElement('tr');
                var slotCells = '';
                for(var s = 1; s <= 8; s++){
                    slotCells += '<td>'+(p['penilai_'+s] || '-')+'</td>';
                }
                tr.innerHTML =
                    '<td>'+(i+1)+'</td>' +
                    '<td>'+p.periode+'</td>' +
                    '<td>'+escapeHtml(p.departemen)+'</td>' +
                    '<td>'+escapeHtml(p.nik)+'</td>' +
                    '<td>'+escapeHtml(p.nama)+'</td>' +
                    slotCells +
                    '<td></td>';
                var aksi = tr.querySelector('td:last-child');
                aksi.className = 'flex flex-wrap gap-2';
                var btnEdit = document.createElement('button');
                btnEdit.className = 'btn-primary btn-sm min-w-[90px]'; btnEdit.innerHTML = pakIcon(LucideIcons.Pencil) + ' Edit';
                btnEdit.onclick = function(){ bukaEdit(p); };
                var btnHapus = document.createElement('button');
                btnHapus.className = 'btn-danger btn-sm min-w-[90px]'; btnHapus.innerHTML = pakIcon(LucideIcons.Trash2) + ' Hapus';
                btnHapus.onclick = function(){ hapusPenilai(p.id); };
                aksi.append(btnEdit, btnHapus);
                body.appendChild(tr);
            });
        });
}

function bukaTambah(){
    document.getElementById('formPenilai').reset();
    document.getElementById('penilai_id').value = '';
    document.getElementById('pesanPenilai').innerHTML = '';
    pakModalOpen('modalPenilai');
}

function bukaEdit(p){
    document.getElementById('formPenilai').reset();
    document.getElementById('penilai_id').value = p.id;
    document.getElementById('pesanPenilai').innerHTML = '';
    document.getElementById('f_nik').value = p.nik;
    document.getElementById('f_periode').value = p.periode;
    for(var s = 1; s <= 8; s++){
        document.getElementById('f_penilai_'+s).value = p['penilai_'+s] || '';
    }
    pakModalOpen('modalPenilai');
}

function simpanPenilai(){
    kosongkanPesan('pesanPenilai');
    var id = document.getElementById('penilai_id').value;
    var body = new URLSearchParams();
    body.append('nik', document.getElementById('f_nik').value);
    body.append('periode', document.getElementById('f_periode').value);
    for(var s = 1; s <= 8; s++){
        body.append('penilai_'+s, document.getElementById('f_penilai_'+s).value);
    }

    var url = ROUTE.store;
    if(id){
        body.append('_method', 'PUT');
        url = ROUTE.base + '/' + id;
    }

    tanganiResponse(
        fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanPenilai',
        function(res){
            pakModalClose('modalPenilai');
            loadPenilai();
        }
    );
}

function hapusPenilai(id){
    if(!confirm('Yakin ingin menghapus assignment ini?')) return;
    kosongkanPesan('pesanHalaman');
    tanganiResponse(
        fetch(ROUTE.base + '/' + id, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' }
        }),
        'pesanHalaman',
        function(res){ loadPenilai(); }
    );
}

document.addEventListener('DOMContentLoaded', loadPenilai);
</script>
@endsection
