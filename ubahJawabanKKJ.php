<?php
include_once("dbcon.php");
session_start();
	$id = isset($_POST['idjawab'])?$_POST['idjawab']:'';
	$kat = isset($_POST['idsoal'])?$_POST['idsoal']:'';
	$dep = isset($_POST['dep'])?$_POST['dep']:'';
	$ket = isset($_POST['keterangan'])?$_POST['keterangan']:'';
	$bobot = isset($_POST['bobot'])?$_POST['bobot']:'';
	$jwb = isset($_POST['jawab'])?$_POST['jawab']:'';
	$hrf = isset($_POST['huruf'])?$_POST['huruf']:'';
	if($kat!='' && $jwb!=''){
		$q = $db->query("UPDATE jawaban SET huruf='$hrf',deskripsi='$jwb',ket_jawaban='$ket',iddep='$dep',bobot='$bobot',idsoal='$kat' WHERE idjawaban='$id'");
		if($q){
			$pesan='Pesan : Berhasil dirubah';
		}else{
			$pesan='Pesan : Gagal dirubah';
		}
	}
?>