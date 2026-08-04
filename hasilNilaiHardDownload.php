<?php
include_once("dbcon.php");
$periode = isset($_POST['periode'])?$_POST['periode']:'';
$iddep = isset($_POST['dep'])?$_POST['dep']:'';
print "<div class='btn btn-sm btn-success' onClick='don()'>Download</div><br/><br/>";

if($periode!='' && $iddep!='semua'){
    
    $sql=$db->query("SELECT v.std,v.nik,v.nama,v.jabatan,v.departemen,
	avg(ifnull((v.penilai1+v.penilai2+v.penilai3+v.penilai4+v.penilai5)/(if(penilai1!='',1,0)+if(penilai2!='',1,0)+if(penilai3!='',1,0)+if(penilai4!='',1,0)+if(penilai5!='',1,0)),0)) as rata2,
			avg(ifnull(if((((v.penilai1+v.penilai2+v.penilai3+v.penilai4+v.penilai5+v.penilai6+v.penilai7+v.penilai8+v.penilai9+v.penilai10+v.penilai11+v.penilai12+v.penilai13+v.penilai14+v.penilai15)/(if(penilai1!='',1,0)+if(penilai2!='',1,0)+if(penilai3!='',1,0)+if(penilai4!='',1,0)+if(penilai5!='',1,0)))/std*4)>4,4,
			(((v.penilai1+v.penilai2+v.penilai3+v.penilai4+v.penilai5)/(if(penilai1!='',1,0)+if(penilai2!='',1,0)+if(penilai3!='',1,0)+if(penilai4!='',1,0)+if(penilai5!='',1,0)))/std*4)),0)) as nilai
	FROM vw_hasilnilaiHard v where v.periode='$periode' and v.iddep='$iddep' and v.std!=0 group by v.nik");
    if($sql){
        $a=1;
		$nilai1=0;
		$nilai2=0;
		$nilai3=0;
		$nilai4=0;
		$nilai5=0;
		
        print "<table id='myTable' class='display table table-striped table-hover'><thead><tr><th>No.</th><th>NIK</th><th>Nama</th><th>Jabatan</th><th>Rata2</th><th>Std</th><th>KKJ</th><th>Bobot</th><th>PAK</th><th>Kategori</th></tr></thead><tbody>";
        while($r=$sql->fetch_array()){
		$pak = number_format($r['nilai'],2);
		switch($pak){
			case ($pak > "3.6" && $pak <= "4.0"):
			$abj="<span class='badge badge-success'>A (Sangat Baik)</span>";
			break;
			case ($pak > "3.2" && $pak <="3.6"):
			$abj="<span class='badge badge-primary'>B (Baik)</span>";
			break;
			case ($pak > "2.8" && $pak <="3.2"):
			$abj="<span class='badge badge-warning'>C (Sedang)</span>";
			break;
			case ($pak <="2.8"):
			$abj="<span class='badge badge-danger'>D (Kurang)</span>";
			break;
		}
		print "<tr><td>$a</td><td><span onClick=\"detailNilai('$r[nik]','$periode')\" data-toggle='modal' data-target='#myModal'>$r[nik]</span></td><td width='200px'>$r[nama]</td><td width='200px'>$r[jabatan]</td><td>".number_format($r['rata2'],2)."</td><td>".$r['std']."</td><td>".number_format($r['nilai'],2)."</td><td>10%</td><td>".number_format($r['nilai']*0.1,2)."</td><td>$abj</td></tr>";
       
		$a++;   
        }
		  print "</tbody></table><br/>Keterangan:</br>Klik NIK untuk melihat detail nilai karyawan.";   
    }
}
else if($iddep=='semua'){
   $sql=$db->query("SELECT v.std,v.nik,v.nama,v.jabatan,v.departemen,
	avg(ifnull((v.penilai1+v.penilai2+v.penilai3+v.penilai4+v.penilai5)/(if(penilai1!='',1,0)+if(penilai2!='',1,0)+if(penilai3!='',1,0)+if(penilai4!='',1,0)+if(penilai5!='',1,0)),0)) as rata2,
	avg(ifnull(if((((v.penilai1+v.penilai2+v.penilai3+v.penilai4+v.penilai5+v.penilai6+v.penilai7+v.penilai8+v.penilai9+v.penilai10+v.penilai11+v.penilai12+v.penilai13+v.penilai14+v.penilai15)/(if(penilai1!='',1,0)+if(penilai2!='',1,0)+if(penilai3!='',1,0)+if(penilai4!='',1,0)+if(penilai5!='',1,0)))/std*4)>4,4,
	(((v.penilai1+v.penilai2+v.penilai3+v.penilai4+v.penilai5)/(if(penilai1!='',1,0)+if(penilai2!='',1,0)+if(penilai3!='',1,0)+if(penilai4!='',1,0)+if(penilai5!='',1,0)))/std*4)),0)) as nilai
	FROM vw_hasilnilaiHard v where v.periode='$periode' and v.std!=0 group by v.nik");
    if($sql){
        $a=1;
		$nilai1=0;
		$nilai2=0;
		$nilai3=0;
		$nilai4=0;
		$nilai5=0;
		$nilai6=0;
		$nilai7=0;
		$nilai8=0;
		$nilai9=0;
		$nilai10=0;
		$nilai11=0;
		$nilai12=0;
		$nilai13=0;
		$nilai14=0;
		$nilai15=0;
		
        print "<table id='myTable' class='display table table-striped table-hover'><thead><tr><th>Dept.</th><th>No.</th><th>NIK</th><th>Nama</th><th>Jabatan</th><th>Rata2</th><th>Std</th><th>KKJ</th><th>Bobot</th><th>PAK</th><th>Kategori</th></tr></thead><tbody>";
        $abj="";
		while($r=$sql->fetch_array()){
				$nilaiakhir=0;
    	$pak = number_format($r['nilai'],2);
		switch($pak){
			case ($pak > "3.6" && $pak <= "4.0"):
			$abj="<span class='badge badge-success'>A (Sangat Baik)</span>";
			break;
			case ($pak > "3.2" && $pak <="3.6"):
			$abj="<span class='badge badge-primary'>B (Baik)</span>";
			break;
			case ($pak > "2.8" && $pak <="3.2"):
			$abj="<span class='badge badge-warning'>C (Sedang)</span>";
			break;
			case ($pak <="2.8"):
			$abj="<span class='badge badge-danger'>D (Kurang)</span>";
			break;
		}
		print "<tr><td>".strtoupper($r['departemen'])."</td><td>$a</td><td><span onClick=\"detailNilai('$r[nik]','$periode')\" data-toggle='modal' data-target='#myModal'>$r[nik]</span></td><td>$r[nama]</td><td>$r[jabatan]</td><td>".number_format($r['rata2'],2)."</td><td>".$r['std']."</td><td>".number_format($r['nilai'],2)."</td><td>10%</td><td>".number_format($r['nilai']*0.1,2)."</td><td>$abj</td></tr>";
        $a++;
            
        }
     print "</tbody></table><br/>Keterangan:</br>Klik NIK untuk melihat detail nilai karyawan.";   
    }

}else{
    print "Cek inputan pencarian apakah sudah benar ?";
}
?>
<script>$('#myTable').DataTable({
			});
function don(){
        var periode = $("#periode").val();
        var dep = $("#dep").val();
        let a= document.createElement('a');
		a.target= '_blank';
		a.href= 'hasilNilaiHarddownloadExport.php?periode='+periode+'&dep='+dep;
		a.click();
    }
			</script>