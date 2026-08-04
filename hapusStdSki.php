<?php
include_once("dbcon.php");
session_start();
	$id=isset($_POST['id'])?$_POST['id']:'';
	if($id!=''){
		$q = $db->query("DELETE FROM standarpeg_ski2 WHERE id='$id'");
		$pesan='Berhasil dihapus';
	}else{
		$pesan='Gagal dihapus !';
	}
	print $pesan;
?>