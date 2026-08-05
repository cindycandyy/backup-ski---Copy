<?php
session_start();
header('Content-Type: application/json');
include_once("dbcon.php");
include_once("fungsiKpiIndividu.php");

$nik = isset($_SESSION['nik']) ? $_SESSION['nik'] : '';
$kpiId = isset($_POST['kpi_individu_id']) ? (int)$_POST['kpi_individu_id'] : 0;
$kuartal = isset($_POST['kuartal']) ? $_POST['kuartal'] : '';
$tahun = isset($_POST['tahun']) ? $_POST['tahun'] : '';
$persentase = isset($_POST['persentase_capaian']) ? $_POST['persentase_capaian'] : '';

$kuartalValid = ['Q1','Q2','Q3','Q4'];

if ($nik === '' || $kpiId <= 0 || $tahun === '' || !in_array($kuartal, $kuartalValid, true)) {
    print json_encode(['pesan' => 'gagal', 'error' => 'Parameter tidak lengkap/valid']);
    exit;
}
if (!is_numeric($persentase) || $persentase < 0 || $persentase > 100) {
    print json_encode(['pesan' => 'gagal', 'error' => 'Persentase capaian harus 0-100']);
    exit;
}
$persentase = (float)$persentase;

// guard kepemilikan: kpi_individu_id ini harus milik NIK yang sedang login
$stmtCek = $db->prepare("SELECT id FROM kpi_individu WHERE id=? AND karyawan_id=?");
$stmtCek->bind_param("is", $kpiId, $nik);
$stmtCek->execute();
$adaKpi = $stmtCek->get_result()->num_rows > 0;
$stmtCek->close();

if (!$adaKpi) {
    print json_encode(['pesan' => 'gagal', 'error' => 'KPI tidak ditemukan atau bukan milik Anda']);
    exit;
}

// upload dokumen pendukung (opsional)
$namaFile = '';
if (isset($_FILES['dokumen_pendukung']) && $_FILES['dokumen_pendukung']['error'] === UPLOAD_ERR_OK) {
    $extAllowed = ['pdf','doc','docx','jpg','jpeg','png','xls','xlsx'];
    $maxSize = 5 * 1024 * 1024; // 5MB
    $orig = $_FILES['dokumen_pendukung']['name'];
    $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));

    if (!in_array($ext, $extAllowed, true)) {
        print json_encode(['pesan' => 'gagal', 'error' => 'Ekstensi file tidak diizinkan']);
        exit;
    }
    if ($_FILES['dokumen_pendukung']['size'] > $maxSize) {
        print json_encode(['pesan' => 'gagal', 'error' => 'Ukuran file maksimum 5MB']);
        exit;
    }

    $namaFile = $tahun . '_' . $nik . '_' . $kpiId . '_' . $kuartal . '.' . $ext;
    $tujuan = 'fileKpiIndividu/' . $namaFile;
    if (!is_dir('fileKpiIndividu')) {
        mkdir('fileKpiIndividu', 0755, true);
    }
    if (!move_uploaded_file($_FILES['dokumen_pendukung']['tmp_name'], $tujuan)) {
        print json_encode(['pesan' => 'gagal', 'error' => 'Gagal menyimpan file']);
        exit;
    }
}

// upsert (ON DUPLICATE KEY berdasar unique key kpi_individu_id+kuartal+tahun)
$stmt = $db->prepare("INSERT INTO kpi_capaian_kuartal
    (kpi_individu_id, kuartal, tahun, persentase_capaian, dokumen_pendukung, tanggal_upload, diupload_oleh)
    VALUES (?,?,?,?,?, NOW(), ?)
    ON DUPLICATE KEY UPDATE
        persentase_capaian = VALUES(persentase_capaian),
        dokumen_pendukung = IF(VALUES(dokumen_pendukung) != '', VALUES(dokumen_pendukung), dokumen_pendukung),
        tanggal_upload = NOW(),
        diupload_oleh = VALUES(diupload_oleh)");
$stmt->bind_param("issdss", $kpiId, $kuartal, $tahun, $persentase, $namaFile, $nik);
$ok = $stmt->execute();
$stmt->close();

if (!$ok) {
    print json_encode(['pesan' => 'gagal', 'error' => $db->error]);
    exit;
}

$hasil = hitungSatuKpi($db, $kpiId, $tahun);
$total = hitungTotalKpiKaryawan($db, $nik, $tahun);

print json_encode([
    'pesan' => 'berhasil',
    'kpi_id' => $kpiId,
    'capaian' => $hasil['capaian'],
    'achievement' => $hasil['achievement'],
    'kontribusi' => $hasil['kontribusi'],
    'total_bobot' => $total['total_bobot'],
    'total_pencapaian' => $total['total_pencapaian'],
]);
?>
