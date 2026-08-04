
<?php
header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=hasilPAK.xls");

include_once("dbcon.php");
include_once("fungsiNilai.php");
$periode = isset($_GET['periode'])?$_GET['periode']:'';
$iddep = isset($_GET['dep'])?$_GET['dep']:'';
if($periode!=''){
	$whereDep = ($iddep != 'semua') ? "AND p.iddep='$iddep'" : "";
	$sq=$db->query("SELECT p.nik,p.nama,d.departemen,j.jabatan FROM pegawai2 p left join departemen2 d on d.iddep = p.iddep left join jabatan2 j on j.idjab=p.idjabatan where p.aktif='y' $whereDep");
    if($sq && $sq->num_rows > 0){
        $a=1;
		print "<table id='myTable' class='display table table-striped table-hover'><thead><tr>";
		if($iddep == 'semua'){
            print "<th>Dept.</th>";
        }
		print "<th>No.</th><th>NIK</th><th>Nama</th><th>Jabatan</th><th>Soft</th><th>Hard</th><th>SKI</th><th>Nilai PAK</th><th>Kategori</th></tr></thead><tbody>";
        while($r=$sq->fetch_array()){
			$whereDepB = ($iddep != 'semua') ? "AND v.iddep='$iddep'" : "";
			//hardcompetensi
			$sql_hard =$db->query("SELECT avg(ifnull(if((((v.penilai1+v.penilai2+v.penilai3+v.penilai4+v.penilai5+v.penilai6+v.penilai7+v.penilai8)/(if(v.penilai1!='',1,0)+if(v.penilai2!='',1,0)+if(v.penilai3!='',1,0)+if(v.penilai4!='',1,0)+if(v.penilai5!='',1,0)+if(v.penilai6!='',1,0)+if(v.penilai7!='',1,0)+if(v.penilai8!='',1,0)))/v.std*4)>4,4,(((v.penilai1+v.penilai2+v.penilai3+v.penilai4+v.penilai5+v.penilai6+v.penilai7+v.penilai8)/(if(v.penilai1!='',1,0)+if(v.penilai2!='',1,0)+if(v.penilai3!='',1,0)+if(v.penilai4!='',1,0)+if(v.penilai5!='',1,0)+if(v.penilai6!='',1,0)+if(v.penilai7!='',1,0)+if(v.penilai8!='',1,0)))/v.std*4)),0)) as rata2_hard FROM vw_hasilnilaiHard v where v.periode='$periode' $whereDepB and v.nik='$r[nik]' group by v.nik");
			if($sql_hard && $sql_hard->num_rows > 0){
				$rh=$sql_hard->fetch_assoc();
				$hard = $rh['rata2_hard'];
			}else{
				$hard = 0;
			}
			$sql_kkj =$db->query("SELECT v.nik,v.nama FROM vw_hasilnilai v where v.periode='$periode' $whereDepB and v.nik='$r[nik]' group by v.nik");
			if($sql_kkj && $sql_kkj->num_rows > 0){
				$rk=$sql_kkj->fetch_array();
				$dataPegawai = hitungSoftKKJ($db, $periode, $rk['nik']);
				if(is_array($dataPegawai)){
					foreach($dataPegawai as $p){
						$kkj = isset($p['nilai_kkj']) ? $p['nilai_kkj'] : 0;
						break;
					}
				}
			}else{
				$kkj = 0;
			}
			$sql_ski =$db->query("SELECT AVG(qr.rata2_quarter) as rata2_ski FROM (SELECT quarter, AVG(v.penilai) as rata2_quarter FROM vw_hasilnilai_ski v WHERE v.periode='$periode' $whereDepB AND v.nik='$r[nik]' GROUP BY quarter) as qr");
			if($sql_ski && $sql_ski->num_rows > 0){
				$rs=$sql_ski->fetch_array();
				$ski = $rs['rata2_ski'];
			}else{
				$ski = 0;
			}
			//ABJAD Nilai
			$pak = round(($kkj*0.2)+($ski*0.7)+($hard*0.1),2);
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
			print "<tr>";
			if($iddep == 'semua'){
				print "<td>".strtoupper($r['departemen'])."</td>";
			}
		    print "<td>$a</td><td>$r[nik]</td><td>$r[nama]</td><td>$r[jabatan]</td><td><span onClick=\"detailNilaiK('$r[nik]','$periode')\" data-toggle='modal' data-target='#myModal' style='cursor: pointer;'>".number_format($kkj*0.2,2)."</span></td><td><span onClick=\"detailNilaiH('$r[nik]','$periode')\" data-toggle='modal' data-target='#myModal' style='cursor: pointer;'>".number_format($hard*0.1,2)."</span></td><td><span onClick=\"detailNilaiS('$r[nik]','$periode','pak')\" data-toggle='modal' data-target='#myModal' style='cursor: pointer;'>".number_format($ski*0.7,2)."</span></td><td>".number_format($pak,2)."</td><td>$abj</td></tr>";
			$a++;
        }
		print "</tbody></table><br/>";
    }else {
		print "Data tidak ditemukan.";
	}
}else{
    print "Cek inputan pencarian apakah sudah benar ?";
}
?>

<script>
$('#myTable').DataTable({
});
</script>