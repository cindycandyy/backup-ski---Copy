<?php

include_once("dbcon.php");
$q =$db->query("SELECT p.* FROM penilaian p left join penilaiandetail d on d.idpenilaian = p.idpenilaian left join pegawai peg on peg.nik =p.nikpenilai WHERE peg.iddep=7");
while($r = $q->fetch_assoc()){
	$qq="DROP FROM penilaiandetail where idpenilaian=$r[idpenilaian]";
	$qz="DROP FROM penilaian where idpenilaian=$r[idpenilaian]";
}

?>