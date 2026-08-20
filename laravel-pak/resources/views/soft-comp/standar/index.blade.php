@extends('layouts.app')

@section('title', 'Standar Soft Comp - PAK Laravel')

@section('page-title', 'Standar Soft Comp')
@section('page-subtitle', 'Nilai standar yang diharapkan untuk tiap kompetensi per jabatan. Berlaku umum, tidak per periode.')
@section('page-actions')
    <a href="{{ route('soft-comp.index') }}" class="btn-secondary btn-sm">Kembali ke Soft Comp</a>
    <button type="button" class="btn-success btn-sm" onclick="bukaTambahStandar();">+ Tambah Standar</button>
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <div id="pesanHalaman" class="mb-3"></div>

        <div class="flex flex-wrap items-end gap-3 mb-4">
            <div class="relative max-w-md flex-1 min-w-64" x-data="pakDropdown('f_filter_departemen', '-- Semua Departemen --')" @click.outside="open = false">
                <label class="form-label">Departemen</label>
                <select class="sr-only" id="f_filter_departemen" onchange="loadStandar();">
                    <option value="">-- Semua Departemen --</option>
                    @foreach($departemenList as $dep)
                        <option value="{{ $dep->id }}">{{ $dep->nama }}</option>
                    @endforeach
                </select>
                <button type="button" class="form-select flex items-center justify-between" @click="toggle()">
                    <span :class="{ 'form-select-placeholder': !label }" x-text="label || placeholder"></span>
                </button>
                <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                    <template x-for="opt in options" :key="opt.value">
                        <li class="dropdown-option" :class="{ active: opt.value === value }"
                            @click="pilih(opt.value); loadStandar();" x-text="opt.text"></li>
                    </template>
                </ul>
            </div>
            <div class="ml-auto flex gap-2">
                <a id="linkExportPdf" href="#" class="btn-outline-danger" target="_blank">Export PDF</a>
                <a id="linkExportExcel" href="#" class="btn-outline-success">Export Excel</a>
            </div>
        </div>

        <div id="kontrolStandar"></div>
        <div class="overflow-x-auto">
        <table class="table-modern" style="width:100%">
            <thead><tr><th>No</th><th>Departemen</th><th>Jabatan</th><th>Kompetensi</th><th>Kategori</th><th>Std</th><th class="w-24">Aksi</th></tr></thead>
            <tbody id="bodyStandar"></tbody>
        </table>
        </div>
        <div id="navStandar"></div>
        <p class="text-xs text-slate-500 mt-3">Std <strong>0</strong> berarti kompetensi tersebut tidak berlaku untuk jabatan itu dan tidak ikut dihitung saat penilaian.</p>
    </div>
</div>

<!-- Modal Tambah Standar (matriks jabatan x soal) -->
<div class="modal" id="modalStandar" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog modal-lg">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Tambah Standar Soft Comp</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <div class="relative mb-4" x-data="pakDropdown('f_departemen_id', '-- Semua Departemen --')" @click.outside="open = false">
            <label class="form-label">Departemen</label>
            <select class="sr-only" id="f_departemen_id" onchange="muatOpsi();">
                <option value="">-- Semua Departemen --</option>
                @foreach($departemenList as $dep)
                    <option value="{{ $dep->id }}">{{ $dep->nama }}</option>
                @endforeach
            </select>
            <button type="button" class="form-select flex items-center justify-between" @click="toggle()">
                <span :class="{ 'form-select-placeholder': !label }" x-text="label || placeholder"></span>
            </button>
            <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                <template x-for="opt in options" :key="opt.value">
                    <li class="dropdown-option" :class="{ active: opt.value === value }"
                        @click="pilih(opt.value); muatOpsi();" x-text="opt.text"></li>
                </template>
            </ul>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <div class="flex items-center justify-between mb-2">
                    <label class="form-label mb-0">Jabatan</label>
                    <button type="button" class="btn-ikon-teks-edit" onclick="centangSemua('jabatan');">Pilih semua</button>
                </div>
                <div class="border border-slate-200 rounded-lg p-2 max-h-64 overflow-y-auto space-y-1" id="daftarJabatan">
                    <p class="text-sm text-muted p-2">Memuat...</p>
                </div>
            </div>
            <div>
                <div class="flex items-center justify-between mb-2">
                    <label class="form-label mb-0">Soal / Kompetensi</label>
                    <button type="button" class="btn-ikon-teks-edit" onclick="centangSemua('soal');">Pilih semua</button>
                </div>
                <div class="border border-slate-200 rounded-lg p-2 max-h-64 overflow-y-auto space-y-1" id="daftarSoal">
                    <p class="text-sm text-muted p-2">Memuat...</p>
                </div>
            </div>
        </div>

        <p class="text-xs text-slate-500 mt-3">Nilai Std terisi otomatis dari jenjang jabatan (jabatan lebih senior = std lebih tinggi) dan tetap bisa diubah per baris setelah tersimpan. Kombinasi yang sudah ada akan dilewati.</p>
        <div id="pesanStandar" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-success" onclick="simpanStandar();">Simpan</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Ubah Std -->
<div class="modal" id="modalStd" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog !max-w-md">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Ubah Nilai Standar</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <p class="text-sm text-slate-600 mb-4" id="judulStd"></p>
        <form id="formStd">
            <input type="hidden" id="standar_id" value="">
            <label class="form-label">Nilai Std (0&ndash;5)</label>
            <input class="form-input" id="f_std" type="number" min="0" max="5" required>
            <p class="text-xs text-slate-500 mt-1">Isi 0 jika kompetensi ini tidak berlaku untuk jabatan tersebut.</p>
        </form>
        <div id="pesanStd" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-success" onclick="simpanStd();">Simpan</button>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const ROUTE = {
    data: "{{ route('soft-comp.standar.data') }}",
    opsi: "{{ route('soft-comp.standar.opsi') }}",
    store: "{{ route('soft-comp.standar.store') }}",
    base: "{{ url('/soft-comp/standar') }}",
    exportPdf: "{{ route('soft-comp.standar.export.pdf') }}",
    exportExcel: "{{ route('soft-comp.standar.export.excel') }}",
};

// Link export selalu mengikuti filter yang sedang aktif, supaya isi file sama dengan layar.
function updateLinkExport(){
    var dep = document.getElementById('f_filter_departemen').value;
    var qs = dep ? '?departemen_id=' + encodeURIComponent(dep) : '';
    document.getElementById('linkExportPdf').href = ROUTE.exportPdf + qs;
    document.getElementById('linkExportExcel').href = ROUTE.exportExcel + qs;
}

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

const tabelStandar = pakTabel({
    body: 'bodyStandar',
    kontrol: 'kontrolStandar',
    navigasi: 'navStandar',
    kolom: 7,
    kosong: 'Belum ada standar Soft Comp',
    baris: function(s, i){
        var tr = document.createElement('tr');
        var badgeStd = s.std === 0
            ? '<span class="badge-secondary">0 &middot; tidak berlaku</span>'
            : '<span class="badge-info">'+s.std+'</span>';
        tr.innerHTML =
            '<td>'+(i+1)+'</td>' +
            '<td>'+escapeHtml(s.departemen)+'</td>' +
            '<td>'+escapeHtml(s.jabatan)+'</td>' +
            '<td class="font-medium">'+escapeHtml(s.kompetensi)+'</td>' +
            '<td>'+escapeHtml(s.tipe)+'</td>' +
            '<td>'+badgeStd+'</td>' +
            '<td></td>';
        var aksi = tr.querySelector('td:last-child');
        aksi.className = 'flex gap-1';
        aksi.append(
            pakTombolIkon('edit', 'Ubah Std', function(){ bukaUbahStd(s); }),
            pakTombolIkon('hapus', 'Hapus', function(){ hapusStandar(s.id); })
        );
        return tr;
    },
});

function loadStandar(){
    updateLinkExport();
    var dep = document.getElementById('f_filter_departemen').value;
    var url = ROUTE.data + (dep ? '?departemen_id=' + encodeURIComponent(dep) : '');
    fetch(url, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => { tabelStandar.set(res.pesan === 'berhasil' ? res.data : []); });
}

/* ---------------- Tambah massal ---------------- */

function bukaTambahStandar(){
    document.getElementById('pesanStandar').innerHTML = '';
    // Ikuti filter departemen yang sedang dipakai di halaman
    document.getElementById('f_departemen_id').value = document.getElementById('f_filter_departemen').value;
    pakDropdownSync('f_departemen_id');
    muatOpsi();
    pakModalOpen('modalStandar');
}

function muatOpsi(){
    var dep = document.getElementById('f_departemen_id').value;
    var url = ROUTE.opsi + (dep ? '?departemen_id=' + encodeURIComponent(dep) : '');

    document.getElementById('daftarJabatan').innerHTML = '<p class="text-sm text-muted">Memuat...</p>';
    document.getElementById('daftarSoal').innerHTML = '<p class="text-sm text-muted">Memuat...</p>';

    fetch(url, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.pesan !== 'berhasil') return;

            var wadahJabatan = document.getElementById('daftarJabatan');
            wadahJabatan.innerHTML = '';
            if(res.jabatan.length === 0){
                wadahJabatan.innerHTML = '<p class="text-sm text-muted">Tidak ada jabatan di departemen ini.</p>';
            }
            res.jabatan.forEach(function(j){
                var label = document.createElement('label');
                label.className = 'flex items-center gap-2 text-sm p-2 rounded-lg hover:bg-teal-50 cursor-pointer has-[:checked]:bg-teal-50';
                label.innerHTML =
                    '<input type="checkbox" class="h-4 w-4 accent-teal-600" data-jabatan value="'+j.id+'">' +
                    '<span>'+escapeHtml(j.nama)+' <span class="text-slate-400">&middot; std '+j.usulan_std+'</span></span>';
                wadahJabatan.appendChild(label);
            });

            var wadahSoal = document.getElementById('daftarSoal');
            wadahSoal.innerHTML = '';
            if(res.soal.length === 0){
                wadahSoal.innerHTML = '<p class="text-sm text-muted">Belum ada soal. Tambahkan di menu Soal & Kategori.</p>';
            }
            res.soal.forEach(function(s){
                var label = document.createElement('label');
                label.className = 'flex items-center gap-2 text-sm p-2 rounded-lg hover:bg-teal-50 cursor-pointer has-[:checked]:bg-teal-50';
                // Soal Kompetensi Inti otomatis tercentang (ikut sistem lama)
                label.innerHTML =
                    '<input type="checkbox" class="h-4 w-4 accent-teal-600" data-soal value="'+s.id+'"'+(s.inti ? ' checked' : '')+'>' +
                    '<span>'+escapeHtml(s.kompetensi)+' <span class="text-slate-400">&middot; '+escapeHtml(s.tipe)+'</span></span>';
                wadahSoal.appendChild(label);
            });
        });
}

function centangSemua(jenis){
    var sel = jenis === 'jabatan' ? '[data-jabatan]' : '[data-soal]';
    var wadah = jenis === 'jabatan' ? 'daftarJabatan' : 'daftarSoal';
    var kotak = document.getElementById(wadah).querySelectorAll(sel);
    // Toggle: kalau semua sudah tercentang, lepaskan semua
    var semuaTercentang = kotak.length > 0 && Array.from(kotak).every(function(k){ return k.checked; });
    kotak.forEach(function(k){ k.checked = ! semuaTercentang; });
}

function simpanStandar(){
    kosongkanPesan('pesanStandar');
    var body = new URLSearchParams();
    document.getElementById('daftarJabatan').querySelectorAll('[data-jabatan]:checked').forEach(function(k){
        body.append('jabatan_id[]', k.value);
    });
    document.getElementById('daftarSoal').querySelectorAll('[data-soal]:checked').forEach(function(k){
        body.append('soal_id[]', k.value);
    });

    tanganiResponse(
        fetch(ROUTE.store, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanStandar',
        function(res){
            pakModalClose('modalStandar');
            var pesan = res.ditambah + ' standar ditambahkan';
            if(res.dilewati > 0){ pesan += ', ' + res.dilewati + ' dilewati karena sudah ada'; }
            tampilkanSukses('pesanHalaman', pesan + '.');
            loadStandar();
        }
    );
}

/* ---------------- Ubah std ---------------- */

function bukaUbahStd(s){
    document.getElementById('standar_id').value = s.id;
    document.getElementById('judulStd').textContent = s.jabatan + ' — ' + s.kompetensi;
    document.getElementById('f_std').value = s.std;
    document.getElementById('pesanStd').innerHTML = '';
    pakModalOpen('modalStd');
}

function simpanStd(){
    kosongkanPesan('pesanStd');
    var id = document.getElementById('standar_id').value;
    var body = new URLSearchParams();
    body.append('_method', 'PUT');
    body.append('std', document.getElementById('f_std').value);

    tanganiResponse(
        fetch(ROUTE.base + '/' + id, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanStd',
        function(res){ pakModalClose('modalStd'); loadStandar(); }
    );
}

function hapusStandar(id){
    pakKonfirmasi('Yakin ingin menghapus standar ini?', function(){
        kosongkanPesan('pesanHalaman');
        tanganiResponse(
            fetch(ROUTE.base + '/' + id, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' }
            }),
            'pesanHalaman',
            function(res){ loadStandar(); },
            function(status){ if(status === 404) loadStandar(); }
        );
    });
}

document.addEventListener('DOMContentLoaded', loadStandar);
</script>
@endsection
