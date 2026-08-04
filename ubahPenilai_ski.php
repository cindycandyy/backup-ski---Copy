<?php
include_once("dbcon.php");
session_start();
$nik = isset($_POST['nik'])?$_POST['nik']:'';
$penilai = isset($_POST['penilai'])?$_POST['penilai']:'';
$approver = isset($_POST['approver'])?$_POST['approver']:'';
if($nik!=''){
	$q=$db->query("UPDATE menilai_ski SET penilai='$penilai',approver='$approver' WHERE nikmenilai='$nik'");
}
?>