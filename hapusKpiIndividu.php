<?php
session_start();
header('Content-Type: application/json');
include_once("dbcon.php");

$nik = isset($_SESSION['nik']) ? $_SESSION['nik'] : '';
$id = isset($_POST['id']) ? (int)base64_decode($_POST['id']) : 0;

if ($nik === '' || $id <= 0) {
    print json_encode(['pesan' => 'gagal', 'error' => 'Parameter tidak lengkap']);
    exit;
}

$stmt = $db->prepare("DELETE FROM kpi_individu WHERE id=? AND karyawan_id=?");
$stmt->bind_param("is", $id, $nik);
$ok = $stmt->execute();
$affected = $stmt->affected_rows;
$stmt->close();

if ($ok && $affected > 0) {
    print json_encode(['pesan' => 'berhasil']);
} else {
    print json_encode(['pesan' => 'gagal', 'error' => 'KPI tidak ditemukan atau bukan milik Anda']);
}
?>
