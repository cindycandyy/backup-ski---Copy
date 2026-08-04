<?php
include_once("dbcon.php");
$periode = isset($_POST['periode'])?$_POST['periode']:'';
$nik = isset($_POST['id'])?$_POST['id']:'';
$act = isset($_POST['act'])?$_POST['act']:'';
if($act=='pak'){
	if($periode!='' && $nik!=''){
		$qpeg=$db->query("SELECT p.nik,p.nama,j.jabatan,d.departemen FROM pegawai2 p join departemen2 d on d.iddep = p.iddep join jabatan2 j on j.idjab = p.idjabatan where p.nik='$nik'")->fetch_array();
		print "<table class='table'><tr><td>NIK</td><td>$qpeg[nik]</td></tr><tr><td>Nama</td><td>$qpeg[nama]</td></tr><tr><td>Jabatan / Dept</td><td>$qpeg[jabatan] / </br>$qpeg[departemen]</td></tr></table>";
		$sql=$db->query("SELECT quarter, AVG(penilai) as rata2 FROM vw_hasilnilai_ski WHERE periode='$periode' AND nik='$nik' GROUP BY quarter ORDER BY quarter");

		$total = 0;
		$count = 0;
		print "<div class='table-responsive'><table class='table'><thead><tr align='center'><th>Kuartal</th><th>Rata-rata</th></tr></thead><tbody>";
		while($r=$sql->fetch_array()){
			print "<tr align='center'><td><span onClick=\"detailNilaiS('$nik','$periode','$r[quarter]')\" style='cursor:pointer;'>$r[quarter]</span></td><td>".number_format($r['rata2'],2)."</td></tr>";

			$total += $r['rata2'];
			$count++;
		}
		$rata_tahun = ($count>0)?$total/$count:0;
		print "<tr style='font-weight:bold;background:#f8f9fa' align='center'><td>RATA-RATA TAHUNAN</td><td>".number_format($rata_tahun,2)."</td></tr>";
		print "</tbody></table><br/>Keterangan:</br>Klik kuartal untuk melihat lebih detail.</div>";
	}
}else{
	if($periode!='' && $nik!='' && $act!=''){
		$qpeg=$db->query("SELECT p.nik,p.nama,j.jabatan,d.departemen FROM pegawai2 p join departemen2 d on d.iddep = p.iddep join jabatan2 j on j.idjab = p.idjabatan where p.nik='$nik'")->fetch_array();
		print "<table class='table'><tr><td>NIK</td><td>$qpeg[nik]</td></tr><tr><td>Nama</td><td>$qpeg[nama]</td></tr><tr><td>Jabatan / Dept</td><td>$qpeg[jabatan] / </br>$qpeg[departemen]</td></tr></table>";
		$sql=$db->query("SELECT s.soal,t.tipe,v.penilai
		FROM vw_hasilnilai_ski v left join soal_ski2 s on s.idsoal = v.idsoal left join tipe_ski t on t.idtipe = s.idtipe where v.periode='$periode' and v.nik='$nik' and v.quarter='$act' order by t.idtipe,v.idsoal asc");
		if($sql){
			$a=0;
			$total=0;
			print "<div class='table-responsive'><table class='table'><thead><tr align='center'><th>Tipe</th><th>Soal</th><th>N.1</th></tr></thead><tbody>";
			
			while($r=$sql->fetch_array()){			
				print "<tr><td width='50px'>$r[tipe]</td><td>$r[soal]</td><td>".number_format($r['penilai'],2)."</td></tr>";
				
				$total += $r['penilai'];			
				$a++;
			   }
			   $rata2 = ($a > 0) ? $total/$a : 0;
			print "<tr style='font-weight:bold;background:#f8f9fa' align='center'><td colspan=2>TOTAL</td><td>".number_format($rata2,2)."</td></tr></tbody></table></div>";   
		}
	}else{
		print "Cek inputan pencarian apakah sudah benar ?";
	}
}
?>