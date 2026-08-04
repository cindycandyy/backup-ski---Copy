<?php
include_once("dbcon.php");
session_start();
$nik = isset($_POST['nik'])?$_POST['nik']:'';
$menilai1 = isset($_POST['menilai1'])?$_POST['menilai1']:'';
$menilai2 = isset($_POST['menilai2'])?$_POST['menilai2']:'';
$menilai3 = isset($_POST['menilai3'])?$_POST['menilai3']:'';
$menilai4 = isset($_POST['menilai4'])?$_POST['menilai4']:'';
$menilai5 = isset($_POST['menilai5'])?$_POST['menilai5']:'';
$menilai6 = isset($_POST['menilai6'])?$_POST['menilai6']:'';
$menilai7 = isset($_POST['menilai7'])?$_POST['menilai7']:'';
$menilai8 = isset($_POST['menilai8'])?$_POST['menilai8']:'';
if($nik!=''){
	$q=$db->query("UPDATE menilai2 SET menilai1='$menilai1',menilai2='$menilai2',menilai3='$menilai3',menilai4='$menilai4',menilai5='$menilai5',menilai6='$menilai6',menilai7='$menilai7',menilai8='$menilai8' WHERE penilai='$nik'");
}
?>