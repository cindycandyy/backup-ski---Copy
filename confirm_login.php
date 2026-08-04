<?php
include_once("dbcon.php");

$nik = isset($_POST['nik'])?preg_replace("/[^a-zA-Z0-9]/", "", $_POST['nik']):'';
$sandi = isset($_POST['sandi'])?$_POST['sandi']:'';
if($nik !='' && $sandi !=''){
	$q = $db->query("SELECT d.departemen,p.*,j.jabat FROM pegawai2 p left join departemen2 d on d.iddep = p.iddep left join jabatan2 j on j.idjab = p.idjabatan where p.nik = '$nik' AND p.sandi = md5('$sandi') and p.aktif='y'")->fetch_array();
	if($q && $q['nik'] != ""){
		session_start();
		$_SESSION['nik']=$q['nik'];
		$_SESSION['dep']=$q['iddep'];
		$_SESSION['depart']=$q['departemen'];
		$_SESSION['nama']=$q['nama'];
		$_SESSION['akses']=$q['akses'];
		$_SESSION['jabatan']=$q['jabat'];
		$_SESSION['sesi']='berhasil';
		$q = $db->query("SELECT value FROM setting2 where keterangan='periode'")->fetch_array();
		$_SESSION['tahun']=$q['value'];
		$q = $db->query("SELECT value FROM setting2 where keterangan='kuartal'")->fetch_array();
		$_SESSION['kuartal']=$q['value'];
		print "oke";
	}else{
		print "gagal";
	}
}else{
	print "gagal";
}
?>