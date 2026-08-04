<div class="card" style="box-shadow: 0 0 10px 0 rgba(100, 100, 100, 0.26);">
	<div class='card-header'><h3>Status Tugas Penilaian</h3></div>
<div class="card-body table-responsive">	
<table id="myTable" width='100%' style='border:1px solid rgb(220,220,220);' class='table table-hover table-striped'>
<?php 
include_once("dbcon.php");
session_start();
$q = $db->query("SELECT * FROM penilaian WHERE periode='".$year."' AND tersimpan='y'");
if($q){
while($value = $q->fetch_array()){
	$q1 = $db->query("SELECT p.*,j.jabatan FROM pegawai p left join jabatan j on j.id = p.idjabatan WHERE nik='$value[nikmenilai]'");
		if($q1){
		    $r1=$q1->fetch_array();
			$qs = $db->query("SELECT * FROM penilaian where periode='".$year."' and nikmenilai='$r1[nik]'");

?>
		<tr>
		<td width="10%"><?php
		if(file_exists("employee/".$r1['nik'].".png")==1){
		?>
		<center><div class="avatar avatar-xl">
											<img src="employee/<?php print $r1['nik'].'.png';?>" alt="..." class="avatar-img rounded-circle bg-dark">
										</div></center>
		<?php
		}else{
		     print '<div class="avatar avatar-xl">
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
			if($rs['tersimpan']=='y'){
			print "<span style='width:200px;' class='btn btn-primary' data-toggle=\"modal\" data-target=\"#myModal\" onClick=\"simpan('".base64_encode($rs['idpenilaian'])."')\">OPEN PENILAIAN</span>&nbsp;";
		    $st='<span class="badge badge-success text-light">SELESAI DINILAI</span><br/>';
		    $xx='<span class="badge badge-success text-light">SUDAH DISIMPAN</span>';
			}//end if
		}?>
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
</div></div>
<script>
function simpan(k){
	$.ajax({
		url:"openPenilaianKKJ.php",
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