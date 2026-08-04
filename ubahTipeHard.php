<?php
include_once("dbcon.php");
session_start();
	$id=isset($_POST['idtipe'])?$_POST['idtipe']:'';
	$komp = isset($_POST['tipe'])?$_POST['tipe']:'';
	if($komp!='' && $id!=''){
		$q = $db->query("UPDATE tipe_hard SET tipe='$komp' WHERE idtipe='$id'");
		if($q){
			$pesan='Pesan : Berhasil dirubah';
		}else{
			$pesan='Pesan : Gagal dirubah';
		}
	}
?>