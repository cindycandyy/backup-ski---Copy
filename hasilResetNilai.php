<?php

include_once("dbcon.php");
$dep=isset($_POST['dep'])?$_POST['dep']:'';
$periode=isset($_POST['periode'])?$_POST['periode']:'';
$nilai=isset($_POST['nilai'])?$_POST['nilai']:'';
$pegawai=isset($_POST['pegawai'])?$_POST['pegawai']:'';
if($dep!=''&& $periode!=''){
	switch($nilai){
	case "soft":
		if($pegawai=='semua'){
			$q =$db->query("SELECT p.* FROM penilaian2 p left join penilaiandetail2 d on d.idpenilaian = p.idpenilaian left join pegawai2 peg on peg.nik =p.nikmenilai WHERE peg.iddep='$dep' and p.periode='$periode' group by p.idpenilaian");
		}else{
			$q =$db->query("SELECT p.* FROM penilaian2 p left join penilaiandetail2 d on d.idpenilaian = p.idpenilaian left join pegawai2 peg on peg.nik =p.nikmenilai WHERE p.nikmenilai ='$pegawai' and peg.iddep='$dep' and p.periode='$periode' group by p.idpenilaian");
		}
		while($r = $q->fetch_array()){
			$qi=$db->query("DELETE FROM proses_penilaian2 where periode='$periode' and nik='$r[nikmenilai]'");
			$qq=$db->query("DELETE FROM penilaiandetail2 where idpenilaian='$r[idpenilaian]'");
			$qz=$db->query("DELETE FROM penilaian2 where idpenilaian='$r[idpenilaian]'");
		}
		print "Berhasil dihapus";
	break;
	case "ski":
		if($pegawai=='semua'){
			$sq =$db->query("SELECT p.* FROM penilaian_ski p left join penilaiandetail_ski d on d.idpenilaian = p.idpenilaian left join pegawai2 peg on peg.nik =p.nik WHERE peg.iddep='$dep' and p.periode='$periode' group by d.idpenilaian");
		}else{
			$sq =$db->query("SELECT p.* FROM penilaian_ski p left join penilaiandetail_ski d on d.idpenilaian = p.idpenilaian left join pegawai2 peg on peg.nik =p.nik WHERE peg.nik='$pegawai' and peg.iddep='$dep' and p.periode='$periode' group by d.idpenilaian");
		}
		while($rs = $sq->fetch_array()){
			$qq=$db->query("DELETE FROM penilaiandetail_ski where idpenilaian='$rs[idpenilaian]'");
			$qz=$db->query("DELETE FROM penilaian_ski where idpenilaian='$rs[idpenilaian]'");
			$qi=$db->query("DELETE FROM proses_penilaian_ski2 where periode='$rs[periode]' and nik='$rs[nik]'");
		}
		print "Berhasil dihapus";
	break;
	case "hard":
		if($pegawai=='semua'){
			$zq =$db->query("SELECT p.* FROM penilaian_hard p left join penilaiandetail_hard d on d.idnilai = p.idnilai left join pegawai peg on peg.nik =p.nik WHERE peg.iddep='$dep' and p.periode='$periode' group by p.idnilai");
		}else{
			$zq =$db->query("SELECT p.* FROM penilaian_hard p left join penilaiandetail_hard d on d.idnilai = p.idnilai left join pegawai peg on peg.nik =p.nik WHERE peg.nik='$pegawai' and peg.iddep='$dep' and p.periode='$periode' group by p.idnilai");
		}
		while($rz = $zq->fetch_array()){
			$qq=$db->query("DELETE FROM penilaiandetail_hard where idnilai='$rz[idnilai]'");
			$qz=$db->query("DELETE FROM penilaian_hard where idnilai='$rz[idnilai]'");
			//print "DELETE FROM penilaian_hard where idnilai='$rz[idnilai]'";
		}
		print "Berhasil dihapus";
	break;
	case "skiupload":
		if($pegawai=='semua'){
			$zq =$db->query("SELECT js.* FROM jawab_ski_pegawai js left join pegawai2 peg on peg.nik = js.nik WHERE peg.iddep='$dep' and js.period='$periode'");
		}else{
			$zq =$db->query("SELECT js.* FROM jawab_ski_pegawai js left join pegawai2 peg on peg.nik = js.nik WHERE peg.nik='$pegawai' and peg.iddep='$dep' and js.period='$periode'");
		}
		while($rz = $zq->fetch_array()){
			unlink('fileSki/'.$rz['file_upload']);
			$qq=$db->query("DELETE FROM jawab_ski_pegawai where id='$rz[id]'");
			$qq=$db->query("DELETE FROM jawab_ski_pegawai2 where nik='$rz[nik]' and periode='$rz[period]' and idsoal='$rz[idsoal]'");
		}
		print "Berhasil dihapus";
	break;
	}
}
?>