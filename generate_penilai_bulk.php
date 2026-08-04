<?php
session_start();
$year = isset($_SESSION['tahun'])?$_SESSION['tahun']:'';

include_once "dbcon.php";
include_once "lib_generate_penilai.php";

set_time_limit(0);
ini_set('memory_limit', '512M');

$q = $db->query("SELECT p.nik FROM pegawai2 p LEFT JOIN departemen2 d ON p.iddep=d.iddep 
    LEFT JOIN jabatan2 j ON p.idjabatan=j.idjab WHERE p.aktif='y' AND p.akses='user' 
    AND p.nik NOT LIKE '%TK%' AND p.nik NOT LIKE '%MT%' AND j.jabat NOT LIKE '%DIREKTUR%' 
    ORDER BY 
    CASE 
        WHEN UPPER(d.departemen) LIKE '%DIREKTORAT%' THEN 0
        ELSE 1
    END, d.departemen ASC, FIELD(j.jabat,'MANAGER','KABAG','KASI','KARU','PELAKSANA')");
$success = 0;
$failed  = [];

$global_rate_counter = [];

$qCount = $db->query("
    SELECT p.nik,
        (
            (SELECT COUNT(*) FROM menilai2 WHERE menilai1=p.nik AND periode='$year') +
            (SELECT COUNT(*) FROM menilai2 WHERE menilai2=p.nik AND periode='$year') +
            (SELECT COUNT(*) FROM menilai2 WHERE menilai3=p.nik AND periode='$year') +
            (SELECT COUNT(*) FROM menilai2 WHERE menilai4=p.nik AND periode='$year') +
            (SELECT COUNT(*) FROM menilai2 WHERE menilai5=p.nik AND periode='$year') +
            (SELECT COUNT(*) FROM menilai2 WHERE menilai6=p.nik AND periode='$year') +
            (SELECT COUNT(*) FROM menilai2 WHERE menilai7=p.nik AND periode='$year') +
            (SELECT COUNT(*) FROM menilai2 WHERE menilai8=p.nik AND periode='$year') +
            (SELECT COUNT(*) FROM menilai2 WHERE menilai9=p.nik AND periode='$year') +
            (SELECT COUNT(*) FROM menilai2 WHERE menilai10=p.nik AND periode='$year')
        ) AS total
    FROM pegawai2 p
");
while ($r = $qCount->fetch_assoc()) {
    $global_rate_counter[$r['nik']] = (int)$r['total'];
}

while ($row = $q->fetch_assoc()) {
    $nik = trim($row['nik']);

    // CEK: sudah pernah digenerate?
    $cek = $db->query("SELECT 1 FROM menilai2 WHERE penilai='$nik' AND periode='$year' LIMIT 1");
    if ($cek && $cek->num_rows > 0) {
        continue;
    }

    $result = generatePenilaiSingle($db, $nik, $year, $global_rate_counter);

    if (!isset($result['status']) || $result['status'] == 'error') {
        $failed[] = [
            'nik' => $nik,
            'msg' => isset($result['msg']) ? $result['msg'] : 'Unknown error'
        ];
        continue;
    }elseif ($result['status'] == 'skip') {
        $skip[] = [
            'nik' => $nik,
            'msg' => isset($result['msg']) ? $result['msg'] : 'Unknown'
        ];
        continue;
    }
    $data = isset($result['data']) ? $result['data'] : [];

    $vals = array_fill(1, 10, '');
    foreach ($data as $i => $p) {
        $vals[$i+1] = $db->real_escape_string($p['nik']);
    }
    $sql = "INSERT INTO menilai2 SET penilai='$nik', menilai1='{$vals[1]}', menilai2='{$vals[2]}',
        menilai3='{$vals[3]}', menilai4='{$vals[4]}', menilai5='{$vals[5]}', menilai6='{$vals[6]}', 
        menilai7='{$vals[7]}', menilai8='{$vals[8]}', menilai9='{$vals[9]}', menilai10='{$vals[10]}',
        periode='$year'";
    if ($db->query($sql)) {
        $success++;
    } else {
        $failed[] = [
            'nik' => $nik,
            'msg' => $db->error
        ];
    }
}
echo json_encode([
    'status' => 'ok',
    'berhasil' => $success,
    'skip' => count($skip),
    'gagal' => count($failed),
    'detail_gagal' => $failed
]);
exit;