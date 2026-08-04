<?php
include_once("dbcon.php");

$raw_nik = isset($_POST['nik']) ? trim($_POST['nik']) : '';
$nik = $db->real_escape_string($raw_nik);

// ambil data pegawai yang dinilai
$qPegawai = $db->query("SELECT p.nik,p.iddep,d.direktorat FROM pegawai2 p 
    LEFT JOIN departemen2 d ON p.iddep = d.iddep WHERE p.nik='$nik' AND p.aktif='y'");
$r = $qPegawai->fetch_assoc();

$departemen = $db->real_escape_string(isset($r['iddep']) ? $r['iddep'] : '');
$direktorat = $db->real_escape_string(isset($r['direktorat']) ? $r['direktorat'] : '');

$result = [
    'status' => 'ok',
    'departemen' => [],
    'direktorat' => []
];

// ambil atasan dari departemen sama
if ($departemen !== ''){
    $qDept = $db->query("SELECT p.nik,p.nama FROM pegawai2 p LEFT JOIN jabatan2 j ON p.idjabatan=j.idjab 
        WHERE p.iddep='$departemen' AND j.jabat IN ('KABAG', 'MANAGER') AND p.nik != '$nik' AND aktif='y' 
        ORDER BY p.nik ASC");
    while ($r2 = $qDept->fetch_assoc()) {
        $result["departemen"][] = $r2;
    }
}

// ambil atasan dari direktorat sama
if ($direktorat !== ''){
    $qDir = $db->query("SELECT p.nik, p.nama FROM pegawai2 p LEFT JOIN jabatan2 j ON p.idjabatan=j.idjab 
        LEFT JOIN departemen2 d ON p.iddep = d.iddep WHERE d.departemen NOT LIKE '%Departemen%' AND 
        d.departemen NOT LIKE '%Semua%' AND d.direktorat='$direktorat' AND p.nik != '$nik' 
        AND p.aktif='y' ORDER BY p.nik ASC");
    while ($r2 = $qDir->fetch_assoc()) {
        $result["direktorat"][] = $r2;
    }
}

echo json_encode($result);
exit;
?>