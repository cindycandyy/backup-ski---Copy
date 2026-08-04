<?php
include_once("dbcon.php");
session_start();
	$id=isset($_POST['idsoal'])?$_POST['idsoal']:'';
	$soal = isset($_POST['soal'])?$_POST['soal']:'';
	$komp = isset($_POST['komp'])?$_POST['komp']:'';
	if($komp!='' && $id!='' && $soal!=''){
		$q = $db->query("UPDATE soal SET kompetensi='$komp',deskripsi='$soal' WHERE idsoal='$id'");
		if($q){
			$pesan='Pesan : Berhasil dirubah';
		}else{
			$pesan='Pesan : Gagal dirubah';
		}
	}
?>