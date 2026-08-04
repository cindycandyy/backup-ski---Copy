<?php
header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=hasilSKI.xls");

include_once("dbcon.php");
$periode = isset($_GET['periode'])?$_GET['periode']:'';
$iddep = isset($_GET['dep'])?$_GET['dep']:'';

if($periode!=''){
    $whereDep = ($iddep != 'semua') ? "AND v.iddep='$iddep'" : "";

    $sql=$db->query("SELECT v.nik,v.nama,v.jabatan,v.departemen,
    AVG(CASE WHEN v.quarter='Q1' THEN v.penilai END) as q1,
    AVG(CASE WHEN v.quarter='Q2' THEN v.penilai END) as q2,
    AVG(CASE WHEN v.quarter='Q3' THEN v.penilai END) as q3,
    AVG(CASE WHEN v.quarter='Q4' THEN v.penilai END) as q4
	FROM vw_hasilnilai_ski v where v.periode='$periode' $whereDep group by v.nik");
    if($sql && $sql->num_rows > 0){
        $a=1;
		$nilai1=0;
		$nilai2=0;
		$nilai3=0;
		$nilai4=0;
        print "<table id='myTable' class='display table table-striped table-hover'><thead><tr>";
		if($iddep == 'semua'){
            print "<th>Dept.</th>";
        }
		print "<th>No.</th><th>NIK</th><th>Nama</th><th>Jabatan</th><th>Q1</th><th>Q2</th><th>Q3</th><th>Q4</th><th>Rata2</th></tr></thead><tbody>";
        while($r=$sql->fetch_array()){
            $nilai1 = $r['q1'] ? $r['q1'] : 0;
            $nilai2 = $r['q2'] ? $r['q2'] : 0;
            $nilai3 = $r['q3'] ? $r['q3'] : 0;
            $nilai4 = $r['q4'] ? $r['q4'] : 0;

            $total = 0;
            $count = 0;
            if($nilai1 > 0){ $total += $nilai1; $count++; }
            if($nilai2 > 0){ $total += $nilai2; $count++; }
            if($nilai3 > 0){ $total += $nilai3; $count++; }
            if($nilai4 > 0){ $total += $nilai4; $count++; }

            $rata2 = ($count > 0) ? $total/$count : 0;
            print "<tr>";
            if($iddep == 'semua'){
                print "<td>".strtoupper($r['departemen'])."</td>";
            }
		    print "<td>$a</td><td>$r[nik]</td><td>$r[nama]</td><td>$r[jabatan]</td><td><span onClick=\"detailNilai('$r[nik]','$periode','Q1')\" data-toggle='modal' data-target='#myModal' style='cursor: pointer;'>".number_format($nilai1,2)."</span></td><td><span onClick=\"detailNilai('$r[nik]','$periode','Q2')\" data-toggle='modal' data-target='#myModal' style='cursor: pointer;'>".number_format($nilai2,2)."</span></td><td><span onClick=\"detailNilai('$r[nik]','$periode','Q3')\" data-toggle='modal' data-target='#myModal' style='cursor: pointer;'>".number_format($nilai3,2)."</span></td><td><span onClick=\"detailNilai('$r[nik]','$periode','Q4')\" data-toggle='modal' data-target='#myModal' style='cursor: pointer;'>".number_format($nilai4,2)."</span></td><td>".number_format($rata2,2)."</td></tr>"; 
		    $a++;   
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