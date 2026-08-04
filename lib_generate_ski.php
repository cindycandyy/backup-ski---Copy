<?php
function normalizeRole($s){
    $s = strtoupper(trim($s));
    if (strpos($s, 'DIREKTUR') !== false) return 'DIREKTUR';
    if (strpos($s, 'MANAGER') !== false) return 'MANAGER';
    if (strpos($s, 'KABAG') !== false) return 'KABAG';
    if (strpos($s, 'KASI') !== false) return 'KASI';
    if (strpos($s, 'KARU') !== false) return 'KARU';
    if (strpos($s, 'PELAKSANA') !== false) return 'PELAKSANA';
    return $s;
}
function generatePenilaiSKI($db, $nik, $periode) {
    $nik = $db->real_escape_string(trim($nik));
    $periode = $db->real_escape_string($periode);
    if ($nik === '') {
        return ['status' => 'error','msg' => 'NIK tidak boleh kosong'];
    }

    $qdep = $db->query("SELECT iddep FROM pegawai2 WHERE nik = '$nik' LIMIT 1")->fetch_assoc()['iddep'];
    $qcek = $db->query("SELECT * FROM pegawai2 WHERE nik LIKE '$nik%' AND iddep='$qdep'");
    if ($qcek && $qcek->num_rows > 1 && stripos($nik, 'x') === false) {
        return [
            'status' => 'skip',
            'msg' => 'NIK dilewati'
        ];
    }

    $q = $db->query("SELECT p.nama, p.iddep, j.jabatan, j.jabat, j.bagian, d.direktorat,d.departemen 
        FROM pegawai2 p LEFT JOIN jabatan2 j ON p.idjabatan = j.idjab
        LEFT JOIN departemen2 d ON p.iddep = d.iddep WHERE p.nik = '$nik' AND p.aktif='y'");
    if(!$q || $q->num_rows == 0){
        return ["status"=>"error","msg"=>"Pegawai tidak ditemukan atau tidak aktif."];
    }
    $rater = $q->fetch_assoc();
    $nama = $rater['nama'] ? $rater['nama']:'';
    $nama = $db->real_escape_string($nama);

    $iddep = $rater['iddep'] ? $rater['iddep']:'';
    $jabatan = $rater['jabatan'] ? strtoupper($rater['jabatan']):'';
    $role = normalizeRole($rater['jabat'] ? $rater['jabat']:'');
    $bagian = $rater['bagian'] ? $rater['bagian']:'';
    $direktorat = $rater['direktorat'] ? $rater['direktorat']:'';
    $departemen = $rater['departemen'] ? strtoupper($rater['departemen']):'';

    $penilai = '';
    $approver = '';

    if(stripos($departemen,'PM') !== false){
        $qdir = $db->query("SELECT p.nik FROM pegawai2 p LEFT JOIN jabatan2 j ON p.idjabatan=j.idjab
            LEFT JOIN departemen2 d ON p.iddep=d.iddep WHERE j.jabat LIKE '%DIREKTUR%' AND 
            d.direktorat='$direktorat' AND p.nama!='{$nama}' LIMIT 1");
        $dir = ($qdir && $qdir->num_rows > 0) ? $qdir->fetch_assoc() : null;

        $penilai = $dir ? $dir['nik'] : '';
        $approver = $dir ? $dir['nik'] : '';
    } elseif(stripos($jabatan,'DPB') !== false){
        if($role == 'MANAGER'){
            $qdir = $db->query("SELECT p.nik FROM pegawai2 p LEFT JOIN jabatan2 j ON p.idjabatan=j.idjab
                LEFT JOIN departemen2 d ON p.iddep=d.iddep WHERE j.jabat LIKE '%DIREKTUR%' AND 
                d.direktorat='$direktorat' AND p.nama!='{$nama}' LIMIT 1");
            $dir = ($qdir && $qdir->num_rows > 0) ? $qdir->fetch_assoc() : null;

            $penilai = $dir ? $dir['nik'] : '';
            $approver = $dir ? $dir['nik'] : '';
        } else {
            $qmgr = $db->query("SELECT p.nik FROM pegawai2 p LEFT JOIN jabatan2 j ON p.idjabatan=j.idjab
                WHERE j.jabatan LIKE '%DPB%' AND j.jabat LIKE '%MANAGER%' AND p.nama!='{$nama}' 
                LIMIT 1");
            $manager = ($qmgr && $qmgr->num_rows > 0) ? $qmgr->fetch_assoc() : null;

            $penilai = $manager ? $manager['nik'] : '';
            $approver = $manager ? $manager['nik'] : '';
        }
    } elseif($role == 'MANAGER'){
        $qdir = $db->query("SELECT p.nik FROM pegawai2 p LEFT JOIN jabatan2 j ON p.idjabatan=j.idjab
            LEFT JOIN departemen2 d ON p.iddep=d.iddep WHERE j.jabat LIKE '%DIREKTUR%' AND 
            d.direktorat='$direktorat' AND p.nama!='{$nama}' LIMIT 1");
        $direktur = ($qdir && $qdir->num_rows > 0) ? $qdir->fetch_assoc() : null;

        $penilai = $direktur ? $direktur['nik'] : '';
        $approver = $direktur ? $direktur['nik'] : '';
    } elseif(strtoupper($bagian) == 'MANAGER' && $role != 'MANAGER'){
        $qmgr = $db->query("SELECT p.nik FROM pegawai2 p LEFT JOIN jabatan2 j ON p.idjabatan=j.idjab
            WHERE j.jabat LIKE '%MANAGER%' AND p.iddep='$iddep' AND p.nama!='{$nama}' 
            LIMIT 1");
        $manager = ($qmgr && $qmgr->num_rows > 0) ? $qmgr->fetch_assoc() : null;

        $penilai = $manager ? $manager['nik'] : '';
        $approver = $manager ? $manager['nik'] : '';
    } elseif($role == 'KABAG'){
        $qmgr = $db->query("SELECT p.nik FROM pegawai2 p LEFT JOIN jabatan2 j ON p.idjabatan=j.idjab
            WHERE j.jabat LIKE '%MANAGER%' AND p.iddep='$iddep' AND p.nama!='{$nama}' 
            LIMIT 1");
        $qdir = $db->query("SELECT p.nik FROM pegawai2 p LEFT JOIN jabatan2 j ON p.idjabatan=j.idjab
            LEFT JOIN departemen2 d ON p.iddep=d.iddep WHERE j.jabat LIKE '%DIREKTUR%' AND 
            d.direktorat='$direktorat' AND p.nama!='{$nama}' LIMIT 1");
        $manager = ($qmgr && $qmgr->num_rows > 0) ? $qmgr->fetch_assoc() : null;
        $direktur = ($qdir && $qdir->num_rows > 0) ? $qdir->fetch_assoc() : null;

        $penilai = $manager ? $manager['nik'] : '';
        $approver = $direktur ? $direktur['nik'] : '';
    } elseif(in_array($role,['PELAKSANA','KARU','KASI'])){
        $qkbg = $db->query("SELECT p.nik FROM pegawai2 p LEFT JOIN jabatan2 j ON p.idjabatan=j.idjab
            WHERE j.jabat LIKE '%KABAG%' AND j.bagian='$bagian' AND p.iddep='$iddep' AND p.nama!='{$nama}' 
            LIMIT 1");
        $qmgr = $db->query("SELECT p.nik FROM pegawai2 p LEFT JOIN jabatan2 j ON p.idjabatan=j.idjab
            WHERE j.jabat LIKE '%MANAGER%' AND p.iddep='$iddep' AND p.nama!='{$nama}' LIMIT 1");
        $kabag = ($qkbg && $qkbg->num_rows > 0) ? $qkbg->fetch_assoc() : null;
        $manager = ($qmgr && $qmgr->num_rows > 0) ? $qmgr->fetch_assoc() : null;

        $penilai = $kabag ? $kabag['nik'] : '';
        $approver = $manager ? $manager['nik'] : '';
    }
    
    if($penilai=='' || $approver==''){
        return ["status"=>"error","msg"=>"Penilai atau Approver tidak ditemukan"];
    }

    if (strtolower($penilai . 'x') === strtolower($approver)) {
        $penilai = $approver;
    }
    
    $insert = $db->query("INSERT INTO menilai_ski(periode, nikmenilai, penilai, approver) VALUES 
    ('$periode','$nik','$penilai','$approver')");

    if(!$insert){
        return ["status"=>"error", "msg"=>"Gagal insert : ".$db->error];
    }
    return [
        'status' => 'ok',
        "nik"=> $nik,
        "penilai"=> $penilai,
        "approver"=> $approver
    ];
}

?>