<?php
$k = isset($_POST['p'])?$_POST['p']:'';
if($k!=''){
	include_once("dbcon.php");
	
	//print "SELECT nik,nama FROM pegawai where iddep='$k' order by nik asc";
	$q = $db->query("SELECT nik,nama FROM pegawai2 where iddep='$k' order by nik asc");
	if($q){
		print "<select class='form-control' id='pegawai' name='pegawai' onChange=\"carikan(this.value);\"> <option></option><option value='semua'>Semua</option>";
		while($rs= $q->fetch_assoc()){
			print "<option value='$rs[nik]'>$rs[nik] $rs[nama]</option>";
		}
		print "</select>";
	}
}
?>

	