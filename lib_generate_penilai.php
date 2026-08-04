<?php
function normalizeRole($s){
    $s = strtoupper(trim($s));
    $map = ['DIREKTUR' => 'DIREKTUR', 'MANAGER' => 'MANAGER', 'KABAG' => 'KABAG', 'KASI' => 'KASI',
        'KARU' => 'KARU', 'PELAKSANA' => 'PELAKSANA'];
    foreach($map as $key=>$val){
        if (strpos($s, $key) !== false) return $val;
    }
    return $s;
}
function times_rating_done($db, $periode){
    $sql = "
        SELECT nik_penilai, COUNT(*) total
        FROM (SELECT menilai1 nik_penilai FROM menilai2 WHERE periode=?
            UNION ALL SELECT menilai2 FROM menilai2 WHERE periode=?
            UNION ALL SELECT menilai3 FROM menilai2 WHERE periode=?
            UNION ALL SELECT menilai4 FROM menilai2 WHERE periode=?
            UNION ALL SELECT menilai5 FROM menilai2 WHERE periode=?
            UNION ALL SELECT menilai6 FROM menilai2 WHERE periode=?
            UNION ALL SELECT menilai7 FROM menilai2 WHERE periode=?
            UNION ALL SELECT menilai8 FROM menilai2 WHERE periode=?
            UNION ALL SELECT menilai9 FROM menilai2 WHERE periode=?
            UNION ALL SELECT menilai10 FROM menilai2 WHERE periode=?
        ) x
        WHERE nik_penilai IS NOT NULL GROUP BY nik_penilai";
    $stmt = $db->prepare($sql);
    $stmt->bind_param("ssssssssss",
        $periode,$periode,$periode,$periode,$periode,
        $periode,$periode,$periode,$periode,$periode
    );
    $stmt->execute();
    $res = $stmt->get_result();

    $data = [];
    while($r = $res->fetch_assoc()){
        $data[$r['nik_penilai']] = (int)$r['total'];
    }
    return $data;
}
function crossDep($db, $nik_penilai, $periode, $penilai_iddep){
    $nik_penilai = $db->real_escape_string($nik_penilai);
    $periode = $db->real_escape_string($periode);
    $penilai_iddep = (int)$penilai_iddep;

    $sql = "SELECT COUNT(*) AS jml FROM menilai2 m JOIN pegawai2 p ON p.nik = m.penilai
        WHERE m.periode = '$periode' AND p.iddep != $penilai_iddep AND (m.menilai1  = '$nik_penilai' OR
        m.menilai2  = '$nik_penilai' OR m.menilai3  = '$nik_penilai' OR m.menilai4  = '$nik_penilai' OR
        m.menilai5  = '$nik_penilai' OR m.menilai6  = '$nik_penilai' OR m.menilai7  = '$nik_penilai' OR
        m.menilai8  = '$nik_penilai' OR m.menilai9  = '$nik_penilai' OR m.menilai10 = '$nik_penilai')";
    $q = $db->query($sql);
    if (!$q) return 0;

    $r = $q->fetch_assoc();
    return (int)$r['jml'];
}
function maxRateByRole($role){
    switch ($role){
        case 'PELAKSANA': return 9;
        case 'KARU': return 9;
        case 'KASI': return 9;
        case 'KABAG': return 10;
        case 'MANAGER': return 10;
        default: return 9;
    }
}
function hasRated($db, $nik_penilai, $target_role, $periode, $iddep){
    $nik_penilai = $db->real_escape_string($nik_penilai);
    $periode = $db->real_escape_string($periode);
    $target_role = strtoupper($db->real_escape_string($target_role));
    $iddep = $db->real_escape_string($iddep);

    $sql = "SELECT 1 FROM menilai2 m JOIN pegawai2 p ON p.nik = m.penilai
        JOIN jabatan2 j ON p.idjabatan = j.idjab WHERE m.periode = '$periode' AND p.iddep = '$iddep'
        AND j.jabat = '$target_role' AND 
        (m.menilai1 = '$nik_penilai' OR m.menilai2 = '$nik_penilai' OR m.menilai3 = '$nik_penilai' OR
        m.menilai4 = '$nik_penilai' OR m.menilai5 = '$nik_penilai' OR m.menilai6 = '$nik_penilai' OR
        m.menilai7 = '$nik_penilai' OR m.menilai8 = '$nik_penilai' OR m.menilai9 = '$nik_penilai' OR
        m.menilai10 = '$nik_penilai') LIMIT 1";
    $q = $db->query($sql);
    return ($q && $q->num_rows > 0);
}
function extractArea($jabatan){
    $jabatan = strtoupper($jabatan);
    $wilayah = [];
    $daerah  = '';
    $arah = ['UTARA','SELATAN','BARAT','TIMUR', 'TENGGARA','BARAT DAYA','TIMUR LAUT','BARAT LAUT'];

    if (preg_match('/WILAYAH\s+(.+)/', $jabatan, $m)) {
        $raw = $m[1];
        $induk = '';

        if (preg_match('/\b(SULAWESI|KALIMANTAN|JAWA|SUMATERA)\b/', $raw, $im)) {
            $induk = $im[1];
            $raw = trim(str_replace($induk, '', $raw));
        }
        $parts = preg_split('/\s*(?:,|&|DAN)\s*/', $raw);
        foreach ($parts as $p) {
            $p = trim($p);
            if ($p === '') continue;

            $isArah = false;
            foreach ($arah as $a) {
                if (stripos($p, $a) !== false) {
                    $isArah = true;
                    break;
                }
            }
            if ($induk && $isArah) {
                $wilayah[] = $induk . ' ' . $p;
            } else {
                $wilayah[] = $p;
            }
        }
    }
    if (preg_match('/DAERAH\s+(.+)/', $jabatan, $m)) {
        $daerah = trim($m[1]);
    }
    $clean = fn($s) => trim(preg_replace('/\b(I|II|III|IV|V|VI|VII|VIII|IX|X|\d+)\b/', '', $s));
    
    return [
        'wilayah' => array_values(array_unique(array_filter(array_map($clean, $wilayah)))),
        'daerah'  => $clean($daerah)
    ];
}
function buildWilayahLike($column, $wilayahs){
    $conds = [];
    foreach ($wilayahs as $w){
        $w = addslashes($w);
        $conds[] = "UPPER($column) LIKE '%$w%'";
    }
    return $conds ? '(' . implode(' OR ', $conds) . ')' : '1=0';
}
function splitDaerah($daerah){
    $daerah = strtoupper(trim($daerah));
    $parts = preg_split('/\s+/', $daerah, 2);

    return ['induk' => isset($parts[0]) ? $parts[0] : '', 'sub'   => isset($parts[1]) ? $parts[1] : ''];
}
function extractKasiUnit($jabatan){
    $jabatan = strtoupper($jabatan);
    $jabatan = preg_replace('/KASI\s*/', '', $jabatan);
    $jabatan = trim($jabatan);

    return $jabatan;
}
function extractUnitPabrik($jabatan){
    $jabatan = strtoupper($jabatan);
    if (preg_match('/PABRIK\s+(\d+)/', $jabatan, $m)) {
        return 'PABRIK ' . $m[1];
    }
    return '';
}
function isReciprocalAllowed($db, $nik_target, $periode, $rater_role, $rater_iddep){
    $q = $db->query("SELECT j.jabat FROM pegawai2 p JOIN jabatan2 j ON p.idjabatan=j.idjab
        WHERE p.nik='$nik_target' LIMIT 1");
    if (!$q || $q->num_rows == 0) return false;

    $r = $q->fetch_assoc();
    $target_role = normalizeRole($r['jabat']);

    $allowed_roles = ['MANAGER','KABAG'];
    $roleX = ($rater_role === 'KABAG') ? 'MANAGER' : 'KABAG';
    if ($rater_iddep == 6) {
        $allowed_roles[] = 'KASI';
        $roleX = $rater_role;
    }

    if (in_array($rater_role, $allowed_roles) &&
        in_array($target_role, ['PELAKSANA','KARU','KASI'])) {

        if (hasRated($db, $nik_target, $roleX, $periode, $rater_iddep)) {
            return false;
        }
    }
    return true;
}
function fetchReciprocalCandidates($db, $nik, $periode, $rater_role, $rater_iddep){
    $nik = $db->real_escape_string($nik);
    $periode = $db->real_escape_string($periode);
    $rater_role = strtoupper($db->real_escape_string($rater_role));
    $rater_iddep = $db->real_escape_string($rater_iddep);
    

    $allowed_roles = ['MANAGER','KABAG'];
    if ($rater_iddep == 6) {
        $allowed_roles[] = 'KASI';
    }
    $roles_sql = "'" . implode("','", $allowed_roles) . "'";

    $sql = "SELECT m.penilai FROM menilai2 m LEFT JOIN pegawai2 p ON p.nik=m.penilai LEFT JOIN jabatan2 j 
        ON j.idjab=p.idjabatan WHERE m.periode='$periode' AND p.iddep='$rater_iddep' 
        AND (m.menilai1='$nik' OR m.menilai2='$nik' OR m.menilai3='$nik' OR m.menilai4='$nik' 
        OR m.menilai5='$nik' OR m.menilai6='$nik' OR m.menilai7='$nik' OR m.menilai8='$nik' 
        OR m.menilai9='$nik' OR m.menilai10='$nik') AND UPPER(j.jabat) IN ($roles_sql) 
        AND UPPER(j.jabat) <> '$rater_role' LIMIT 1";
    $res = $db->query($sql);
    $out = [];
    while($r = $res->fetch_assoc()){
        $out[] = $r['penilai'];
    }
    return array_unique($out);
}
function hasPM($db, $nik, $periode){
    $sql = "SELECT m.penilai FROM menilai2 m LEFT JOIN pegawai2 p ON p.nik=m.penilai LEFT JOIN jabatan2 j 
        ON j.idjab=p.idjabatan WHERE m.periode='$periode' AND j.jabatan LIKE '%PM%' 
        AND (m.menilai1='$nik' OR m.menilai2='$nik' OR m.menilai3='$nik' OR m.menilai4='$nik' 
        OR m.menilai5='$nik' OR m.menilai6='$nik' OR m.menilai7='$nik' OR m.menilai8='$nik' 
        OR m.menilai9='$nik' OR m.menilai10='$nik') AND UPPER(j.jabat) = 'MANAGER' AND p.aktif = 'y'";
    $q = $db->query($sql);
    return ($q && $q->num_rows) ? $q->fetch_assoc() : null;
}
function add_candidate(&$selected, $nik_cand, $nama_cand, $reason, $db, $max_rate, $rating_cache, &$global_rate_counter){
    $nik_cand = $db->real_escape_string($nik_cand);
    if (!$nik_cand || isset($selected[$nik_cand])) return false;
    
    $cnt = isset($rating_cache[$nik_cand]) ? $rating_cache[$nik_cand] : 0; // cek berapa kali sudah menilai
    if ($cnt >= $max_rate) return false;
    $current = isset($global_rate_counter[$nik_cand]) ? $global_rate_counter[$nik_cand] : 0;
    if ($current >= $max_rate) return false;

    $selected[$nik_cand] = ["nik"=>$nik_cand, "nama"=>$nama_cand, "reason"=>$reason];
    $global_rate_counter[$nik_cand] = $current + 1;
    return true;
}
function fetch_fair_candidates($db, $sql, $global_rate_counter, $rating_cache){
    $res = $db->query($sql);
    if(!$res) return [];

    $rows = [];
    while($r = $res->fetch_assoc()){
        $nik = $r['nik'];
        $rows[] = [
            'nik' => $nik,
            'nama' => $r['nama'],
            'global'=> isset($global_rate_counter[$nik]) ? $global_rate_counter[$nik] : 0,
            'local' => isset($rating_cache[$nik]) ? $rating_cache[$nik] : 0
        ];
    }
    usort($rows, function($a, $b){
        if ($a['global'] != $b['global']) {
            return $a['global'] <=> $b['global'];
        }
        if ($a['local'] != $b['local']) {
            return $a['local'] <=> $b['local'];
        }
        return rand(-1,1);
    });
    return $rows;
}
function fetch_fair_dir($db, $sql, $periode, $rating_cache){
    $res = $db->query($sql);
    if(!$res) return [];

    $rows = [];
    while($r = $res->fetch_assoc()){
        $nik = $r['nik'];
        $rows[] = [
            'nik' => $nik,
            'nama' => $r['nama'],
            'cross' => crossDep($db, $nik, $periode, $r['iddep']),
            'total' => isset($rating_cache[$nik]) ? $rating_cache[$nik] : 0
        ];
    }
    usort($rows, function($a, $b){
        if ($a['cross'] != $b['cross']) {
            return $a['cross'] <=> $b['cross'];
        }
        if ($a['total'] != $b['total']) {
            return $a['total'] <=> $b['total'];
        }
        return rand(-1,1);
    });
    return $rows;
}
function fill_from_sql(&$selected, $sql, $need, $db, $max_rate, $reason_label, $exclude_nik, $rating_cache, &$global_rate_counter){
    if ($need <= 0) return 0;
    $rows = fetch_fair_candidates($db, $sql, $global_rate_counter, $rating_cache);
    $added = 0;
    foreach($rows as $cand){
        if ($cand['nik'] == $exclude_nik) continue;
        if (add_candidate($selected,$cand['nik'],$cand['nama'],$reason_label,$db,$max_rate,$rating_cache,$global_rate_counter)){
            $added++;
            if ($added >= $need) break;
        }
    }
    return $added;
}
function fill_from_sql_direktorat(&$selected, $sql, $need, $db, $max_rate, $reason_label, $exclude_nik, $periode, $rating_cache, &$global_cross_counter, &$global_rate_counter){
    if ($need <= 0) return 0;
    $rows = fetch_fair_dir($db, $sql, $periode, $rating_cache);
    $added = 0;
    foreach($rows as $cand){
        $nik = $cand['nik'];
        if ($nik == $exclude_nik) continue;
        if (isset($selected[$nik])) continue;

        $runtime_cross = isset($global_cross_counter[$nik]) ? $global_cross_counter[$nik] : 0;
        $cross_total = $cand['cross'] + $runtime_cross;
        if ($cross_total >= 3) continue;

        $current_rate = isset($global_rate_counter[$nik]) ? $global_rate_counter[$nik] : 0;
        $total_rate = $cand['total'] + $current_rate;
        if ($total_rate >= $max_rate) continue;

        $selected[$nik] = ["nik" => $nik, "nama" => $cand['nama'], "reason"=> $reason_label];
        $global_cross_counter[$nik] = $runtime_cross + 1;
        $global_rate_counter[$nik]  = $current_rate + 1;
        $added++;
        if ($added >= $need) break;
    }
    return $added;
}
function buildExcludeNik($exclude_nik){
    $exclude_nik = addslashes($exclude_nik); 
    return "p.nik != '{$exclude_nik}' AND p.nik NOT LIKE 'TK%' AND p.nik NOT LIKE 'MT%'";
}
function kandidatQuery($where){
    return "SELECT p.nik,p.nama,j.jabat,p.iddep FROM pegawai2 p LEFT JOIN jabatan2 j ON p.idjabatan=j.idjab
    LEFT JOIN departemen2 d ON p.iddep=d.iddep WHERE p.aktif='y' AND NOT (RIGHT(UPPER(p.nik),1) <> 'X' 
    AND EXISTS (SELECT 1 FROM pegawai2 px WHERE UPPER(px.nik) = CONCAT(p.nik,'X'))) AND $where";
}
function roleIn($roles){
    $conds = array_map(fn($r)=>"j.jabat LIKE '%$r%'", $roles);
    return '(' . implode(' OR ', $conds) . ')';
}
function generatePenilaiSingle($db, $nik, $periode, &$global_rate_counter) {
    $nik = $db->real_escape_string(trim($nik));
    $periode = $db->real_escape_string($periode);
    if ($nik === '') {return ['status' => 'error','msg' => 'NIK tidak boleh kosong'];}

    $qdep = $db->query("SELECT iddep FROM pegawai2 WHERE nik = '$nik' LIMIT 1")->fetch_assoc()['iddep'];
    $qcek = $db->query("SELECT * FROM pegawai2 WHERE nik LIKE '$nik%' AND iddep='$qdep'");
    if ($qcek && $qcek->num_rows > 1 && stripos($nik, 'x') === false) {
        return ['status' => 'skip', 'msg' => 'NIK dilewati'];
    }
    
    $rating_cache = times_rating_done($db, $periode);

    $q = $db->query("SELECT p.nik, p.nama, p.iddep, j.jabatan, j.jabat AS role, j.bagian, 
        d.direktorat,d.departemen FROM pegawai2 p LEFT JOIN jabatan2 j ON p.idjabatan = j.idjab
        LEFT JOIN departemen2 d ON p.iddep = d.iddep WHERE p.nik = '$nik' AND p.aktif='y'");
    if(!$q || $q->num_rows == 0){
        return ["status"=>"error","msg"=>"Pegawai tidak ditemukan atau tidak aktif."];
    }
    $rater = $q->fetch_assoc();
    $rater_nama = $rater['nama'] ? $rater['nama']:'';
    $rater_nama = $db->real_escape_string($rater_nama);

    $rater_iddep = $rater['iddep'] ? $rater['iddep']:'';
    $rater_departemen = $rater['departemen'] ? $rater['departemen']:'';
    $rater_jabatan = $rater['jabatan'] ? $rater['jabatan']:'';
    $rater_role = normalizeRole($rater['role'] ? $rater['role']:'');
    $rater_bagian = $rater['bagian'] ? $rater['bagian']:'';
    $rater_direktorat = $rater['direktorat'] ? $rater['direktorat']:'';

    $is_penjualan = (stripos($rater_departemen, 'PENJUALAN') !== false);
    $is_wilayah = (stripos($rater_bagian, 'WILAYAH') !== false);
    $area = extractArea($rater_jabatan);
    $rater_wilayah = $area['wilayah'];
    $rater_daerah = $area['daerah'];

    $is_dpb = (stripos($rater_jabatan, 'DPB') !== false);

    // kuota
    $max_rate = maxRateByRole($rater_role);
    $target_from_bagian = 7;
    $target_from_direktorat = 1;
    $total_target = 8;

    // result container
    $selected = [];
    $global_cross_counter = [];
    $reciprocals = fetchReciprocalCandidates($db, $nik, $periode, strtoupper($rater_role), $rater_iddep);

    foreach ($reciprocals as $p_nik){
        if (count($selected) >= $target_from_bagian) break;

        $qp = $db->query("SELECT nik,nama FROM pegawai2 WHERE nik='$p_nik' AND aktif='y' LIMIT 1");
        if (!$qp || $qp->num_rows == 0) continue;

        $p = $qp->fetch_assoc();
        if (isReciprocalAllowed($db, $p['nik'], $periode, $rater_role, $rater_iddep)) {
            add_candidate($selected, $p['nik'], $p['nama'], 'timbal-balik', $db, $max_rate, $rating_cache, $global_rate_counter);
        }
    }

    $pm = hasPM($db, $nik, $periode);
    if ($pm) {
        $qp = $db->query("SELECT nik,nama FROM pegawai2 WHERE nik='{$pm['penilai']}' AND aktif='y' LIMIT 1");
        if ($qp && $qp->num_rows > 0) {
            $p = $qp->fetch_assoc();
            add_candidate($selected,$p['nik'],$p['nama'],'PM-manager',$db, $max_rate, $rating_cache, $global_rate_counter);
        }
    }
    $need_bagian = max(0, $target_from_bagian - count($selected));

    $exclude_nik = $nik;
    $bagian_sqls = [];

    if ($is_dpb) {
        $allow_dep_fallback = false;

        $bagian_sqls[] = kandidatQuery("j.jabatan LIKE '%DPB%' AND ".buildExcludeNik($exclude_nik)." ");
        $bagian_sqls[] = kandidatQuery("(d.departemen LIKE '%DISTRIBUSI%' OR d.departemen 
            LIKE '%PENJUALAN%') AND " .roleIn(['MANAGER']). " 
            AND " .buildExcludeNik($exclude_nik). " ");
        $bagian_sqls[] = kandidatQuery("(d.departemen LIKE '%DISTRIBUSI%' OR d.departemen 
            LIKE '%PENJUALAN%') AND " .roleIn(['KABAG']). " 
            AND " .buildExcludeNik($exclude_nik). " ");
    }elseif ($is_penjualan && $is_wilayah) {
        $allow_dep_fallback = false;

        if ($rater_role === 'KABAG') {
            $bagian_sqls[] = kandidatQuery("p.iddep='{$rater_iddep}' AND j.jabatan LIKE '%Manager%' 
                AND p.nama!='{$rater_nama}' AND " .buildExcludeNik($exclude_nik). " ");
            $bagian_sqls[] = kandidatQuery("p.iddep='{$rater_iddep}' AND " .roleIn(['KABAG']). " 
                AND j.bagian LIKE '%WILAYAH%' AND " . buildExcludeNik($exclude_nik) . "  
                AND p.nama!='{$rater_nama}'");
            $bagian_sqls[] = kandidatQuery("j.bagian='{$rater_bagian}' AND j.jabatan LIKE '%Kepala%' 
                AND p.nama!='{$rater_nama}' AND " . buildExcludeNik($exclude_nik) . " ");
            $bagian_sqls[] = kandidatQuery("j.bagian='{$rater_bagian}' AND (j.jabatan LIKE '%Administrasi%' 
                OR j.jabatan LIKE '%Operasional%') AND " . buildExcludeNik($exclude_nik) . "  
                AND p.nama!='{$rater_nama}'");
        }
        elseif (stripos($rater_jabatan, 'Kepala') !== false && !empty($rater_wilayah)) {
            $wilayah_like = buildWilayahLike('j.jabatan', $rater_wilayah);
            $bagian_sqls[] = kandidatQuery("j.bagian='{$rater_bagian}' AND " .roleIn(['KABAG']). " 
                AND p.nama!='{$rater_nama}' AND " . buildExcludeNik($exclude_nik) . " ");
            $bagian_sqls[] = kandidatQuery("j.bagian='{$rater_bagian}'
                AND (j.jabatan LIKE '%KOORDINATOR%' OR j.jabatan LIKE '%PETUGAS%')
                AND $wilayah_like AND " . buildExcludeNik($exclude_nik) . "  
                AND p.nama!='{$rater_nama}'");
            $bagian_sqls[] = kandidatQuery("j.bagian='{$rater_bagian}' AND (j.jabatan LIKE '%Administrasi%' 
                OR j.jabatan LIKE '%Operasional%') AND " . buildExcludeNik($exclude_nik) . "  
                AND p.nama!='{$rater_nama}'");
            $bagian_sqls[] = kandidatQuery("j.bagian='{$rater_bagian}' AND j.jabatan LIKE '%Kepala%' 
                AND p.nama!='{$rater_nama}' AND " . buildExcludeNik($exclude_nik) . " ");
        }
        elseif (stripos($rater_jabatan, 'Administrasi') !== false || 
        stripos($rater_jabatan, 'Operasional') !== false ) {
            $bagian_sqls[] = kandidatQuery("j.bagian='{$rater_bagian}' AND " .roleIn(['KABAG']). " 
                AND p.nama!='{$rater_nama}' AND " . buildExcludeNik($exclude_nik) . " ");
            $bagian_sqls[] = kandidatQuery("j.bagian='{$rater_bagian}' AND (j.jabatan LIKE '%Administrasi%' 
                OR j.jabatan LIKE '%Operasional%') AND " . buildExcludeNik($exclude_nik) . " ");
            $bagian_sqls[] = kandidatQuery("j.bagian='{$rater_bagian}' AND j.jabatan LIKE '%Kepala%' 
                AND p.nama!='{$rater_nama}' AND " . buildExcludeNik($exclude_nik) . " ");
        }
        elseif ((stripos($rater_jabatan,'KOORDINATOR') !== false ||
        stripos($rater_jabatan,'PETUGAS') !== false)){
            $kepala_wilayah = [];
            $daerah_parts = splitDaerah($rater_daerah);
            $conds = [];
            if ($daerah_parts['induk']) {
                $conds[] = "j.jabatan LIKE '%{$daerah_parts['induk']}%'";
            }
            if ($daerah_parts['sub']) {
                $conds[] = "j.jabatan LIKE '%{$daerah_parts['sub']}%'";
            }
            $daerah_like = implode(' AND ', $conds);
            
            $qk = $db->query("SELECT j.jabatan FROM pegawai2 p JOIN jabatan2 j ON p.idjabatan=j.idjab
                WHERE j.bagian='{$rater_bagian}' AND j.jabatan LIKE '%Kepala%'
                AND $daerah_like  LIMIT 1");
            if ($qk && $qk->num_rows > 0) {
                $kepala = $qk->fetch_assoc();
                $area_kepala = extractArea($kepala['jabatan']);
                $kepala_wilayah = $area_kepala['wilayah'];
            }

            $wilayah_like = buildWilayahLike('j.jabatan', $kepala_wilayah);
            $bagian_sqls[] = kandidatQuery("j.bagian='{$rater_bagian}' AND j.jabatan LIKE '%Kepala%'
                AND $wilayah_like AND " . buildExcludeNik($exclude_nik) . "  
                AND p.nama!='{$rater_nama}'");
            $bagian_sqls[] = kandidatQuery("j.bagian='{$rater_bagian}' 
                AND (j.jabatan LIKE '%KOORDINATOR%' OR j.jabatan LIKE '%PETUGAS%')
                AND $wilayah_like AND " . buildExcludeNik($exclude_nik) . " ");
            $bagian_sqls[] = kandidatQuery("j.bagian='{$rater_bagian}' AND j.jabat NOT LIKE '%KABAG%' 
                AND p.nama!='{$rater_nama}' AND " . buildExcludeNik($exclude_nik) . " ");
        }
    }else {
        $allow_dep_fallback = true;
        switch($rater_role){
            case 'MANAGER':
                if (stripos($rater_jabatan, 'Direktorat') !== false){
                    $bagian_sqls[] = "SELECT p.nik, p.nama,j.jabat FROM pegawai2 p LEFT JOIN jabatan2 j ON p.idjabatan=j.idjab
                        LEFT JOIN departemen2 d ON p.iddep=d.iddep WHERE " .roleIn(['DIREKTUR']). " 
                        AND d.direktorat='{$rater_direktorat}' AND " . buildExcludeNik($exclude_nik) . " 
                        AND p.aktif='y'";
                }else {
                    $bagian_sqls[] = "SELECT p.nik, p.nama,j.jabat FROM pegawai2 p LEFT JOIN jabatan2 j ON p.idjabatan=j.idjab
                        LEFT JOIN departemen2 d ON p.iddep=d.iddep WHERE " .roleIn(['DIREKTUR']). " 
                        AND d.direktorat='{$rater_direktorat}' AND " . buildExcludeNik($exclude_nik) . " 
                        AND p.aktif='y'";
                    $bagian_sqls[] = kandidatQuery(" " .roleIn(['KABAG']). " 
                        AND p.iddep='{$rater_iddep}' AND p.nama!='{$rater_nama}'
                        AND " . buildExcludeNik($exclude_nik) . " ");
                    $bagian_sqls[] = kandidatQuery("j.jabatan LIKE 'Kasi%' AND p.iddep='{$rater_iddep}' 
                        AND " . buildExcludeNik($exclude_nik) . " ");
                    $bagian_sqls[] = kandidatQuery("j.bagian = '{$rater_bagian}' 
                        AND p.iddep='{$rater_iddep}' AND " . buildExcludeNik($exclude_nik) . " LIMIT 2");
                    $bagian_sqls[] = kandidatQuery(" " .roleIn(['KASI']). " 
                        AND p.iddep='{$rater_iddep}' AND " . buildExcludeNik($exclude_nik) . " ");
                    $bagian_sqls[] = kandidatQuery(" " .roleIn(['KARU']). " 
                        AND p.iddep='{$rater_iddep}' AND " . buildExcludeNik($exclude_nik) . " ");
                }
                break;
            case 'KABAG':
                $bagian_sqls[] = kandidatQuery(" " .roleIn(['MANAGER']). " 
                    AND p.iddep='{$rater_iddep}' AND p.nama!='{$rater_nama}'
                    AND " . buildExcludeNik($exclude_nik) . " ");
                $bagian_sqls[] = kandidatQuery("j.bagian = '{$rater_bagian}' AND p.iddep='{$rater_iddep}' 
                    AND j.jabatan LIKE 'Kasi%'  AND " . buildExcludeNik($exclude_nik) . "  
                    AND p.nama!='{$rater_nama}'");
                $bagian_sqls[] = kandidatQuery("j.bagian = '{$rater_bagian}' AND p.iddep='{$rater_iddep}' 
                    AND " .roleIn(['KASI']). " AND " . buildExcludeNik($exclude_nik) . "  
                    AND p.nama!='{$rater_nama}'");
                $bagian_sqls[] = kandidatQuery("j.bagian = '{$rater_bagian}' AND p.iddep='{$rater_iddep}' 
                    AND " .roleIn(['KARU']). " AND " . buildExcludeNik($exclude_nik) . " ");
                $bagian_sqls[] = kandidatQuery(" " .roleIn(['KABAG']). " AND p.iddep='{$rater_iddep}' 
                    AND p.nama!='{$rater_nama}' AND " . buildExcludeNik($exclude_nik) . "  LIMIT 1");
                $bagian_sqls[] = kandidatQuery("j.bagian = '{$rater_bagian}' AND p.iddep='{$rater_iddep}' 
                    AND " . buildExcludeNik($exclude_nik) . " ");
                break;
            case 'KASI':
                $bagian_sqls[] = kandidatQuery("j.bagian='{$rater_bagian}' AND p.iddep='{$rater_iddep}' 
                    AND " .roleIn(['KABAG']). " AND " . buildExcludeNik($exclude_nik) . "  
                    AND p.nama!='{$rater_nama}'");
                if (stripos($rater_jabatan, 'Kasi') !== false){
                    $kasi_unit = extractKasiUnit($rater_jabatan);
    
                    $bagian_sqls[] = kandidatQuery(" " .roleIn(['MANAGER']). " 
                        AND p.iddep='{$rater_iddep}' AND " . buildExcludeNik($exclude_nik) . " ");
                    $bagian_sqls[] = kandidatQuery("j.bagian='{$rater_bagian}' AND p.iddep='{$rater_iddep}' 
                        AND " .roleIn(['KARU']). " AND j.jabatan LIKE '%{$kasi_unit}%' 
                        AND " . buildExcludeNik($exclude_nik) . " ");
                    $bagian_sqls[] = kandidatQuery("j.bagian='{$rater_bagian}' AND p.iddep='{$rater_iddep}' 
                        AND j.jabatan LIKE 'Kasi%' AND " . buildExcludeNik($exclude_nik) . " ");
                    $bagian_sqls[] = kandidatQuery("j.bagian='{$rater_bagian}' AND p.iddep='{$rater_iddep}' 
                        AND j.jabatan LIKE '%{$kasi_unit}%' AND " . buildExcludeNik($exclude_nik) . " ");
                } else {
                    $bagian_sqls[] = kandidatQuery("j.bagian = '{$rater_bagian}' AND p.iddep='{$rater_iddep}' 
                        AND j.jabat NOT LIKE '%MANAGER%' AND " . buildExcludeNik($exclude_nik) . " ");
                    $bagian_sqls[] = kandidatQuery("p.iddep='{$rater_iddep}' AND " .roleIn(['KASI']). "
                        AND " . buildExcludeNik($exclude_nik) . " ");
                }
                break;
            case 'KARU':
                $unit_pabrik = extractUnitPabrik($rater_jabatan);
                if (stripos($rater_departemen, 'PRODUKSI') !== false){
                    $bagian_sqls[] = kandidatQuery("j.bagian='{$rater_bagian}' AND p.iddep='{$rater_iddep}' 
                        AND " .roleIn(['KASI']). " AND UPPER(j.jabatan) LIKE '%{$unit_pabrik}%' 
                        AND " . buildExcludeNik($exclude_nik) . " ");
                    $bagian_sqls[] = kandidatQuery("j.bagian='{$rater_bagian}' AND p.iddep='{$rater_iddep}' 
                        AND " .roleIn(['KARU']). " AND UPPER(j.jabatan) LIKE '%{$unit_pabrik}%' 
                        AND " . buildExcludeNik($exclude_nik) . " ");
                    $bagian_sqls[] = kandidatQuery("j.bagian='{$rater_bagian}' AND p.iddep='{$rater_iddep}' 
                        AND UPPER(j.jabatan) LIKE '%{$unit_pabrik}%' 
                        AND " . buildExcludeNik($exclude_nik) . " ");
                }else {
                    $bagian_sqls[] = kandidatQuery("j.bagian='{$rater_bagian}' AND p.iddep='{$rater_iddep}' 
                        AND " .roleIn(['KABAG']). " AND " . buildExcludeNik($exclude_nik) . " ");
                    $bagian_sqls[] = kandidatQuery("j.bagian='{$rater_bagian}' AND p.iddep='{$rater_iddep}' 
                        AND j.jabat NOT LIKE '%MANAGER%' AND " . buildExcludeNik($exclude_nik) . " ");
                    $bagian_sqls[] = kandidatQuery("p.iddep='{$rater_iddep}' AND " .roleIn(['KASI','KARU']). "
                        AND " . buildExcludeNik($exclude_nik) . " ");
                }
                // mungkin bisa ditambahkan untuk yang dep.keuangan juga
                break;
            default:
                $unit_pabrik = extractUnitPabrik($rater_jabatan);
                if (stripos($rater_departemen, 'PRODUKSI') !== false){
                    $bagian_sqls[] = kandidatQuery("j.bagian='{$rater_bagian}' AND p.iddep='{$rater_iddep}' 
                        AND " .roleIn(['KASI']). " AND UPPER(j.jabatan) LIKE '%{$unit_pabrik}%' 
                        AND " . buildExcludeNik($exclude_nik) . " ");
                    $bagian_sqls[] = kandidatQuery("j.bagian='{$rater_bagian}' AND p.iddep='{$rater_iddep}' 
                        AND UPPER(j.jabatan) LIKE '%{$unit_pabrik}%' 
                        AND " . buildExcludeNik($exclude_nik) . " ");
                    $bagian_sqls[] = kandidatQuery("j.bagian='{$rater_bagian}' AND p.iddep='{$rater_iddep}' 
                        AND " . buildExcludeNik($exclude_nik) . " ");
                }else {
                    $bagian_sqls[] = kandidatQuery("j.bagian='{$rater_bagian}' AND p.iddep='{$rater_iddep}' 
                        AND " . buildExcludeNik($exclude_nik) . " ");
                    $bagian_sqls[] = kandidatQuery("p.iddep='{$rater_iddep}' AND j.jabat NOT IN 
                        ('MANAGER', 'KABAG') AND " . buildExcludeNik($exclude_nik) . " ");
                }
                break;
        }
    }

    // mengisi kuota bagian sampai terpenuhi
    foreach ($bagian_sqls as $sql) {
        if ($need_bagian <= 0) break;
        $added = fill_from_sql($selected, $sql, $need_bagian, $db, $max_rate, "bagian-match", $exclude_nik, $rating_cache, $global_rate_counter);
        $need_bagian -= $added;
    }

    // jika masih belum penuh, ambil sisanya dari departemen
    if ($need_bagian > 0 && $allow_dep_fallback) {
        if (stripos($rater_departemen, 'AUDIT') !== false) {
            $sql_dep_fallback = kandidatQuery("p.iddep='{$rater_iddep}' 
                AND " . buildExcludeNik($exclude_nik) . " ");
        }else {
            $sql_dep_fallback = kandidatQuery("p.iddep='{$rater_iddep}' AND j.jabat NOT IN 
                ('MANAGER', 'KABAG') AND p.nama!='{$rater_nama}'
                AND " . buildExcludeNik($exclude_nik) . " ");
        }
        $added = fill_from_sql($selected, $sql_dep_fallback, $need_bagian, $db, $max_rate, "departemen-fallback", $exclude_nik, $rating_cache, $global_rate_counter);
        $need_bagian -= $added;
    }

    $need_dir = $target_from_direktorat;
    $dir_sqls = [];

    if ($is_dpb) {        
        $dir_sqls[] = kandidatQuery("(d.departemen LIKE '%DISTRIBUSI%' OR d.departemen LIKE '%PENJUALAN%') 
            AND " .roleIn(['KABAG']). " AND " . buildExcludeNik($exclude_nik) . "");
    }elseif ($is_penjualan && $is_wilayah) {
        if ($rater_role === 'KABAG') {
            $dir_sqls[] = kandidatQuery("d.direktorat='{$rater_direktorat}' AND p.iddep!='{$rater_iddep}' 
                AND " .roleIn(['KABAG','KASI','KARU']). " 
                AND " . buildExcludeNik($exclude_nik) . "");
        }
        elseif ($rater_role === 'KASI') {
            $dir_sqls[] = kandidatQuery("d.direktorat='{$rater_direktorat}' AND p.iddep!='{$rater_iddep}' 
                AND ".roleIn(['KABAG','KASI','KARU'])." AND " .buildExcludeNik($exclude_nik). "");
        }
        elseif ($rater_role === 'KARU') {
            $dir_sqls[] = kandidatQuery("d.direktorat='{$rater_direktorat}' AND p.iddep!='{$rater_iddep}' 
                AND ".roleIn(['KABAG','KASI','KARU'])." AND " .buildExcludeNik($exclude_nik). "");
        }
        elseif ($rater_role === 'PELAKSANA'){
            $dir_sqls[] = kandidatQuery("d.direktorat='{$rater_direktorat}' AND p.iddep!='{$rater_iddep}' 
                AND " .roleIn(['KASI','KARU']). " AND " . buildExcludeNik($exclude_nik) . "");
        }
    }else{
        switch($rater_role){
            case 'MANAGER':
                if (stripos($rater_jabatan, 'Direktorat') == false){
                    if (stripos($rater_departemen, 'AUDIT') !== false){
                        $dir_sqls[] = kandidatQuery("j.jabatan LIKE '%Manager%' 
                            AND " . buildExcludeNik($exclude_nik) . "");
                    }elseif (stripos($rater_departemen, 'PRODUKSI') !== false){
                        $dir_sqls[] = kandidatQuery(" " .roleIn(['MANAGER']). " 
                            AND d.direktorat='{$rater_direktorat}' AND (j.jabatan NOT LIKE '%DPB%' OR 
                            j.jabatan NOT LIKE '%PM%') AND " .buildExcludeNik($exclude_nik). " ");
                    }else {
                        $dir_sqls[] = kandidatQuery(" " .roleIn(['MANAGER']). " 
                            AND d.direktorat='{$rater_direktorat}' AND " . buildExcludeNik($exclude_nik) . " ");
                    }
                }
                break;
            case 'KABAG':
                $dir_sqls[] = kandidatQuery(" " .roleIn(['KABAG']). " 
                    AND d.direktorat='{$rater_direktorat}' AND p.iddep != '{$rater_iddep}' 
                    AND " . buildExcludeNik($exclude_nik) . "");
                if (stripos($rater_departemen, 'AUDIT') !== false){
                    $dir_sqls[] = kandidatQuery(" " .roleIn(['KABAG']). " 
                        AND " . buildExcludeNik($exclude_nik) . "");
                }
                break;
            case 'KASI':
                $dir_sqls[] = kandidatQuery(" " .roleIn(['KASI']). " 
                    AND d.direktorat='{$rater_direktorat}' AND p.iddep != '{$rater_iddep}' 
                    AND " . buildExcludeNik($exclude_nik) . "");
                if (stripos($rater_departemen, 'AUDIT') !== false){
                    $dir_sqls[] = kandidatQuery(" " .roleIn(['KASI']). " 
                        AND " . buildExcludeNik($exclude_nik) . "");
                }
                break;
            case 'KARU':
                $dir_sqls[] = kandidatQuery(" " .roleIn(['KARU']). " 
                    AND d.direktorat='{$rater_direktorat}' AND p.iddep != '{$rater_iddep}' 
                    AND " . buildExcludeNik($exclude_nik) . "");
                if (stripos($rater_departemen, 'AUDIT') !== false){
                    $dir_sqls[] = kandidatQuery(" " .roleIn(['KARU']). " 
                        AND j.bagian NOT LIKE '%WILAYAH%' AND " .buildExcludeNik($exclude_nik). " ");
                }
                break;
            default:
                $dir_sqls[] = kandidatQuery("d.direktorat='{$rater_direktorat}' 
                    AND p.iddep != '{$rater_iddep}' AND " . buildExcludeNik($exclude_nik) . " 
                    AND " .roleIn(['PELAKSANA']). "");
                break;
        }
    }

    // mengisi kuota direktorat
    foreach($dir_sqls as $sql){
        if ($need_dir <= 0) break;
        $added = fill_from_sql_direktorat($selected, $sql, $need_dir, $db, $max_rate, "direktorat-match", $exclude_nik, $periode, $rating_cache, $global_cross_counter, $global_rate_counter);
        $need_dir -= $added;
    }

    $final = array_values(array_slice($selected, 0, $total_target));

    // jika tidak ditemukan kandidat
    if (count($final) == 0) {
        return ["status"=>"error","msg"=>"Tidak ditemukan kandidat yang memenuhi kuota atau kriteria."];
    }
    return [
        'status' => 'ok',
        'penilai' => $nik,
        'nama' => $rater['nama'],
        'data' => $final
    ];
}