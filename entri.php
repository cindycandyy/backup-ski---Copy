<?php
$p = isset($_POST['p'])?$_POST['p']:'';
if($p=='nilai'){
	session_start();
	$kenal = isset($_POST['kenal'])?$_POST['kenal']:'';
	$hub = isset($_POST['hub'])?$_POST['hub']:'';
	$periode = isset($_POST['periode'])?$_POST['periode']:'';
	$menilai= isset($_POST['nikmenilai'])?$_POST['nikmenilai']:'';
	$penilai= isset($_POST['nikpenilai'])?$_POST['nikpenilai']:'';	
	
	include_once("dbcon.php");
	//ambil jabatan yang dinilai
	$qjbt = $db->query("SELECT idjabatan FROM pegawai2 WHERE nik='$menilai'")->fetch_array();
	
	$q = $db->query("INSERT INTO penilaian2 SET idjabatan='$qjbt[idjabatan]',nikpenilai='$penilai',nikmenilai='$menilai',tgl=NOW(),periode='$periode',tersimpan='n',kenal='$kenal',dinas='$hub'");
	if($q){
		$qs = $db->query("SELECT * FROM penilaian2 WHERE nikpenilai='$penilai' AND nikmenilai='$menilai' AND periode='$periode' AND tersimpan='n'");
		if($qs->num_rows!=0){
			$rs = $qs->fetch_array();
			$dat=array("pesan"=>"berhasil","id"=>"$rs[idpenilaian]");
			print json_encode($dat);
		}
	}
}
if($p=='soal'){
	$data = isset($_POST['jwb'])?$_POST['jwb']:'';
	$id = isset($_POST['k'])?base64_decode($_POST['k']):base64_decode($_GET['k']);
	$x = explode(",",$data);
	$datax=[];
	include_once("dbcon.php");
	$qcek = $db->query("SELECT * FROM penilaiandetail2 WHERE idpenilaian='$id'");
	if($qcek->num_rows!=0){
		$q = $db->query("DELETE FROM penilaiandetail2 WHERE idpenilaian='$id'");
	}
	foreach($x as $key=>$value){
		$dat = explode(".",$value);
		//ambil standar soal sesuai jabatan pegawai;
		$rstd =$db->query("select std from standarpeg2 st left join jabatan2 j on j.idjab = st.idjabatan left join pegawai2 peg on peg.idjabatan = j.idjab left join penilaian2 p on p.nikmenilai=peg.nik where st.idsoal='$dat[0]' and p.idpenilaian='$id'")->fetch_array();
		$q = $db->query("INSERT INTO penilaiandetail2 SET idpenilaian='$id',idsoal='$dat[0]',std='$rstd[std]',idjawaban='$dat[1]',bobot='$dat[2]'");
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
	$q = $db->query("UPDATE penilaian2 SET status='$proses' WHERE idpenilaian='$idpenilaian'");
	if($q){
		print "sukses";
	}	
}
?>