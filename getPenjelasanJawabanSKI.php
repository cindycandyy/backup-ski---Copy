<?php
$k = isset($_POST['k'])?$_POST['k']:'';
if($k!=''){
	include_once("dbcon.php");
	session_start();
	$year = $_SESSION['tahun'];
	$q = $db->query("SELECT penjelasan,idsoal,nik FROM jawab_ski_pegawai2 where periode='$year' and nik='".base64_decode($k)."'");
	if($q){
		if($q->num_rows!=0){
			while($rs= $q->fetch_assoc()){
			    $x[] = $rs;
			}
			$dat=array("pesan"=>"berhasil","data"=>$x);
			print json_encode($dat);
		}
	}
}
?>