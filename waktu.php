<?php
include_once("dbcon.php");
session_start();
$id = isset($_SESSION['nik'])?$_SESSION['nik']:'';
$waktu = isset($_POST['period'])?$_POST['period']:'';
$tipe = isset($_POST['tipe'])?$_POST['tipe']:'';
$qs = $db->query("SELECT TIMEDIFF(waktu_akhir,now()) AS timer FROM penilaian_hard WHERE periode='$waktu' AND nik='$id' AND idtipe='$tipe'")->fetch_array();
print json_encode($qs);
?>