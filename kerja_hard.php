<?php
$p = isset($_POST['p'])?$_POST['p']:'';
session_start();
$nik = isset($_SESSION['nik'])?$_SESSION['nik']:'';

if($p=='kerjakan'){
	$periode = isset($_POST['periode'])?$_POST['periode']:'';		
	$tipe = isset($_POST['tipe'])?$_POST['tipe']:'';		

	include_once("dbcon.php");
	$qcek = $db->query("SELECT count(idnilai) as jml FROM penilaian_hard WHERE nik='$nik' AND periode='$periode' AND idtipe='$tipe'")->fetch_array();
	if($qcek['jml']==0){	
	$qp= $db->query("SELECT idpegawai,nik,idjabatan,iddep FROM pegawai WHERE nik='$nik'")->fetch_array();
	$q = $db->query("INSERT INTO penilaian_hard SET nik='$nik',iddep='$qp[iddep]',waktu_mulai=NOW(),waktu_akhir=DATE_ADD(NOW(), INTERVAL 15 MINUTE),proses='proses',idtipe='$tipe',periode='$periode'");
		if($q){
			$qs = $db->query("SELECT * FROM penilaian_hard WHERE nik='$nik' AND periode='$periode' AND proses='proses'");
			if($qs->num_rows!=0){
				$rs = $qs->fetch_array();
				$dat=array("pesan"=>"berhasil","id"=>"$rs[idnilai]","tipe"=>"$tipe");
				print json_encode($dat);
			}//end if
		}//end if 
	}//end if
}//end kerjakan
if($p=='soal'){
	$data = isset($_POST['jwb'])?$_POST['jwb']:'';
	$selesai = isset($_POST['y'])?$_POST['y']:'';
	$id = isset($_POST['k'])?base64_decode($_POST['k']):base64_decode($_GET['k']);
	$x = explode(",",$data);
	$datax=[];
	include_once("dbcon.php");
	$qcek = $db->query("SELECT * FROM penilaiandetail_hard WHERE idnilai='$id'");
	if($qcek->num_rows!=0){
		$q = $db->query("DELETE FROM penilaiandetail_hard WHERE idnilai='$id'");
	}
	foreach($x as $key=>$value){
		  $dat = explode(".",$value);
		  //ambil standar soal sesuai jabatan pegawai;
		  $dat1=$db->query("SELECT nilai from jawaban_hard where idsoal='$dat[0]' AND idjawab='$dat[1]'")->fetch_array();
		 // print "INSERT INTO penilaiandetail_hard SET idnilai='$id',idsoal='$dat[0]',idjawab='$dat[1]',nilai='$dat1[nilai]'";
		  $q = $db->query("INSERT INTO penilaiandetail_hard SET idnilai='$id',idsoal='$dat[0]',idjawab='$dat[1]',nilai='$dat1[nilai]'");
	}
		  //cek soal yang belum terisi
		  if($selesai!=''){
			  $db->query("UPDATE penilaian_hard SET proses='disimpan' WHERE idnilai='$id'");
		  }
		print "sukses";
}//end soal

if($p=='cek'){
	$data = isset($_POST['d'])?$_POST['d']:'';
	$idpenilaian = isset($_POST['k'])?base64_decode($_POST['k']):'';
	include_once("dbcon.php");
	if($data=='1'){
		$proses = 'proses';
	}else{
		$proses = 'selesai';
	}
	$q = $db->query("UPDATE penilaian SET status='$proses' WHERE idpenilaian='$idpenilaian'");
	if($q){
		print "sukses";
	}	
}//end cek
?>