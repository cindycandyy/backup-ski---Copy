<?php
include_once("dbcon.php");
$periode = isset($_POST['periode'])?$_POST['periode']:'';
$nik = isset($_POST['id'])?$_POST['id']:'';
if($periode!='' && $nik!=''){
    $qpeg=$db->query("SELECT p.nik,p.nama,j.jabatan,d.departemen FROM pegawai p join departemen d on d.iddep = p.iddep join jabatan j on j.id = p.idjabatan where nik='$nik'")->fetch_array();
	print "<table class='table'><tr><td>NIK</td><td>$qpeg[nik]</td></tr><tr><td>Nama</td><td>$qpeg[nama]</td></tr><tr><td>Jabatan / Dept</td><td>$qpeg[jabatan] / </br>$qpeg[departemen]</td></tr></table>";
	$sql=$db->query("SELECT th.tipe,sum(pdh.nilai) as nilai,if(sum(pdh.nilai)/100*4>4,4,sum(pdh.nilai)/100*4) as nilaikkj FROM penilaiandetail_hard pdh left join penilaian_hard ph on ph.idnilai = pdh.idnilai left join soal_hard sh on sh.idsoal = pdh.idsoal left join tipe_hard th on th.idtipe = ph.idtipe where ph.nik = '$qpeg[nik]' and ph.periode='$periode' group by ph.idtipe");
//    print "SELECT th.tipe,sum(pdh.nilai) as nilai,if(sum(pdh.nilai)/100*4>4,4,sum(pdh.nilai)/100*4) as nilaikkj FROM penilaiandetail_hard pdh left join penilaian_hard ph on ph.idnilai = pdh.idnilai left join soal_hard sh on sh.idsoal = pdh.idsoal left join tipe_hard th on th.idtipe = ph.idtipe where ph.nik = '$qpeg[nik]' and ph.periode='$periode' group by ph.tipe";
	if($sql){
        $a=1;
        print "<div class='table-responsive'><table class='table'><thead><tr><th>Tipe</th><th>Nilai</th><th>STD</th><th>KKJ</th><th>Bobot</th><th>PAK</th><th>Kategori</th></tr></thead><tbody>";
        $kkj=0;
		$nilai=0;
		
		while($r=$sql->fetch_array()){		
		$jumlah=0;
		$nilaiakhir=0;
		$pak = number_format($r['nilaikkj'],2);
		switch($pak){
			case ($pak > 3.6 && $pak <= 4):
			$abj="<span class='badge badge-success'>A (Sangat Baik)</span>";
			break;
			case ($pak > 3.2 && $pak <=3.6):
			$abj="<span class='badge badge-primary'>B (Baik)</span>";
			break;
			case ($pak > 2.8 && $pak <=3.2):
			$abj="<span class='badge badge-warning'>C (Sedang)</span>";
			break;
			case ($pak <=2.8):
			$abj="<span class='badge badge-danger'>D (Kurang)</span>";
			break;
		}
		print "<tr><td width='200px'>$r[tipe]</td><td>".number_format($r['nilai'],2)."</td><td>100</td><td>".number_format($r['nilaikkj'],2)."</td><td></td><td></td><td>$abj</td></tr>";
		
		$kkj=$kkj+$r['nilaikkj'];
		$nilai=$nilai+$r['nilai'];
			
		$a++;
		}
	   $a=$a-1;
	   
     print "<tr><td></td><td>".number_format(@($nilai/$a),2)."</td><td>100</td><td>".number_format(@($kkj/$a),2)."</td><td>10%</td><td>".number_format(@(($kkj/$a)*0.1),2)."</td><td>$abj</td></tr></tbody></table></div>";   
    }
}else{
    print "Cek inputan pencarian apakah sudah benar ?";
}
?>