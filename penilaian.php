<?php
session_start();
$year=isset($_SESSION['tahun'])?$_SESSION['tahun']:'';
?>
<div class="card" style="box-shadow: 0 0 10px 0 rgba(100, 100, 100, 0.26);">
	<div class='card-header'>			
			<h3>Status Tugas Penilaian Tahun <?php print $year;?></h3>
	</div>
	<div class="card-body" style="overflow:auto;">
			<table id="myTable" style='border:1px solid rgb(220,220,220);' class='table table-striped'>
			<tbody>
			<?php 
			include_once("dbcon.php");
			session_start();
			$year=$_SESSION['tahun'];
			$q = $db->query("SELECT * FROM menilai2 WHERE penilai!='$_SESSION[nik]' and periode='".$year."' and (menilai1='$_SESSION[nik]' or menilai2='$_SESSION[nik]' or menilai3='$_SESSION[nik]' or menilai4='$_SESSION[nik]' or menilai5='$_SESSION[nik]' or menilai6='$_SESSION[nik]' or menilai7='$_SESSION[nik]' or menilai8='$_SESSION[nik]')");
			if($q){
			while($value = $q->fetch_array()){
				$q1 = $db->query("SELECT p.*,j.jabatan FROM pegawai2 p left join jabatan2 j on j.idjab = p.idjabatan WHERE nik='$value[penilai]'");
					if($q1){
						$r1=$q1->fetch_array();
						$qs = $db->query("SELECT * FROM penilaian2 where periode='".$year."' and nikpenilai='$_SESSION[nik]' AND nikmenilai='$r1[nik]'");
					?>
					<tr>
					<td width="10%"><?php
					if(file_exists("employee/".$r1['nik'].".png")==1){
					?>
					<center><div class="avatar avatar-xl">
							<img src="employee/<?php print $r1['nik'].'.png';?>" alt="..." class="avatar-img rounded-circle bg-dark">
						</div>
					</center>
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
						if($rs['tersimpan']!='y'){
							print "<span style='width:200px;' class='btn btn-warning' data-toggle=\"modal\" data-target=\"#myModal\" onClick=\"location.href='index.php?p=petunjuknilai&k=".base64_encode($rs['idpenilaian'])."'\">LANJUTKAN PENILAIAN</span>&nbsp;<span style='width:200px;' class='btn btn-success' data-toggle='modal' data-target='#myModal' onClick=\"simpan('".base64_encode($rs['idpenilaian'])."')\">SIMPAN PENILAIAN</span>";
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
						print "<span style='width:200px;' class='btn btn-success' data-toggle=\"modal\" data-target=\"#myModal\" onClick=\"kerjakan('".$r1['nik']."','$year')\">LAKUKAN PENILAIAN</span>&nbsp;";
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
			
			?>
		</tbody>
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
		<?php	if($q->num_rows==0){
			    print "Tidak ada bawahan yang dinilai.";
			}
			?>
</div></div>
<script>
function kerjakan(menilai,periode){
	$.ajax({
		data:'menilai='+menilai+'&periode='+periode,
		url:"kerja.php",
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
function simpan(k){
	$.ajax({
		url:"simpanSoal.php",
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