@extends('layouts.app')

@section('title', 'Assignment Penilai KPI SoftComp - PAK Laravel')

@section('page-title', 'Assignment Penilai KPI SoftComp')
@section('page-actions')
    <a href="{{ route('dashboard') }}" class="btn-secondary btn-sm">Kembali ke Dashboard</a>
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
            <thead><tr><th>No</th><th>Periode</th><th>Dept.</th><th>Yang Dinilai</th><th>Nama</th><th>Penilai</th><th>Approver</th><th class="w-28">Aksi</th></tr></thead>
            <tbody id="bodyMenilai"></tbody>
        </table>
        </div>
    </div>
</div>

<!-- Modal Tambah/Edit -->
<div class="modal" id="modalMenilai" x-data="{ open: false }" x-show="open" x-transition.opacity>
  <div class="modal-dialog">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Assignment Penilai</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <form id="formMenilai" class="space-y-4">
            <input type="hidden" id="menilai_id" value="">
            <div>
                <label class="form-label">NIK Pegawai yang Dinilai</label>
                <input class="form-input" id="f_nikmenilai" type="text" onkeyup="muatOpsiPenilai();" required>
            </div>
            <div>
                <label class="form-label">Periode</label>
                <input class="form-input" id="f_periode" type="number" value="{{ now()->year }}" required>
            </div>
            <div class="relative" x-data="pakDropdown('f_penilai', '-- Pilih Penilai --')" @click.outside="open = false">
                <label class="form-label">Penilai ke-1</label>
                <select class="sr-only" id="f_penilai" required>
                    <option value="">-- Pilih Penilai --</option>
                </select>
                <button type="button" class="form-select flex items-center justify-between" @click="toggle()">
                    <span :class="{ 'form-select-placeholder': !label }" x-text="label || placeholder"></span>
                </button>
                <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                    <template x-for="opt in options.filter(o => o.value !== '')" :key="opt.value">
                        <li class="dropdown-option" :class="{ active: opt.value === value }" @click="pilih(opt.value)" x-text="opt.text"></li>
                    </template>
                    <li x-show="options.filter(o => o.value !== '').length === 0" class="px-3 py-2 text-sm text-muted">Ketik NIK terlebih dahulu</li>
                </ul>
            </div>
            <div class="relative" x-data="pakDropdown('f_approver', '-- Pilih Approver --')" @click.outside="open = false">
                <label class="form-label">Penilai ke-2 / Approver (opsional)</label>
                <select class="sr-only" id="f_approver">
                    <option value="">-- Pilih Approver --</option>
                </select>
                <button type="button" class="form-select flex items-center justify-between" @click="toggle()">
                    <span :class="{ 'form-select-placeholder': !label }" x-text="label || placeholder"></span>
                </button>
                <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                    <template x-for="opt in options.filter(o => o.value !== '')" :key="opt.value">
                        <li class="dropdown-option" :class="{ active: opt.value === value }" @click="pilih(opt.value)" x-text="opt.text"></li>
                    </template>
                    <li x-show="options.filter(o => o.value !== '').length === 0" class="px-3 py-2 text-sm text-muted">Ketik NIK terlebih dahulu</li>
                </ul>
            </div>
        </form>
        <div id="pesanMenilai" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-success" onclick="simpanMenilai();">Simpan</button>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const ROUTE = {
    data: "{{ route('ski.menilai.data') }}",
    opsiPenilai: "{{ route('ski.menilai.opsi-penilai') }}",
    store: "{{ route('ski.menilai.store') }}",
    base: "{{ url('/ski/menilai') }}",
};

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

function loadMenilai(){
    fetch(ROUTE.data, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            var body = document.getElementById('bodyMenilai');
            body.innerHTML = '';
            if(res.pesan !== 'berhasil' || res.data.length === 0){
                body.innerHTML = '<tr><td colspan="8" class="text-center text-muted">Belum ada assignment</td></tr>';
                return;
            }
            res.data.forEach(function(m, i){
                var tr = document.createElement('tr');
                tr.innerHTML =
                    '<td>'+(i+1)+'</td>' +
                    '<td>'+m.periode+'</td>' +
                    '<td>'+escapeHtml(m.departemen)+'</td>' +
                    '<td>'+m.nikmenilai+'</td>' +
                    '<td>'+escapeHtml(m.nama)+'</td>' +
                    '<td>'+m.penilai+'</td>' +
                    '<td>'+(m.approver || 'Belum diatur')+'</td>' +
                    '<td></td>';
                var aksi = tr.querySelector('td:last-child');
                var btnHapus = document.createElement('button');
                btnHapus.className = 'btn-danger btn-aksi'; btnHapus.innerHTML = pakIcon(LucideIcons.Trash2) + ' Hapus';
                btnHapus.onclick = function(){ hapusMenilai(m.id); };
                aksi.appendChild(btnHapus);
                body.appendChild(tr);
            });
        });
}

function muatOpsiPenilai(){
    var nik = document.getElementById('f_nikmenilai').value.trim();
    if(!nik) return;
    fetch(ROUTE.opsiPenilai + '?nik=' + encodeURIComponent(nik), { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.status !== 'ok') return;
            ['f_penilai', 'f_approver'].forEach(function(id){
                var select = document.getElementById(id);
                var placeholder = select.options[0];
                select.innerHTML = '';
                select.appendChild(placeholder);
                res.data.forEach(function(o){
                    var opt = document.createElement('option');
                    opt.value = o.nik;
                    opt.textContent = o.nik + ' - ' + o.nama;
                    select.appendChild(opt);
                });
                pakDropdownSync(id);
            });
        });
}

function bukaTambah(){
    document.getElementById('formMenilai').reset();
    document.getElementById('menilai_id').value = '';
    document.getElementById('pesanMenilai').innerHTML = '';
    document.getElementById('f_penilai').innerHTML = '<option value="">-- Pilih Penilai --</option>';
    document.getElementById('f_approver').innerHTML = '<option value="">-- Pilih Approver --</option>';
    pakDropdownSync('f_penilai');
    pakDropdownSync('f_approver');
    pakModalOpen('modalMenilai');
}

function simpanMenilai(){
    kosongkanPesan('pesanMenilai');
    var body = new URLSearchParams();
    body.append('nikmenilai', document.getElementById('f_nikmenilai').value);
    body.append('periode', document.getElementById('f_periode').value);
    body.append('penilai', document.getElementById('f_penilai').value);
    body.append('approver', document.getElementById('f_approver').value);

    tanganiResponse(
        fetch(ROUTE.store, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanMenilai',
        function(res){
            pakModalClose('modalMenilai');
            loadMenilai();
        }
    );
}

function hapusMenilai(id){
    if(!confirm('Yakin ingin menghapus assignment ini?')) return;
    kosongkanPesan('pesanHalaman');
    tanganiResponse(
        fetch(ROUTE.base + '/' + id, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' }
        }),
        'pesanHalaman',
        function(res){ loadMenilai(); }
    );
}

document.addEventListener('DOMContentLoaded', loadMenilai);
</script>
@endsection
