<?php
include_once("dbcon.php");
session_start();
	$id=isset($_POST['id'])?$_POST['id']:'';
	if($id!=''){
		$q = $db->query("DELETE FROM jawaban_hard WHERE idjawab='$id'");
		if($q){
			$pesan='Pesan : Berhasil dihapus';
		}else{
			$pesan='Pesan : Gagal dihapus';
		}
	}
?>