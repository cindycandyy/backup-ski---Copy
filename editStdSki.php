<?php
$id = isset($_POST['idstd'])?$_POST['idstd']:'';
$idsoal = isset($_POST['idsoal'])?$_POST['idsoal']:'';
if($id!='' && $idsoal!=''){
	include_once("dbcon.php");
	$qz = $db->query("SELECT * FROM standarpeg_ski2 WHERE id='$id'");
	if($qz){
		$rz=$qz->fetch_array();
		$iddep = $rz['iddep'];
		$nik = $rz['nik'];
	}
	$q = $db->query("UPDATE standarpeg_ski2 SET idsoal='$idsoal',id='$idsoal-$iddep-$nik' WHERE id='$id'");
	if($q){
		print "Data berhasil dirubah";
	}	
}
?>