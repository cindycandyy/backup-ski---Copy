<?php
include_once("dbcon.php");
session_start();
	$id=isset($_POST['idtipe'])?$_POST['idtipe']:'';
	$tipe = isset($_POST['tipe'])?$_POST['tipe']:'';
	if($id!='' && $tipe!=''){
		$q = $db->query("UPDATE tipe_ski SET tipe='$tipe' WHERE idtipe='$id'");
		if($q){
			$pesan='Pesan : Berhasil dirubah';
		}else{
			$pesan='Pesan : Gagal dirubah';
		}
	}
?>