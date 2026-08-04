<?php
session_start();
$year = isset($_SESSION['tahun'])?$_SESSION['tahun']:'';

include_once "dbcon.php";
include_once "lib_generate_ski.php";

set_time_limit(0);
ini_set('memory_limit', '512M');

$q = $db->query("SELECT p.nik FROM pegawai2 p LEFT JOIN departemen2 d ON p.iddep=d.iddep 
    LEFT JOIN jabatan2 j ON p.idjabatan=j.idjab WHERE p.aktif='y' AND p.akses='user' 
    AND p.nik NOT LIKE '%TK%' AND p.nik NOT LIKE '%MT%' AND j.jabat NOT LIKE '%DIREKTUR%' 
    ORDER BY d.departemen ASC");
$success = 0;
$failed  = [];
$skip  = [];

while ($row = $q->fetch_assoc()) {
    $nik = trim($row['nik']);

    // CEK: sudah pernah digenerate?
    $cek = $db->query("SELECT 1 FROM menilai_ski WHERE nikmenilai='$nik' AND periode='$year' LIMIT 1");
    if ($cek && $cek->num_rows > 0) {
        continue;
    }

    $result = generatePenilaiSKI($db, $nik, $year);
    if (!isset($result['status']) || $result['status'] == 'error') {
        $failed[] = ['nik' => $nik, 'msg' => isset($result['msg']) ? $result['msg'] : 'Unknown error'];
        continue;
    } elseif ($result['status'] == 'skip') {
        $skip[] = ['nik' => $nik, 'msg' => isset($result['msg']) ? $result['msg'] : 'Unknown'];
        continue;
    }
    $success++;
}
echo json_encode([
    'status' => 'ok',
    'berhasil' => $success,
    'skip' => count($skip),
    'gagal' => count($failed),
    'detail_gagal' => $failed
]);
exit;