<style>
.kpi-progress-4seg { display:flex; width:160px; height:20px; border:1px solid #ccc; border-radius:3px; overflow:hidden; }
.kpi-progress-4seg .seg { flex:1; border-right:1px solid #fff; }
.kpi-progress-4seg .seg:last-child { border-right:none; }
.kpi-quarter-labels { display:flex; width:160px; font-size:11px; text-align:center; color:#666; }
.kpi-quarter-labels span { flex:1; }
.kpi-avg-label { font-size:13px; margin-bottom:2px; }
.employee-avatar-fallback {
    width:64px; height:64px; border-radius:50%; background:#3f51b5; color:#fff;
    display:flex; align-items:center; justify-content:center; font-size:24px; font-weight:bold;
}
#tableKpi td, #tableKpi th, #tableBoundary td, #tableBoundary th { font-size:14px; vertical-align:middle; }
.btn-aksi-kpi { margin-right:4px; margin-bottom:4px; }
</style>
<?php
session_start();
$nik = isset($_SESSION['nik']) ? $_SESSION['nik'] : '';
$periode = isset($_SESSION['tahun']) ? $_SESSION['tahun'] : '';
include_once("dbcon.php");

$qpeg = null;
if ($nik !== '') {
    $stmt = $db->prepare("SELECT p.nik,p.nama,j.jabatan,d.departemen
        FROM pegawai2 p LEFT JOIN jabatan2 j ON j.idjab=p.idjabatan
        LEFT JOIN departemen2 d ON d.iddep=p.iddep WHERE p.nik=?");
    $stmt->bind_param("s", $nik);
    $stmt->execute();
    $qpeg = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}
$fotoAda = $nik !== '' && file_exists("employee/$nik.png");
$inisial = $qpeg ? strtoupper(substr(trim($qpeg['nama']), 0, 1)) : '?';
?>
<div class="card" style="box-shadow: 0 0 10px 0 rgba(100, 100, 100, 0.26);">
    <div class='card-header'><h4>SKI Karyawan Tahun <?php print htmlspecialchars($periode); ?></h4></div>
    <div class="card-body">
        <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap;">
            <?php if ($fotoAda) { ?>
                <img src="employee/<?php print $nik; ?>.png" alt="Foto Profil" style="width:64px;height:64px;border-radius:50%;object-fit:cover;">
            <?php } else { ?>
                <div class="employee-avatar-fallback"><?php print $inisial; ?></div>
            <?php } ?>
            <table class="table table-borderless" style="margin-bottom:0;width:auto;">
                <tr><th>NIK</th><td>&nbsp;:&nbsp;</td><td><?php print $qpeg ? htmlspecialchars($qpeg['nik']) : '-'; ?></td></tr>
                <tr><th>Nama</th><td>&nbsp;:&nbsp;</td><td><?php print $qpeg ? htmlspecialchars($qpeg['nama']) : '-'; ?></td></tr>
                <tr><th>Jabatan</th><td>&nbsp;:&nbsp;</td><td><?php print $qpeg ? htmlspecialchars($qpeg['jabatan']) : '-'; ?></td></tr>
                <tr><th>Departemen</th><td>&nbsp;:&nbsp;</td><td><?php print $qpeg ? htmlspecialchars($qpeg['departemen']) : '-'; ?></td></tr>
            </table>
        </div>
    </div>
</div>

<div class="card" style="box-shadow: 0 0 10px 0 rgba(100, 100, 100, 0.26);margin-top:15px;">
    <div class="card-body">
        <ul class="nav nav-tabs" role="tablist">
            <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#tabKinerja">Target Kinerja</a></li>
            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tabWajib">Target Wajib</a></li>
        </ul>
        <div class="tab-content" style="margin-top:15px;">
            <div id="tabKinerja" class="tab-pane active">
                <div class="table-responsive">
                <table id="tableKpi" class="table table-hover display" style="width:100%">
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
            <div id="tabWajib" class="tab-pane">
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

<!-- Modal Lihat Detail (read-only) -->
<div class="modal" id="modalDetail">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h4 class="modal-title">Detail KPI</h4>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
      <div class="modal-body" id="isiModalDetail" style="max-height:calc(100vh - 220px);overflow-y:auto;">Memuat...</div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Isi KPI (form definisi) -->
<div class="modal" id="modalIsiKpi">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h4 class="modal-title">Isi KPI</h4>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
      <div class="modal-body">
        <form id="formIsiKpi">
            <input type="hidden" id="kpi_id" name="id" value=""/>
            <div class="form-group">
                <label>Nama</label>
                <input class="form-control" id="f_nama" name="nama" type="text" required/>
            </div>
            <div class="form-group">
                <label>Definisi</label>
                <textarea class="form-control" id="f_definisi" name="definisi" rows="3"></textarea>
            </div>
            <div class="form-group">
                <label>Tujuan KPI</label>
                <textarea class="form-control" id="f_tujuan_kpi" name="tujuan_kpi" rows="3"></textarea>
            </div>
            <div class="form-group">
                <label>Tipe KPI</label>
                <select class="form-control" id="f_tipe_kpi" name="tipe_kpi" required>
                    <option value="">-- Pilih Tipe KPI --</option>
                    <option value="Teknis Unit Kerja">Teknis Unit Kerja</option>
                    <option value="Teknis Individu">Teknis Individu</option>
                    <option value="Kepemimpinan">Kepemimpinan</option>
                </select>
            </div>
            <div class="form-group">
                <label>Bobot (%)</label>
                <input class="form-control" id="f_bobot" name="bobot" type="number" min="0" max="100" step="0.01" required/>
            </div>
            <div class="form-group">
                <label>Tipe Validitas</label>
                <select class="form-control" id="f_tipe_validitas" name="tipe_validitas" required>
                    <option value="">-- Pilih Tipe Validitas --</option>
                    <option value="ACTIVITY">ACTIVITY</option>
                    <option value="DOKUMEN">DOKUMEN</option>
                    <option value="SISTEM">SISTEM</option>
                </select>
            </div>
            <div class="form-group">
                <label>Formula Penilaian</label>
                <textarea class="form-control" id="f_formula_penilaian" name="formula_penilaian" rows="3"></textarea>
            </div>
        </form>
        <div id="pesanIsiKpi"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-success" onclick="simpanKpi();">Simpan</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Upload Capaian Kuartal -->
<div class="modal" id="modalUploadCapaian">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h4 class="modal-title">Upload Capaian Kuartal</h4>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
      <div class="modal-body">
        <form id="formUploadCapaian" enctype="multipart/form-data">
            <input type="hidden" id="upload_kpi_id" name="kpi_individu_id" value=""/>
            <div class="form-group">
                <label>Kuartal</label>
                <select class="form-control" id="upload_kuartal" name="kuartal">
                    <option value="Q1">Q1</option>
                    <option value="Q2">Q2</option>
                    <option value="Q3">Q3</option>
                    <option value="Q4">Q4</option>
                </select>
            </div>
            <div class="form-group">
                <label>Persentase Capaian (%)</label>
                <input class="form-control" id="persentase_capaian" name="persentase_capaian" type="number" min="0" max="100" step="0.01" required/>
            </div>
            <div class="form-group">
                <label>Dokumen Pendukung (opsional)</label>
                <input class="form-control-file" id="dokumen_pendukung" name="dokumen_pendukung" type="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.xls,.xlsx"/>
                <small class="text-muted">Format PDF/DOC/JPG/PNG/XLS, maksimum 5MB.</small>
            </div>
        </form>
        <div class="progress" style="height:18px;">
            <div class="progress-bar" style="width:0%;"></div>
        </div>
        <div id="pesanUploadCapaian"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-success" onclick="uploadCapaian();">Simpan</button>
      </div>
    </div>
  </div>
</div>

<script>
var PERIODE_AKTIF = '<?php print $periode; ?>';

function warnaSegmenJs(persen){
    // SINKRONKAN dengan warnaSegmenKpi() di fungsiKpiIndividu.php jika threshold berubah.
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
    var kelas = {'Teknis Unit Kerja':'badge-primary','Teknis Individu':'badge-info','Kepemimpinan':'badge-warning'}[tipe] || 'badge-secondary';
    return '<span class="badge '+kelas+'">'+tipe+'</span>';
}

function renderBaris(item){
    var k = item;
    var tr = $('<tr>').attr('data-kpi-id', k.id);
    tr.append($('<td>').text(k.no_urut || ''));
    tr.append($('<td>').html('<strong>'+$('<div>').text(k.nama).html()+'</strong>'+(k.sub ? '<br><small class="text-muted">'+$('<div>').text(k.sub).html()+'</small>' : '')));
    tr.append($('<td>').html(renderBadgeTipeKpi(k.tipe_kpi)));
    tr.append($('<td>').text(parseFloat(k.bobot).toFixed(2)+'%'));
    tr.append($('<td>').html(renderAvgLabel(k.achievement) + renderProgressBar(k.capaian)));
    tr.append($('<td>').text(parseFloat(k.kontribusi).toFixed(2)+'%'));
    var aksi = $('<td>');
    aksi.append($('<button type="button" class="btn btn-sm btn-info btn-aksi-kpi">Lihat Detail</button>').on('click', function(){ lihatDetail(k.id); }));
    aksi.append($('<button type="button" class="btn btn-sm btn-primary btn-aksi-kpi">Isi KPI</button>').on('click', function(){ bukaIsiKpi(k); }));
    aksi.append($('<button type="button" class="btn btn-sm btn-warning btn-aksi-kpi">Upload Capaian</button>').on('click', function(){ bukaUploadCapaian(k.id); }));
    tr.append(aksi);
    return tr;
}

function renderTabelKpi(data){
    var body = $('#bodyKpi');
    body.empty();
    if(data.length === 0){
        body.append('<tr><td colspan="7" class="text-center text-muted">Belum ada data KPI</td></tr>');
        return;
    }
    data.forEach(function(item){
        body.append(renderBaris(item));
    });
}

function loadKpiIndividu(){
    $.ajax({
        url: 'getKpiIndividu.php',
        data: {periode: PERIODE_AKTIF},
        type: 'POST',
        cache: false,
        dataType: 'json',
        success: function(res){
            if(res.pesan === 'berhasil'){
                renderTabelKpi(res.data);
                $('#totalBobot').text(parseFloat(res.total_bobot).toFixed(2)+'%');
                $('#totalPencapaian').text(parseFloat(res.total_pencapaian).toFixed(2)+'%');
            }
        }
    });
}

function renderBadgeRewardPunishment(rp){
    var kelas = {'Reward':'badge-success','Punishment':'badge-danger','Reward & Punishment':'badge-info'}[rp] || 'badge-secondary';
    return '<span class="badge '+kelas+'">'+rp+'</span>';
}

function loadBoundaryIndicator(){
    $.ajax({
        url: 'getBoundaryIndicator.php',
        data: {periode: PERIODE_AKTIF},
        type: 'POST',
        cache: false,
        dataType: 'json',
        success: function(res){
            var body = $('#bodyBoundary');
            body.empty();
            if(res.pesan !== 'berhasil' || res.data.length === 0){
                body.append('<tr><td colspan="4" class="text-center text-muted">Belum ada data</td></tr>');
                return;
            }
            res.data.forEach(function(r){
                var tr = $('<tr>');
                tr.append($('<td>').text(r.nama));
                tr.append($('<td>').html(renderBadgeRewardPunishment(r.reward_punishment)));
                tr.append($('<td>').text(r.status));
                tr.append($('<td>').text(r.keterangan || '-'));
                body.append(tr);
            });
        }
    });
}

function lihatDetail(id){
    $('#isiModalDetail').html('Memuat...');
    $('#modalDetail').modal('show');
    $.ajax({
        url: 'getDetailKpiIndividu.php',
        data: {id: window.btoa(id), periode: PERIODE_AKTIF},
        type: 'POST',
        cache: false,
        dataType: 'json',
        success: function(res){
            if(res.pesan !== 'berhasil'){
                $('#isiModalDetail').html('<p class="text-danger">Data tidak ditemukan.</p>');
                return;
            }
            var k = res.kpi;
            var html = '<table class="table table-bordered">';
            html += '<tr><th style="width:220px;">Nama</th><td>'+$('<div>').text(k.nama).html()+'</td></tr>';
            html += '<tr><th>Sub</th><td>'+$('<div>').text(k.sub||'-').html()+'</td></tr>';
            html += '<tr><th>Tipe KPI</th><td>'+renderBadgeTipeKpi(k.tipe_kpi)+'</td></tr>';
            html += '<tr><th>Target</th><td>'+$('<div>').text(k.target||'-').html()+'</td></tr>';
            html += '<tr><th>Bobot</th><td>'+parseFloat(k.bobot).toFixed(2)+'%</td></tr>';
            html += '<tr><th>Polaritas</th><td>'+k.polaritas+'</td></tr>';
            html += '<tr><th>Tipe Cascade</th><td>'+k.tipe_cascade+'</td></tr>';
            html += '<tr><th>Tipe Target Bulanan</th><td>'+k.tipe_target_bulanan+'</td></tr>';
            html += '<tr><th>Frekuensi</th><td>'+k.frekuensi+'</td></tr>';
            html += '<tr><th>Definisi</th><td>'+$('<div>').text(k.definisi||'-').html()+'</td></tr>';
            html += '<tr><th>Tujuan KPI</th><td>'+$('<div>').text(k.tujuan_kpi||'-').html()+'</td></tr>';
            html += '<tr><th>Tipe Validitas</th><td>'+k.tipe_validitas+'</td></tr>';
            html += '<tr><th>Formula Penilaian</th><td>'+$('<div>').text(k.formula_penilaian||'-').html()+'</td></tr>';
            html += '<tr><th>Progress Q1-Q4</th><td>'+renderAvgLabel(res.achievement)+renderProgressBar(res.capaian)+'</td></tr>';
            html += '<tr><th>Kontribusi ke Total</th><td>'+parseFloat(res.kontribusi).toFixed(2)+'%</td></tr>';
            html += '<tr><th>Dokumen Pendukung</th><td>';
            var adaDok = false;
            ['Q1','Q2','Q3','Q4'].forEach(function(q){
                if(res.dokumen[q] && res.dokumen[q].file){
                    adaDok = true;
                    html += '<a href="fileKpiIndividu/'+res.dokumen[q].file+'" target="_blank">'+q+': '+res.dokumen[q].file+'</a><br>';
                }
            });
            if(!adaDok){ html += '-'; }
            html += '</td></tr>';
            html += '</table>';
            $('#isiModalDetail').html(html);
        }
    });
}

function bukaIsiKpi(k){
    $('#pesanIsiKpi').html('');
    if(k){
        $('#kpi_id').val(k.id);
        $('#f_nama').val(k.nama);
        $('#f_definisi').val('');
        $('#f_tujuan_kpi').val('');
        $('#f_tipe_kpi').val(k.tipe_kpi);
        $('#f_bobot').val(k.bobot);
        $('#f_tipe_validitas').val('');
        $('#f_formula_penilaian').val('');
        // ambil detail lengkap (definisi/tujuan/formula) via AJAX supaya form terisi penuh
        $.ajax({
            url: 'getDetailKpiIndividu.php',
            data: {id: window.btoa(k.id), periode: PERIODE_AKTIF},
            type: 'POST', cache: false, dataType: 'json',
            success: function(res){
                if(res.pesan === 'berhasil'){
                    $('#f_definisi').val(res.kpi.definisi);
                    $('#f_tujuan_kpi').val(res.kpi.tujuan_kpi);
                    $('#f_tipe_validitas').val(res.kpi.tipe_validitas);
                    $('#f_formula_penilaian').val(res.kpi.formula_penilaian);
                }
            }
        });
    }else{
        $('#formIsiKpi')[0].reset();
        $('#kpi_id').val('');
    }
    $('#modalIsiKpi').modal('show');
}

function simpanKpi(){
    var data = {
        id: $('#kpi_id').val(),
        nama: $('#f_nama').val(),
        definisi: $('#f_definisi').val(),
        tujuan_kpi: $('#f_tujuan_kpi').val(),
        tipe_kpi: $('#f_tipe_kpi').val(),
        bobot: $('#f_bobot').val(),
        tipe_validitas: $('#f_tipe_validitas').val(),
        formula_penilaian: $('#f_formula_penilaian').val(),
        periode: PERIODE_AKTIF
    };
    if(!data.nama || !data.tipe_kpi || !data.tipe_validitas || data.bobot === ''){
        $('#pesanIsiKpi').html('<p class="text-danger">Mohon lengkapi field wajib.</p>');
        return;
    }
    $.ajax({
        url: 'simpanKpiIndividu.php',
        data: data,
        type: 'POST',
        cache: false,
        dataType: 'json',
        success: function(res){
            if(res.pesan === 'berhasil'){
                $('#pesanIsiKpi').html('<p class="text-success">Data berhasil disimpan.</p>');
                setTimeout(function(){
                    $('#modalIsiKpi').modal('hide');
                    loadKpiIndividu();
                }, 800);
            }else{
                $('#pesanIsiKpi').html('<p class="text-danger">'+(res.error || 'Gagal menyimpan data.')+'</p>');
            }
        }
    });
}

function bukaUploadCapaian(kpiId){
    $('#formUploadCapaian')[0].reset();
    $('#pesanUploadCapaian').html('');
    $('.progress-bar').css('width','0%').text('');
    $('#upload_kpi_id').val(kpiId);
    $('#modalUploadCapaian').modal('show');
}

function uploadCapaian(){
    var formData = new FormData();
    formData.append('kpi_individu_id', $('#upload_kpi_id').val());
    formData.append('kuartal', $('#upload_kuartal').val());
    formData.append('tahun', PERIODE_AKTIF);
    formData.append('persentase_capaian', $('#persentase_capaian').val());
    var fileInput = $('#dokumen_pendukung')[0];
    if(fileInput.files.length > 0){
        formData.append('dokumen_pendukung', fileInput.files[0]);
    }

    $.ajax({
        xhr: function(){
            var xhr = new window.XMLHttpRequest();
            xhr.upload.addEventListener('progress', function(evt){
                if(evt.lengthComputable){
                    var pct = (evt.loaded / evt.total) * 100;
                    $('.progress-bar').css('width', pct+'%').text(Math.round(pct)+'%');
                }
            }, false);
            return xhr;
        },
        url: 'uploadCapaianKuartal.php',
        data: formData,
        type: 'POST',
        processData: false,
        contentType: false,
        cache: false,
        dataType: 'json',
        beforeSend: function(){
            $('#pesanUploadCapaian').html('Mengunggah...');
        },
        success: function(res){
            if(res.pesan === 'berhasil'){
                $('#pesanUploadCapaian').html('<p class="text-success">Capaian berhasil disimpan.</p>');

                // update baris terkait tanpa reload
                var row = $('tr[data-kpi-id="'+res.kpi_id+'"]');
                if(row.length){
                    row.find('td').eq(4).html(renderAvgLabel(res.achievement) + renderProgressBar(res.capaian));
                    row.find('td').eq(5).text(parseFloat(res.kontribusi).toFixed(2)+'%');
                }
                $('#totalPencapaian').text(parseFloat(res.total_pencapaian).toFixed(2)+'%');

                setTimeout(function(){
                    $('#modalUploadCapaian').modal('hide');
                }, 800);
            }else{
                $('#pesanUploadCapaian').html('<p class="text-danger">'+(res.error || 'Gagal mengunggah capaian.')+'</p>');
            }
        },
        error: function(){
            $('#pesanUploadCapaian').html('<p class="text-danger">Upload gagal, silakan coba lagi.</p>');
        }
    });
}

$(document).ready(function(){
    loadKpiIndividu();
    loadBoundaryIndicator();
});
</script>
