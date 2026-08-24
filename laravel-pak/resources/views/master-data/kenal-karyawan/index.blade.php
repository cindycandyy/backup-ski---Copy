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
        <p class="text-sm text-slate-500 mb-3">Pilih pegawai untuk melihat daftar kandidat penilai, dikelompokkan Atasan &rarr; Rekan Departemen &rarr; Rekan Lintas Departemen (1 Direktorat). Badge <span class="badge-success">Sudah Ditugaskan</span> menandai yang benar-benar jadi penilai di periode aktif, bukan cuma eligible.</p>
        <div class="relative max-w-md" x-data="pakDropdown('f_cek_nik', '-- Pilih Pegawai --')" @click.outside="open = false">
            <select class="sr-only" id="f_cek_nik">
                <option value="">-- Pilih Pegawai --</option>
            </select>
            <button type="button" class="form-select flex items-center justify-between" @click="toggle()">
                <span :class="{ 'form-select-placeholder': !label }" x-text="label || placeholder"></span>
            </button>
            <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                <li class="px-2 py-1.5" @click.stop><input type="text" x-model="cari" data-pak-dropdown-cari placeholder="Cari nama..." class="form-input !py-1 !text-sm" @keydown.stop></li>
                <template x-for="opt in opsiTersaring" :key="opt.value">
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
                    <li class="px-2 py-1.5" @click.stop><input type="text" x-model="cari" data-pak-dropdown-cari placeholder="Cari nama..." class="form-input !py-1 !text-sm" @keydown.stop></li>
                    <template x-for="opt in opsiTersaring" :key="opt.value">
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
                    <li class="px-2 py-1.5" @click.stop><input type="text" x-model="cari" data-pak-dropdown-cari placeholder="Cari nama..." class="form-input !py-1 !text-sm" @keydown.stop></li>
                    <template x-for="opt in opsiTersaring" :key="opt.value">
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
    ringkasanBase: "{{ url('/master-data/kenal-karyawan/ringkasan') }}",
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
            if(res.pesan !== 'berhasil') return;
            var isiSelect = function(id, list, placeholder){
                var select = document.getElementById(id);
                select.innerHTML = '<option value="">'+placeholder+'</option>';
                list.forEach(function(o){
                    var opt = document.createElement('option');
                    opt.value = o.nik;
                    opt.textContent = o.nama + ' (' + o.nik + ')';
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
            if(res.pesan !== 'berhasil') return;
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

function barisNama(o){
    return '<li class="py-1.5 px-3 border-b border-slate-100 last:border-0">' +
        '<span class="text-slate-800">'+escapeHtml(o.nama)+'</span> ' +
        '<span class="text-slate-400 text-xs">('+o.nik+') &mdash; '+escapeHtml(o.departemen || '-')+'</span>' +
        '</li>';
}

// Gabung 3 kategori jadi 1 daftar "Kandidat Lainnya" per grup, supaya tidak makin banyak
// kotak kecil terpisah -- yang penting user tahu asal kategorinya, bukan tiap orang perlu
// badge sendiri (24 badge identik cuma jadi noise, sudah dikomplain user).
function kelompokHtml(judul, list, tampilkanKosong){
    var jumlah = list.length;
    if(jumlah === 0){
        if(!tampilkanKosong) return '';
        return '<div class="mb-3"><p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">'+judul+'</p>' +
            '<p class="text-sm text-slate-400 italic px-1">Tidak ada.</p></div>';
    }
    var items = list.map(barisNama).join('');
    return '<div class="mb-3">' +
        '<p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">'+judul+' <span class="font-normal normal-case">('+jumlah+')</span></p>' +
        '<ul class="border border-slate-200 rounded-lg max-h-40 overflow-y-auto">'+items+'</ul>' +
        '</div>';
}

function cekEligible(nik){
    var hasil = document.getElementById('hasilCekEligible');
    hasil.innerHTML = '';
    if(!nik) return;

    fetch(ROUTE.ringkasanBase + '/' + encodeURIComponent(nik), { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.pesan !== 'berhasil'){ hasil.innerHTML = '<p class="text-sm text-red-600">'+(res.error || 'Pegawai tidak ditemukan.')+'</p>'; return; }

            var semua = res.atasan.concat(res.satu_departemen, res.lintas_departemen);
            var ditugaskan = semua.filter(function(o){ return o.sudah_diassign; });
            var eligibleSaja = {
                atasan: res.atasan.filter(function(o){ return !o.sudah_diassign; }),
                satu_departemen: res.satu_departemen.filter(function(o){ return !o.sudah_diassign; }),
                lintas_departemen: res.lintas_departemen.filter(function(o){ return !o.sudah_diassign; }),
            };

            var header = '<div class="flex items-center justify-between mb-3">' +
                '<p class="text-sm font-semibold text-slate-900">' +
                    escapeHtml(res.nama)+' <span class="font-normal text-slate-400">('+res.nik+')</span> &mdash; '+escapeHtml(res.departemen || '-') +
                    (res.direktorat ? ' &mdash; '+escapeHtml(res.direktorat) : '') +
                '</p>' +
                '<span class="badge-'+(ditugaskan.length >= 8 ? 'success' : 'secondary')+' text-xs">'+ditugaskan.length+'/8 slot penilai terisi &mdash; periode '+res.periode+'</span>' +
                '</div>';

            var bagianDitugaskan = '<div class="mb-4"><p class="text-sm font-semibold text-teal-700 mb-1">Penilai Aktif ('+ditugaskan.length+')</p>' +
                (ditugaskan.length > 0
                    ? '<ul class="border border-teal-200 bg-teal-50/50 rounded-lg max-h-48 overflow-y-auto">'+ditugaskan.map(barisNama).join('')+'</ul>'
                    : '<p class="text-sm text-slate-400 italic px-1">Belum ada penilai ditugaskan untuk periode ini.</p>');
            bagianDitugaskan += '</div>';

            var bagianEligible = '<details class="group"><summary class="text-sm font-semibold text-slate-500 cursor-pointer select-none mb-2">' +
                'Kandidat Lainnya (belum ditugaskan) <span class="text-slate-400 font-normal">&mdash; klik untuk lihat</span></summary>' +
                '<div class="pl-1">' +
                kelompokHtml('Atasan', eligibleSaja.atasan, true) +
                kelompokHtml('Rekan Departemen', eligibleSaja.satu_departemen, true) +
                kelompokHtml('Rekan Lintas Departemen (1 Direktorat)', eligibleSaja.lintas_departemen, true) +
                '</div></details>';

            hasil.innerHTML = header + bagianDitugaskan + bagianEligible;
        });
}

document.addEventListener('DOMContentLoaded', function(){
    loadKenal();
    muatOpsiCek();
});
</script>
@endsection
