<?php
include_once("dbcon.php");

$pesan='';
if($_POST['simpan']){
	$kat = isset($_POST['idsoal'])?$_POST['idsoal']:'';	
	$dep = isset($_POST['iddep'])?$_POST['iddep']:'';
	$nik= isset($_POST['nik'])?$_POST['nik']:'';
	if($nik!='' && $dep!='' && $kat!=''){
		//jabatan 
		$qjab = $db->query("select jabatan from jabatan2 j left join pegawai2 p on j.idjab = p.idjabatan where p.nik='$nik'")->fetch_assoc();
		$qth = $db->query("select periode from soal_ski2 where idsoal='$kat'")->fetch_assoc();
		
		$q = $db->query("INSERT INTO standarpeg_ski2 SET id='$kat-$dep-$nik',nama_jabatan='$qjab[jabatan]', nik='$nik',periode='$qjab[periode]',iddep='$dep',idsoal='$kat'");
		if($q){
			print '<script language="javascript" type="text/javascript">
            alert("Berhasil menyimpan data.");</script>';
        	print "<meta http-equiv='refresh' content='0; url=index.php?p=standard_ski'>";
		}else{
			$pesan = "Pesan : Gagal disimpan. Error: " . $db->error;
		}
	}
}
?>
<div class='card'><div class='card-header'>INPUT STANDARD SKI</div>
<div class='card-body'>
<form method='POST' action='#'>
<div class="form-group"><label>Periode*</label>
<select id='periode' name='periode' class="form-control">
	<option value="">Pilih Periode</option>
	<?php
	$tahun = date('Y')-4;
	for($i=1;$i<=5;$i++){
		print "<option value='".$tahun."'>".$tahun."</option>";
		$tahun++;
	}
	?>
</select>
</div>
<div class='form-group'><label>Tipe Soal*</label>
<select id='idtipe' name='idtipe' class='form-control' required>
<option value="">Pilih Tipe</option>
<?php
$q = $db->query("SELECT * FROM tipe_ski");
while($r = $q->fetch_assoc()){
	print "<option value='$r[idtipe]'>$r[tipe]</option>";
}
?>
</select>
</div>
<div class='form-group'><label>Departemen*</label>
<select id='iddep' name='iddep' onChange="cariSoal(this.value);" class='form-control' required>
<option value="">Pilih Departemen</option>
<?php
$q = $db->query("SELECT * FROM departemen2 where departemen!='semua'");
while($r = $q->fetch_assoc()){
	print "<option value='$r[iddep]'>$r[departemen]</option>";
}
?>
</select>
</div>
<div class='form-group'><label>NIK Pegawai*</label>
<select id='nik' name='nik' class='form-control' required>
<option value="">Pilih Pegawai</option>
</select></div>
<div class='form-group'><label>Soal*</label>
<select id='idsoal' name='idsoal' class='form-control' required>
<option value="">Pilih soal</option>
</select>
</div>
<div class='form-group'>
<input type='submit' id='simpan' name='simpan' class='btn btn-success' value='Simpan'/>
<span class='btn btn-warning' onClick="location.href='index.php?p=master_soal_ski'">Kembali</span>
</div>
</form></div>
<div class='card-footer'>
	<?php 
	print $pesan;
	?>
</div>
</div>
<br/>

<div class='card'>
	<div class='card-header'>Soal SKI</div>
	<div class='card-body'>
		<div class="form-group">
    	    <select id="departemen" class="form-control" onchange="cariSKI(this.value)">  	        
				<option value=''>Pilih Departemen</option>
				<?php
				$q = $db->query("SELECT * FROM departemen2 where departemen!='semua'");
				while($r = $q->fetch_assoc()){
					print "<option value='$r[iddep]'>$r[departemen]</option>";
				}
				?>
    	    </select>
    	</div>
    <div id="tampilSKI">
        
    </div>
    </div>
</div><br/><br/><br/>
<div class="modal" id="myModal">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <!-- Modal body -->
      <div class="modal-body">
       <p><strong>Edit Jawaban :</strong></p>
	   <p id="isi">
      </p>
	  </div>
    </div>
  </div>
</div>
<script>
function editjawab(a,b){
	$.ajax({
		url:"standard_ski_edit.php",
		data:"id="+a,
		type:"POST",
		cache:false,
		beforeSend:function(){
			$("#isi").html('sedang memuat data..');
		},success:function(datax){
			$("#isi").html(datax);		
		}
	});
}
function cariSKI(a){
    var data=a;
    if(data!==''){
        $.ajax({
    		url:"t_standar_ski.php",
    		data:"iddep="+data,
    		type:"POST",
    		cache:false,
    		beforeSend:function(){
				$("#tampilSKI").html('sedang memuat data..');
			},success:function(datax){
    			$("#tampilSKI").html(datax);		
    		}
    	});
    }
}
function cariSoal(a){
	var tipe = $("#idtipe").val();
	var periode = $("#periode").val();
	$.ajax({
		url:"cariSoal.php",
		data:"iddep="+a+"&idtipe="+tipe+"&periode="+periode,
		type:"POST",
		cache:false,
		success:function(datax){
			$("#idsoal").html(datax);		
		}
	});
	$.ajax({
		url:"cariNik.php",
		data:"iddep="+a,
		type:"POST",
		cache:false,
		success:function(datax){
			$("#nik").html(datax);		
		}
	});
}

</script>

