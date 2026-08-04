<?php
include_once("dbcon.php");

$raw_nik = isset($_POST['nik']) ? trim($_POST['nik']) : '';
$nik = $db->real_escape_string($raw_nik);

// ambil data pegawai yang dinilai
$qPegawai = $db->query("SELECT p.nik,j.bagian,d.iddep,d.direktorat FROM pegawai2 p 
    LEFT JOIN jabatan2 j ON p.idjabatan=j.idjab LEFT JOIN departemen2 d ON p.iddep = d.iddep 
    WHERE p.nik='$nik' AND p.aktif='y'");
$r = $qPegawai->fetch_assoc();

$bagian = $db->real_escape_string(isset($r['bagian']) ? $r['bagian'] : '');
$departemen = $db->real_escape_string(isset($r['iddep']) ? $r['iddep'] : '');
$direktorat = $db->real_escape_string(isset($r['direktorat']) ? $r['direktorat'] : '');

$result = [
    'status' => 'ok',
    'bagian' => [],
    'departemen' => [],
    'direktorat' => [],
    'perusahaan' => []
];

// ambil pegawai dari bagian sama
if ($bagian !== ''){
    $qBag = $db->query("SELECT p.nik, p.nama FROM pegawai2 p LEFT JOIN jabatan2 j ON p.idjabatan=j.idjab 
        WHERE j.bagian='$bagian' AND p.nik != '$nik' AND p.aktif='y' ORDER BY p.nik ASC");
    while ($r2 = $qBag->fetch_assoc()) {
        $result["bagian"][] = $r2;
    }
}

// ambil pegawai dari departemen sama
if ($departemen !== ''){
    $qDept = $db->query("SELECT nik, nama FROM pegawai2 
        WHERE iddep='$departemen' AND nik != '$nik' AND aktif='y' ORDER BY nik ASC");
    while ($r2 = $qDept->fetch_assoc()) {
        $result["departemen"][] = $r2;
    }
}

// ambil pegawai direktorat sama
if ($direktorat !== ''){
    $qDir = $db->query("SELECT p.nik, p.nama FROM pegawai2 p LEFT JOIN departemen2 d 
        ON p.iddep = d.iddep WHERE d.direktorat='$direktorat' AND p.nik != '$nik' AND p.aktif='y'
        ORDER BY p.nik ASC");
    while ($r2 = $qDir->fetch_assoc()) {
        $result["direktorat"][] = $r2;
    }
}

// ambil pegawai seluruh perusahaan
$qCom = $db->query("SELECT nik, nama FROM pegawai2 WHERE nik != '$nik' AND aktif='y' 
    ORDER BY nik ASC");
while ($r2 = $qCom->fetch_assoc()) {
    $result["perusahaan"][] = $r2;
}

echo json_encode($result);
exit;
?>