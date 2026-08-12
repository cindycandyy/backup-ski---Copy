@extends('layouts.app')

@section('title', 'Upload Evidence SoftComp - PAK Laravel')

@section('page-title', 'Upload Evidence SoftComp Tahun ' . $periode)
@section('page-actions')
    <a href="{{ route('dashboard') }}" class="btn-secondary btn-sm">Kembali ke Dashboard</a>
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <div class="flex items-center gap-5 flex-wrap">
            @if($user->foto)
            <img src="{{ asset('storage/fotoProfil/'.$user->foto) }}" alt="Foto profil {{ $user->nama }}" class="w-16 h-16 rounded-full object-cover">
            @else
            <div class="employee-avatar-fallback">{{ strtoupper(substr($user->nama, 0, 1)) }}</div>
            @endif
            <table class="text-sm">
                <tr><th class="text-left font-semibold text-slate-600 pr-2 py-0.5">NIK</th><td class="pr-2">:</td><td>{{ $user->nik }}</td></tr>
                <tr><th class="text-left font-semibold text-slate-600 pr-2 py-0.5">Nama</th><td class="pr-2">:</td><td>{{ $user->nama }}</td></tr>
                <tr><th class="text-left font-semibold text-slate-600 pr-2 py-0.5">Jabatan</th><td class="pr-2">:</td><td>{{ $user->jabatan ?? 'Belum diatur' }}</td></tr>
                <tr><th class="text-left font-semibold text-slate-600 pr-2 py-0.5">Departemen</th><td class="pr-2">:</td><td>{{ $user->departemen ?? 'Belum diatur' }}</td></tr>
            </table>
        </div>
    </div>
</div>

<div class="card mt-6">
    <div class="card-body">
        <div id="pesanHalaman" class="mb-3"></div>
        <div id="kontrolSoal"></div>
        <div class="overflow-x-auto">
        <table class="table-modern" style="width:100%">
            <thead><tr><th>Soal SoftComp</th><th>Tipe</th><th>Status</th><th>Jml Evidence</th><th>Aksi</th></tr></thead>
            <tbody id="bodySoal"></tbody>
        </table>
        </div>
        <div id="navSoal"></div>
    </div>
</div>

<!-- Modal Upload Evidence -->
<div class="modal" id="modalUpload" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Upload Evidence</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <form id="formUpload" class="space-y-4">
            <input type="hidden" id="upload_soal_id" value="">
            <div>
                <label class="form-label">Nama Evidence</label>
                <input class="form-input" id="f_nama_file" type="text" placeholder="Nama evidence harap diisi" required>
            </div>
            <div>
                <label class="form-label">File</label>
                <input class="form-input" id="f_file" type="file" accept=".pdf,.xls,.xlsx" required>
                <small class="text-slate-500 text-xs">Format PDF/XLS/XLSX, maksimum 33MB.</small>
            </div>
        </form>
        <div class="w-full h-4 rounded-full bg-slate-200 overflow-hidden mt-3">
            <div class="progress-bar h-full bg-teal-600 transition-all" style="width:0%;"></div>
        </div>
        <div id="pesanUpload" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-success" onclick="uploadEvidence();">Upload</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Daftar Evidence -->
<div class="modal" id="modalEvidence" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog modal-lg">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Daftar Evidence</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <div id="pesanEvidence" class="mb-3"></div>
        <table class="table-bordered w-full">
            <thead><tr><th>Nama Evidence</th><th>File</th><th>Aksi</th></tr></thead>
            <tbody id="bodyEvidence"></tbody>
        </table>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Tutup</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Preview PDF Inline -->
<div class="modal" id="modalPreviewEvidence" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog modal-lg">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900" id="judulPreviewEvidence">Preview Evidence</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-0">
        <embed id="embedPreviewEvidence" src="" type="application/pdf" style="width:100%; height:75vh;">
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <a id="linkBukaTabBaru" href="#" target="_blank" class="btn-secondary">Buka di Tab Baru</a>
        <button type="button" class="btn-secondary" @click="open = false">Tutup</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Penjelasan Ketercapaian -->
<div class="modal" id="modalPenjelasan" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog modal-lg">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Penjelasan Ketercapaian</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <input type="hidden" id="penjelasan_standar_id" value="">
        <textarea class="form-input" id="f_penjelasan" rows="5"></textarea>
        <div id="pesanPenjelasan" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-success" onclick="simpanPenjelasan();">Simpan</button>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const PERIODE_AKTIF = {{ $periode }};
const ROUTE = {
    data: "{{ route('ski.upload.data') }}",
    evidenceListBase: "{{ url('/ski/upload/soal') }}",
    evidenceStore: "{{ route('ski.upload.evidence.store') }}",
    evidenceDestroyBase: "{{ url('/ski/upload/evidence') }}",
    penjelasanBase: "{{ url('/ski/upload/standar') }}",
};

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

function renderStatus(app){
    return app === 'y'
        ? '<span class="badge-success">Approved</span>'
        : '<span class="badge-warning">Belum Approve</span>';
}

const tabelSoal = pakTabel({
    body: 'bodySoal',
    kontrol: 'kontrolSoal',
    navigasi: 'navSoal',
    kolom: 5,
    kosong: 'Belum ada soal SoftComp',
    baris: function(s){
        var tr = document.createElement('tr');
        tr.innerHTML =
            '<td>'+escapeHtml(s.soal)+'</td>' +
            '<td>'+escapeHtml(s.tipe)+'</td>' +
            '<td>'+renderStatus(s.app)+'</td>' +
            '<td>'+s.jumlah_evidence+'</td>' +
            '<td></td>';
        var aksi = tr.querySelector('td:last-child');
        aksi.className = 'flex flex-wrap gap-1.5';

        if(s.app === 'y'){
            var btnUpload = document.createElement('button');
            btnUpload.className = 'btn-warning btn-sm min-w-[110px]'; btnUpload.innerHTML = pakIcon(LucideIcons.Upload) + ' Upload Evidence';
            btnUpload.onclick = function(){ bukaUpload(s.soal_ski_id); };
            aksi.appendChild(btnUpload);

            var btnPenjelasan = document.createElement('button');
            btnPenjelasan.className = 'btn-primary btn-sm min-w-[110px]'; btnPenjelasan.innerHTML = pakIcon(LucideIcons.FileText) + ' Penjelasan';
            btnPenjelasan.onclick = function(){ bukaPenjelasan(s.standar_id, s.penjelasan); };
            aksi.appendChild(btnPenjelasan);
        }else{
            var info = document.createElement('span');
            info.className = 'text-muted text-sm self-center'; info.textContent = 'Menunggu approval atasan';
            aksi.appendChild(info);
        }

        var btnLihat = document.createElement('button');
        btnLihat.className = 'btn-info btn-sm min-w-[110px]'; btnLihat.innerHTML = pakIcon(LucideIcons.Eye) + ' Lihat Evidence';
        btnLihat.onclick = function(){ lihatEvidence(s.soal_ski_id); };
        aksi.appendChild(btnLihat);

        return tr;
    },
});

function loadSoal(){
    fetch(ROUTE.data + '?periode=' + PERIODE_AKTIF, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            tabelSoal.set(res.pesan === 'berhasil' ? res.data : []);
        });
}

function bukaUpload(soalId){
    document.getElementById('formUpload').reset();
    document.getElementById('upload_soal_id').value = soalId;
    kosongkanPesan('pesanUpload');
    document.querySelector('#modalUpload .progress-bar').style.width = '0%';
    pakModalOpen('modalUpload');
}

function uploadEvidence(){
    kosongkanPesan('pesanUpload');
    var formData = new FormData();
    formData.append('soal_ski_id', document.getElementById('upload_soal_id').value);
    formData.append('periode', PERIODE_AKTIF);
    formData.append('nama_file', document.getElementById('f_nama_file').value);
    var fileInput = document.getElementById('f_file');
    if(fileInput.files.length > 0){
        formData.append('file', fileInput.files[0]);
    }

    var xhr = new XMLHttpRequest();
    xhr.open('POST', ROUTE.evidenceStore);
    xhr.setRequestHeader('X-CSRF-TOKEN', CSRF_TOKEN);
    xhr.setRequestHeader('Accept', 'application/json');
    xhr.upload.addEventListener('progress', function(evt){
        if(evt.lengthComputable){
            var pct = (evt.loaded / evt.total) * 100;
            document.querySelector('#modalUpload .progress-bar').style.width = pct + '%';
        }
    });
    xhr.onload = function(){
        var errMsg = extractErrorMessageXhr(xhr);
        if(errMsg){
            tampilkanError('pesanUpload', errMsg);
            return;
        }
        tampilkanSukses('pesanUpload', 'Evidence berhasil diunggah.');
        setTimeout(function(){
            pakModalClose('modalUpload');
            loadSoal();
        }, 800);
    };
    xhr.onerror = function(){
        tampilkanError('pesanUpload', 'Tidak dapat terhubung ke server, silakan coba lagi.');
    };
    xhr.send(formData);
}

function lihatEvidence(soalId){
    kosongkanPesan('pesanEvidence');
    document.getElementById('bodyEvidence').innerHTML = '<tr><td colspan="3" class="text-center text-muted">Memuat...</td></tr>';
    pakModalOpen('modalEvidence');
    fetch(ROUTE.evidenceListBase + '/' + soalId + '/evidence?periode=' + PERIODE_AKTIF, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            var body = document.getElementById('bodyEvidence');
            body.innerHTML = '';
            if(res.pesan !== 'berhasil' || res.data.length === 0){
                body.innerHTML = '<tr><td colspan="3" class="text-center text-muted py-6">Belum ada evidence</td></tr>';
                return;
            }
            res.data.forEach(function(e){
                var tr = document.createElement('tr');
                var isPdf = /\.pdf$/i.test(e.file_path || '');
                var linkFile = isPdf
                    ? '<a href="#" onclick="bukaPreviewEvidence(\''+escapeHtml(e.file_path)+'\', \''+escapeHtml(e.nama_file || 'Evidence')+'\'); return false;" class="text-teal-600 hover:underline">Preview</a> &middot; <a href="/storage/'+e.file_path+'" target="_blank" class="text-teal-600 hover:underline">Download</a>'
                    : '<a href="/storage/'+e.file_path+'" target="_blank" class="text-teal-600 hover:underline">Download</a>';
                tr.innerHTML =
                    '<td>'+escapeHtml(e.nama_file || '-')+'</td>' +
                    '<td>'+linkFile+'</td>' +
                    '<td></td>';
                var aksi = tr.querySelector('td:last-child');
                aksi.className = 'flex gap-1';
                aksi.appendChild(pakTombolIkon('hapus', 'Hapus', function(){ hapusEvidence(e.id, soalId); }));
                body.appendChild(tr);
            });
        });
}

function bukaPreviewEvidence(filePath, namaFile){
    var url = '/storage/' + filePath;
    document.getElementById('judulPreviewEvidence').textContent = 'Preview — ' + namaFile;
    document.getElementById('embedPreviewEvidence').src = url;
    document.getElementById('linkBukaTabBaru').href = url;
    pakModalOpen('modalPreviewEvidence');
}

function hapusEvidence(evidenceId, soalId){
    pakKonfirmasi('Yakin ingin menghapus evidence ini?', function(){
        kosongkanPesan('pesanEvidence');
        tanganiResponse(
            fetch(ROUTE.evidenceDestroyBase + '/' + evidenceId, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' }
            }),
            'pesanEvidence',
            function(res){
                lihatEvidence(soalId);
                loadSoal();
            }
        );
    });
}

function bukaPenjelasan(standarId, penjelasanSaatIni){
    document.getElementById('penjelasan_standar_id').value = standarId;
    document.getElementById('f_penjelasan').value = penjelasanSaatIni || '';
    kosongkanPesan('pesanPenjelasan');
    pakModalOpen('modalPenjelasan');
}

function simpanPenjelasan(){
    kosongkanPesan('pesanPenjelasan');
    var standarId = document.getElementById('penjelasan_standar_id').value;
    var body = new URLSearchParams();
    body.append('_method', 'PUT');
    body.append('penjelasan', document.getElementById('f_penjelasan').value);

    tanganiResponse(
        fetch(ROUTE.penjelasanBase + '/' + standarId + '/penjelasan', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanPenjelasan',
        function(res){
            tampilkanSukses('pesanPenjelasan', 'Penjelasan berhasil disimpan.');
            setTimeout(function(){
                pakModalClose('modalPenjelasan');
                loadSoal();
            }, 800);
        }
    );
}

document.addEventListener('DOMContentLoaded', loadSoal);
</script>
@endsection
