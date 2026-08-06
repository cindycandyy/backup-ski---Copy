@extends('layouts.app')

@section('title', 'Data Jabatan - PAK Laravel')

@section('page-title', 'Data Jabatan')
@section('page-actions')
    <a href="{{ route('master-data.index') }}" class="btn-secondary btn-sm">Kembali ke Master Data</a>
@endsection

@section('content')
<div class="card">
    <div class="card-header flex items-center justify-between">
        <span>Daftar Jabatan</span>
        <button type="button" class="btn-success btn-sm" onclick="bukaTambahJabatan();">+ Tambah Jabatan</button>
    </div>
    <div class="card-body">
        <div id="pesanHalaman" class="mb-3"></div>
        <div class="overflow-x-auto">
        <table class="table-modern" style="width:100%">
            <thead><tr><th>Departemen</th><th>Kode</th><th>Jabatan</th><th>Urutan Jenjang</th><th class="w-32">Aksi</th></tr></thead>
            <tbody id="bodyJabatan"></tbody>
        </table>
        </div>
        <p class="text-xs text-slate-500 mt-3">Urutan jenjang menentukan senioritas dalam departemen (angka lebih kecil = lebih senior) &mdash; dipakai sebagai indikator siapa berhak menilai siapa.</p>
    </div>
</div>

<!-- Modal Tambah/Edit Jabatan -->
<div class="modal" id="modalJabatan" x-data="{ open: false }" x-show="open" x-transition.opacity>
  <div class="modal-dialog">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900" id="judulModalJabatan">Tambah Jabatan</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <form id="formJabatan" class="space-y-4">
            <input type="hidden" id="jabatan_id" value="">
            <div class="relative" x-data="pakDropdown('f_departemen_id', '-- Pilih Departemen --')" @click.outside="open = false">
                <label class="form-label">Departemen</label>
                <select class="sr-only" id="f_departemen_id">
                    <option value="">-- Pilih Departemen --</option>
                    @foreach($departemenList as $dep)
                        <option value="{{ $dep->id }}">{{ $dep->nama }}</option>
                    @endforeach
                </select>
                <button type="button" class="form-select flex items-center justify-between" @click="toggle()">
                    <span :class="{ 'form-select-placeholder': !label }" x-text="label || placeholder"></span>
                </button>
                <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                    <template x-for="opt in options.filter(o => o.value !== '')" :key="opt.value">
                        <li class="dropdown-option" :class="{ active: opt.value === value }" @click="pilih(opt.value)" x-text="opt.text"></li>
                    </template>
                </ul>
            </div>
            <div>
                <label class="form-label">Atau Buat Departemen Baru</label>
                <input class="form-input" id="f_departemen_baru" type="text" placeholder="Kosongkan jika memilih departemen di atas">
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="form-label">Kode Jabatan</label>
                    <input class="form-input" id="f_kode" type="text" placeholder="Contoh: 1.1" required>
                </div>
                <div>
                    <label class="form-label">Urutan Jenjang</label>
                    <input class="form-input" id="f_urutan" type="number" min="1" placeholder="1 = tertinggi" required>
                </div>
            </div>
            <div>
                <label class="form-label">Nama Jabatan</label>
                <input class="form-input" id="f_nama" type="text" required>
            </div>
        </form>
        <div id="pesanJabatan" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-success" onclick="simpanJabatan();">Simpan</button>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const ROUTE = {
    data: "{{ route('master-data.jabatan.data') }}",
    store: "{{ route('master-data.jabatan.store') }}",
    base: "{{ url('/master-data/jabatan') }}",
};

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

function loadJabatan(){
    fetch(ROUTE.data, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            var body = document.getElementById('bodyJabatan');
            body.innerHTML = '';
            if(res.pesan !== 'berhasil' || res.data.length === 0){
                body.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-6">Belum ada data jabatan</td></tr>';
                return;
            }
            res.data.forEach(function(j){
                var tr = document.createElement('tr');
                tr.innerHTML =
                    '<td>'+escapeHtml(j.departemen)+'</td>' +
                    '<td>'+escapeHtml(j.kode)+'</td>' +
                    '<td>'+escapeHtml(j.nama)+'</td>' +
                    '<td>'+j.urutan+'</td>' +
                    '<td></td>';
                var aksi = tr.querySelector('td:last-child');
                aksi.className = 'flex flex-wrap gap-2';
                var btnEdit = document.createElement('button');
                btnEdit.className = 'btn-primary btn-sm min-w-[90px]'; btnEdit.innerHTML = pakIcon(LucideIcons.Pencil) + ' Edit';
                btnEdit.onclick = function(){ bukaEditJabatan(j); };
                var btnHapus = document.createElement('button');
                btnHapus.className = 'btn-danger btn-sm min-w-[90px]'; btnHapus.innerHTML = pakIcon(LucideIcons.Trash2) + ' Hapus';
                btnHapus.onclick = function(){ hapusJabatan(j.id); };
                aksi.append(btnEdit, btnHapus);
                body.appendChild(tr);
            });
        });
}

function bukaTambahJabatan(){
    document.getElementById('formJabatan').reset();
    document.getElementById('jabatan_id').value = '';
    document.getElementById('judulModalJabatan').textContent = 'Tambah Jabatan';
    document.getElementById('pesanJabatan').innerHTML = '';
    pakDropdownSync('f_departemen_id');
    pakModalOpen('modalJabatan');
}

function bukaEditJabatan(j){
    document.getElementById('formJabatan').reset();
    document.getElementById('jabatan_id').value = j.id;
    document.getElementById('judulModalJabatan').textContent = 'Edit Jabatan';
    document.getElementById('pesanJabatan').innerHTML = '';
    document.getElementById('f_departemen_id').value = j.departemen_id;
    pakDropdownSync('f_departemen_id');
    document.getElementById('f_kode').value = j.kode;
    document.getElementById('f_urutan').value = j.urutan;
    document.getElementById('f_nama').value = j.nama;
    pakModalOpen('modalJabatan');
}

function simpanJabatan(){
    kosongkanPesan('pesanJabatan');
    var id = document.getElementById('jabatan_id').value;
    var body = new URLSearchParams();
    body.append('departemen_id', document.getElementById('f_departemen_id').value);
    body.append('departemen_baru', document.getElementById('f_departemen_baru').value);
    body.append('kode', document.getElementById('f_kode').value);
    body.append('urutan', document.getElementById('f_urutan').value);
    body.append('nama', document.getElementById('f_nama').value);

    var url = ROUTE.store;
    var method = 'POST';
    if(id){
        body.append('_method', 'PUT');
        url = ROUTE.base + '/' + id;
    }

    tanganiResponse(
        fetch(url, {
            method: method,
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanJabatan',
        function(res){
            pakModalClose('modalJabatan');
            loadJabatan();
        }
    );
}

function hapusJabatan(id){
    if(!confirm('Yakin ingin menghapus jabatan ini?')) return;
    kosongkanPesan('pesanHalaman');
    tanganiResponse(
        fetch(ROUTE.base + '/' + id, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' }
        }),
        'pesanHalaman',
        function(res){ loadJabatan(); }
    );
}

document.addEventListener('DOMContentLoaded', loadJabatan);
</script>
@endsection
