<?php
session_start();
header('Content-Type: application/json');
include_once("dbcon.php");

$nik = isset($_SESSION['nik']) ? $_SESSION['nik'] : '';
$id = isset($_POST['id']) ? trim($_POST['id']) : '';
$nama = isset($_POST['nama']) ? trim($_POST['nama']) : '';
$definisi = isset($_POST['definisi']) ? $_POST['definisi'] : '';
$tujuan_kpi = isset($_POST['tujuan_kpi']) ? $_POST['tujuan_kpi'] : '';
$tipe_kpi = isset($_POST['tipe_kpi']) ? $_POST['tipe_kpi'] : '';
$bobot = isset($_POST['bobot']) ? (float)$_POST['bobot'] : 0;
$tipe_validitas = isset($_POST['tipe_validitas']) ? $_POST['tipe_validitas'] : '';
$formula_penilaian = isset($_POST['formula_penilaian']) ? $_POST['formula_penilaian'] : '';
$periode = isset($_POST['periode']) ? $_POST['periode'] : '';

$tipeKpiValid = ['Teknis Unit Kerja','Teknis Individu','Kepemimpinan'];
$tipeValiditasValid = ['ACTIVITY','DOKUMEN','SISTEM'];

if ($nik === '' || $nama === '' || $periode === '') {
    print json_encode(['pesan' => 'gagal', 'error' => 'Data wajib belum lengkap']);
    exit;
}
if (!in_array($tipe_kpi, $tipeKpiValid, true)) {
    print json_encode(['pesan' => 'gagal', 'error' => 'Tipe KPI tidak valid']);
    exit;
}
if (!in_array($tipe_validitas, $tipeValiditasValid, true)) {
    print json_encode(['pesan' => 'gagal', 'error' => 'Tipe Validitas tidak valid']);
    exit;
}
if ($bobot < 0 || $bobot > 100) {
    print json_encode(['pesan' => 'gagal', 'error' => 'Bobot harus di antara 0-100']);
    exit;
}

if ($id === '') {
    // insert baru
    $stmt = $db->prepare("INSERT INTO kpi_individu
        (karyawan_id, nama, definisi, tujuan_kpi, tipe_kpi, bobot, tipe_validitas, formula_penilaian, periode)
        VALUES (?,?,?,?,?,?,?,?,?)");
    $stmt->bind_param("ssssssssi", $nik, $nama, $definisi, $tujuan_kpi, $tipe_kpi, $bobot, $tipe_validitas, $formula_penilaian, $periode);
    $ok = $stmt->execute();
    $newId = $stmt->insert_id;
    $stmt->close();

    if ($ok) {
        print json_encode(['pesan' => 'berhasil', 'id' => $newId]);
    } else {
        print json_encode(['pesan' => 'gagal', 'error' => $db->error]);
    }
} else {
    // update, guard kepemilikan via karyawan_id
    $idInt = (int)$id;
    $stmt = $db->prepare("UPDATE kpi_individu SET
        nama=?, definisi=?, tujuan_kpi=?, tipe_kpi=?, bobot=?, tipe_validitas=?, formula_penilaian=?
        WHERE id=? AND karyawan_id=?");
    $stmt->bind_param("sssssssis", $nama, $definisi, $tujuan_kpi, $tipe_kpi, $bobot, $tipe_validitas, $formula_penilaian, $idInt, $nik);
    $ok = $stmt->execute();
    $stmt->close();

    if ($ok) {
        print json_encode(['pesan' => 'berhasil', 'id' => $idInt]);
    } else {
        print json_encode(['pesan' => 'gagal', 'error' => $db->error]);
    }
}
?>
