<?php
include_once("dbcon.php");
include_once("filterOutlier.php");
include_once("fungsiNilai.php");
$periode = isset($_POST['periode'])?$_POST['periode']:'';
$nik = isset($_POST['id'])?$_POST['id']:'';
if($periode!='' && $nik!=''){
    $qpeg=$db->query("SELECT p.nik,p.nama,j.jabatan,d.departemen FROM pegawai2 p join departemen2 d on d.iddep = p.iddep join jabatan2 j on j.idjab = p.idjabatan where p.nik='$nik'")->fetch_array();
	print "<table class='table'><tr><td>NIK</td><td>$qpeg[nik]</td></tr><tr><td>Nama</td><td>$qpeg[nama]</td></tr><tr><td>Jabatan / Dept</td><td>$qpeg[jabatan] / </br>$qpeg[departemen]</td></tr></table>";
	
	$sql=$db->query("SELECT v.std,s.kompetensi,v.nik,v.nama,v.jabatan,v.departemen,v.penilai1,v.penilai2,v.penilai3,v.penilai4,v.penilai5,v.penilai6,v.penilai7,v.penilai8
	FROM vw_hasilnilai v left join soal s on s.idsoal = v.idsoal where periode='$periode' and v.nik='$nik' and v.std!=0 order by v.idsoal asc");
    if($sql && $sql->num_rows > 0){
		$a=1;
        print "<div class='table-responsive'><table class='table'><thead><tr><th>Kompetensi</th><th>N.1</th><th>N.2</th><th>N.3</th><th>N.4</th><th>N.5</th><th>N.6</th><th>N.7</th><th>N.8</th><th>Rata2</th><th>Std</th><th>N. KKJ</th><th>Bobot</th><th>N. PAK</th><th>Kategori</th></tr></thead><tbody>";
       	$nilai1=0; $nilai2=0; $nilai3=0; $nilai4=0; $nilai5=0; $nilai6=0; $nilai7=0; $nilai8=0;
		
		while($r=$sql->fetch_array()){
			$nilaiPenilai = [
				$r['penilai1'], $r['penilai2'], $r['penilai3'], $r['penilai4'], $r['penilai5'],
				$r['penilai6'], $r['penilai7'], $r['penilai8']
			];
			$rerata = hitungRataTanpaOutlier($nilaiPenilai);
			$nilaiKKJ = ($r['std'] > 0) ? min(4, ($rerata / $r['std']) * 4) : 0;
			$pak = round($nilaiKKJ, 2);
			if($pak > 3.6 && $pak <= 4){
				$abj = "<span class='badge badge-success'>A (Sangat Baik)</span>";
			}elseif($pak > 3.2 && $pak <=3.6){
				$abj = "<span class='badge badge-primary'>B (Baik)</span>";
			}elseif($pak > 2.8 && $pak <=3.2){
				$abj = "<span class='badge badge-warning'>C (Sedang)</span>";
			}else{
				$abj = "<span class='badge badge-danger'>D (Kurang)</span>";
			}
			
			print "<tr><td>$r[kompetensi]</td><td>".number_format($r['penilai1'],2)."</td><td>".number_format($r['penilai2'],2)."</td><td>".number_format($r['penilai3'],2)."</td><td>".number_format($r['penilai4'],2)."</td><td>".number_format($r['penilai5'],2)."</td><td>".number_format($r['penilai6'],2)."</td><td>".number_format($r['penilai7'],2)."</td><td>".number_format($r['penilai8'],2)."</td><td>".number_format($rerata,2)."</td><td>".$r['std']."</td><td>".number_format($nilaiKKJ,2)."</td><td></td><td></td><td>$abj</td></tr>";

			$nilai1 += $r['penilai1'] > 0 ? $r['penilai1'] : 0; 
			$nilai2 += $r['penilai2'] > 0 ? $r['penilai2'] : 0; 
			$nilai3 += $r['penilai3'] > 0 ? $r['penilai3'] : 0; 
			$nilai4 += $r['penilai4'] > 0 ? $r['penilai4'] : 0; 
			$nilai5 += $r['penilai5'] > 0 ? $r['penilai5'] : 0; 
			$nilai6 += $r['penilai6'] > 0 ? $r['penilai6'] : 0; 
			$nilai7 += $r['penilai7'] > 0 ? $r['penilai7'] : 0; 
			$nilai8 += $r['penilai8'] > 0 ? $r['penilai8'] : 0; 
			$a++;
		}
		$a=$a-1;
		$summary = hitungSoftKKJ($db, $periode, $nik);
        if(!empty($summary)){
            foreach($summary as $p){
                $pakTotal = round($p['nilai_kkj'],2);
                if($pakTotal > 3.6 && $pakTotal <= 4){
                    $abjTotal="<span class='badge badge-success'>A (Sangat Baik)</span>";
                }elseif($pakTotal > 3.2 && $pakTotal <=3.6){
                    $abjTotal="<span class='badge badge-primary'>B (Baik)</span>";
                }elseif($pakTotal > 2.8 && $pakTotal <=3.2){
                    $abjTotal="<span class='badge badge-warning'>C (Sedang)</span>";
                }else{
                    $abjTotal="<span class='badge badge-danger'>D (Kurang)</span>";
                }

                print "<tr style='font-weight:bold;background:#f8f9fa' align='center'><td>TOTAL</td><td>".number_format(@($nilai1/$a),2)."</td><td>".number_format(@($nilai2/$a),2)."</td><td>".number_format(@($nilai3/$a),2)."</td><td>".number_format(@($nilai4/$a),2)."</td><td>".number_format(@($nilai5/$a),2)."</td><td>".number_format(@($nilai6/$a),2)."</td><td>".number_format(@($nilai7/$a),2)."</td><td>".number_format(@($nilai8/$a),2)."</td><td>".number_format($p['rata_total'],2)."</td><td></td><td>".number_format($p['nilai_kkj'],2)."</td><td>20%</td><td>".number_format($p['nilai_kkj']*0.2,2)."</td><td>$abjTotal</td></tr>";
            }
        }
        print "</tbody></table></div>";
    }
}else{
    print "Cek inputan pencarian apakah sudah benar ?";
}
?>