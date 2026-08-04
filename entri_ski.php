<?php
$p = isset($_POST['p'])?$_POST['p']:'';
if($p=='nilai'){
    session_start();
	$periode = isset($_POST['periode'])?$_POST['periode']:'';
	$quarter = isset($_POST['quarter'])?$_POST['quarter']:'';
	$menilai= isset($_POST['menilai'])?$_POST['menilai']:'';
	$penilai= isset($_SESSION['nik'])?$_SESSION['nik']:'';
	
	include_once("dbcon.php");
	//ambil jabatan
	$qjbt = $db->query("SELECT idjabatan FROM pegawai2 WHERE nik='$menilai'")->fetch_array();
	$q = $db->query("INSERT INTO penilaian_ski SET idjabatan='$qjbt[idjabatan]',nikpenilai='$penilai',nik='$menilai',tgl=NOW(),status='proses',periode='$periode',quarter='$quarter',tersimpan='n'");
	if($q){
		$qs = $db->query("SELECT * FROM penilaian_ski WHERE nikpenilai='$penilai' AND nik='$menilai' AND periode='$periode' AND tersimpan='n'");
		if($qs->num_rows!=0){
			$rs = $qs->fetch_assoc();
			$dat=array("pesan"=>"berhasil","id"=>"$rs[idpenilaian]","menilai"=>"$menilai");
			print json_encode($dat);
		}
	}
}
if($p=='soal_ski'){
	$data = isset($_POST['jwb'])?$_POST['jwb']:'';
	$id = isset($_POST['k'])?base64_decode($_POST['k']):base64_decode($_GET['k']);
	$x = explode(",",$data);
	$datax=[];
	include_once("dbcon.php");
	$qcek = $db->query("SELECT * FROM penilaiandetail_ski WHERE idpenilaian='$id'");
	if($qcek->num_rows!=0){
		$q = $db->query("DELETE FROM penilaiandetail_ski WHERE idpenilaian='$id'");
	}
	foreach($x as $key=>$value){
		$dat = explode(".",$value);
		//ambil standar soal sesuai jabatan pegawai;
		$idsoal = isset($dat[0])?$dat[0]:'';
		$idjawaban = isset($dat[1])?$dat[1]:'';
		$bobot = isset($dat[2])?$dat[2]:'';
		
		$q = $db->query("INSERT INTO penilaiandetail_ski SET idpenilaian='$id',idsoal='$idsoal',idjawaban='$idjawaban',bobot='$bobot'");
	}
	print "sukses";
}

if($p=='penjelasan_ski'){
	$data = isset($_POST['jwb'])?$_POST['jwb']:'';
	$id = isset($_POST['k'])?base64_decode($_POST['k']):base64_decode($_GET['k']);
	$x = explode(",",$data);
	$datax=[];
	include_once("dbcon.php");
	$qcek = $db->query("SELECT * FROM penilaiandetail_ski WHERE idpenilaian='$id'");
	if($qcek->num_rows!=0){
		$q = $db->query("DELETE FROM penilaiandetail_ski WHERE idpenilaian='$id'");
	}
		foreach($x as $key=>$value){
		  $dat = explode(".",$value);
		  //ambil standar soal sesuai jabatan pegawai;
		  $q = $db->query("INSERT INTO penilaiandetail_ski SET idpenilaian='$id',idsoal='$dat[0]',idjawaban='$dat[1]',bobot='$dat[2]'");
		}
		print "sukses";
}
if($p=='cek'){
	$data = isset($_POST['d'])?$_POST['d']:'';
	$idpenilaian = isset($_POST['k'])?base64_decode($_POST['k']):'';
	include_once("dbcon.php");
	if($data=='1'){
		$proses = 'proses';
	}else{
		$proses = 'selesai';
	}
	$q = $db->query("UPDATE penilaian_ski SET status='$proses' WHERE idpenilaian='$idpenilaian'");
	if($q){
		print "sukses";
	}	
}
?>