@extends('layouts.app')

@section('title', 'SKI Karyawan - PAK Laravel')

@section('content')
<div class="card shadow-sm">
    <div class="card-header"><h4 class="mb-0">SKI Karyawan Tahun {{ $periode }}</h4></div>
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
        <ul class="nav nav-tabs" role="tablist">
            <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tabKinerja">Target Kinerja</a></li>
            <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tabWajib">Target Wajib</a></li>
        </ul>
        <div class="tab-content mt-3">
            <div id="tabKinerja" class="tab-pane fade show active">
                <div class="d-flex justify-content-end mb-2">
                    <button type="button" class="btn btn-sm btn-primary" onclick="bukaIsiKpi(null);">Tambah KPI</button>
                </div>
                <div class="table-responsive">
                <table id="tableKpi" class="table table-hover" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama KPI</th>
                            <th>Tipe KPI</th>
                            <th>Bobot</th>
                            <th>Progress Capaian (Q1 - Q4)</th>
                            <th>Capaian</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="bodyKpi"></tbody>
                    <tfoot>
                        <tr style="font-weight:bold;background:#f8f9fa;">
                            <th colspan="3">TOTAL</th>
                            <th id="totalBobot">0%</th>
                            <th></th>
                            <th id="totalPencapaian">0%</th>
                            <th></th>
                        </tr>
                    </tfoot>
                </table>
                </div>
            </div>
            <div id="tabWajib" class="tab-pane fade">
                <div class="table-responsive">
                <table id="tableBoundary" class="table table-hover" style="width:100%">
                    <thead><tr><th>Nama Indikator</th><th>Status Dampak</th><th>Status Pencapaian</th><th>Keterangan</th></tr></thead>
                    <tbody id="bodyBoundary"></tbody>
                </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Lihat Detail -->
<div class="modal" id="modalDetail" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Detail KPI</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="isiModalDetail" style="max-height:calc(100vh - 220px);overflow-y:auto;">Memuat...</div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Isi KPI -->
<div class="modal" id="modalIsiKpi" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Isi KPI</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="formIsiKpi">
            <input type="hidden" id="kpi_id" name="id" value="">
            <div class="mb-3">
                <label class="form-label">Nama</label>
                <input class="form-control" id="f_nama" name="nama" type="text" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Definisi</label>
                <textarea class="form-control" id="f_definisi" name="definisi" rows="3"></textarea>
            </div>
            <div class="mb-3">
                <label class="form-label">Tujuan KPI</label>
                <textarea class="form-control" id="f_tujuan_kpi" name="tujuan_kpi" rows="3"></textarea>
            </div>
            <div class="mb-3">
                <label class="form-label">Tipe KPI</label>
                <select class="form-select" id="f_tipe_kpi" name="tipe_kpi" required>
                    <option value="">-- Pilih Tipe KPI --</option>
                    <option value="Teknis Unit Kerja">Teknis Unit Kerja</option>
                    <option value="Teknis Individu">Teknis Individu</option>
                    <option value="Kepemimpinan">Kepemimpinan</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Bobot (%)</label>
                <input class="form-control" id="f_bobot" name="bobot" type="number" min="0" max="100" step="0.01" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Tipe Validitas</label>
                <select class="form-select" id="f_tipe_validitas" name="tipe_validitas" required>
                    <option value="">-- Pilih Tipe Validitas --</option>
                    <option value="ACTIVITY">ACTIVITY</option>
                    <option value="DOKUMEN">DOKUMEN</option>
                    <option value="SISTEM">SISTEM</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Formula Penilaian</label>
                <textarea class="form-control" id="f_formula_penilaian" name="formula_penilaian" rows="3"></textarea>
            </div>
        </form>
        <div id="pesanIsiKpi"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-success" onclick="simpanKpi();">Simpan</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Upload Capaian Kuartal -->
<div class="modal" id="modalUploadCapaian" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Upload Capaian Kuartal</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="formUploadCapaian" enctype="multipart/form-data">
            <input type="hidden" id="upload_kpi_id" name="kpi_individu_id" value="">
            <div class="mb-3">
                <label class="form-label">Kuartal</label>
                <select class="form-select" id="upload_kuartal" name="kuartal">
                    <option value="Q1">Q1</option>
                    <option value="Q2">Q2</option>
                    <option value="Q3">Q3</option>
                    <option value="Q4">Q4</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Persentase Capaian (%)</label>
                <input class="form-control" id="persentase_capaian" name="persentase_capaian" type="number" min="0" max="100" step="0.01" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Dokumen Pendukung (opsional)</label>
                <input class="form-control" id="dokumen_pendukung" name="dokumen_pendukung" type="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.xls,.xlsx">
                <small class="text-muted">Format PDF/DOC/JPG/PNG/XLS, maksimum 5MB.</small>
            </div>
        </form>
        <div class="progress" style="height:18px;">
            <div class="progress-bar" style="width:0%;"></div>
        </div>
        <div id="pesanUploadCapaian"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-success" onclick="uploadCapaian();">Simpan</button>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
const PERIODE_AKTIF = {{ $periode }};
const CSRF_TOKEN = '{{ csrf_token() }}';
const ROUTE = {
    data: "{{ route('kpi.data') }}",
    store: "{{ route('kpi.store') }}",
    boundary: "{{ route('kpi.boundary') }}",
    capaian: "{{ route('kpi.capaian.store') }}",
    showBase: "{{ url('/kpi-individu') }}"
};

function warnaSegmenJs(persen){
    // SINKRONKAN dengan KpiScoreCalculator::warnaSegmen() jika threshold berubah.
    if(persen === null || persen === undefined) return '#e0e0e0';
    if(persen < 40) return '#dc3545';
    if(persen < 80) return '#ffc107';
    return '#28a745';
}

function renderProgressBar(capaian){
    var quarters = ['Q1','Q2','Q3','Q4'];
    var segHtml = '<div class="kpi-progress-4seg">';
    var labelHtml = '<div class="kpi-quarter-labels">';
    quarters.forEach(function(q){
        var v = capaian[q];
        var warna = warnaSegmenJs(v);
        var title = q + ': ' + (v === null || v === undefined ? 'belum ada data' : v + '%');
        segHtml += '<div class="seg" data-q="'+q+'" style="background:'+warna+';" title="'+title+'"></div>';
        labelHtml += '<span>'+q+'<br>'+(v === null || v === undefined ? '-' : v+'%')+'</span>';
    });
    segHtml += '</div>';
    labelHtml += '</div>';
    return segHtml + labelHtml;
}

function renderAvgLabel(achievement){
    if(achievement === null || achievement === undefined){
        return '<div class="kpi-avg-label text-muted">Belum ada capaian diupload</div>';
    }
    return '<div class="kpi-avg-label">Rata-rata: '+parseFloat(achievement).toFixed(2)+'%</div>';
}

function renderBadgeTipeKpi(tipe){
    var kelas = {'Teknis Unit Kerja':'bg-primary','Teknis Individu':'bg-info','Kepemimpinan':'bg-warning text-dark'}[tipe] || 'bg-secondary';
    return '<span class="badge '+kelas+'">'+tipe+'</span>';
}

function renderBadgeRewardPunishment(rp){
    var kelas = {'Reward':'bg-success','Punishment':'bg-danger','Reward & Punishment':'bg-info text-dark'}[rp] || 'bg-secondary';
    return '<span class="badge '+kelas+'">'+rp+'</span>';
}

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

function renderBaris(k){
    var tr = document.createElement('tr');
    tr.setAttribute('data-kpi-id', k.id);
    tr.innerHTML =
        '<td>'+(k.no_urut||'')+'</td>' +
        '<td><strong>'+escapeHtml(k.nama)+'</strong>'+(k.sub ? '<br><small class="text-muted">'+escapeHtml(k.sub)+'</small>' : '')+'</td>' +
        '<td>'+renderBadgeTipeKpi(k.tipe_kpi)+'</td>' +
        '<td>'+parseFloat(k.bobot).toFixed(2)+'%</td>' +
        '<td>'+renderAvgLabel(k.achievement) + renderProgressBar(k.capaian)+'</td>' +
        '<td>'+parseFloat(k.kontribusi).toFixed(2)+'%</td>' +
        '<td></td>';

    var aksi = tr.querySelector('td:last-child');
    var btnDetail = document.createElement('button');
    btnDetail.type = 'button'; btnDetail.className = 'btn btn-sm btn-info me-1 mb-1'; btnDetail.textContent = 'Lihat Detail';
    btnDetail.onclick = function(){ lihatDetail(k.id); };
    var btnIsi = document.createElement('button');
    btnIsi.type = 'button'; btnIsi.className = 'btn btn-sm btn-primary me-1 mb-1'; btnIsi.textContent = 'Isi KPI';
    btnIsi.onclick = function(){ bukaIsiKpi(k); };
    var btnUpload = document.createElement('button');
    btnUpload.type = 'button'; btnUpload.className = 'btn btn-sm btn-warning mb-1'; btnUpload.textContent = 'Upload Capaian';
    btnUpload.onclick = function(){ bukaUploadCapaian(k.id); };
    aksi.append(btnDetail, btnIsi, btnUpload);

    return tr;
}

function renderTabelKpi(data){
    var body = document.getElementById('bodyKpi');
    body.innerHTML = '';
    if(data.length === 0){
        body.innerHTML = '<tr><td colspan="7" class="text-center text-muted">Belum ada data KPI</td></tr>';
        return;
    }
    data.forEach(function(item){ body.appendChild(renderBaris(item)); });
}

function loadKpiIndividu(){
    fetch(ROUTE.data + '?periode=' + PERIODE_AKTIF, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.pesan === 'berhasil'){
                renderTabelKpi(res.data);
                document.getElementById('totalBobot').textContent = parseFloat(res.total_bobot).toFixed(2)+'%';
                document.getElementById('totalPencapaian').textContent = parseFloat(res.total_pencapaian).toFixed(2)+'%';
            }
        });
}

function loadBoundaryIndicator(){
    fetch(ROUTE.boundary + '?periode=' + PERIODE_AKTIF, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            var body = document.getElementById('bodyBoundary');
            body.innerHTML = '';
            if(res.pesan !== 'berhasil' || res.data.length === 0){
                body.innerHTML = '<tr><td colspan="4" class="text-center text-muted">Belum ada data</td></tr>';
                return;
            }
            res.data.forEach(function(r){
                var tr = document.createElement('tr');
                tr.innerHTML =
                    '<td>'+escapeHtml(r.nama)+'</td>' +
                    '<td>'+renderBadgeRewardPunishment(r.reward_punishment)+'</td>' +
                    '<td>'+escapeHtml(r.status)+'</td>' +
                    '<td>'+escapeHtml(r.keterangan || '-')+'</td>';
                body.appendChild(tr);
            });
        });
}

function lihatDetail(id){
    document.getElementById('isiModalDetail').innerHTML = 'Memuat...';
    new bootstrap.Modal(document.getElementById('modalDetail')).show();
    fetch(ROUTE.showBase + '/' + id + '?periode=' + PERIODE_AKTIF, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.pesan !== 'berhasil'){
                document.getElementById('isiModalDetail').innerHTML = '<p class="text-danger">Data tidak ditemukan.</p>';
                return;
            }
            var k = res.kpi;
            var html = '<table class="table table-bordered">';
            html += '<tr><th style="width:220px;">Nama</th><td>'+escapeHtml(k.nama)+'</td></tr>';
            html += '<tr><th>Sub</th><td>'+escapeHtml(k.sub||'-')+'</td></tr>';
            html += '<tr><th>Tipe KPI</th><td>'+renderBadgeTipeKpi(k.tipe_kpi)+'</td></tr>';
            html += '<tr><th>Target</th><td>'+escapeHtml(k.target||'-')+'</td></tr>';
            html += '<tr><th>Bobot</th><td>'+parseFloat(k.bobot).toFixed(2)+'%</td></tr>';
            html += '<tr><th>Polaritas</th><td>'+k.polaritas+'</td></tr>';
            html += '<tr><th>Tipe Cascade</th><td>'+k.tipe_cascade+'</td></tr>';
            html += '<tr><th>Tipe Target Bulanan</th><td>'+k.tipe_target_bulanan+'</td></tr>';
            html += '<tr><th>Frekuensi</th><td>'+k.frekuensi+'</td></tr>';
            html += '<tr><th>Definisi</th><td>'+escapeHtml(k.definisi||'-')+'</td></tr>';
            html += '<tr><th>Tujuan KPI</th><td>'+escapeHtml(k.tujuan_kpi||'-')+'</td></tr>';
            html += '<tr><th>Tipe Validitas</th><td>'+k.tipe_validitas+'</td></tr>';
            html += '<tr><th>Formula Penilaian</th><td>'+escapeHtml(k.formula_penilaian||'-')+'</td></tr>';
            html += '<tr><th>Progress Q1-Q4</th><td>'+renderAvgLabel(res.achievement)+renderProgressBar(res.capaian)+'</td></tr>';
            html += '<tr><th>Kontribusi ke Total</th><td>'+parseFloat(res.kontribusi).toFixed(2)+'%</td></tr>';
            html += '<tr><th>Dokumen Pendukung</th><td>';
            var adaDok = false;
            ['Q1','Q2','Q3','Q4'].forEach(function(q){
                if(res.dokumen[q] && res.dokumen[q].file){
                    adaDok = true;
                    html += '<a href="/storage/fileKpiIndividu/'+res.dokumen[q].file+'" target="_blank">'+q+': '+res.dokumen[q].file+'</a><br>';
                }
            });
            if(!adaDok){ html += '-'; }
            html += '</td></tr></table>';
            document.getElementById('isiModalDetail').innerHTML = html;
        });
}

function bukaIsiKpi(k){
    document.getElementById('pesanIsiKpi').innerHTML = '';
    document.getElementById('formIsiKpi').reset();
    if(k){
        document.getElementById('kpi_id').value = k.id;
        document.getElementById('f_nama').value = k.nama;
        document.getElementById('f_tipe_kpi').value = k.tipe_kpi;
        document.getElementById('f_bobot').value = k.bobot;
        fetch(ROUTE.showBase + '/' + k.id + '?periode=' + PERIODE_AKTIF, { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(res => {
                if(res.pesan === 'berhasil'){
                    document.getElementById('f_definisi').value = res.kpi.definisi || '';
                    document.getElementById('f_tujuan_kpi').value = res.kpi.tujuan_kpi || '';
                    document.getElementById('f_tipe_validitas').value = res.kpi.tipe_validitas || '';
                    document.getElementById('f_formula_penilaian').value = res.kpi.formula_penilaian || '';
                }
            });
    }else{
        document.getElementById('kpi_id').value = '';
    }
    new bootstrap.Modal(document.getElementById('modalIsiKpi')).show();
}

function simpanKpi(){
    var body = new URLSearchParams();
    body.append('id', document.getElementById('kpi_id').value);
    body.append('nama', document.getElementById('f_nama').value);
    body.append('definisi', document.getElementById('f_definisi').value);
    body.append('tujuan_kpi', document.getElementById('f_tujuan_kpi').value);
    body.append('tipe_kpi', document.getElementById('f_tipe_kpi').value);
    body.append('bobot', document.getElementById('f_bobot').value);
    body.append('tipe_validitas', document.getElementById('f_tipe_validitas').value);
    body.append('formula_penilaian', document.getElementById('f_formula_penilaian').value);
    body.append('periode', PERIODE_AKTIF);

    fetch(ROUTE.store, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
        body: body
    })
    .then(r => r.json())
    .then(res => {
        if(res.pesan === 'berhasil'){
            document.getElementById('pesanIsiKpi').innerHTML = '<p class="text-success">Data berhasil disimpan.</p>';
            setTimeout(function(){
                bootstrap.Modal.getInstance(document.getElementById('modalIsiKpi')).hide();
                loadKpiIndividu();
            }, 800);
        }else{
            document.getElementById('pesanIsiKpi').innerHTML = '<p class="text-danger">'+(res.error || 'Gagal menyimpan data.')+'</p>';
        }
    });
}

function bukaUploadCapaian(kpiId){
    document.getElementById('formUploadCapaian').reset();
    document.getElementById('pesanUploadCapaian').innerHTML = '';
    document.querySelector('#modalUploadCapaian .progress-bar').style.width = '0%';
    document.getElementById('upload_kpi_id').value = kpiId;
    new bootstrap.Modal(document.getElementById('modalUploadCapaian')).show();
}

function uploadCapaian(){
    var formData = new FormData();
    formData.append('kpi_individu_id', document.getElementById('upload_kpi_id').value);
    formData.append('kuartal', document.getElementById('upload_kuartal').value);
    formData.append('tahun', PERIODE_AKTIF);
    formData.append('persentase_capaian', document.getElementById('persentase_capaian').value);
    var fileInput = document.getElementById('dokumen_pendukung');
    if(fileInput.files.length > 0){
        formData.append('dokumen_pendukung', fileInput.files[0]);
    }

    var xhr = new XMLHttpRequest();
    xhr.open('POST', ROUTE.capaian);
    xhr.setRequestHeader('X-CSRF-TOKEN', CSRF_TOKEN);
    xhr.setRequestHeader('Accept', 'application/json');
    xhr.upload.addEventListener('progress', function(evt){
        if(evt.lengthComputable){
            var pct = (evt.loaded / evt.total) * 100;
            document.querySelector('#modalUploadCapaian .progress-bar').style.width = pct + '%';
        }
    });
    xhr.onload = function(){
        var res = JSON.parse(xhr.responseText);
        if(res.pesan === 'berhasil'){
            document.getElementById('pesanUploadCapaian').innerHTML = '<p class="text-success">Capaian berhasil disimpan.</p>';

            var row = document.querySelector('tr[data-kpi-id="'+res.kpi_id+'"]');
            if(row){
                row.children[4].innerHTML = renderAvgLabel(res.achievement) + renderProgressBar(res.capaian);
                row.children[5].textContent = parseFloat(res.kontribusi).toFixed(2)+'%';
            }
            document.getElementById('totalPencapaian').textContent = parseFloat(res.total_pencapaian).toFixed(2)+'%';

            setTimeout(function(){
                bootstrap.Modal.getInstance(document.getElementById('modalUploadCapaian')).hide();
            }, 800);
        }else{
            document.getElementById('pesanUploadCapaian').innerHTML = '<p class="text-danger">'+(res.error || 'Gagal mengunggah capaian.')+'</p>';
        }
    };
    xhr.onerror = function(){
        document.getElementById('pesanUploadCapaian').innerHTML = '<p class="text-danger">Upload gagal, silakan coba lagi.</p>';
    };
    xhr.send(formData);
}

document.addEventListener('DOMContentLoaded', function(){
    loadKpiIndividu();
    loadBoundaryIndicator();
});
</script>
@endsection
