@extends('layouts.app')

@section('title', 'Assignment Soft Comp - PAK Laravel')

@section('page-title', 'Assignment Soft Comp')
@section('page-subtitle', 'Atur sampai 8 penilai per pegawai untuk penilaian Soft Comp.')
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
        <div id="kontrolPenilai"></div>
        <div class="overflow-x-auto">
        <table class="table-modern">
            <thead>
                <tr>
                    <th>No</th><th>Periode</th><th>Dept.</th><th>Yang Dinilai</th>
                    <th>Penilai</th>
                    <th class="w-28">Aksi</th>
                </tr>
            </thead>
            <tbody id="bodyPenilai"></tbody>
        </table>
        </div>
        <div id="navPenilai"></div>
    </div>
</div>

<!-- Modal Tambah/Edit -->
<div class="modal" id="modalPenilai" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog modal-lg">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Assignment Soft Comp</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <form id="formPenilai" class="space-y-4">
            <input type="hidden" id="penilai_id" value="">
            <div class="grid grid-cols-2 gap-4">
                <div class="relative" x-data="pakDropdown('f_nik', '-- Pilih Pegawai --')" @click.outside="open = false">
                    <label class="form-label">Pegawai yang Dinilai</label>
                    <select class="sr-only" id="f_nik" required>
                        <option value="">-- Pilih Pegawai --</option>
                    </select>
                    <button type="button" class="form-select flex items-center justify-between" @click="toggle()">
                        <span :class="{ 'form-select-placeholder': !label }" x-text="label || placeholder"></span>
                    </button>
                    <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                        <li class="px-2 py-1.5" @click.stop><input type="text" x-model="cari" data-pak-dropdown-cari placeholder="Cari nama..." class="form-input !py-1 !text-sm" @keydown.stop></li>
                        <template x-for="opt in opsiTersaring" :key="opt.value">
                            <li class="dropdown-option" :class="{ active: opt.value === value }" @click="pilih(opt.value); onGantiNikDinilai(opt.value);" x-text="opt.text"></li>
                        </template>
                    </ul>
                </div>
                <div>
                    <label class="form-label">Periode</label>
                    <input class="form-input" id="f_periode" type="number" value="{{ now()->year }}" required>
                </div>
            </div>
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Penilai (s.d. 8 orang, opsional)</div>
            <p class="text-xs text-slate-500 -mt-2">Pilihan mengikuti relasi "kenal" (satu departemen otomatis, lintas departemen/direktorat butuh dicatat di <a href="{{ route('master-data.kenal-karyawan.index') }}" class="link" target="_blank">Relasi Kenal Karyawan</a>). Pilih pegawai yang dinilai dulu.</p>
            <div id="pesanEligible" class="text-xs text-amber-600"></div>
            <div class="grid grid-cols-2 gap-4">
                @for ($i = 1; $i <= 8; $i++)
                <div class="relative" x-data="pakDropdown('f_penilai_{{ $i }}', '-- Pilih Penilai {{ $i }} --')" @click.outside="open = false">
                    <label class="form-label">Penilai {{ $i }}</label>
                    <select class="sr-only" id="f_penilai_{{ $i }}">
                        <option value="">-- Pilih Penilai {{ $i }} --</option>
                    </select>
                    <button type="button" class="form-select flex items-center justify-between" @click="toggle()">
                        <span :class="{ 'form-select-placeholder': !label }" x-text="label || placeholder"></span>
                    </button>
                    <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                        <li class="px-2 py-1.5" @click.stop><input type="text" x-model="cari" data-pak-dropdown-cari placeholder="Cari nama..." class="form-input !py-1 !text-sm" @keydown.stop></li>
                        <template x-for="opt in opsiTersaring" :key="opt.value">
                            <li class="dropdown-option" :class="{ active: opt.value === value }" @click="pilih(opt.value)" x-text="opt.text"></li>
                        </template>
                        <li x-show="options.filter(o => o.value !== '').length === 0" class="px-3 py-2 text-sm text-muted">Pilih pegawai yang dinilai dulu</li>
                    </ul>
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
    karyawan: "{{ route('master-data.kenal-karyawan.opsi') }}",
    eligibleBase: "{{ url('/master-data/kenal-karyawan/eligible') }}",
};

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

const tabelPenilai = pakTabel({
    body: 'bodyPenilai',
    kontrol: 'kontrolPenilai',
    navigasi: 'navPenilai',
    kolom: 6,
    kosong: 'Belum ada assignment',
    baris: function(p, i){
        var tr = document.createElement('tr');
        var jumlah = (p.penilai || []).length;
        var badgeWarna = jumlah === 8 ? 'bg-emerald-50 text-emerald-700' : (jumlah === 0 ? 'bg-slate-100 text-slate-500' : 'bg-amber-50 text-amber-700');
        var chips = (p.penilai || []).map(function(o){
            return '<span class="inline-block px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 text-xs mr-1 mb-1">'+escapeHtml(o.nama)+'</span>';
        }).join('') || '<span class="text-xs text-slate-400 italic">Belum ada penilai</span>';

        tr.innerHTML =
            '<td>'+(i+1)+'</td>' +
            '<td>'+p.periode+'</td>' +
            '<td>'+escapeHtml(p.departemen)+'</td>' +
            '<td>'+escapeHtml(p.nama)+'<div class="text-xs text-slate-400">'+escapeHtml(p.nik)+'</div></td>' +
            '<td><div class="mb-1"><span class="inline-block px-2 py-0.5 rounded-full text-xs font-semibold '+badgeWarna+'">'+jumlah+'/8 terisi</span></div><div class="max-w-md">'+chips+'</div></td>' +
            '<td></td>';
        var aksi = tr.querySelector('td:last-child');
        aksi.className = 'flex gap-1';
        aksi.append(
            pakTombolIkon('edit', 'Edit', function(){ bukaEdit(p); }, 'Edit'),
            pakTombolIkon('hapus', 'Hapus', function(){ hapusPenilai(p.id); }, 'Hapus')
        );
        return tr;
    },
});

function loadPenilai(){
    fetch(ROUTE.data, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            tabelPenilai.set(res.pesan === 'berhasil' ? res.data : []);
        });
}

function isiSelectKaryawan(id, list, placeholder){
    var select = document.getElementById(id);
    var current = select.value;
    select.innerHTML = '<option value="">'+placeholder+'</option>';
    list.forEach(function(o){
        var opt = document.createElement('option');
        opt.value = o.nik;
        opt.textContent = o.nik + ' - ' + o.nama;
        select.appendChild(opt);
    });
    select.value = current;
    pakDropdownSync(id);
}

function muatOpsiDinilai(){
    return fetch(ROUTE.karyawan, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.pesan !== 'berhasil') return;
            isiSelectKaryawan('f_nik', res.karyawan, '-- Pilih Pegawai --');
        });
}

function onGantiNikDinilai(nik){
    for(var s = 1; s <= 8; s++){
        document.getElementById('f_penilai_'+s).value = '';
        pakDropdownSync('f_penilai_'+s);
    }
    document.getElementById('pesanEligible').innerHTML = '';

    if(!nik) return;

    fetch(ROUTE.eligibleBase + '/' + encodeURIComponent(nik), { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.pesan !== 'berhasil') return;
            for(var s = 1; s <= 8; s++){
                isiSelectKaryawan('f_penilai_'+s, res.eligible, '-- Pilih Penilai '+s+' --');
            }
            if(res.eligible.length === 0){
                document.getElementById('pesanEligible').innerHTML = 'Belum ada kandidat penilai eligible untuk pegawai ini. Tambahkan relasi kenal terlebih dahulu.';
            }
        });
}

function bukaTambah(){
    document.getElementById('formPenilai').reset();
    document.getElementById('penilai_id').value = '';
    document.getElementById('pesanPenilai').innerHTML = '';
    document.getElementById('pesanEligible').innerHTML = '';
    muatOpsiDinilai().then(function(){
        for(var s = 1; s <= 8; s++){ pakDropdownSync('f_penilai_'+s); }
        pakModalOpen('modalPenilai');
    });
}

function bukaEdit(p){
    document.getElementById('formPenilai').reset();
    document.getElementById('penilai_id').value = p.id;
    document.getElementById('pesanPenilai').innerHTML = '';
    document.getElementById('pesanEligible').innerHTML = '';
    document.getElementById('f_periode').value = p.periode;

    muatOpsiDinilai().then(function(){
        document.getElementById('f_nik').value = p.nik;
        pakDropdownSync('f_nik');

        fetch(ROUTE.eligibleBase + '/' + encodeURIComponent(p.nik), { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(res => {
                var daftar = res.pesan === 'berhasil' ? res.eligible.slice() : [];
                // pastikan penilai yang sudah ter-assign tetap muncul di dropdown walau (mis.) relasi kenal belum tercatat
                for(var s = 1; s <= 8; s++){
                    var nikTerpilih = p['penilai_'+s];
                    if(nikTerpilih && !daftar.some(function(o){ return o.nik === nikTerpilih; })){
                        daftar.push({ nik: nikTerpilih, nama: (p.penilai.find(function(o){ return o.nik === nikTerpilih; }) || {}).nama || nikTerpilih });
                    }
                }
                for(var s = 1; s <= 8; s++){
                    isiSelectKaryawan('f_penilai_'+s, daftar, '-- Pilih Penilai '+s+' --');
                    document.getElementById('f_penilai_'+s).value = p['penilai_'+s] || '';
                    pakDropdownSync('f_penilai_'+s);
                }
            });

        pakModalOpen('modalPenilai');
    });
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
    pakKonfirmasi('Yakin ingin menghapus assignment ini?', function(){
        kosongkanPesan('pesanHalaman');
        tanganiResponse(
            fetch(ROUTE.base + '/' + id, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' }
            }),
            'pesanHalaman',
            function(res){ loadPenilai(); },
            function(status){ if(status === 404) loadPenilai(); }
        );
    });
}

document.addEventListener('DOMContentLoaded', loadPenilai);
</script>
@endsection
