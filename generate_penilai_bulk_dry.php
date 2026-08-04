<?php
/**
 * DRY-RUN BULK GENERATE PENILAI
 * --------------------------------
 * - TIDAK MELAKUKAN INSERT KE DATABASE
 * - HANYA SIMULASI + LAPORAN
 */

include_once "dbcon.php";
include_once "lib_generate_penilai.php";

header('Content-Type: application/json; charset=utf-8');

set_time_limit(0);
ini_set('memory_limit', '512M');

$periode = 2025;

$q = $db->query("SELECT p.nik FROM pegawai2 p LEFT JOIN departemen2 d ON p.iddep=d.iddep 
    LEFT JOIN jabatan2 j ON p.idjabatan=j.idjab WHERE p.aktif='y' AND p.akses='user' 
    AND p.nik NOT LIKE '%TK%' AND p.nik NOT LIKE '%MT%' AND j.jabat NOT LIKE '%DIREKTUR%' 
    ORDER BY 
    CASE 
        WHEN UPPER(d.departemen) LIKE '%DIREKTORAT%' THEN 0
        ELSE 1
    END, d.departemen ASC, FIELD(j.jabat,'MANAGER','KABAG','KASI','KARU','PELAKSANA')");
if (!$q) {
    echo json_encode([
        'status' => 'error',
        'msg' => 'Gagal mengambil data pegawai',
        'error' => $db->error
    ]);
    exit;
}
$total_pegawai = $q->num_rows;

$global_rate_counter = [];
$qCount = $db->query("
    SELECT p.nik,
        (
            (SELECT COUNT(*) FROM menilai2 WHERE menilai1=p.nik AND periode='$periode') +
            (SELECT COUNT(*) FROM menilai2 WHERE menilai2=p.nik AND periode='$periode') +
            (SELECT COUNT(*) FROM menilai2 WHERE menilai3=p.nik AND periode='$periode') +
            (SELECT COUNT(*) FROM menilai2 WHERE menilai4=p.nik AND periode='$periode') +
            (SELECT COUNT(*) FROM menilai2 WHERE menilai5=p.nik AND periode='$periode') +
            (SELECT COUNT(*) FROM menilai2 WHERE menilai6=p.nik AND periode='$periode') +
            (SELECT COUNT(*) FROM menilai2 WHERE menilai7=p.nik AND periode='$periode') +
            (SELECT COUNT(*) FROM menilai2 WHERE menilai8=p.nik AND periode='$periode') +
            (SELECT COUNT(*) FROM menilai2 WHERE menilai9=p.nik AND periode='$periode') +
            (SELECT COUNT(*) FROM menilai2 WHERE menilai10=p.nik AND periode='$periode')
        ) AS total
    FROM pegawai2 p
");
while ($r = $qCount->fetch_assoc()) {
    $global_rate_counter[$r['nik']] = (int)$r['total'];
}

$berhasil = 0;
$gagal = 0;
$total_penilai = 0;

$detail_gagal = [];
$detail_ringkas = [];

$start_time = microtime(true);

while ($row = $q->fetch_assoc()) {
    $nik = trim($row['nik']);

    $cek = $db->query("SELECT 1 FROM menilai2 WHERE penilai='$nik' AND periode='$periode' LIMIT 1");
    if ($cek && $cek->num_rows > 0) {
        continue;
    }

    $result = generatePenilaiSingle($db, $nik, $periode, $global_rate_counter);
    if (!isset($result['status']) || $result['status'] !== 'ok') {
        $gagal++;
        $detail_gagal[] = [
            'nik'   => $nik,
            'alasan'=> isset($result['msg']) ? $result['msg'] : 'generate gagal'
        ];
        continue;
    }
    $data = isset($result['data']) ? $result['data'] : [];
    $jml  = count($data);

    if ($jml == 0) {
        $gagal++;
        $detail_gagal[] = [
            'nik'   => $nik,
            'alasan'=> 'Tidak mendapatkan penilai'
        ];
        continue;
    }

    $berhasil++;
    $total_penilai += $jml;
    $detail_ringkas[] = [
        'nik' => $nik,
        'jumlah_penilai' => $jml,
        'penilai' => array_map(function($p){
            return $p['nik'];
        }, $data)
    ];
}

$durasi = round(microtime(true) - $start_time, 2);
$rata2 = $berhasil > 0 ? round($total_penilai / $berhasil, 2) : 0;

// ===============================
// OUTPUT JSON
// ===============================
echo json_encode([
    'status' => 'ok',
    'mode' => 'dry-run',
    'periode' => $periode,
    'total_pegawai_aktif' => $total_pegawai,
    'berhasil_generate' => $berhasil,
    'gagal_generate' => $gagal,
    'rata_rata_penilai' => $rata2,
    'durasi_detik' => $durasi,
    'detail_gagal' => $detail_gagal,
    'detail_ringkas' => $detail_ringkas
], JSON_PRETTY_PRINT);

exit;
