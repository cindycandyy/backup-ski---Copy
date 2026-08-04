<?php
include_once("dbcon.php");
$sql = $db->query("SELECT *,now() as harini FROM penilaian_hard where proses ='proses' and waktu_akhir < now()");
while($r=$sql->fetch_array()){
	$up = $db->query("UPDATE penilaian_hard SET proses='disimpan' WHERE idnilai='$r[idnilai]'");
}
?>