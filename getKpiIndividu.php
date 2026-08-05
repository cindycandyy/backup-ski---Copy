<?php
session_start();
header('Content-Type: application/json');
include_once("dbcon.php");
include_once("fungsiKpiIndividu.php");

$nik = isset($_SESSION['nik']) ? $_SESSION['nik'] : '';
$periode = isset($_POST['periode']) ? $_POST['periode'] : '';

if ($nik === '' || $periode === '') {
    print json_encode(['pesan' => 'gagal', 'error' => 'Sesi tidak valid atau periode kosong']);
    exit;
}

$hasil = hitungTotalKpiKaryawan($db, $nik, $periode);

$data = [];
foreach ($hasil['items'] as $it) {
    $k = $it['kpi'];
    $data[] = [
        'id' => (int)$k['id'],
        'no_urut' => (int)$k['no_urut'],
        'nama' => $k['nama'],
        'sub' => $k['sub'],
        'tipe_kpi' => $k['tipe_kpi'],
        'target' => $k['target'],
        'bobot' => (float)$k['bobot'],
        'polaritas' => $k['polaritas'],
        'tipe_cascade' => $k['tipe_cascade'],
        'tipe_target_bulanan' => $k['tipe_target_bulanan'],
        'frekuensi' => $k['frekuensi'],
        'capaian' => $it['capaian'],
        'achievement' => $it['achievement'],
        'kontribusi' => $it['kontribusi'],
    ];
}

print json_encode([
    'pesan' => 'berhasil',
    'total_bobot' => $hasil['total_bobot'],
    'total_pencapaian' => $hasil['total_pencapaian'],
    'data' => $data,
]);
?>
