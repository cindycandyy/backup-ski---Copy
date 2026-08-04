<?php
session_start();
$year=isset($_POST['periode'])?$_POST['periode']:'';
$kuartal=isset($_POST['kuartal'])?$_POST['kuartal']:'';
$nik = isset($_POST['nik'])?$_POST['nik']:'';
$penilai = isset($_POST['penilai'])?$_POST['penilai']:'';
if($nik!=''){
	include_once("dbcon.php");
	$q = $db->query("SELECT concat(idsoal,'_',idjawaban,'_',bobot) as value,s.idpenilaian as idnilai,s.verifikasi as ver,s.verifikator,s.tgl_verifikasi,s.tersimpan FROM penilaiandetail_ski ps left join penilaian_ski s on s.idpenilaian = ps.idpenilaian where s.nikpenilai='".$penilai."' and s.nik='$nik' AND s.periode='$year' AND s.quarter='$kuartal'");
	if($q){
		if($q->num_rows!=0){
		    $idnilai="";
			while($rs = $q->fetch_assoc()){
				$x[] = $rs['value'];
				$idnilai=$rs['idnilai'];
				$ver=$rs['ver'];
				$veri=$rs['verifikator'];
				$tgver=$rs['tgl_verifikasi'];
				$simpan=$rs['tersimpan'];
			}
			$dat=array("pesan"=>"berhasil","data"=>$x,"idnilai"=>$idnilai,"ver"=>$ver,"tg"=>$tgver,"veri"=>$veri,"tersimpan"=>$simpan);
			print json_encode($dat);
		}
	}
}
?>