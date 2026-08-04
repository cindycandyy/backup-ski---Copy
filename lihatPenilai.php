<?php

$nik = isset($_POST['nik'])?$_POST['nik']:'';
$periode = isset($_POST['periode'])?$_POST['periode']:'';
$kuartal = isset($_POST['kuartal'])?$_POST['kuartal']:'';
$tipe = isset($_POST['tipe'])?$_POST['tipe']:'';
if($tipe!='' && $nik!='' && $periode!=''){
		include_once("dbcon.php");
		switch($tipe){
			case "lihat_soft":
				$q = $db->query("SELECT m.periode,m.penilai,m.menilai1,m.menilai2,m.menilai3,m.menilai4,m.menilai5,m.menilai6,m.menilai7,m.menilai8,peg.nama from menilai2 m left join pegawai2 peg on peg.nik=m.penilai WHERE m.periode='$periode' and m.penilai ='$nik'");
				if($q){
					$r = $q->fetch_assoc();
					print "<table class='table'><tr><th>No</th><th>NIK</th><th>Nama</th></tr>";
					for($a = 1; $a <= 8; $a++){
						$kolom = 'menilai'.$a;
						if(!empty($r[$kolom])){
							$nikPenilai = $r[$kolom];
							$qp = $db->query("SELECT nama FROM pegawai2 WHERE nik='$nikPenilai' LIMIT 1");
							$namaPenilai = '';
							if($qp && $qp->num_rows > 0){
								$namaPenilai = $qp->fetch_assoc()['nama'];
							}
							print "<tr><td>$a</td><td>$nikPenilai</td><td>$namaPenilai</td></tr>";
						}
					}
					print "</table>";
				}
			break;
			case "soft":
				$q = $db->query("SELECT p.idpenilaian,p.nikpenilai,peg.nama,p.tersimpan from penilaian2 p left join pegawai2 peg on peg.nik=p.nikpenilai WHERE p.periode='$periode' and p.nikmenilai ='$nik'");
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
			case "lihat_ski":
				$q = $db->query("SELECT m.periode,m.nikmenilai,m.penilai,m.approver from menilai_ski m left join pegawai2 peg on peg.nik=m.nikmenilai WHERE m.periode='$periode' and m.nikmenilai ='$nik'");
				if($q && $q->num_rows > 0){
					$r = $q->fetch_assoc();
					print "<table class='table'><tr><th>No</th><th>NIK</th><th>Nama</th><th>Status</th></tr>";
					$data = [
						['nik' => $r['penilai'], 'status' => 'Penilai'],
						['nik' => $r['approver'], 'status' => 'Approver']
					];
					$no = 1;
					foreach($data as $row){
						if(!empty($row['nik'])){
							$nikUser = $row['nik'];

							$qp = $db->query("SELECT nama FROM pegawai2 WHERE nik='$nikUser' LIMIT 1");
							$nama = '';
							if($qp && $qp->num_rows > 0){
								$nama = $qp->fetch_assoc()['nama'];
							}
							print "<tr><td>$no</td><td>$nikUser</td><td>$nama</td><td>{$row['status']}</td></tr>";
							$no++;
						}
					}
					print "</table>";
				}
			break;
			case "ski":
				$qp = $db->query("SELECT p.idpenilaian,p.nikpenilai,peg.nama,p.tersimpan from penilaian_ski p left join pegawai2 peg on peg.nik=p.nikpenilai WHERE p.periode='$periode' and p.quarter='$kuartal' and p.nik ='$nik'")->fetch_array();;
				$qv = $db->query("SELECT p.idpenilaian,p.verifikator,peg.nama,p.verifikasi from penilaian_ski p left join pegawai2 peg on peg.nik=p.verifikator WHERE p.periode='$periode' and p.quarter='$kuartal' and p.nik ='$nik'")->fetch_array();;
				
				print "<table class='table'><tr><th>NIK</th><th>Nama</th><th>Status</th><th>Action</th></tr>";
				$btn="";
				if($qp['tersimpan']=='y'){
					$btn="<span class='btn btn-sm btn-danger' onClick=\"simpan('".base64_encode($qp['idpenilaian'])."','penilai')\">Open</span>";
					print "<tr><td>$qp[nikpenilai]</td><td>$qp[nama]</td><td>Penilai</td><td>$btn</td></tr>";
				}
				if($qv['verifikasi']=='y'){
					$btn="<span class='btn btn-sm btn-danger' onClick=\"simpan('".base64_encode($qv['idpenilaian'])."','approver')\">Open</span>";
					print "<tr><td>$qv[verifikator]</td><td>$qv[nama]</td><td>Approver</td><td>$btn</td></tr>";
				}
				print "</table>";
			break;
		}
}
?>