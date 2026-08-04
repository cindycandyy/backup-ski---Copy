<?php
$dep = isset($_POST['departemen'])?$_POST['departemen']:'';
$periode = isset($_POST['periode'])?$_POST['periode']:'';
if($dep){
		?>
	<p><div class="btn btn-success btn-sm" onClick="location.href='exportSKI.php?dep=<?php print $dep?>&periode=<?php print $periode?>';">Download</div></p>
	<table id="myTable" width='100%' style='border:1px solid rgb(220,220,220);' class='table table-striped'>
		<thead><tr><th>Foto</th><th>Pegawai</th><th>Soal</th><th>Terupload</th><th>Action</th></tr></thead><tbody>
	<?php 
	include_once("dbcon.php");
	session_start();
	$q = $db->query("SELECT p.nik,p.nama,d.departemen,j.jabatan,IFNULL(stki.jmlsoal,0) as jmlsoal,IFNULL(ski.jmlski,0) as jmlski FROM pegawai2 p left join jabatan2 j on j.idjab = p.idjabatan left join departemen2 d on d.iddep = p.iddep left join (select count(sk.idsoal) as jmlsoal,sk.nik from standarpeg_ski2 sk left join soal_ski2 s on s.idsoal = sk.idsoal where s.idtipe='1' and sk.periode = '$periode' group by sk.nik) stki on stki.nik = p.nik left join (select count(file_upload) as jmlski,nik from jawab_ski_pegawai where period='$periode' group by nik) ski on ski.nik = stki.nik where d.iddep = '$dep' order by d.iddep asc");
	if($q){
	//tampilkan all pegawai
	while($r1 = $q->fetch_array()){
	?>
		<tr>
		<td width="10%">
		<center><div class="avatar avatar-xxl">							
		<?php
		if(file_exists("employee/".$r1['nik'].".png")==1){
		?>
			<img id="foto" name="foto" class='avatar-img rounded-circle bg-dark' src='employee/<?php print $r1['nik'].'.png';?>'/>
		<?php
		}else{
			print '<img class="avatar-img rounded-circle bg-dark" src="img/user.png" alt="Card image">';
		}
		?></div></center>
		</td>
		<td>
		<strong>NIK :</strong> <?php print $r1['nik'];?><strong>&nbsp;&nbsp;&nbsp;Nama :</strong> 
		<?php print $r1['nama']?></br><strong>Jabatan :</strong> <?php print $r1['jabatan']?></br>
		<strong>Departemen :</strong> <?php print $r1['departemen']?></br>
		</td>
		<td><span onClick="lihat('<?php print $r1['nik']?>','soal','<?php print $periode?>');" data-toggle="modal" data-target="#myModal" style="cursor:pointer;"><?php print $r1['jmlsoal']?></span></td>
		<td><span onClick="lihat('<?php print $r1['nik']?>','uplod','<?php print $periode?>');" data-toggle="modal" data-target="#myModal" style="cursor:pointer;"><?php print $r1['jmlski']?></span></td>
		<td><span class='btn btn-sm btn-primary' onClick="location.href='index.php?p=upload_kewajiban&nik=<?php print $r1['nik'];?>';"><em class='fa fa-upload'></em> Kewajiban</span></td>
		</tr>
		<?php
	}//end while
	}//end if
	?>
	</tbody>
	</table>
	<script>
	$(document).ready( function () {
		$('#myTable').DataTable();
	} );
	</script>
<?php
}else{
?>
<h3 class='border-bottom'>Status Tugas Penilaian</h3>
<div class="form-group">
	<select id="periode" class='form-control'>
		<option value=''>Pilih Periode</option>
		<option value='2022'>2022</option>
		<option value='2023'>2023</option>
		<option value='2024'>2024</option>
		<option value='2025'>2025</option>
		<option value='2026'>2026</option>
	</select><br>
	<select id="departemen" class='form-control' onChange="cariDep(this.value)">  
		<option value=''>Pilih Departemen</option>
			<?php
			include_once("dbcon.php");
			$q = $db->query("SELECT * FROM departemen2 where departemen != 'semua'");
			while($r = $q->fetch_assoc()){
				print "<option value='$r[iddep]'>$r[departemen]</option>";
			}
			?>
	</select>
</div>
<div class="card">
<div class="card-body">
	<div id="tampilSKI">
	</div>
	</div>
</div>
<div class="modal" id="myModal">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <!-- Modal body -->
      <div class="modal-body">
       <p><strong></strong></p>
	   <p id="isi">
      </p>
	  </div>
    </div>
  </div>
</div>
<script>
function cariDep(a){
    var data=a;
	var periode = $("#periode").val();

    if(data!=='' && periode !== ''){
        $.ajax({
    		url:"penilaian_admin_ski.php",
    		data:"departemen="+data+"&periode="+periode,
    		type:"POST",
    		cache:false,
    		beforeSend:function(){
				$("#tampilSKI").html('sedang memuat data..');
			},success:function(datax){
    			$("#tampilSKI").html(datax);		
    		}
    	});
    }else {
        $("#tampilSKI").html("<span class='text-danger'>Pilih periode dan departemen terlebih dahulu</span>");
    }
}
function lihat(a,b,c){
	$.ajax({
		url:"lihatSoal_ski.php",
		data:"nik="+a+"&tipe="+b+"&periode="+c,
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
<?php
}
?>