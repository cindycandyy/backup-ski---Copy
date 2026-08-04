<?php
include_once("dbcon.php");
session_start();
	$id=isset($_POST['idtipe'])?$_POST['idtipe']:'';
	$tipe = isset($_POST['tipe'])?$_POST['tipe']:'';
	if($id!='' && $tipe!=''){
		$q = $db->query("UPDATE tipe SET deskripsi='$tipe' WHERE idtipe='$id'");
		if($q){
			$pesan='Pesan : Berhasil dirubah';
		}else{
			$pesan='Pesan : Gagal dirubah';
		}
	}
?>