@extends('layouts.app')

@section('title', 'Data Pegawai & Jabatan - PAK Laravel')

@section('page-title', 'Data Pegawai & Jabatan')
@section('page-actions')
    <a href="{{ route('master-data.index') }}" class="btn-secondary btn-sm">Kembali ke Master Data</a>
    {{-- Label & aksi mengikuti tab aktif; pakai $store karena section ini di luar card-body. --}}
    <button type="button" class="btn-success btn-sm"
            @click="$store.tabPegawai.aktif === 'pegawai' ? bukaTambahPegawai() : bukaTambahJabatan()"
            x-text="$store.tabPegawai.aktif === 'pegawai' ? '+ Tambah Pegawai' : '+ Tambah Jabatan'">+ Tambah Pegawai</button>
@endsection

@section('content')
<div class="card">
    {{-- x-data kosong sebagai penanda scope Alpine; state tab-nya sendiri ada di
         $store.tabPegawai karena dipakai juga oleh tombol tambah di page-actions. --}}
    <div class="card-body" x-data>
        <div id="pesanHalaman" class="mb-3"></div>

        <ul class="flex gap-1 border-b border-slate-200 mb-4" role="tablist">
            <li class="nav-item">
                <a href="#" @click.prevent="$store.tabPegawai.aktif = 'pegawai'"
                   :class="$store.tabPegawai.aktif === 'pegawai' ? 'border-teal-600 text-teal-600' : 'border-transparent text-slate-500 hover:text-slate-700'"
                   class="inline-block px-4 py-2.5 text-sm font-semibold border-b-2 cursor-pointer">Pegawai</a>
            </li>
            <li class="nav-item">
                <a href="#" @click.prevent="$store.tabPegawai.aktif = 'jabatan'"
                   :class="$store.tabPegawai.aktif === 'jabatan' ? 'border-teal-600 text-teal-600' : 'border-transparent text-slate-500 hover:text-slate-700'"
                   class="inline-block px-4 py-2.5 text-sm font-semibold border-b-2 cursor-pointer">Jabatan</a>
            </li>
        </ul>

        {{-- Tab Pegawai --}}
        <div x-show="$store.tabPegawai.aktif === 'pegawai'">
            <div id="kontrolPegawai"></div>
            <div class="overflow-x-auto">
            <table class="table-modern">
                <thead><tr><th>No</th><th>Foto</th><th>NIK</th><th>Nama</th><th>Jabatan</th><th>Departemen</th><th>Akses</th><th class="w-24">Aksi</th></tr></thead>
                <tbody id="bodyPegawai"></tbody>
            </table>
            </div>
            <div id="navPegawai"></div>
        </div>

        {{-- Tab Jabatan --}}
        <div x-show="$store.tabPegawai.aktif === 'jabatan'" x-cloak>
            <div id="kontrolJabatan"></div>
            <div class="overflow-x-auto">
            <table class="table-modern">
                <thead><tr><th>Departemen</th><th>Kode</th><th>Jabatan</th><th>Urutan Jenjang</th><th class="w-24">Aksi</th></tr></thead>
                <tbody id="bodyJabatan"></tbody>
            </table>
            </div>
            <div id="navJabatan"></div>
            <p class="text-xs text-slate-500 mt-3">Urutan jenjang menentukan senioritas dalam departemen (angka lebih kecil = lebih senior) &mdash; dipakai sebagai indikator siapa berhak menilai siapa.</p>
        </div>
    </div>
</div>

<!-- Modal Tambah/Edit Pegawai -->
<div class="modal" id="modalPegawai" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog modal-lg">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900" id="judulModalPegawai">Tambah Pegawai</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <form id="formPegawai" class="space-y-4" enctype="multipart/form-data">
            <input type="hidden" id="pegawai_id" value="">
            <div class="flex items-center gap-5">
                <div class="employee-avatar-fallback" id="previewFoto">P</div>
                <div>
                    <label class="form-label mb-1">Foto Profil</label>
                    <input class="form-input" id="f_foto" name="foto" type="file" accept="image/png,image/jpeg">
                    <p class="text-xs text-slate-500 mt-1">Format JPG/PNG, maksimum 5MB. Opsional.</p>
                    <button type="button" class="btn-danger btn-sm mt-2 hidden" id="btnHapusFoto" onclick="hapusFotoPegawai();">Hapus Foto</button>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="form-label">NIK</label>
                    <input class="form-input" id="f_nik" type="text" required>
                </div>
                <div>
                    <label class="form-label">Nama</label>
                    <input class="form-input" id="f_nama" type="text" required>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div class="relative" x-data="pakDropdown('f_departemen_id', '-- Pilih Departemen --')" @click.outside="open = false">
                    <label class="form-label">Departemen</label>
                    <select class="sr-only" id="f_departemen_id" onchange="muatOpsiJabatan(); pakDropdownSync('f_departemen_id');" required>
                        <option value="">-- Pilih Departemen --</option>
                        @foreach($departemenList as $dep)
                            <option value="{{ $dep->id }}">{{ $dep->nama }}</option>
                        @endforeach
                    </select>
                    <button type="button" class="form-select flex items-center justify-between" @click="toggle()">
                        <span :class="{ 'form-select-placeholder': !label }" x-text="label || placeholder"></span>
                    </button>
                    <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                        <li class="px-2 py-1.5" @click.stop><input type="text" x-model="cari" data-pak-dropdown-cari placeholder="Cari nama..." class="form-input !py-1 !text-sm" @keydown.stop></li>
                        <template x-for="opt in opsiTersaring" :key="opt.value">
                            <li class="dropdown-option" :class="{ active: opt.value === value }"
                                @click="pilih(opt.value); muatOpsiJabatan();" x-text="opt.text"></li>
                        </template>
                    </ul>
                </div>
                <div class="relative" x-data="pakDropdown('f_jabatan_id', '-- Pilih Jabatan --')" @click.outside="open = false">
                    <label class="form-label">Jabatan</label>
                    <select class="sr-only" id="f_jabatan_id" required>
                        <option value="">-- Pilih Jabatan --</option>
                    </select>
                    <button type="button" class="form-select flex items-center justify-between" @click="toggle()">
                        <span :class="{ 'form-select-placeholder': !label }" x-text="label || placeholder"></span>
                    </button>
                    <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                        <li class="px-2 py-1.5" @click.stop><input type="text" x-model="cari" data-pak-dropdown-cari placeholder="Cari nama..." class="form-input !py-1 !text-sm" @keydown.stop></li>
                        <template x-for="opt in opsiTersaring" :key="opt.value">
                            <li class="dropdown-option" :class="{ active: opt.value === value }" @click="pilih(opt.value)" x-text="opt.text"></li>
                        </template>
                        <li x-show="options.filter(o => o.value !== '').length === 0" class="px-3 py-2 text-sm text-muted">Pilih departemen dahulu</li>
                    </ul>
                </div>
            </div>
            <div class="relative" x-data="pakDropdown('f_akses', '-- Pilih Akses --')" @click.outside="open = false">
                <label class="form-label">Akses</label>
                <select class="sr-only" id="f_akses" required>
                    <option value="">-- Pilih Akses --</option>
                    <option value="user">User (Karyawan)</option>
                    <option value="atasan">Atasan</option>
                    <option value="admin">Admin</option>
                    <option value="ver">Verifikator</option>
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
                <label class="form-label" id="labelPassword">Password</label>
                <input class="form-input" id="f_password" type="password">
                <p class="text-xs text-slate-500 mt-1" id="hintPassword">Wajib diisi untuk pegawai baru.</p>
            </div>
        </form>
        <div id="pesanPegawai" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-success" onclick="simpanPegawai();">Simpan</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Reset Password -->
<div class="modal" id="modalResetPassword" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Reset Password</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <p class="text-sm text-slate-600 mb-4">Atur password baru untuk <strong id="rp_nama"></strong> (<span id="rp_nik"></span>). Karyawan bisa langsung login dengan password ini.</p>
        <form id="formResetPassword" class="space-y-4">
            <input type="hidden" id="rp_id" value="">
            <div>
                <label class="form-label">Password Baru</label>
                <input class="form-input" id="rp_password" type="password" minlength="6" required autocomplete="new-password">
                <p class="text-xs text-slate-500 mt-1">Minimal 6 karakter.</p>
            </div>
            <div>
                <label class="form-label">Ulangi Password Baru</label>
                <input class="form-input" id="rp_password_confirmation" type="password" minlength="6" required autocomplete="new-password">
            </div>
        </form>
        <div id="pesanResetPassword" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-warning" onclick="simpanResetPassword();">Reset Password</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Tambah/Edit Jabatan -->
<div class="modal" id="modalJabatan" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900" id="judulModalJabatan">Tambah Jabatan</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <form id="formJabatan" class="space-y-4">
            <input type="hidden" id="jabatan_id" value="">
            <div class="relative" x-data="pakDropdown('fj_departemen_id', '-- Pilih Departemen --')" @click.outside="open = false">
                <label class="form-label">Departemen</label>
                <select class="sr-only" id="fj_departemen_id">
                    <option value="">-- Pilih Departemen --</option>
                    @foreach($departemenList as $dep)
                        <option value="{{ $dep->id }}">{{ $dep->nama }}</option>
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
                <label class="form-label">Atau Buat Departemen Baru</label>
                <input class="form-input" id="fj_departemen_baru" type="text" placeholder="Kosongkan jika memilih departemen di atas">
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="form-label">Kode Jabatan</label>
                    <input class="form-input" id="fj_kode" type="text" placeholder="Contoh: 1.1" required>
                </div>
                <div>
                    <label class="form-label">Urutan Jenjang</label>
                    <input class="form-input" id="fj_urutan" type="number" min="1" placeholder="1 = tertinggi" required>
                </div>
            </div>
            <div>
                <label class="form-label">Nama Jabatan</label>
                <input class="form-input" id="fj_nama" type="text" required>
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
const ROUTE_PEGAWAI = {
    data: "{{ route('master-data.pegawai.data') }}",
    store: "{{ route('master-data.pegawai.store') }}",
    base: "{{ url('/master-data/pegawai') }}",
};
const ROUTE_JABATAN = {
    data: "{{ route('master-data.jabatan.data') }}",
    store: "{{ route('master-data.jabatan.store') }}",
    base: "{{ url('/master-data/jabatan') }}",
};
const JABATAN_LIST = @json($jabatanList->map(fn($j) => ['id' => $j->id, 'departemen_id' => $j->departemen_id, 'nama' => $j->nama]));

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

/* Kolom Akses ditampilkan sebagai badge; nilai di DB ('user'/'admin'/'ver'/'atasan')
   dipetakan ke label yang lebih jelas buat tim SDM. */
function badgeAkses(akses){
    var peta = {
        admin:  ['badge-info', 'Admin'],
        atasan: ['badge-success', 'Atasan'],
        ver:    ['badge-warning', 'Verifikator'],
        user:   ['badge-secondary', 'User'],
    };
    var b = peta[akses] || ['badge-secondary', akses || '-'];
    return '<span class="' + b[0] + '">' + escapeHtml(b[1]) + '</span>';
}

/* ---------------- Tab Pegawai ---------------- */

const tabelPegawai = pakTabel({
    body: 'bodyPegawai',
    kontrol: 'kontrolPegawai',
    navigasi: 'navPegawai',
    kolom: 8,
    kosong: 'Belum ada data pegawai',
    baris: function(p, i){
        var tr = document.createElement('tr');
        var fotoHtml = p.foto
            ? '<img src="/storage/fotoProfil/'+p.foto+'" class="w-10 h-10 rounded-full object-cover" alt="Foto '+escapeHtml(p.nama)+'">'
            : '<div class="employee-avatar-fallback" style="width:2.5rem;height:2.5rem;font-size:1rem;">'+escapeHtml(p.nama.charAt(0).toUpperCase())+'</div>';
        tr.innerHTML =
            '<td>'+(i+1)+'</td>' +
            '<td>'+fotoHtml+'</td>' +
            '<td>'+escapeHtml(p.nik)+'</td>' +
            '<td>'+escapeHtml(p.nama)+'</td>' +
            '<td>'+escapeHtml(p.jabatan)+'</td>' +
            '<td>'+escapeHtml(p.departemen)+'</td>' +
            '<td>'+badgeAkses(p.akses)+'</td>' +
            '<td></td>';
        var aksi = tr.querySelector('td:last-child');
        aksi.className = 'flex flex-wrap gap-1 justify-end';
        aksi.append(
            pakTombolIkon('edit', 'Edit',function(){ bukaEditPegawai(p); }, 'Edit'),
            pakTombolIkon('kunci', 'Reset Password',function(){ bukaResetPassword(p); })
        );
        // Tombol hapus foto cuma muncul kalau pegawai ini punya foto -- hapus pegawai (tombol
        // "Hapus" di bawah) menghapus akun sepenuhnya, ini cuma hapus foto profilnya saja.
        if(p.foto){
            aksi.append(pakTombolIkon('hapus', 'Hapus Foto Profil', function(){ hapusFotoPegawaiBaris(p); }, 'Hapus Foto'));
        }
        aksi.append(pakTombolIkon('hapus', 'Hapus',function(){ hapusPegawai(p.id); }, 'Hapus'));
        return tr;
    },
});

function muatOpsiJabatan(jabatanTerpilih){
    var depId = document.getElementById('f_departemen_id').value;
    var select = document.getElementById('f_jabatan_id');
    select.innerHTML = '<option value="">-- Pilih Jabatan --</option>';
    JABATAN_LIST.filter(function(j){ return String(j.departemen_id) === String(depId); }).forEach(function(j){
        var opt = document.createElement('option');
        opt.value = j.id;
        opt.textContent = j.nama;
        select.appendChild(opt);
    });
    if(jabatanTerpilih){ select.value = jabatanTerpilih; }
    pakDropdownSync('f_jabatan_id');
}

function loadPegawai(){
    fetch(ROUTE_PEGAWAI.data, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            tabelPegawai.set(res.pesan === 'berhasil' ? res.data : []);
        });
}

// pegawaiAktif dipakai hapusFotoPegawai() -- perlu id & nama utk konfirmasi & refresh preview.
var pegawaiAktif = null;

function renderPreviewFoto(p){
    var wadah = document.getElementById('previewFoto');
    var btnHapus = document.getElementById('btnHapusFoto');
    if(p && p.foto){
        wadah.outerHTML = '<img src="/storage/fotoProfil/'+p.foto+'?t='+Date.now()+'" class="employee-avatar-fallback object-cover" id="previewFoto" alt="Foto '+escapeHtml(p.nama)+'">';
        btnHapus.classList.remove('hidden');
    } else {
        wadah.outerHTML = '<div class="employee-avatar-fallback" id="previewFoto">'+(p ? escapeHtml(p.nama.charAt(0).toUpperCase()) : 'P')+'</div>';
        btnHapus.classList.add('hidden');
    }
}

function bukaTambahPegawai(){
    document.getElementById('formPegawai').reset();
    document.getElementById('pegawai_id').value = '';
    document.getElementById('judulModalPegawai').textContent = 'Tambah Pegawai';
    document.getElementById('pesanPegawai').innerHTML = '';
    document.getElementById('f_password').required = true;
    document.getElementById('hintPassword').textContent = 'Wajib diisi untuk pegawai baru.';
    pakDropdownSync('f_departemen_id');
    muatOpsiJabatan();
    pakDropdownSync('f_akses');
    pegawaiAktif = null;
    renderPreviewFoto(null);
    pakModalOpen('modalPegawai');
}

function bukaEditPegawai(p){
    document.getElementById('formPegawai').reset();
    document.getElementById('pegawai_id').value = p.id;
    document.getElementById('judulModalPegawai').textContent = 'Edit Pegawai';
    document.getElementById('pesanPegawai').innerHTML = '';
    document.getElementById('f_nik').value = p.nik;
    document.getElementById('f_nama').value = p.nama;
    document.getElementById('f_departemen_id').value = p.departemen_id || '';
    pakDropdownSync('f_departemen_id');
    muatOpsiJabatan(p.jabatan_id);
    document.getElementById('f_akses').value = p.akses;
    pakDropdownSync('f_akses');
    document.getElementById('f_password').required = false;
    document.getElementById('hintPassword').textContent = 'Kosongkan jika tidak ingin mengubah password.';
    pegawaiAktif = p;
    renderPreviewFoto(p);
    pakModalOpen('modalPegawai');
}

// Dipakai tombol "Hapus Foto" di dalam modal edit (pakai state pegawaiAktif yang sedang dibuka).
function hapusFotoPegawai(){
    if(!pegawaiAktif || !pegawaiAktif.id) return;
    prosesHapusFotoPegawai(pegawaiAktif, 'pesanPegawai', function(){
        pegawaiAktif.foto = null;
        renderPreviewFoto(pegawaiAktif);
        loadPegawai();
    });
}

// Dipakai tombol "Hapus Foto" langsung di baris tabel. Beda dari modal edit (yang punya
// #pesanPegawai buat nampilin error di tempat), baris tabel tidak punya alert-box sendiri --
// dipakai kembali #pesanPegawai jadi target tanganiResponse() (aman walau modal-nya tidak
// sedang terbuka, cuma nulis innerHTML) supaya pola penanganan errornya tetap seragam.
function hapusFotoPegawaiBaris(p){
    prosesHapusFotoPegawai(p, 'pesanPegawai', function(){
        loadPegawai();
    });
}

function prosesHapusFotoPegawai(p, elemenPesan, onSukses){
    pakKonfirmasi('Yakin ingin menghapus foto profil '+escapeHtml(p.nama)+'?', function(){
        tanganiResponse(
            fetch(ROUTE_PEGAWAI.base + '/' + p.id + '/foto', {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' }
            }),
            elemenPesan,
            onSukses
        );
    }, { judul: 'Hapus Foto' });
}

function simpanPegawai(){
    kosongkanPesan('pesanPegawai');
    var id = document.getElementById('pegawai_id').value;
    var formData = new FormData();
    formData.append('nik', document.getElementById('f_nik').value);
    formData.append('nama', document.getElementById('f_nama').value);
    formData.append('departemen_id', document.getElementById('f_departemen_id').value);
    formData.append('jabatan_id', document.getElementById('f_jabatan_id').value);
    formData.append('akses', document.getElementById('f_akses').value);
    formData.append('password', document.getElementById('f_password').value);
    var fileInput = document.getElementById('f_foto');
    if(fileInput.files.length > 0){
        formData.append('foto', fileInput.files[0]);
    }

    var url = ROUTE_PEGAWAI.store;
    if(id){
        formData.append('_method', 'PUT');
        url = ROUTE_PEGAWAI.base + '/' + id;
    }

    tanganiResponse(
        fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: formData
        }),
        'pesanPegawai',
        function(res){
            pakModalClose('modalPegawai');
            loadPegawai();
        }
    );
}

function bukaResetPassword(p){
    document.getElementById('formResetPassword').reset();
    document.getElementById('rp_id').value = p.id;
    document.getElementById('rp_nama').textContent = p.nama;
    document.getElementById('rp_nik').textContent = p.nik;
    document.getElementById('pesanResetPassword').innerHTML = '';
    pakModalOpen('modalResetPassword');
}

function simpanResetPassword(){
    kosongkanPesan('pesanResetPassword');
    var id = document.getElementById('rp_id').value;
    var body = new URLSearchParams();
    body.append('_method', 'PUT');
    body.append('password', document.getElementById('rp_password').value);
    body.append('password_confirmation', document.getElementById('rp_password_confirmation').value);

    tanganiResponse(
        fetch(ROUTE_PEGAWAI.base + '/' + id + '/reset-password', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanResetPassword',
        function(res){
            pakModalClose('modalResetPassword');
        }
    );
}

function hapusPegawai(id){
    pakKonfirmasi('Yakin ingin menghapus pegawai ini? Akun & data terkait akan hilang.', function(){
        kosongkanPesan('pesanHalaman');
        tanganiResponse(
            fetch(ROUTE_PEGAWAI.base + '/' + id, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' }
            }),
            'pesanHalaman',
            function(res){ loadPegawai(); },
            // 404 = barisnya memang sudah tidak ada (mis. dihapus dari tab lain);
            // tabel dimuat ulang supaya baris "hantu" itu ikut hilang dari layar.
            function(status){ if(status === 404) loadPegawai(); }
        );
    });
}

/* ---------------- Tab Jabatan ---------------- */

const tabelJabatan = pakTabel({
    body: 'bodyJabatan',
    kontrol: 'kontrolJabatan',
    navigasi: 'navJabatan',
    kolom: 5,
    kosong: 'Belum ada data jabatan',
    baris: function(j){
        var tr = document.createElement('tr');
        tr.innerHTML =
            '<td>'+escapeHtml(j.departemen)+'</td>' +
            '<td>'+escapeHtml(j.kode)+'</td>' +
            '<td>'+escapeHtml(j.nama)+'</td>' +
            '<td>'+j.urutan+'</td>' +
            '<td></td>';
        var aksi = tr.querySelector('td:last-child');
        aksi.className = 'flex gap-1';
        aksi.append(
            pakTombolIkon('edit', 'Edit',function(){ bukaEditJabatan(j); }, 'Edit'),
            pakTombolIkon('hapus', 'Hapus',function(){ hapusJabatan(j.id); }, 'Hapus')
        );
        return tr;
    },
});

function loadJabatan(){
    fetch(ROUTE_JABATAN.data, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            tabelJabatan.set(res.pesan === 'berhasil' ? res.data : []);
        });
}

function bukaTambahJabatan(){
    document.getElementById('formJabatan').reset();
    document.getElementById('jabatan_id').value = '';
    document.getElementById('judulModalJabatan').textContent = 'Tambah Jabatan';
    document.getElementById('pesanJabatan').innerHTML = '';
    pakDropdownSync('fj_departemen_id');
    pakModalOpen('modalJabatan');
}

function bukaEditJabatan(j){
    document.getElementById('formJabatan').reset();
    document.getElementById('jabatan_id').value = j.id;
    document.getElementById('judulModalJabatan').textContent = 'Edit Jabatan';
    document.getElementById('pesanJabatan').innerHTML = '';
    document.getElementById('fj_departemen_id').value = j.departemen_id;
    pakDropdownSync('fj_departemen_id');
    document.getElementById('fj_kode').value = j.kode;
    document.getElementById('fj_urutan').value = j.urutan;
    document.getElementById('fj_nama').value = j.nama;
    pakModalOpen('modalJabatan');
}

function simpanJabatan(){
    kosongkanPesan('pesanJabatan');
    var id = document.getElementById('jabatan_id').value;
    var body = new URLSearchParams();
    body.append('departemen_id', document.getElementById('fj_departemen_id').value);
    body.append('departemen_baru', document.getElementById('fj_departemen_baru').value);
    body.append('kode', document.getElementById('fj_kode').value);
    body.append('urutan', document.getElementById('fj_urutan').value);
    body.append('nama', document.getElementById('fj_nama').value);

    var url = ROUTE_JABATAN.store;
    if(id){
        body.append('_method', 'PUT');
        url = ROUTE_JABATAN.base + '/' + id;
    }

    tanganiResponse(
        fetch(url, {
            method: 'POST',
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
    pakKonfirmasi('Yakin ingin menghapus jabatan ini?', function(){
        kosongkanPesan('pesanHalaman');
        tanganiResponse(
            fetch(ROUTE_JABATAN.base + '/' + id, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' }
            }),
            'pesanHalaman',
            function(res){ loadJabatan(); },
            function(status){ if(status === 404) loadJabatan(); }
        );
    });
}

document.addEventListener('DOMContentLoaded', function(){
    loadPegawai();
    loadJabatan();
});
</script>
@endsection
