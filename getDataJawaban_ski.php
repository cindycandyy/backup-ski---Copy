<?php
$k = isset($_POST['k'])?$_POST['k']:'';
if($k!=''){
	include_once("dbcon.php");
	$q = $db->query("SELECT concat(idsoal,'_',idjawaban,'_',bobot) as value FROM penilaiandetail_ski where idpenilaian='".base64_decode($k)."'");
	if($q){
		if($q->num_rows!=0){
			while($rs = $q->fetch_assoc()){
				$x[] = $rs['value'];
			}
			$dat=array("pesan"=>"berhasil","data"=>$x);
			print json_encode($dat);
		}
	}
}
?>