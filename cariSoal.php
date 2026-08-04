<?php
include_once("dbcon.php");
session_start();
$id = isset($_POST['iddep'])?$_POST['iddep']:'';
$tipe= isset($_POST['idtipe'])?$_POST['idtipe']:'';
$periode= isset($_POST['periode'])?$_POST['periode']:'';
if($tipe==2){
	$logika="idtipe='$tipe'";
}else{
	$logika="iddep='$id'";
}
$qj = $db->query("SELECT idsoal,soal from soal_ski2 WHERE $logika AND periode='$periode' order by idsoal asc");
if($qj){print "<option value=''>Pilih soal</option>";
	while($rj=$qj->fetch_array()){
		print "<option value='$rj[idsoal]'>$rj[idsoal] - $rj[soal]</option>";
	}
}
?>