<?php
include_once("dbcon.php");
session_start();
	$id=isset($_POST['id'])?dekrip(base64_decode($_POST['id'])):'';
	if($id!=''){
	    //cari departemen,nik,periode
	    $qz = $db->query("SELECT * FROM soal_ski2 WHERE idsoal='$id'");
	    if($qz){
	        $rz=$qz->fetch_array();
	        $iddep = $rz['iddep'];
	        $nik = $rz['nik'];
	        $tahun = $rz['periode'];
	    }
		$q = $db->query("DELETE FROM soal_ski2 WHERE idsoal='$id'");
		if($q){
			$qs = $db->query("DELETE FROM jawaban_ski2 WHERE idsoal='$id'");
			$qs = $db->query("DELETE FROM jawaban_ski2 WHERE idsoal='$id'");
			$qr = $db->query("DELETE FROM standarpeg_ski2 WHERE periode='$tahun' and id='$id-$iddep-$nik'");
			$pesan='Berhasil dihapus';
		}else{
			$pesan='Gagal dihapus !';
		}
		print $pesan;
	}
?>