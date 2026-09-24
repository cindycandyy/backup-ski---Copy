@extends('layouts.app')

@section('title', 'Soal & Set Soal Hard Competency - PAK Laravel')

@section('page-title', 'Soal & Set Soal Hard Competency')
@section('page-actions')
    <a href="{{ route('hard-comp.index') }}" class="btn-secondary btn-sm">Kembali ke Hard Competency</a>
    {{-- Label & aksi mengikuti tab aktif; pakai $store karena section ini di luar card-body. --}}
    <button type="button" class="btn-success btn-sm"
            @click="$store.tabHardComp.aktif === 'soal' ? bukaTambahSoal() : bukaTambahTipe()"
            x-text="$store.tabHardComp.aktif === 'soal' ? '+ Tambah Soal' : '+ Tambah Set Soal'">+ Tambah Soal</button>
@endsection

@section('content')
<div class="card">
    <div class="card-body" x-data>
        <div id="pesanHalaman" class="mb-3"></div>

        <ul class="flex gap-1 border-b border-slate-200 mb-4" role="tablist">
            <li class="nav-item">
                <a href="#" @click.prevent="$store.tabHardComp.aktif = 'soal'"
                   :class="$store.tabHardComp.aktif === 'soal' ? 'border-teal-600 text-teal-600' : 'border-transparent text-slate-500 hover:text-slate-700'"
                   class="inline-block px-4 py-2.5 text-sm font-semibold border-b-2 cursor-pointer">Soal</a>
            </li>
            <li class="nav-item">
                <a href="#" @click.prevent="$store.tabHardComp.aktif = 'set'"
                   :class="$store.tabHardComp.aktif === 'set' ? 'border-teal-600 text-teal-600' : 'border-transparent text-slate-500 hover:text-slate-700'"
                   class="inline-block px-4 py-2.5 text-sm font-semibold border-b-2 cursor-pointer">Set Soal</a>
            </li>
        </ul>

        {{-- Tab Soal --}}
        <div x-show="$store.tabHardComp.aktif === 'soal'">
            <div id="kontrolSoal"></div>
            <div class="overflow-x-auto">
            <table class="table-modern">
                <thead><tr><th>No</th><th>Set Soal</th><th>Pertanyaan</th><th>Pilihan</th><th>Status</th><th class="w-24">Aksi</th></tr></thead>
                <tbody id="bodySoal"></tbody>
            </table>
            </div>
            <div id="navSoal"></div>
        </div>

        {{-- Tab Set Soal --}}
        <div x-show="$store.tabHardComp.aktif === 'set'" x-cloak>
            <div id="kontrolTipe"></div>
            <div class="overflow-x-auto">
            <table class="table-modern">
                <thead><tr><th>No</th><th>Set Soal</th><th>Urutan</th><th>Jumlah Soal</th><th class="w-24">Aksi</th></tr></thead>
                <tbody id="bodyTipe"></tbody>
            </table>
            </div>
            <div id="navTipe"></div>
            <p class="text-xs text-slate-500 mt-3">Nilai penuh satu set soal adalah <strong>100</strong>, lalu diskalakan ke rentang 0–4 saat perhitungan nilai akhir.</p>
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
            <div class="relative" x-data="pakDropdown('f_tipe_hard_comp_id', '-- Pilih Set Soal --')" @click.outside="open = false">
                <label class="form-label">Set Soal</label>
                <select class="sr-only" id="f_tipe_hard_comp_id" required>
                    <option value="">-- Pilih Set Soal --</option>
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
                <label class="form-label">Pertanyaan</label>
                <textarea class="form-input" id="f_soal" rows="3" placeholder="Pertanyaan yang dibaca peserta ujian" required></textarea>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">Nomor Soal</label>
                    <input class="form-input" id="f_no_soal" type="number" min="1" value="1">
                    <p class="text-xs text-slate-500 mt-1">Urutan tampil di dalam set soal ini.</p>
                </div>
                <div>
                    <label class="form-label">Status</label>
                    <label class="flex items-center gap-2 mt-2">
                        <input type="checkbox" id="f_aktif" class="rounded border-slate-300 text-teal-600" checked>
                        <span class="text-sm text-slate-700">Aktif (ikut diujikan)</span>
                    </label>
                </div>
            </div>

            {{-- Daftar jawaban dinamis: jumlah pilihan Hard tidak dipatok 4 seperti Soft Comp,
                 dan tiap pilihan punya nilainya sendiri. --}}
            <div class="pt-4 border-t border-slate-200">
                <div class="flex items-center justify-between mb-1">
                    <h6 class="font-semibold text-slate-900">Pilihan Jawaban</h6>
                    <button type="button" class="btn-secondary btn-sm" onclick="tambahBarisJawaban();">+ Tambah Pilihan</button>
                </div>
                <p class="text-xs text-slate-500 mb-3">Isi <strong>Nilai</strong> lebih dari 0 untuk pilihan yang benar, dan 0 untuk pilihan yang salah. Minimal 2 pilihan.</p>
                <div id="daftarJawaban" class="space-y-2"></div>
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

<!-- Modal Tambah/Edit Set Soal -->
<div class="modal" id="modalTipe" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900" id="judulModalTipe">Tambah Set Soal</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <form id="formTipe" class="space-y-4">
            <input type="hidden" id="tipe_id" value="">
            <div>
                <label class="form-label">Nama Set Soal</label>
                <input class="form-input" id="ft_nama" type="text" placeholder="Contoh: Product Knowledge" required>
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

<!-- Modal Preview Set Soal -- lihat semua soal & pilihan jawaban sblm dikerjakan pegawai -->
<div class="modal" id="modalPreviewTipe" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog modal-lg">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900" id="judulPreviewTipe">Preview Set Soal</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5" style="max-height:calc(100vh - 260px); overflow-y:auto;">
        <div id="isiPreviewTipe"><p class="text-muted">Memuat...</p></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Tutup</button>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const ROUTE_SOAL = {
    data: "{{ route('hard-comp.master-soal.data') }}",
    store: "{{ route('hard-comp.master-soal.store') }}",
    base: "{{ url('/hard-comp/master-soal') }}",
};
const ROUTE_TIPE = {
    data: "{{ route('hard-comp.master-soal.tipe.data') }}",
    store: "{{ route('hard-comp.master-soal.tipe.store') }}",
    base: "{{ url('/hard-comp/master-soal/tipe') }}",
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
    kolom: 6,
    kosong: 'Belum ada soal',
    baris: function(s, i){
        var tr = document.createElement('tr');
        var badgePilihan = s.jumlah_jawaban >= 2
            ? '<span class="badge-success">' + s.jumlah_jawaban + ' pilihan</span>'
            : '<span class="badge-warning">Belum lengkap</span>';
        var badgeAktif = s.aktif
            ? '<span class="badge-success">Aktif</span>'
            : '<span class="badge-secondary">Nonaktif</span>';
        tr.innerHTML =
            '<td>'+s.no_soal+'</td>' +
            '<td>'+escapeHtml(s.tipe)+'</td>' +
            '<td class="text-slate-600" title="'+escapeHtml(s.soal)+'">'+escapeHtml(potong(s.soal, 70))+'</td>' +
            '<td>'+badgePilihan+'</td>' +
            '<td>'+badgeAktif+'</td>' +
            '<td></td>';
        var aksi = tr.querySelector('td:last-child');
        aksi.className = 'flex gap-1';
        aksi.append(
            pakTombolIkon('edit', 'Edit', function(){ bukaEditSoal(s); }, 'Edit'),
            pakTombolIkon('hapus', 'Hapus', function(){ hapusSoal(s.id); }, 'Hapus')
        );
        return tr;
    },
});

function loadSoal(){
    fetch(ROUTE_SOAL.data, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => { tabelSoal.set(res.pesan === 'berhasil' ? res.data : []); });
}

/* ----- Daftar pilihan jawaban dinamis ----- */

function barisJawaban(teks, nilai){
    var wrap = document.createElement('div');
    wrap.className = 'flex gap-2 items-start baris-jawaban';
    wrap.innerHTML =
        '<input class="form-input flex-1 j-teks" type="text" placeholder="Teks pilihan jawaban">' +
        '<input class="form-input w-24 j-nilai" type="number" min="0" max="255" placeholder="Nilai">';
    wrap.querySelector('.j-teks').value = teks || '';
    wrap.querySelector('.j-nilai').value = (nilai === undefined || nilai === null) ? 0 : nilai;

    var hapus = pakTombolIkon('hapus', 'Hapus pilihan', function(){ wrap.remove(); }, 'Hapus');
    hapus.classList.add('mt-1');
    wrap.append(hapus);
    return wrap;
}

function tambahBarisJawaban(teks, nilai){
    document.getElementById('daftarJawaban').append(barisJawaban(teks, nilai));
}

function setBarisJawaban(daftar){
    var wadah = document.getElementById('daftarJawaban');
    wadah.innerHTML = '';
    // Soal baru dimulai dengan 4 baris kosong -- jumlah pilihan yang paling lazim.
    (daftar && daftar.length ? daftar : [{},{},{},{}]).forEach(function(j){
        wadah.append(barisJawaban(j.jawaban, j.nilai));
    });
}

function ambilBarisJawaban(){
    return Array.prototype.map.call(
        document.querySelectorAll('#daftarJawaban .baris-jawaban'),
        function(el){
            return {
                jawaban: el.querySelector('.j-teks').value.trim(),
                nilai: el.querySelector('.j-nilai').value || 0,
            };
        }
    );
}

function bukaTambahSoal(){
    document.getElementById('formSoal').reset();
    document.getElementById('soal_id').value = '';
    document.getElementById('judulModalSoal').textContent = 'Tambah Soal';
    document.getElementById('pesanSoal').innerHTML = '';
    document.getElementById('f_no_soal').value = 1;
    document.getElementById('f_aktif').checked = true;
    setBarisJawaban(null);
    pakDropdownSync('f_tipe_hard_comp_id');
    pakModalOpen('modalSoal');
}

function bukaEditSoal(s){
    document.getElementById('formSoal').reset();
    document.getElementById('soal_id').value = s.id;
    document.getElementById('judulModalSoal').textContent = 'Edit Soal';
    document.getElementById('pesanSoal').innerHTML = '';
    document.getElementById('f_soal').value = s.soal;
    document.getElementById('f_no_soal').value = s.no_soal;
    document.getElementById('f_aktif').checked = !!s.aktif;
    document.getElementById('f_tipe_hard_comp_id').value = s.tipe_hard_comp_id;
    pakDropdownSync('f_tipe_hard_comp_id');

    // Pilihan jawaban diambil terpisah karena tidak ikut di payload daftar soal
    setBarisJawaban(null);
    fetch(ROUTE_SOAL.base + '/' + s.id + '/jawaban', { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => { if(res.pesan === 'berhasil') setBarisJawaban(res.jawaban); });

    pakModalOpen('modalSoal');
}

/**
 * Simpan soal beserta seluruh pilihan jawabannya dalam SATU request -- berbeda dari
 * halaman Soft Comp yang perlu 2 langkah, karena di sini controller menerima keduanya
 * sekaligus (lihat SoalHardCompController::simpan).
 */
function simpanSoal(){
    kosongkanPesan('pesanSoal');

    var jawaban = ambilBarisJawaban();
    if(jawaban.length < 2){
        tampilkanError('pesanSoal', 'Minimal 2 pilihan jawaban.');
        return;
    }
    if(jawaban.some(function(j){ return j.jawaban === ''; })){
        tampilkanError('pesanSoal', 'Teks pilihan jawaban tidak boleh kosong.');
        return;
    }
    if(!jawaban.some(function(j){ return Number(j.nilai) > 0; })){
        tampilkanError('pesanSoal', 'Tandai minimal satu pilihan yang benar dengan mengisi nilai lebih dari 0.');
        return;
    }

    var id = document.getElementById('soal_id').value;
    var body = new URLSearchParams();
    body.append('tipe_hard_comp_id', document.getElementById('f_tipe_hard_comp_id').value);
    body.append('soal', document.getElementById('f_soal').value);
    body.append('no_soal', document.getElementById('f_no_soal').value);
    body.append('aktif', document.getElementById('f_aktif').checked ? 1 : 0);
    jawaban.forEach(function(j, i){
        body.append('jawaban[' + i + '][jawaban]', j.jawaban);
        body.append('jawaban[' + i + '][nilai]', j.nilai);
    });

    var url = ROUTE_SOAL.store;
    if(id){ body.append('_method', 'PUT'); url = ROUTE_SOAL.base + '/' + id; }

    tanganiResponse(
        fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanSoal',
        function(res){ pakModalClose('modalSoal'); loadSoal(); loadTipe(); }
    );
}

function hapusSoal(id){
    pakKonfirmasi('Yakin ingin menghapus soal ini? Pilihan jawabannya ikut terhapus.', function(){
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

/* ---------------- Tab Set Soal ---------------- */

const tabelTipe = pakTabel({
    body: 'bodyTipe',
    kontrol: 'kontrolTipe',
    navigasi: 'navTipe',
    kolom: 5,
    kosong: 'Belum ada set soal',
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
            pakTombolIkon('lihat', 'Preview Soal', function(){ bukaPreviewTipe(t); }, 'Preview'),
            pakTombolIkon('edit', 'Edit', function(){ bukaEditTipe(t); }, 'Edit'),
            pakTombolIkon('hapus', 'Hapus', function(){ hapusTipe(t.id); }, 'Hapus')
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
    document.getElementById('judulModalTipe').textContent = 'Tambah Set Soal';
    document.getElementById('pesanTipe').innerHTML = '';
    document.getElementById('ft_urutan').value = 1;
    pakModalOpen('modalTipe');
}

function bukaEditTipe(t){
    document.getElementById('formTipe').reset();
    document.getElementById('tipe_id').value = t.id;
    document.getElementById('judulModalTipe').textContent = 'Edit Set Soal';
    document.getElementById('pesanTipe').innerHTML = '';
    document.getElementById('ft_nama').value = t.nama;
    document.getElementById('ft_urutan').value = t.urutan;
    pakModalOpen('modalTipe');
}

function bukaPreviewTipe(t){
    document.getElementById('judulPreviewTipe').textContent = 'Preview Set Soal — ' + t.nama;
    document.getElementById('isiPreviewTipe').innerHTML = '<p class="text-muted">Memuat...</p>';
    pakModalOpen('modalPreviewTipe');

    fetch(ROUTE_TIPE.base + '/' + t.id + '/preview', { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.pesan !== 'berhasil' || res.soal.length === 0){
                document.getElementById('isiPreviewTipe').innerHTML = '<p class="text-muted">Belum ada soal di set ini.</p>';
                return;
            }
            var html = '<div class="space-y-4">';
            res.soal.forEach(function(s){
                html += '<div class="border border-slate-200 rounded-lg p-4">';
                html += '<div class="flex items-start justify-between gap-2">';
                html += '<strong class="text-slate-900">'+s.no_soal+'. '+escapeHtml(s.soal)+'</strong>';
                html += s.aktif ? '<span class="badge-success shrink-0">Aktif</span>' : '<span class="badge-secondary shrink-0">Nonaktif</span>';
                html += '</div>';
                if(s.jawaban.length === 0){
                    html += '<p class="text-sm text-rose-600 mt-2">Belum ada pilihan jawaban.</p>';
                } else {
                    html += '<ul class="mt-3 space-y-1.5">';
                    s.jawaban.forEach(function(j){
                        html += '<li class="text-sm flex items-center gap-2 '+(j.benar ? 'text-emerald-700 font-medium' : 'text-slate-600')+'">';
                        html += j.benar ? '<span title="Jawaban benar">✓</span>' : '<span class="text-slate-300">○</span>';
                        html += escapeHtml(j.jawaban);
                        html += '</li>';
                    });
                    html += '</ul>';
                }
                html += '</div>';
            });
            html += '</div>';
            document.getElementById('isiPreviewTipe').innerHTML = html;
        });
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
    pakKonfirmasi('Yakin ingin menghapus set soal ini?', function(){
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
