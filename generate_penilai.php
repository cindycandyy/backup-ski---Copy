<?php
session_start();
$year = isset($_SESSION['tahun'])?$_SESSION['tahun']:'';
include_once "dbcon.php";
include_once "lib_generate_penilai.php";

$nik = trim(isset($_POST['nik'])?$_POST['nik']:'');

if ($nik === '') {
    echo json_encode(["status"=>"error","msg"=>"NIK tidak boleh kosong"]);
    exit;
}

$result = generatePenilaiSingle($db, $nik, $year, $global_rate_counter);

header('Content-Type: application/json');
echo json_encode($result);
exit;