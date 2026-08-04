<?php
include_once("dbcon.php");
session_start();
	$id=isset($_POST['idjawab'])?$_POST['idjawab']:'';
	$bobot = isset($_POST['bobot'])?$_POST['bobot']:'';
	$jwb = isset($_POST['jawab'])?$_POST['jawab']:'';
	$hrf = isset($_POST['huruf'])?$_POST['huruf']:'';
	if($jwb!=''){
		$q = $db->query("UPDATE jawaban_ski2 SET nourut='$hrf',jawaban='$jwb',bobot='$bobot' WHERE idjawab='$id'");
		if($q){
			$pesan='Pesan : Berhasil dirubah';
		}else{
			$pesan='Pesan : Gagal dirubah';
		}
	}
?>