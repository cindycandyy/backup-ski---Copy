<?php 
function hitungRataTanpaOutlier(array $nilai){
    $nilai = array_filter($nilai, function($v){
        return $v !== null && $v !== '' && $v > 0;
    });

    $n = count($nilai);
    if ($n == 0) return 0;
    if ($n < 4) return array_sum($nilai) / $n; // data kecil, jangan buang apa-apa
    sort($nilai);

    $q1 = $nilai[(int) floor(($n - 1) * 0.25)];
    $q3 = $nilai[(int) floor(($n - 1) * 0.75)];
    $iqr = $q3 - $q1;

    if ($iqr == 0) {
        $bawah = $q1 - 2;
        $atas  = $q3 + 2;
    } else {
        $bawah = $q1 - (1.5 * $iqr);
        $atas  = $q3 + (1.5 * $iqr);
    }
    
    $filtered = array_filter($nilai, function($v) use ($bawah, $atas){
        return $v >= $bawah && $v <= $atas;
    });
    return count($filtered) ? array_sum($filtered) / count($filtered) : 0;
}
?>