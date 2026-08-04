<?php
include_once("dbcon.php");
session_start();
$id = isset($_GET['k'])?$_GET['k']:'';
$qs = $db->query("SELECT pn.nikpenilai,p.idjabatan,sp.jml FROM  penilaianHard pn left join pegawai p on p.nik = pn.nikmenilai left join (select jb.idjab as idjabatan,count(stdx.idsoal) as jml from standarhard stdx left join jabatan1 jb on jb.idjab = stdx.idjabatan where stdx.std>0 group by jb.idjab) sp on sp.idjabatan = p.idjabatan WHERE pn.idpenilaian='".base64_decode($id)."'")->fetch_array();
$qj = $db->query("SELECT count(idsoal) as jml from penilaiandetailHard WHERE idpenilaian='".base64_decode($id)."' GROUP BY idpenilaian")->fetch_array();
if($qs['jml']==$qj['jml']){
	$q = $db->query("UPDATE penilaianHard SET tersimpan='y', status='selesai' WHERE idpenilaian='".base64_decode($id)."'");
	print "<script>location.href='index.php?p=penilaianHard';</script>";
}else{
	print "Cek kembali Soal Anda, apakah ada soal yang belum dijawab atau kelebihan menjawab !";
}
?>