<?php
include_once("dbcon.php");
session_start();
	$id=isset($_POST['idsoal'])?$_POST['idsoal']:'';
	$soal = isset($_POST['soal'])?$_POST['soal']:'';
	$komp = isset($_POST['tipe'])?$_POST['tipe']:'';
	$nosoal= isset($_POST['nosoal'])?$_POST['nosoal']:'';
	if($komp!='' && $id!='' && $soal!=''){
		$q = $db->query("UPDATE soal_hard SET no_soal='$nosoal',idtipe='$komp',soal='$soal' WHERE idsoal='$id'");
		if($q){
			$pesan='Pesan : Berhasil dirubah';
		}else{
			$pesan='Pesan : Gagal dirubah';
		}
	}
?>