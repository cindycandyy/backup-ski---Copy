<?php
include_once("dbcon.php");
session_start();
$id = isset($_POST['iddep'])?$_POST['iddep']:'';
$qj = $db->query("SELECT nik,nama from pegawai2 WHERE iddep='$id' order by nik asc");
if($qj){
	print "<option value=''>Pilih Pegawai</option>";
	while($rj=$qj->fetch_array()){
		print "<option value='$rj[nik]'>$rj[nik] - $rj[nama]</option>";
	}
}
?>