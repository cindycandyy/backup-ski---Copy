<?php

$nik = isset($_POST['nik'])?$_POST['nik']:'';
$periode = isset($_POST['periode'])?$_POST['periode']:'';
$tipe = isset($_POST['tipe'])?$_POST['tipe']:'';
if($tipe!='' && $nik!='' && $periode!=''){
		include_once("dbcon.php");
		switch($tipe){
			case "soft":
				$q = $db->query("SELECT p.idpenilaian,p.nikpenilai,peg.nama,p.tersimpan from penilaian p left join pegawai peg on peg.nik=p.nikpenilai WHERE p.periode='$periode' and p.nikmenilai ='$nik'");
				if($q){
					print "<table class='table'><tr><th>NIK</th><th>Nama</th><th>Action</th></tr>";
					$btn="";
					while($r=$q->fetch_array()){
						if($r['tersimpan']=='y'){
							$btn="<span class='btn btn-sm btn-danger' onClick=\"simpan('".base64_encode($r['idpenilaian'])."')\">Open</span>";
						}
						print "<tr><td>$r[nikpenilai]</td><td>$r[nama]</td><td>$btn</td></tr>";
					}
					print "</table>";
				}
			break;
			case "ski":
				$q = $db->query("SELECT fileke from jawab_hard_pegawai WHERE period='$period' and nik ='$nik' and idsoal='$idsoal'");
				if($q){
					
				}
			break;
		}
}
?>