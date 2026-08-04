<?php
$id = isset($_POST['ids'])?base64_decode($_POST['ids']):'';
$nik = isset($_POST['n'])?base64_decode($_POST['n']):'';
$periode = isset($_POST['p'])?base64_decode($_POST['p']):'';
$penjelasan = isset($_POST['j'])?$_POST['j']:'';
if($id!=''){
	include_once("dbcon.php");
	$q = $db->query("SELECT count(id) as jml FROM jawab_ski_pegawai2 WHERE idsoal='$id' and periode='$periode' and nik='$nik'")->fetch_array();
	if($q['jml']==0){
		$qz = $db->query("INSERT INTO jawab_ski_pegawai2 SET idsoal='$id',periode='$periode',nik='$nik',penjelasan='$penjelasan'");
		print "Berhasil di tambahkan";
	}else{
		$qz = $db->query("UPDATE jawab_ski_pegawai2 SET penjelasan='$penjelasan' where idsoal='$id' and periode='$periode' and nik='$nik'");
		print "Berhasil di update";
	}
}
?>