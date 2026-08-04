<?php
include_once("dbcon.php");
$id = isset($_POST['idstd'])?$_POST['idstd']:'';
$dep = isset($_POST['dep'])?$_POST['dep']:'';
$idjab = isset($_POST['idjab'])?$_POST['idjab']:'';
$jabatan = isset($_POST['jabatan'])?$_POST['jabatan']:'';
$soal = isset($_POST['idsoal'])?$_POST['idsoal']:'';
$std = isset($_POST['std'])?$_POST['std']:'';
if($dep!='' && $idjab!='' && $soal!=''){
	$q = $db->query("UPDATE standarpeg2 SET idjabatan='$idjab',jabatan='$jabatan',iddep='$dep',idsoal='$soal',std='$std' WHERE id='$id'");
	if($q){
		$pesan='Pesan : Berhasil dirubah';
	}else{
		$pesan='Pesan : Gagal dirubah';
	}
}
?>