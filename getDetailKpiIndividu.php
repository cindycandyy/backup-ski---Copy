<?php
session_start();
header('Content-Type: application/json');
include_once("dbcon.php");
include_once("fungsiKpiIndividu.php");

$nik = isset($_SESSION['nik']) ? $_SESSION['nik'] : '';
$periode = isset($_POST['periode']) ? $_POST['periode'] : '';
$id = isset($_POST['id']) ? (int)base64_decode($_POST['id']) : 0;

if ($nik === '' || $id <= 0 || $periode === '') {
    print json_encode(['pesan' => 'gagal', 'error' => 'Parameter tidak lengkap']);
    exit;
}

$stmt = $db->prepare("SELECT * FROM kpi_individu WHERE id=? AND karyawan_id=?");
$stmt->bind_param("is", $id, $nik);
$stmt->execute();
$kpi = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$kpi) {
    print json_encode(['pesan' => 'gagal', 'error' => 'KPI tidak ditemukan']);
    exit;
}

$capaian = ambilCapaianKpi($db, $id, $periode);
$achievement = hitungAchievementKpi($capaian);
$kontribusi = hitungKontribusiKpi($achievement, (float)$kpi['bobot']);

// dokumen pendukung per kuartal
$stmtDoc = $db->prepare("SELECT kuartal, dokumen_pendukung, tanggal_upload FROM kpi_capaian_kuartal WHERE kpi_individu_id=? AND tahun=?");
$stmtDoc->bind_param("is", $id, $periode);
$stmtDoc->execute();
$resDoc = $stmtDoc->get_result();
$dokumen = [];
while ($d = $resDoc->fetch_assoc()) {
    $dokumen[$d['kuartal']] = [
        'file' => $d['dokumen_pendukung'],
        'tanggal_upload' => $d['tanggal_upload'],
    ];
}
$stmtDoc->close();

print json_encode([
    'pesan' => 'berhasil',
    'kpi' => $kpi,
    'capaian' => $capaian,
    'achievement' => $achievement,
    'kontribusi' => $kontribusi,
    'dokumen' => $dokumen,
]);
?>
