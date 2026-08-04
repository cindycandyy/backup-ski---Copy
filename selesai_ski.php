<?php
include_once("dbcon.php");
session_start();
$id = isset($_GET['k'])?$_GET['k']:'';

$qs = $db->query("SELECT pn.nikpenilai,p.idjabatan,sp.jml FROM penilaian_ski pn left join pegawai2 p on p.nik = pn.nik left join (select stdx.nik,count(stdx.idsoal) as jml from standarpeg_ski2 stdx group by stdx.nik) sp on sp.nik = p.nik WHERE pn.idpenilaian='".base64_decode($id)."'")->fetch_array();
$qj = $db->query("SELECT count(idsoal) as jml from penilaiandetail_ski WHERE idpenilaian='".base64_decode($id)."' GROUP BY idpenilaian")->fetch_array();
if($qs['jml']==$qj['jml']){
	$q = $db->query("UPDATE penilaian_ski SET tersimpan='y', status='selesai' WHERE idpenilaian='".base64_decode($id)."'");
	print "<script>location.href='index.php?p=penilaian_ski';</script>";
}else{
	print "Cek kembali Soal Anda, apakah ada soal yang belum dijawab atau kelebihan menjawab !";
}
?>