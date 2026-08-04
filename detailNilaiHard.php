<?php
include_once("dbcon.php");
$periode = isset($_POST['periode'])?$_POST['periode']:'';
$nik = isset($_POST['id'])?$_POST['id']:'';
if($periode!='' && $nik!=''){
    $qpeg=$db->query("SELECT p.nik,p.nama,j.jabatan,d.departemen FROM pegawai p join departemen d on d.iddep = p.iddep join jabatan1 j on j.idjab = p.idjabatan where nik='$nik'")->fetch_array();
	print "<table class='table'><tr><td>NIK</td><td>$qpeg[nik]</td></tr><tr><td>Nama</td><td>$qpeg[nama]</td></tr><tr><td>Jabatan / Dept</td><td>$qpeg[jabatan] / </br>$qpeg[departemen]</td></tr></table>";
	$sql=$db->query("SELECT v.std,s.kompetensi,v.nik,v.nama,v.jabatan,v.departemen,v.penilai1,v.penilai2,v.penilai3,v.penilai4,v.penilai5,
	if((((v.penilai1+v.penilai2+v.penilai3+v.penilai4+v.penilai5)/(if(v.penilai1!='',1,0)+if(v.penilai2!='',1,0)+if(v.penilai3!='',1,0)+if(v.penilai4!='',1,0)+if(v.penilai5!='',1,0)))/v.std*4)>4,4,(((v.penilai1+v.penilai2+v.penilai3+v.penilai4+v.penilai5)/(if(v.penilai1!='',1,0)+if(v.penilai2!='',1,0)+if(v.penilai3!='',1,0)+if(v.penilai4!='',1,0)+if(v.penilai5!='',1,0)))/v.std*4)) as nilai
	FROM vw_hasilnilaiHard v left join soal s on s.idsoal = v.idsoal where periode='$periode' and v.nik='$nik' and v.std!=0 order by v.idsoal asc");
    if($sql){
        $a=1;
        print "<div class='table-responsive'><table class='table'><thead><tr><th>Kompetensi</th><th>N.1</th><th>N.2</th><th>N.3</th><th>N.4</th><th>N.5</th><th>Rata2</th><th>Std</th><th>N. KKJ</th><th>Bobot</th><th>N. PAK</th><th>Kategori</th></tr></thead><tbody>";
       $rata2=0;$bulatan=0;
	    $nilai1=0;
		$nilai2=0;
		$nilai3=0;
		$nilai4=0;
		$nilai5=0;
		$nilaiakhirtot=0;
		$pak=0;
		$kkj=0;
		
		while($r=$sql->fetch_array()){		
		$jumlah=0;
		$nilaiakhir=0;
		$pak = number_format($r['nilai'],2);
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
		if($r['penilai1']!=0){$jumlah=$jumlah+1;}
		if($r['penilai2']!=0){$jumlah=$jumlah+1;}
		if($r['penilai3']!=0){$jumlah=$jumlah+1;}
		if($r['penilai4']!=0){$jumlah=$jumlah+1;}
		if($r['penilai5']!=0){$jumlah=$jumlah+1;}
		$rerata = (($r['penilai1']+$r['penilai2']+$r['penilai3']+$r['penilai4']+$r['penilai5'])=== 0)?0:($r['penilai1']+$r['penilai2']+$r['penilai3']+$r['penilai4']+$r['penilai5'])/$jumlah;
		
		print "<tr><td>$r[kompetensi]</td><td>".number_format($r['penilai1'],2)."</td><td>".number_format($r['penilai2'],2)."</td><td>".number_format($r['penilai3'],2)."</td><td>".number_format($r['penilai4'],2)."</td><td>".number_format($r['penilai5'],2)."</td><td>".number_format($rerata,2)."</td><td>".$r['std']."</td><td>".number_format($r['nilai'],2)."</td><td></td><td></td><td>$abj</td></tr>";
		
		$nilai1=$nilai1+$r['penilai1'];
		$nilai2=$nilai2+$r['penilai2'];
		$nilai3=$nilai3+$r['penilai3'];
		$nilai4=$nilai4+$r['penilai4'];
		$nilai5=$nilai5+$r['penilai5'];
		//$nilaiakhirtot=$nilaiakhirtot+$nilaiakhir;
		
		$a++;
		$rata2=$rata2+$rerata;
		$kkj=$kkj+$r['nilai'];
		$bulatan=$bulatan+$rerata;     
	   }
	   $a=$a-1;
	   $paks = number_format(@($kkj/$a),2);
		switch($paks){
			case ($paks > 3.6 && $paks <= 4):
			$abjs="<span class='badge badge-success'>A (Sangat Baik)</span>";
			break;
			case ($paks > 3.2 && $paks <=3.6):
			$abjs="<span class='badge badge-primary'>B (Baik)</span>";
			break;
			case ($paks > 2.8 && $paks <=3.2):
			$abjs="<span class='badge badge-warning'>C (Sedang)</span>";
			break;
			case ($paks <=2.8):
			$abjs="<span class='badge badge-danger'>D (Kurang)</span>";
			break;
		}
     print "<tr><td></td><td>".number_format(@($nilai1/$a),2)."</td><td>".number_format(@($nilai2/$a),2)."</td><td>".number_format(@($nilai3/$a),2)."</td><td>".number_format(@($nilai4/$a),2)."</td><td>".number_format(@($nilai5/$a),2)."</td><td>".number_format(@($bulatan/$a),2)."</td><td></td><td>".number_format(@($kkj/$a),2)."</td><td>20%</td><td>".number_format(@(($kkj/$a)*0.2),2)."</td><td>$abjs</td></tr></tbody></table></div>";   
    }
}else{
    print "Cek inputan pencarian apakah sudah benar ?";
}
?>