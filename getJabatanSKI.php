<?php
$nik = isset($_POST['p'])?$_POST['p']:'';
if($nik!=''){
	include_once("dbcon.php");
	$q = $db->query("SELECT j.jabatan FROM pegawai2 p JOIN jabatan2 j ON j.idjab = p.idjabatan
        WHERE p.nik = '$nik'");
    if ($r = $q->fetch_assoc()) {
        print $r['jabatan'];
    }
}
?>