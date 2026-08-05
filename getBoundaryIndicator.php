<?php
session_start();
header('Content-Type: application/json');
include_once("dbcon.php");

$nik = isset($_SESSION['nik']) ? $_SESSION['nik'] : '';
$periode = isset($_POST['periode']) ? $_POST['periode'] : '';

if ($nik === '' || $periode === '') {
    print json_encode(['pesan' => 'gagal', 'error' => 'Sesi tidak valid atau periode kosong']);
    exit;
}

$stmt = $db->prepare("SELECT bi.id, bi.nama, bi.reward_punishment, bi.keterangan,
        COALESCE(bik.status, 'Belum Dinilai') as status
    FROM boundary_indicator bi
    LEFT JOIN boundary_indicator_karyawan bik
        ON bik.boundary_indicator_id = bi.id AND bik.karyawan_id = ? AND bik.periode = ?
    WHERE bi.is_aktif = 'y'
    ORDER BY bi.urutan ASC");
$stmt->bind_param("ss", $nik, $periode);
$stmt->execute();
$res = $stmt->get_result();

$data = [];
while ($r = $res->fetch_assoc()) {
    $data[] = $r;
}
$stmt->close();

print json_encode(['pesan' => 'berhasil', 'data' => $data]);
?>
