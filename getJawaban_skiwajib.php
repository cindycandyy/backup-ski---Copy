<?php
	include_once("dbcon.php");
	session_start();
	$year = $_SESSION['tahun'];
	$q = $db->query("SELECT * FROM jawab_ski_kewajiban where period='$year'");
	$x = array();
	if($q){
		if($q->num_rows!=0){
			while($rs= $q->fetch_assoc()){
			    $x[] = $rs;
			}
			$dat=array("pesan"=>"berhasil","data"=>$x);
			print json_encode($dat);
		}
	}
?>