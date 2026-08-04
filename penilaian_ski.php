<?php
session_start();
$year=isset($_SESSION['tahun'])?$_SESSION['tahun']:'';
$quarter=isset($_SESSION['kuartal'])?$_SESSION['kuartal']:'';
?>
<div class="card" style="box-shadow: 0 0 10px 0 rgba(100, 100, 100, 0.26);">
	<div class='card-header'><h3>Status Tugas Penilaian SKI Tahun <?php print $year;?> <?php print $quarter;?></h3></div>
	<div class="card-body table-responsive">
<table id="myTable" width='100%' style='border:1px solid rgb(220,220,220);' class='table table-striped table-hover display'>
<?php 
include_once("dbcon.php");
$q = $db->query("SELECT * FROM menilai_ski WHERE nikmenilai!='$_SESSION[nik]' and periode='".$year."' and penilai='$_SESSION[nik]'");

if($q){
while($value = $q->fetch_array()){
   	$q1 = $db->query("SELECT p.*,j.jabatan,IFNULL(stki.jmlsoal,0) as jmlsoal,IFNULL(ski.jmlski,0) as jmlski FROM pegawai2 p left join jabatan2 j on j.idjab = p.idjabatan left join (select count(sk.idsoal) as jmlsoal,sk.nik from standarpeg_ski2 sk left join soal_ski2 s on s.idsoal = sk.idsoal where sk.periode='$year' and sk.nik='$value[nikmenilai]' and s.idtipe='1' group by sk.nik) stki on stki.nik =p.nik left join (select count(jmlski) as jmlski,a.nik from (select if(file_upload!='',1,0) as jmlski,nik from jawab_ski_pegawai where period='$year' and nik='$value[nikmenilai]' group by nik,idsoal) a group by nik) ski on ski.nik = stki.nik WHERE p.nik='$value[nikmenilai]'");
	if($q1){
		$r1=$q1->fetch_array();
		$qs = $db->query("SELECT * FROM penilaian_ski where periode='".$year."' and quarter='".$quarter."' and nikpenilai='$_SESSION[nik]' AND nik='$r1[nik]'");
	?>
	<tr>
	<td width="10%"><?php
	if(file_exists("employee/".$r1['nik'].".png")==1){
	?>
	<center>
		<div class="avatar avatar-xl">
			<img src="employee/<?php print $r1['nik'].'.png';?>" alt="..." class="avatar-img rounded-circle bg-dark">
		</div>
	</center>
	<?php
	}else{
		print 
		'<div class="avatar avatar-xl">
			<img src="img/user.png" alt="..." class="avatar-img rounded-circle bg-dark">
		</div>';
	}
	?>
	</td>
	<td>
	<strong>NIK :</strong> <?php print $r1['nik'];?><strong>&nbsp;&nbsp;&nbsp;Nama :</strong> <?php print $r1['nama']?></br><strong>Jabatan :</strong> <?php print $r1['jabatan']?></br>
	<?php
	$st='';
	$xx = '';
	if($qs->num_rows!=0){
		$rs = $qs->fetch_array();
		if($rs['tersimpan']!='y'){
			print "<span style='width:200px;' class='btn btn-warning' data-toggle=\"modal\" data-target=\"#myModal\" onClick=\"location.href='index.php?p=soal_ski&k=".base64_encode($rs['idpenilaian'])."&menilai=".base64_encode($r1['nik'])."'\">LANJUTKAN PENILAIAN</span>&nbsp;<span style='width:200px;' class='btn btn-success' data-toggle='modal' data-target='#myModal' onClick=\"simpan('".base64_encode($rs['idpenilaian'])."')\">SIMPAN PENILAIAN</span>";
			$st='<span class="badge badge-danger text-light">PROSES DINILAI</span><br/>';
			$xx='<span class="badge badge-warning text-light"><em class="glyphicon glyphicon-times"></em> BELUM DISIMPAN</span>';
		}else{
			print "<span style='width:200px;' class='btn btn-primary'>SELESAI PENILAIAN</span>&nbsp;";
			$st='<span class="badge badge-success text-light">SELESAI DINILAI</span><br/>';
			$xx='<span class="badge badge-success text-light">SUDAH DISIMPAN</span>';
		}//end if
	}else{
		$st='<em class="glyphicon glyphicon-times"></em> Belum dinilai</br>';
		$xx='<em class="glyphicon glyphicon-times"></em> Belum disimpan';
		if(($r1['jmlsoal']==$r1['jmlski'])||($r1['jmlsoal']<$r1['jmlski'])){    
			print "<span style='width:200px;' class='btn btn-success' data-toggle=\"modal\" data-target=\"#myModal\" onClick=\"kerjakan('".$r1['nik']."','".$year."','".$quarter."')\">LAKUKAN PENILAIAN</span>&nbsp;";
		}else{
			if(number_format(($r1['jmlski']/$r1['jmlsoal'])*100,0)>100){
				$prosent =100;
			}else{
				$prosent=number_format(($r1['jmlski']/$r1['jmlsoal'])*100,0);
			}
			print "<span style='width:200px;' class='btn btn-danger'>UPLOAD DATA $prosent %</span>&nbsp;";
		}
	}//end if
	?>
	</td>
	<td><strong>Status :</strong></br>
	<?php
	print $st.$xx;
	?>
	</td>
	</tr>
	<?php
	}//end if
}//end while
}//end if
else{
print "<h2>Tidak ada penilaian karyawan.</h2>";
}
?>

</table>
<div class="modal" id="myModal">
  <div class="modal-dialog">
    <div class="modal-content">
      <!-- Modal body -->
      <div class="modal-body">
       <p><strong>PERINGATAN :</strong></p>
	   <p id="isi">
      </p>
	  </div>
    </div>
  </div>
</div>
<?php if($q->num_rows==0){
	print "Tidak ada yang perlu dinilai.";
}
?>
</div></div><!--card-->
<script>
function kerjakan(menilai,periode,quarter){
	$.ajax({
		data:'menilai='+menilai+'&periode='+periode+'&quarter='+quarter+'&p=nilai',
		url:"entri_ski.php",
		type:'POST',
		dataType:'JSON',
		cache:false,
		success:function(dataz){
			if(dataz.pesan=='berhasil'){
				location.href="index.php?p=soal_ski&k="+btoa(dataz.id)+"&menilai="+btoa(dataz.menilai);
			}
		}
	});
}
function simpan(k){
	$.ajax({
		url:"simpanSoal_ski.php",
		data:"k="+k,
		type:'GET',
		cache:false,
		beforeSend:function(){
			$("#isi").html("");
		},
		success:function(data){
			$("#isi").html(data);
		}
	});
}
</script>