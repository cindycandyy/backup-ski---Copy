@extends('layouts.app')

@section('title', 'Assignment Atasan-Karyawan - PAK Laravel')

@section('page-title', 'Assignment Atasan-Karyawan')
@section('page-subtitle', 'Atur siapa jadi atasan siapa untuk approval KPI Individu per periode.')
@section('page-actions')
    <a href="{{ route('master-data.index') }}" class="btn-secondary btn-sm">Kembali ke Master Data</a>
    <button type="button" class="btn-success btn-sm" onclick="bukaTambah();">+ Tambah</button>
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <div id="pesanHalaman" class="mb-3"></div>
        <div id="kontrolAssignment"></div>
        <div class="overflow-x-auto">
        <table class="table-modern" style="width:100%">
            <thead><tr><th>No</th><th>Periode</th><th>Dept.</th><th>Karyawan</th><th>Atasan</th><th class="w-20">Aksi</th></tr></thead>
            <tbody id="bodyAssignment"></tbody>
        </table>
        </div>
        <div id="navAssignment"></div>
    </div>
</div>

<!-- Modal Tambah/Edit -->
<div class="modal" id="modalAssignment" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900" id="judulModalAssignment">Tambah Assignment</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <form id="formAssignment" class="space-y-4">
            <input type="hidden" id="assignment_id" value="">
            <div>
                <label class="form-label">Periode</label>
                <input class="form-input" id="f_periode" type="number" value="{{ now()->year }}" required>
            </div>
            <div class="relative" x-data="pakDropdown('f_karyawan_nik', '-- Pilih Karyawan --')" @click.outside="open = false">
                <label class="form-label">Karyawan</label>
                <select class="sr-only" id="f_karyawan_nik" required>
                    <option value="">-- Pilih Karyawan --</option>
                </select>
                <button type="button" class="form-select flex items-center justify-between" @click="toggle()">
                    <span :class="{ 'form-select-placeholder': !label }" x-text="label || placeholder"></span>
                </button>
                <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                    <li class="px-2 py-1.5" @click.stop><input type="text" x-model="cari" data-pak-dropdown-cari placeholder="Cari nama..." class="form-input !py-1 !text-sm" @keydown.stop></li>
                    <template x-for="opt in opsiTersaring" :key="opt.value">
                        <li class="dropdown-option" :class="{ active: opt.value === value }" @click="pilih(opt.value)" x-text="opt.text"></li>
                    </template>
                </ul>
            </div>
            <div class="relative" x-data="pakDropdown('f_atasan_nik', '-- Pilih Atasan --')" @click.outside="open = false">
                <label class="form-label">Atasan</label>
                <select class="sr-only" id="f_atasan_nik" required>
                    <option value="">-- Pilih Atasan --</option>
                </select>
                <button type="button" class="form-select flex items-center justify-between" @click="toggle()">
                    <span :class="{ 'form-select-placeholder': !label }" x-text="label || placeholder"></span>
                </button>
                <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                    <li class="px-2 py-1.5" @click.stop><input type="text" x-model="cari" data-pak-dropdown-cari placeholder="Cari nama..." class="form-input !py-1 !text-sm" @keydown.stop></li>
                    <template x-for="opt in opsiTersaring" :key="opt.value">
                        <li class="dropdown-option" :class="{ active: opt.value === value }" @click="pilih(opt.value)" x-text="opt.text"></li>
                    </template>
                    <li x-show="options.filter(o => o.value !== '').length === 0" class="px-3 py-2 text-sm text-muted">Belum ada user dengan akses Atasan</li>
                </ul>
            </div>
        </form>
        <div id="pesanAssignment" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-success" onclick="simpanAssignment();">Simpan</button>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const ROUTE = {
    data: "{{ route('master-data.atasan-karyawan.data') }}",
    opsi: "{{ route('master-data.atasan-karyawan.opsi') }}",
    store: "{{ route('master-data.atasan-karyawan.store') }}",
    base: "{{ url('/master-data/atasan-karyawan') }}",
};

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

const tabelAssignment = pakTabel({
    body: 'bodyAssignment',
    kontrol: 'kontrolAssignment',
    navigasi: 'navAssignment',
    kolom: 6,
    kosong: 'Belum ada assignment',
    baris: function(a, i){
        var tr = document.createElement('tr');
        tr.innerHTML =
            '<td>'+(i+1)+'</td>' +
            '<td>'+a.periode+'</td>' +
            '<td>'+escapeHtml(a.departemen)+'</td>' +
            '<td>'+escapeHtml(a.karyawan_nama)+' ('+a.karyawan_nik+')</td>' +
            '<td>'+escapeHtml(a.atasan_nama)+' ('+a.atasan_nik+')</td>' +
            '<td></td>';
        var aksi = tr.querySelector('td:last-child');
        aksi.className = 'flex gap-1';
        aksi.appendChild(pakTombolIkon('hapus', 'Hapus', function(){ hapusAssignment(a.id); }));
        return tr;
    },
});

function loadAssignment(){
    fetch(ROUTE.data, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => { tabelAssignment.set(res.pesan === 'berhasil' ? res.data : []); });
}

function muatOpsi(){
    return fetch(ROUTE.opsi, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.pesan !== 'berhasil') return;
            var isiSelect = function(id, list, placeholder){
                var select = document.getElementById(id);
                select.innerHTML = '<option value="">'+placeholder+'</option>';
                list.forEach(function(o){
                    var opt = document.createElement('option');
                    opt.value = o.nik;
                    opt.textContent = o.nik + ' - ' + o.nama;
                    select.appendChild(opt);
                });
                pakDropdownSync(id);
            };
            isiSelect('f_karyawan_nik', res.karyawan, '-- Pilih Karyawan --');
            isiSelect('f_atasan_nik', res.atasan, '-- Pilih Atasan --');
        });
}

function bukaTambah(){
    document.getElementById('formAssignment').reset();
    document.getElementById('assignment_id').value = '';
    document.getElementById('judulModalAssignment').textContent = 'Tambah Assignment';
    document.getElementById('pesanAssignment').innerHTML = '';
    muatOpsi().then(function(){
        pakModalOpen('modalAssignment');
    });
}

function simpanAssignment(){
    kosongkanPesan('pesanAssignment');
    var id = document.getElementById('assignment_id').value;
    var body = new URLSearchParams();
    body.append('karyawan_nik', document.getElementById('f_karyawan_nik').value);
    body.append('atasan_nik', document.getElementById('f_atasan_nik').value);
    body.append('periode', document.getElementById('f_periode').value);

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
        'pesanAssignment',
        function(res){
            pakModalClose('modalAssignment');
            loadAssignment();
        }
    );
}

function hapusAssignment(id){
    pakKonfirmasi('Yakin ingin menghapus assignment ini?', function(){
        kosongkanPesan('pesanHalaman');
        tanganiResponse(
            fetch(ROUTE.base + '/' + id, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' }
            }),
            'pesanHalaman',
            function(res){ loadAssignment(); },
            function(status){ if(status === 404) loadAssignment(); }
        );
    });
}

document.addEventListener('DOMContentLoaded', loadAssignment);
</script>
@endsection
