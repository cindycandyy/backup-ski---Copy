<?php
// Fungsi terpusat untuk formula KPI Individu (achievement/kontribusi/total).
// Satu sumber kebenaran -- di-include di ski_karyawan.php, getKpiIndividu.php, uploadCapaianKuartal.php, getDetailKpiIndividu.php.

function hitungAchievementKpi($capaian) {
    $terisi = array_filter($capaian, function($v){ return $v !== null; });
    if (count($terisi) === 0) return null;
    return array_sum($terisi) / count($terisi);
}

function hitungKontribusiKpi($achievement, $bobot) {
    $ach = $achievement !== null ? $achievement : 0;
    return ($ach / 100) * $bobot;
}

// Warna segmen progress bar (server-side). SINKRONKAN dengan warnaSegmenJs() di assets/js/kpiIndividu.js jika threshold berubah.
function warnaSegmenKpi($persen) {
    if ($persen === null) return '#e0e0e0'; // abu-abu: belum diisi
    if ($persen < 40) return '#dc3545';      // merah
    if ($persen < 80) return '#ffc107';      // kuning
    return '#28a745';                        // hijau
}

function ambilCapaianKpi($db, $kpiId, $periode) {
    $capaian = ['Q1'=>null,'Q2'=>null,'Q3'=>null,'Q4'=>null];
    $stmt = $db->prepare("SELECT kuartal,persentase_capaian FROM kpi_capaian_kuartal WHERE kpi_individu_id=? AND tahun=?");
    $stmt->bind_param("is", $kpiId, $periode);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($c = $res->fetch_assoc()) {
        $capaian[$c['kuartal']] = $c['persentase_capaian'] !== null ? (float)$c['persentase_capaian'] : null;
    }
    $stmt->close();
    return $capaian;
}

// Hitung total pencapaian & total bobot semua KPI milik satu karyawan/periode.
function hitungTotalKpiKaryawan($db, $nik, $periode) {
    $items = [];
    $totalBobot = 0;
    $totalPencapaian = 0;

    $stmt = $db->prepare("SELECT * FROM kpi_individu WHERE karyawan_id=? AND periode=? AND status='aktif' ORDER BY no_urut ASC, id ASC");
    $stmt->bind_param("ss", $nik, $periode);
    $stmt->execute();
    $qKpi = $stmt->get_result();

    while ($kpi = $qKpi->fetch_assoc()) {
        $capaian = ambilCapaianKpi($db, $kpi['id'], $periode);
        $achievement = hitungAchievementKpi($capaian);
        $kontribusi = hitungKontribusiKpi($achievement, (float)$kpi['bobot']);
        $totalBobot += (float)$kpi['bobot'];
        $totalPencapaian += $kontribusi;
        $items[] = ['kpi' => $kpi, 'capaian' => $capaian, 'achievement' => $achievement, 'kontribusi' => $kontribusi];
    }
    $stmt->close();

    // dibatasi maksimum = total_bobot, sesuai spek
    $totalPencapaian = min($totalPencapaian, $totalBobot);
    return ['total_bobot' => $totalBobot, 'total_pencapaian' => $totalPencapaian, 'items' => $items];
}

// Hitung ulang achievement/kontribusi 1 KPI saja (dipakai setelah upload capaian, agar tidak perlu query semua KPI).
function hitungSatuKpi($db, $kpiId, $periode) {
    $stmt = $db->prepare("SELECT * FROM kpi_individu WHERE id=?");
    $stmt->bind_param("i", $kpiId);
    $stmt->execute();
    $kpi = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$kpi) return null;

    $capaian = ambilCapaianKpi($db, $kpiId, $periode);
    $achievement = hitungAchievementKpi($capaian);
    $kontribusi = hitungKontribusiKpi($achievement, (float)$kpi['bobot']);
    return ['kpi' => $kpi, 'capaian' => $capaian, 'achievement' => $achievement, 'kontribusi' => $kontribusi];
}
?>
