<?php
include_once("dbcon.php");
session_start();
$id = isset($_GET['k'])?$_GET['k']:'';
$qs = $db->query("SELECT pn.nikpenilai,p.idjabatan,sp.jml FROM penilaian2 pn left join pegawai2 p on p.nik = pn.nikmenilai left join (select jb.idjab as idjabatan,count(stdx.idsoal) as jml from standarpeg2 stdx left join jabatan2 jb on jb.idjab = stdx.idjabatan where stdx.std>0 group by jb.idjab) sp on sp.idjabatan = p.idjabatan WHERE pn.idpenilaian='".base64_decode($id)."'")->fetch_array();
$qj = $db->query("SELECT count(idsoal) as jml from penilaiandetail2 WHERE idpenilaian='".base64_decode($id)."' GROUP BY idpenilaian")->fetch_array();
if($qs['jml']==$qj['jml']){
	$q = $db->query("UPDATE penilaian2 SET tersimpan='y', status='selesai' WHERE idpenilaian='".base64_decode($id)."'");
	print "<script>location.href='index.php?p=penilaian';</script>";
}else{
	print "Cek kembali Soal Anda, apakah ada soal yang belum dijawab atau kelebihan menjawab !";
}
?>