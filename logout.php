<?php
session_start();
	$_SESSION['sesi']='';
	$_SESSION['nik']='';
	$_SESSION['akses']='';
	$_SESSION['dep']='';
	$_SESSION['depart']='';
	$_SESSION['nama']='';
	$_SESSION['jabatan']='';
		
	session_destroy();
	//$_SESSION['wil']='';
	header('location:login.php');
?>