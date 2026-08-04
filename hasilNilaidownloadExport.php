<?php
header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=hasilSoftCompetency.xls");

include_once("dbcon.php");
include_once("fungsiNilai.php");
$periode = isset($_GET['periode'])?$_GET['periode']:'';
$iddep = isset($_GET['dep'])?$_GET['dep']:'';

if($periode!=''){
	$whereDep = ($iddep != 'semua') ? "AND v.iddep='$iddep'" : "";

    $sql=$db->query("SELECT v.nik,v.nama FROM vw_hasilnilai v where v.periode='$periode' $whereDep and v.std!=0 group by v.nik");
    if($sql && $sql->num_rows > 0){
        $a=1;
		print "<table id='myTable' class='display table table-striped table-hover'><thead><tr>";
		if($iddep == 'semua'){
            print "<th>Dept.</th>";
        }
		print "<th>No.</th><th>NIK</th><th>Nama</th><th>Jabatan</th><th>Rata2</th><th>Std</th><th>KKJ</th><th>Bobot</th><th>PAK</th><th>Kategori</th></tr></thead><tbody>";
        $abj="";	
        while($r=$sql->fetch_array()){
			$nik = $r['nik'];
            $dataPegawai = hitungSoftKKJ($db, $periode, $nik);
            foreach($dataPegawai as $p){
				$pak = round($p['nilai_kkj'], 2);
				if($pak > 3.6 && $pak <= 4){
					$abj = "<span class='badge badge-success'>A (Sangat Baik)</span>";
				}elseif($pak > 3.2 && $pak <=3.6){
					$abj = "<span class='badge badge-primary'>B (Baik)</span>";
				}elseif($pak > 2.8 && $pak <=3.2){
					$abj = "<span class='badge badge-warning'>C (Sedang)</span>";
				}else{
					$abj = "<span class='badge badge-danger'>D (Kurang)</span>";
				}
				print "<tr>";
				if($iddep == 'semua'){
					print "<td>{$p['departemen']}</td>";
				}

				print "<td>$a</td><td><span onClick=\"detailNilai('{$p['nik']}','$periode')\" data-toggle='modal' data-target='#myModal' style='cursor: pointer;'>{$p['nik']}</span></td><td>{$p['nama']}</td><td>{$p['jabatan']}</td><td>".number_format($p['rata_total'],2)."</td><td>{$p['std']}</td><td>".number_format($p['nilai_kkj'],2)."</td><td>20%</td><td>".number_format($p['nilai_kkj']*0.2,2)."</td><td>$abj</td></tr>";
				$a++;
			}
		}
		print "</tbody></table>";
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