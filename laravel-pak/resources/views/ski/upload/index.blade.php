@extends('layouts.app')

@section('title', 'Upload Evidence SKI - PAK Laravel')

@section('content')
<div class="card shadow-sm">
    <div class="card-header"><h5 class="mb-0">Upload Evidence SKI Tahun {{ $periode }}</h5></div>
    <div class="card-body">
        <div class="d-flex align-items-center gap-4 flex-wrap">
            <div class="employee-avatar-fallback">{{ strtoupper(substr($user->nama, 0, 1)) }}</div>
            <table class="table table-borderless mb-0" style="width:auto;">
                <tr><th>NIK</th><td>&nbsp;:&nbsp;</td><td>{{ $user->nik }}</td></tr>
                <tr><th>Nama</th><td>&nbsp;:&nbsp;</td><td>{{ $user->nama }}</td></tr>
                <tr><th>Jabatan</th><td>&nbsp;:&nbsp;</td><td>{{ $user->jabatan ?? '-' }}</td></tr>
                <tr><th>Departemen</th><td>&nbsp;:&nbsp;</td><td>{{ $user->departemen ?? '-' }}</td></tr>
            </table>
        </div>
    </div>
</div>

<div class="card shadow-sm mt-3">
    <div class="card-body">
        <div id="pesanHalaman" class="mb-3"></div>
        <div class="table-responsive">
        <table class="table table-hover" style="width:100%">
            <thead><tr><th>Soal SKI</th><th>Tipe</th><th>Status</th><th>Jml Evidence</th><th>Aksi</th></tr></thead>
            <tbody id="bodySoal"></tbody>
        </table>
        </div>
    </div>
</div>

<!-- Modal Upload Evidence -->
<div class="modal" id="modalUpload" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Upload Evidence</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="formUpload">
            <input type="hidden" id="upload_soal_id" value="">
            <div class="mb-3">
                <label class="form-label">Nama Evidence</label>
                <input class="form-control" id="f_nama_file" type="text" placeholder="Nama evidence harap diisi" required>
            </div>
            <div class="mb-3">
                <label class="form-label">File</label>
                <input class="form-control" id="f_file" type="file" accept=".pdf,.xls,.xlsx" required>
                <small class="text-muted">Format PDF/XLS/XLSX, maksimum 33MB.</small>
            </div>
        </form>
        <div class="progress mb-2" style="height:18px;">
            <div class="progress-bar" style="width:0%;"></div>
        </div>
        <div id="pesanUpload"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-success" onclick="uploadEvidence();">Upload</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Daftar Evidence -->
<div class="modal" id="modalEvidence" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Daftar Evidence</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div id="pesanEvidence" class="mb-2"></div>
        <table class="table table-bordered">
            <thead><tr><th>Nama Evidence</th><th>File</th><th>Aksi</th></tr></thead>
            <tbody id="bodyEvidence"></tbody>
        </table>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Penjelasan Ketercapaian -->
<div class="modal" id="modalPenjelasan" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Penjelasan Ketercapaian</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="penjelasan_standar_id" value="">
        <textarea class="form-control" id="f_penjelasan" rows="5"></textarea>
        <div id="pesanPenjelasan" class="mt-2"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-success" onclick="simpanPenjelasan();">Simpan</button>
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
        ? '<span class="badge bg-success">Approved</span>'
        : '<span class="badge bg-warning text-dark">Belum Approve</span>';
}

function loadSoal(){
    fetch(ROUTE.data + '?periode=' + PERIODE_AKTIF, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            var body = document.getElementById('bodySoal');
            body.innerHTML = '';
            if(res.pesan !== 'berhasil' || res.data.length === 0){
                body.innerHTML = '<tr><td colspan="5" class="text-center text-muted">Belum ada soal SKI</td></tr>';
                return;
            }
            res.data.forEach(function(s){
                var tr = document.createElement('tr');
                tr.innerHTML =
                    '<td>'+escapeHtml(s.soal)+'</td>' +
                    '<td>'+escapeHtml(s.tipe)+'</td>' +
                    '<td>'+renderStatus(s.app)+'</td>' +
                    '<td>'+s.jumlah_evidence+'</td>' +
                    '<td></td>';
                var aksi = tr.querySelector('td:last-child');

                if(s.app === 'y'){
                    var btnUpload = document.createElement('button');
                    btnUpload.className = 'btn btn-sm btn-warning me-1 mb-1'; btnUpload.textContent = 'Upload Evidence';
                    btnUpload.onclick = function(){ bukaUpload(s.soal_ski_id); };
                    aksi.appendChild(btnUpload);

                    var btnPenjelasan = document.createElement('button');
                    btnPenjelasan.className = 'btn btn-sm btn-primary me-1 mb-1'; btnPenjelasan.textContent = 'Penjelasan';
                    btnPenjelasan.onclick = function(){ bukaPenjelasan(s.standar_id, s.penjelasan); };
                    aksi.appendChild(btnPenjelasan);
                }else{
                    var info = document.createElement('span');
                    info.className = 'text-muted small me-1'; info.textContent = 'Menunggu approval atasan';
                    aksi.appendChild(info);
                }

                var btnLihat = document.createElement('button');
                btnLihat.className = 'btn btn-sm btn-info mb-1'; btnLihat.textContent = 'Lihat Evidence';
                btnLihat.onclick = function(){ lihatEvidence(s.soal_ski_id); };
                aksi.appendChild(btnLihat);

                body.appendChild(tr);
            });
        });
}

function bukaUpload(soalId){
    document.getElementById('formUpload').reset();
    document.getElementById('upload_soal_id').value = soalId;
    kosongkanPesan('pesanUpload');
    document.querySelector('#modalUpload .progress-bar').style.width = '0%';
    new bootstrap.Modal(document.getElementById('modalUpload')).show();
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
            bootstrap.Modal.getInstance(document.getElementById('modalUpload')).hide();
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
    new bootstrap.Modal(document.getElementById('modalEvidence')).show();
    fetch(ROUTE.evidenceListBase + '/' + soalId + '/evidence?periode=' + PERIODE_AKTIF, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            var body = document.getElementById('bodyEvidence');
            body.innerHTML = '';
            if(res.pesan !== 'berhasil' || res.data.length === 0){
                body.innerHTML = '<tr><td colspan="3" class="text-center text-muted">Belum ada evidence</td></tr>';
                return;
            }
            res.data.forEach(function(e){
                var tr = document.createElement('tr');
                tr.innerHTML =
                    '<td>'+escapeHtml(e.nama_file || '-')+'</td>' +
                    '<td><a href="/storage/'+e.file_path+'" target="_blank">Download</a></td>' +
                    '<td></td>';
                var btnHapus = document.createElement('button');
                btnHapus.className = 'btn btn-sm btn-danger'; btnHapus.textContent = 'Hapus';
                btnHapus.onclick = function(){ hapusEvidence(e.id, soalId); };
                tr.querySelector('td:last-child').appendChild(btnHapus);
                body.appendChild(tr);
            });
        });
}

function hapusEvidence(evidenceId, soalId){
    if(!confirm('Yakin ingin menghapus evidence ini?')) return;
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
}

function bukaPenjelasan(standarId, penjelasanSaatIni){
    document.getElementById('penjelasan_standar_id').value = standarId;
    document.getElementById('f_penjelasan').value = penjelasanSaatIni || '';
    kosongkanPesan('pesanPenjelasan');
    new bootstrap.Modal(document.getElementById('modalPenjelasan')).show();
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
                bootstrap.Modal.getInstance(document.getElementById('modalPenjelasan')).hide();
                loadSoal();
            }, 800);
        }
    );
}

document.addEventListener('DOMContentLoaded', loadSoal);
</script>
@endsection
