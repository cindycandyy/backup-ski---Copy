<?php
$p = isset($_POST['p'])?$_POST['p']:'';
if($p=='nilai'){
	session_start();
	$kenal = isset($_POST['kenal'])?$_POST['kenal']:'';
	$hub = isset($_POST['hub'])?$_POST['hub']:'';
	$periode = isset($_POST['periode'])?$_POST['periode']:'';
	$menilai= isset($_POST['nikmenilai'])?$_POST['nikmenilai']:'';
	$penilai= isset($_POST['nikpenilai'])?$_POST['nikpenilai']:'';
	$jwb= isset($_POST['jwb'])?$_POST['jwb']:'';
	
	include_once("dbcon.php");
	//ambil jabatan yang dinilai
	$qjbt = $db->query("SELECT idjabatan FROM pegawai2 WHERE nik='$menilai'")->fetch_array();
	
	$q = $db->query("INSERT INTO penilaianhard SET idjabatan='$qjbt[idjabatan]',nikpenilai='$penilai',nikmenilai='$menilai',tgl=NOW(),periode='$periode',tersimpan='n',kenal='$kenal',dinas='$hub'");
	if($q){
		$qs = $db->query("SELECT * FROM penilaianhard WHERE nikpenilai='$penilai' AND nikmenilai='$menilai' AND periode='$periode' AND tersimpan='n'");
		if($qs->num_rows!=0){
			$rs = $qs->fetch_array();
			$dat=array("pesan"=>"berhasil","id"=>"$rs[idpenilaian]");
			print json_encode($dat);
		}
	}
}
if($p=='soalHard'){
	$data = isset($_POST['jwb'])?$_POST['jwb']:'';
	$id = isset($_POST['k'])?base64_decode($_POST['k']):base64_decode($_GET['k']);
	$x = explode(",",$data);
	$datax=[];
	include_once("dbcon.php");
	$qcek = $db->query("SELECT * FROM penilaiandetailHard WHERE idpenilaian='$id'");
	if($qcek->num_rows!=0){
		$q = $db->query("DELETE FROM penilaiandetailHard WHERE idpenilaian='$id'");
	}
		foreach($x as $key=>$value){
		  $dat = explode(".",$value);
		  //ambil standar soal sesuai jabatan pegawai;
		  $rstd =$db->query("select std from standarhard st left join jabatan1 j on j.idjab = st.idjabatan left join pegawai peg on peg.idjabatan = j.idjab left join penilaianHard p on p.nikmenilai=peg.nik where st.idsoal='$dat[0]' and p.idpenilaian='$id'")->fetch_array();
   		  $idsoal=isset($dat[0])?$dat[0]:'';
   		   $std=isset($rstd['std'])?$rstd['std']:'';
   		   $idjawaban=isset($dat[1])?$dat[1]:'';
   		   $bobot=isset($dat[2])?$dat[2]:'';
   		  $q = $db->query("INSERT INTO penilaiandetailHard SET idpenilaian='$id',idsoal='$idsoal',std='$std',idjawaban='$idjawaban',bobot='$bobot'");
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
	$q = $db->query("UPDATE penilaianHard SET status='$proses' WHERE idpenilaian='$idpenilaian'");
	if($q){
		print "sukses";
	}	
}
?>