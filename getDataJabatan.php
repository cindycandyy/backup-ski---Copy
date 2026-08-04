<?php
$k = isset($_POST['p'])?$_POST['p']:'';
if($k!=''){
	include_once("dbcon.php");
	
	$q = $db->query("SELECT idjab,jabatan FROM jabatan2 where iddep='$k' order by idjab asc");
		if($q){
			print "<select class='form-control' id='idjab' name='idjab' required><option value=''></option>";
				while($rs= $q->fetch_assoc()){
                    print "<option value='$rs[idjab]' data-nama='{$rs['jabatan']}'>$rs[jabatan]</option>";
                }
			print "</select>";
	}
}
?>