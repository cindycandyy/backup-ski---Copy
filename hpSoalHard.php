<?php
include_once("dbcon.php");
session_start();
	$id=isset($_POST['id'])?$_POST['id']:'';
	if($id!=''){
		$q = $db->query("DELETE FROM soal_hard WHERE idsoal='$id'");
		if($q){
			$pesan='Pesan : Berhasil dihapus';
		}else{
			$pesan='Pesan : Gagal dihapus';
		}
	}
?>