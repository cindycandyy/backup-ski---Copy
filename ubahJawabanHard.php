<?php
include_once("dbcon.php");
session_start();
	$id=isset($_POST['idjawab'])?$_POST['idjawab']:'';
	$bobot = isset($_POST['bobot'])?$_POST['bobot']:'';
	$jawab = isset($_POST['jawab'])?$_POST['jawab']:'';
	if($id!='' && $jawab!=''){
		$q = $db->query("UPDATE jawaban_hard SET jawaban='$jawab',bobot='$bobot' WHERE idjawab='$id'");
		if($q){
			$pesan='Pesan : Berhasil dirubah';
		}else{
			$pesan='Pesan : Gagal dirubah';
		}
	}
?>