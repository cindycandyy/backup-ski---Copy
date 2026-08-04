<?php
include_once("filterOutlier.php");
function hitungSoftKKJ($db, $periode, $nik){
    $sql = $db->query("SELECT std,nik,nama,jabatan,departemen,penilai1,penilai2,penilai3,penilai4,penilai5,penilai6,penilai7,penilai8
        FROM vw_hasilnilai WHERE periode='$periode' AND nik='$nik' AND std != 0");
    if(!$sql || $sql->num_rows == 0){
        return 0;
    }

    $dataPegawai = [];
    while($r = $sql->fetch_assoc()){
        $nilaiPenilai = [
            $r['penilai1'], $r['penilai2'], $r['penilai3'], $r['penilai4'],
            $r['penilai5'], $r['penilai6'], $r['penilai7'], $r['penilai8']
        ];
        $rerataSoal = hitungRataTanpaOutlier($nilaiPenilai);
        $kkjSoal = ($r['std'] > 0) ? min(4, ($rerataSoal / $r['std']) * 4) : 0;
        if (!isset($dataPegawai[$nik])) {
            $dataPegawai[$nik] = ['nik' => $r['nik'], 'nama' => $r['nama'], 'jabatan' => $r['jabatan'],
                'departemen' => $r['departemen'], 'std' => $r['std'], 'rata_list' => [],
                'kkj_list' => []
            ];
        }
        $dataPegawai[$nik]['rata_list'][] = $rerataSoal;
        $dataPegawai[$nik]['kkj_list'][] = $kkjSoal;
    }
    foreach($dataPegawai as $nik => $p){
        $rataTotal = (count($p['rata_list']) > 0)
            ? array_sum($p['rata_list']) / count($p['rata_list']) : 0;
        $nilaiKKJ = (count($p['kkj_list']) > 0)
            ? array_sum($p['kkj_list']) / count($p['kkj_list']) : 0;

        $dataPegawai[$nik]['rata_total'] = $rataTotal;
        $dataPegawai[$nik]['nilai_kkj']  = $nilaiKKJ;

        unset($dataPegawai[$nik]['rata_list']);
        unset($dataPegawai[$nik]['kkj_list']);
    }
    return $dataPegawai;
}
?>
