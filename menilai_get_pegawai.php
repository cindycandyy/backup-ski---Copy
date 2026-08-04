<?php
	include_once("dbcon.php");

$pesan='';
if($_POST['simpan']){
	$nik = isset($_POST['nama'])?strtoupper($_POST['nama']):'';
	
	if($nama!=''){
		$q = $db->query("SELECT nik,pegawai FROM pegawai where nama like '%$nama%' and aktif='y'");
			if($q){
				$r = $q->fetch_assoc();
				var $local_source = [{value: '$r[nik]',  label: "$r[pegawai]"}];
			}
	}
}
?>
