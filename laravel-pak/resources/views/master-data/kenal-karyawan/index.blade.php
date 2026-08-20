@extends('layouts.app')

@section('title', 'Relasi Kenal Karyawan - PAK Laravel')

@section('page-title', 'Relasi Kenal Karyawan')
@section('page-subtitle', 'Catat pasangan karyawan yang kenal lintas departemen/direktorat, syarat jadi penilai Soft Comp satu sama lain. Karyawan satu departemen otomatis eligible tanpa perlu dicatat di sini.')
@section('page-actions')
    <a href="{{ route('master-data.index') }}" class="btn-secondary btn-sm">Kembali ke Master Data</a>
    <button type="button" class="btn-success btn-sm" onclick="bukaTambah();">+ Tambah</button>
@endsection

@section('content')
<div class="card mb-6">
    <div class="card-header">Cek: Siapa Bisa Menilai Siapa</div>
    <div class="card-body">
        <p class="text-sm text-slate-500 mb-3">Pilih pegawai untuk melihat daftar kandidat penilai yang eligible (satu departemen otomatis, lintas departemen/direktorat mengikuti relasi kenal di bawah).</p>
        <div class="relative max-w-md" x-data="pakDropdown('f_cek_nik', '-- Pilih Pegawai --')" @click.outside="open = false">
            <select class="sr-only" id="f_cek_nik">
                <option value="">-- Pilih Pegawai --</option>
            </select>
            <button type="button" class="form-select flex items-center justify-between" @click="toggle()">
                <span :class="{ 'form-select-placeholder': !label }" x-text="label || placeholder"></span>
            </button>
            <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                <template x-for="opt in options.filter(o => o.value !== '')" :key="opt.value">
                    <li class="dropdown-option" :class="{ active: opt.value === value }" @click="pilih(opt.value); cekEligible(opt.value);" x-text="opt.text"></li>
                </template>
            </ul>
        </div>
        <div id="hasilCekEligible" class="mt-4"></div>
    </div>
</div>

<div class="card">
    <div class="card-header">Relasi Kenal Tercatat (Lintas Departemen/Direktorat)</div>
    <div class="card-body">
        <div id="pesanHalaman" class="mb-3"></div>
        <div id="kontrolKenal"></div>
        <div class="overflow-x-auto">
        <table class="table-modern" style="width:100%">
            <thead><tr><th>No</th><th>Karyawan A</th><th>Karyawan B</th><th class="w-20">Aksi</th></tr></thead>
            <tbody id="bodyKenal"></tbody>
        </table>
        </div>
        <div id="navKenal"></div>
    </div>
</div>

<!-- Modal Tambah -->
<div class="modal" id="modalKenal" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Tambah Relasi Kenal</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <form id="formKenal" class="space-y-4">
            <div class="relative" x-data="pakDropdown('f_nik_a', '-- Pilih Karyawan A --')" @click.outside="open = false">
                <label class="form-label">Karyawan A</label>
                <select class="sr-only" id="f_nik_a" required>
                    <option value="">-- Pilih Karyawan A --</option>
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
            <div class="relative" x-data="pakDropdown('f_nik_b', '-- Pilih Karyawan B --')" @click.outside="open = false">
                <label class="form-label">Karyawan B</label>
                <select class="sr-only" id="f_nik_b" required>
                    <option value="">-- Pilih Karyawan B --</option>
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
        </form>
        <div id="pesanKenal" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-success" onclick="simpanKenal();">Simpan</button>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const ROUTE = {
    data: "{{ route('master-data.kenal-karyawan.data') }}",
    opsi: "{{ route('master-data.kenal-karyawan.opsi') }}",
    store: "{{ route('master-data.kenal-karyawan.store') }}",
    base: "{{ url('/master-data/kenal-karyawan') }}",
    eligibleBase: "{{ url('/master-data/kenal-karyawan/eligible') }}",
};

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

const tabelKenal = pakTabel({
    body: 'bodyKenal',
    kontrol: 'kontrolKenal',
    navigasi: 'navKenal',
    kolom: 4,
    kosong: 'Belum ada relasi kenal tercatat',
    baris: function(k, i){
        var tr = document.createElement('tr');
        tr.innerHTML =
            '<td>'+(i+1)+'</td>' +
            '<td>'+escapeHtml(k.nama_a)+' ('+k.nik_a+') &mdash; '+escapeHtml(k.departemen_a)+'</td>' +
            '<td>'+escapeHtml(k.nama_b)+' ('+k.nik_b+') &mdash; '+escapeHtml(k.departemen_b)+'</td>' +
            '<td></td>';
        var aksi = tr.querySelector('td:last-child');
        aksi.className = 'flex gap-1';
        aksi.appendChild(pakTombolIkon('hapus', 'Hapus', function(){ hapusKenal(k.id); }));
        return tr;
    },
});

function loadKenal(){
    fetch(ROUTE.data, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => { tabelKenal.set(res.pesan === 'berhasil' ? res.data : []); });
}

function muatOpsi(){
    return fetch(ROUTE.opsi, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.status !== 'ok') return;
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
            isiSelect('f_nik_a', res.karyawan, '-- Pilih Karyawan A --');
            isiSelect('f_nik_b', res.karyawan, '-- Pilih Karyawan B --');
        });
}

function bukaTambah(){
    document.getElementById('formKenal').reset();
    document.getElementById('pesanKenal').innerHTML = '';
    muatOpsi().then(function(){
        pakModalOpen('modalKenal');
    });
}

function simpanKenal(){
    kosongkanPesan('pesanKenal');
    var body = new URLSearchParams();
    body.append('nik_a', document.getElementById('f_nik_a').value);
    body.append('nik_b', document.getElementById('f_nik_b').value);

    tanganiResponse(
        fetch(ROUTE.store, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanKenal',
        function(res){
            pakModalClose('modalKenal');
            loadKenal();
        }
    );
}

function hapusKenal(id){
    pakKonfirmasi('Yakin ingin menghapus relasi kenal ini?', function(){
        kosongkanPesan('pesanHalaman');
        tanganiResponse(
            fetch(ROUTE.base + '/' + id, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' }
            }),
            'pesanHalaman',
            function(res){ loadKenal(); },
            function(status){ if(status === 404) loadKenal(); }
        );
    });
}

function muatOpsiCek(){
    return fetch(ROUTE.opsi, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.status !== 'ok') return;
            var select = document.getElementById('f_cek_nik');
            select.innerHTML = '<option value="">-- Pilih Pegawai --</option>';
            res.karyawan.forEach(function(o){
                var opt = document.createElement('option');
                opt.value = o.nik;
                opt.textContent = o.nik + ' - ' + o.nama;
                select.appendChild(opt);
            });
            pakDropdownSync('f_cek_nik');
        });
}

function cekEligible(nik){
    var hasil = document.getElementById('hasilCekEligible');
    hasil.innerHTML = '';
    if(!nik) return;

    fetch(ROUTE.eligibleBase + '/' + encodeURIComponent(nik), { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.status !== 'ok'){ hasil.innerHTML = '<p class="text-sm text-red-600">Pegawai tidak ditemukan.</p>'; return; }
            if(res.eligible.length === 0){
                hasil.innerHTML = '<p class="text-sm text-amber-600">'+escapeHtml(res.nama)+' ('+res.nik+') belum punya kandidat penilai eligible. Tambahkan relasi kenal di bawah.</p>';
                return;
            }
            var list = res.eligible.map(function(o){
                return '<li class="py-1.5 px-3 border-b border-slate-100 last:border-0">'+escapeHtml(o.nama)+' ('+o.nik+') &mdash; '+escapeHtml(o.departemen || '-')+'</li>';
            }).join('');
            hasil.innerHTML =
                '<p class="text-sm font-semibold text-slate-700 mb-2">'+res.eligible.length+' kandidat penilai eligible untuk '+escapeHtml(res.nama)+' ('+res.nik+'):</p>' +
                '<ul class="border border-slate-200 rounded-lg max-h-72 overflow-y-auto">'+list+'</ul>';
        });
}

document.addEventListener('DOMContentLoaded', function(){
    loadKenal();
    muatOpsiCek();
});
</script>
@endsection
