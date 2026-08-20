@extends('layouts.app')

@section('title', 'Soal & Kategori Soft Comp - PAK Laravel')

@section('page-title', 'Soal & Kategori Soft Comp')
@section('page-actions')
    <a href="{{ route('soft-comp.index') }}" class="btn-secondary btn-sm">Kembali ke Soft Comp</a>
    {{-- Label & aksi mengikuti tab aktif; pakai $store karena section ini di luar card-body. --}}
    <button type="button" class="btn-success btn-sm"
            @click="$store.tabSoftComp.aktif === 'soal' ? bukaTambahSoal() : bukaTambahTipe()"
            x-text="$store.tabSoftComp.aktif === 'soal' ? '+ Tambah Soal' : '+ Tambah Kategori'">+ Tambah Soal</button>
@endsection

@section('content')
<div class="card">
    <div class="card-body" x-data>
        <div id="pesanHalaman" class="mb-3"></div>

        <ul class="flex gap-1 border-b border-slate-200 mb-4" role="tablist">
            <li class="nav-item">
                <a href="#" @click.prevent="$store.tabSoftComp.aktif = 'soal'"
                   :class="$store.tabSoftComp.aktif === 'soal' ? 'border-teal-600 text-teal-600' : 'border-transparent text-slate-500 hover:text-slate-700'"
                   class="inline-block px-4 py-2.5 text-sm font-semibold border-b-2 cursor-pointer">Soal</a>
            </li>
            <li class="nav-item">
                <a href="#" @click.prevent="$store.tabSoftComp.aktif = 'kategori'"
                   :class="$store.tabSoftComp.aktif === 'kategori' ? 'border-teal-600 text-teal-600' : 'border-transparent text-slate-500 hover:text-slate-700'"
                   class="inline-block px-4 py-2.5 text-sm font-semibold border-b-2 cursor-pointer">Kategori</a>
            </li>
        </ul>

        {{-- Tab Soal --}}
        <div x-show="$store.tabSoftComp.aktif === 'soal'">
            <div id="kontrolSoal"></div>
            <div id="bodySoal" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3"></div>
            <div id="navSoal"></div>
        </div>

        {{-- Tab Kategori --}}
        <div x-show="$store.tabSoftComp.aktif === 'kategori'" x-cloak>
            <div id="kontrolTipe"></div>
            <div class="overflow-x-auto">
            <table class="table-modern" style="width:100%">
                <thead><tr><th>No</th><th>Kategori</th><th>Urutan</th><th>Jumlah Soal</th><th class="w-24">Aksi</th></tr></thead>
                <tbody id="bodyTipe"></tbody>
            </table>
            </div>
            <div id="navTipe"></div>
            <p class="text-xs text-slate-500 mt-3">Soal berkategori <strong>Kompetensi Inti</strong> otomatis tercentang untuk semua jabatan saat menyusun Standar Soft Comp.</p>
        </div>
    </div>
</div>

<!-- Modal Tambah/Edit Soal -->
<div class="modal" id="modalSoal" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog modal-lg">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900" id="judulModalSoal">Tambah Soal</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <form id="formSoal" class="space-y-4">
            <input type="hidden" id="soal_id" value="">
            <div>
                <label class="form-label">Nama Kompetensi</label>
                <input class="form-input" id="f_kompetensi" type="text" placeholder="Contoh: Stakeholder Satisfaction (SS)" required>
                <p class="text-xs text-slate-500 mt-1">Nama singkat yang tampil di tabel Standar Soft Comp.</p>
            </div>
            <div class="relative" x-data="pakDropdown('f_tipe_soft_comp_id', '-- Pilih Kategori --')" @click.outside="open = false">
                <label class="form-label">Kategori</label>
                <select class="sr-only" id="f_tipe_soft_comp_id" required>
                    <option value="">-- Pilih Kategori --</option>
                    @foreach($tipeList as $tipe)
                        <option value="{{ $tipe->id }}">{{ $tipe->nama }}</option>
                    @endforeach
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
            <div>
                <label class="form-label">Teks Pertanyaan</label>
                <textarea class="form-input" id="f_deskripsi" rows="4" placeholder="Pertanyaan lengkap yang dibaca penilai" required></textarea>
            </div>
            <div>
                <label class="form-label">Urutan Tampil</label>
                <input class="form-input" id="f_urutan" type="number" min="1" value="1">
            </div>

            {{-- Pilihan jawaban digabung di sini (dulu modal terpisah): satu soal beserta
                 opsi jawabannya adalah satu objek yang sama, jadi cukup satu pintu masuk. --}}
            <div class="pt-4 border-t border-slate-200">
                <h6 class="font-semibold text-slate-900 mb-1">Pilihan Jawaban</h6>
                <p class="text-xs text-slate-500 mb-3">Enam pilihan skala yang dibaca penilai, dari nilai tertinggi ke terendah.</p>
                <div class="space-y-3">
                    @foreach([5 => 'Bobot 5 (tertinggi)', 4 => 'Bobot 4', 3 => 'Bobot 3', 2 => 'Bobot 2', 1 => 'Bobot 1', 0 => 'Bobot 0 (terendah)'] as $bobot => $labelBobot)
                    <div>
                        <label class="form-label">{{ $labelBobot }}</label>
                        <input class="form-input" id="f_jawab_{{ $bobot }}" type="text" required>
                    </div>
                    @endforeach
                </div>
            </div>
        </form>
        <div id="pesanSoal" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-success" onclick="simpanSoal();">Simpan</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Tambah/Edit Kategori -->
<div class="modal" id="modalTipe" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900" id="judulModalTipe">Tambah Kategori</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <form id="formTipe" class="space-y-4">
            <input type="hidden" id="tipe_id" value="">
            <div>
                <label class="form-label">Nama Kategori</label>
                <input class="form-input" id="ft_nama" type="text" placeholder="Contoh: Kompetensi Inti" required>
            </div>
            <div>
                <label class="form-label">Urutan Tampil</label>
                <input class="form-input" id="ft_urutan" type="number" min="1" value="1">
            </div>
        </form>
        <div id="pesanTipe" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-success" onclick="simpanTipe();">Simpan</button>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const ROUTE_SOAL = {
    data: "{{ route('soft-comp.master-soal.data') }}",
    store: "{{ route('soft-comp.master-soal.store') }}",
    base: "{{ url('/soft-comp/master-soal') }}",
};
const ROUTE_TIPE = {
    data: "{{ route('soft-comp.master-soal.tipe.data') }}",
    store: "{{ route('soft-comp.master-soal.tipe.store') }}",
    base: "{{ url('/soft-comp/master-soal/tipe') }}",
};

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

function potong(teks, maks){
    teks = teks || '';
    return teks.length > maks ? teks.slice(0, maks) + '…' : teks;
}

/* ---------------- Tab Soal ---------------- */

const tabelSoal = pakTabel({
    body: 'bodySoal',
    kontrol: 'kontrolSoal',
    navigasi: 'navSoal',
    kolom: 1,
    kosong: 'Belum ada soal',
    kosongBaris: function(pesan){
        return '<div class="col-span-full text-center text-muted py-10">' + pesan + '</div>';
    },
    baris: function(s){
        var badgeJawaban = s.jumlah_jawaban === 6
            ? '<span class="badge-success">Lengkap</span>'
            : '<span class="badge-warning">' + s.jumlah_jawaban + '/6</span>';

        var div = document.createElement('div');
        div.className = 'card p-4 flex flex-col gap-2';
        div.innerHTML =
            '<div class="flex items-start justify-between gap-2">' +
                '<span class="badge-info">' + escapeHtml(s.tipe) + '</span>' +
                badgeJawaban +
            '</div>' +
            '<p class="font-semibold text-slate-900">' + escapeHtml(s.kompetensi) + '</p>' +
            '<p class="text-sm text-slate-500" title="' + escapeHtml(s.deskripsi) + '">' + escapeHtml(potong(s.deskripsi, 90)) + '</p>' +
            '<div class="flex gap-1 mt-auto pt-2 border-t border-slate-100"></div>';

        var aksi = div.querySelector('.mt-auto');
        aksi.append(
            pakTombolIkon('edit', 'Edit', function(){ bukaEditSoal(s); }, 'Edit'),
            pakTombolIkon('hapus', 'Hapus', function(){ hapusSoal(s.id); }, 'Hapus')
        );
        return div;
    },
});

function loadSoal(){
    fetch(ROUTE_SOAL.data, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => { tabelSoal.set(res.pesan === 'berhasil' ? res.data : []); });
}

function kosongkanJawaban(){
    [0,1,2,3,4,5].forEach(function(b){ document.getElementById('f_jawab_' + b).value = ''; });
}

function bukaTambahSoal(){
    document.getElementById('formSoal').reset();
    document.getElementById('soal_id').value = '';
    document.getElementById('judulModalSoal').textContent = 'Tambah Soal';
    document.getElementById('pesanSoal').innerHTML = '';
    document.getElementById('f_urutan').value = 1;
    kosongkanJawaban();
    pakDropdownSync('f_tipe_soft_comp_id');
    pakModalOpen('modalSoal');
}

function bukaEditSoal(s){
    document.getElementById('formSoal').reset();
    document.getElementById('soal_id').value = s.id;
    document.getElementById('judulModalSoal').textContent = 'Edit Soal';
    document.getElementById('pesanSoal').innerHTML = '';
    document.getElementById('f_kompetensi').value = s.kompetensi;
    document.getElementById('f_deskripsi').value = s.deskripsi;
    document.getElementById('f_urutan').value = s.urutan;
    document.getElementById('f_tipe_soft_comp_id').value = s.tipe_soft_comp_id;
    pakDropdownSync('f_tipe_soft_comp_id');

    // Pilihan jawaban diambil terpisah karena tidak ikut di payload daftar soal
    kosongkanJawaban();
    fetch(ROUTE_SOAL.base + '/' + s.id + '/jawaban', { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.pesan !== 'berhasil') return;
            [0,1,2,3,4,5].forEach(function(b){
                document.getElementById('f_jawab_' + b).value = res.jawaban[b] || '';
            });
        });

    pakModalOpen('modalSoal');
}

/**
 * Simpan soal DAN pilihan jawabannya sekaligus (dulu 2 modal terpisah).
 * Dua langkah berurutan: simpan soal dulu, baru jawabannya -- kalau langkah pertama
 * gagal (mis. nama kompetensi kembar), langkah kedua tidak dijalankan sama sekali
 * karena tanganiResponse hanya memanggil callback sukses saat 2xx.
 */
function simpanSoal(){
    kosongkanPesan('pesanSoal');

    var jawaban = [0,1,2,3,4,5].map(function(b){
        return document.getElementById('f_jawab_' + b).value.trim();
    });
    if(jawaban.some(function(t){ return t === ''; })){
        tampilkanError('pesanSoal', 'Semua 6 pilihan jawaban wajib diisi.');
        return;
    }

    var id = document.getElementById('soal_id').value;
    var body = new URLSearchParams();
    body.append('kompetensi', document.getElementById('f_kompetensi').value);
    body.append('tipe_soft_comp_id', document.getElementById('f_tipe_soft_comp_id').value);
    body.append('deskripsi', document.getElementById('f_deskripsi').value);
    body.append('urutan', document.getElementById('f_urutan').value);

    var url = ROUTE_SOAL.store;
    if(id){ body.append('_method', 'PUT'); url = ROUTE_SOAL.base + '/' + id; }

    tanganiResponse(
        fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanSoal',
        function(res){ simpanJawabanSoal(id || res.id); }
    );
}

function simpanJawabanSoal(soalId){
    var body = new URLSearchParams();
    [0,1,2,3,4,5].forEach(function(b){
        body.append('jawab[' + b + ']', document.getElementById('f_jawab_' + b).value);
    });

    tanganiResponse(
        fetch(ROUTE_SOAL.base + '/' + soalId + '/jawaban', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanSoal',
        function(res){ pakModalClose('modalSoal'); loadSoal(); loadTipe(); }
    );
}

function hapusSoal(id){
    pakKonfirmasi('Yakin ingin menghapus soal ini? Pilihan jawaban dan standar Soft Comp yang memakainya ikut terhapus.', function(){
        kosongkanPesan('pesanHalaman');
        tanganiResponse(
            fetch(ROUTE_SOAL.base + '/' + id, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' }
            }),
            'pesanHalaman',
            function(res){ loadSoal(); loadTipe(); },
            function(status){ if(status === 404) loadSoal(); }
        );
    });
}

/* ---------------- Tab Kategori ---------------- */

const tabelTipe = pakTabel({
    body: 'bodyTipe',
    kontrol: 'kontrolTipe',
    navigasi: 'navTipe',
    kolom: 5,
    kosong: 'Belum ada kategori',
    baris: function(t, i){
        var tr = document.createElement('tr');
        tr.innerHTML =
            '<td>'+(i+1)+'</td>' +
            '<td class="font-medium">'+escapeHtml(t.nama)+'</td>' +
            '<td>'+t.urutan+'</td>' +
            '<td>'+t.jumlah_soal+'</td>' +
            '<td></td>';
        var aksi = tr.querySelector('td:last-child');
        aksi.className = 'flex gap-1';
        aksi.append(
            pakTombolIkon('edit', 'Edit', function(){ bukaEditTipe(t); }),
            pakTombolIkon('hapus', 'Hapus', function(){ hapusTipe(t.id); })
        );
        return tr;
    },
});

function loadTipe(){
    fetch(ROUTE_TIPE.data, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => { tabelTipe.set(res.pesan === 'berhasil' ? res.data : []); });
}

function bukaTambahTipe(){
    document.getElementById('formTipe').reset();
    document.getElementById('tipe_id').value = '';
    document.getElementById('judulModalTipe').textContent = 'Tambah Kategori';
    document.getElementById('pesanTipe').innerHTML = '';
    document.getElementById('ft_urutan').value = 1;
    pakModalOpen('modalTipe');
}

function bukaEditTipe(t){
    document.getElementById('formTipe').reset();
    document.getElementById('tipe_id').value = t.id;
    document.getElementById('judulModalTipe').textContent = 'Edit Kategori';
    document.getElementById('pesanTipe').innerHTML = '';
    document.getElementById('ft_nama').value = t.nama;
    document.getElementById('ft_urutan').value = t.urutan;
    pakModalOpen('modalTipe');
}

function simpanTipe(){
    kosongkanPesan('pesanTipe');
    var id = document.getElementById('tipe_id').value;
    var body = new URLSearchParams();
    body.append('nama', document.getElementById('ft_nama').value);
    body.append('urutan', document.getElementById('ft_urutan').value);

    var url = ROUTE_TIPE.store;
    if(id){ body.append('_method', 'PUT'); url = ROUTE_TIPE.base + '/' + id; }

    tanganiResponse(
        fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanTipe',
        function(res){ pakModalClose('modalTipe'); loadTipe(); }
    );
}

function hapusTipe(id){
    pakKonfirmasi('Yakin ingin menghapus kategori ini?', function(){
        kosongkanPesan('pesanHalaman');
        tanganiResponse(
            fetch(ROUTE_TIPE.base + '/' + id, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' }
            }),
            'pesanHalaman',
            function(res){ loadTipe(); },
            function(status){ if(status === 404) loadTipe(); }
        );
    });
}

document.addEventListener('DOMContentLoaded', function(){
    loadSoal();
    loadTipe();
});
</script>
@endsection
