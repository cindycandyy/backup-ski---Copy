<?php
include_once("dbcon.php");
$qpe = $db->query("SELECT p.nik,p.nama,j.jabatan,d.departemen from pegawai2 p left join jabatan2 j on j.idjab = p.idjabatan left join departemen2 d on d.iddep = p.iddep where p.nik='$nik'")->fetch_array();

?>
<form id="myForm" name="myForm">
<div class='card'>
<div class="card-header"><H4>Profile</H4></div>
	<div class="card-body">
	<table border=0>
	<tr><td style="vertical-align:top;" width='250px'>
	<?php if(file_exists("employee/".$_SESSION['nik'].".png")==1){ ?>
		<img class="card-img-top rounded-circle" style='border:1px solid rgb(158,158,158);' src="employee/<?php print $_SESSION['nik'].".png";?>" alt="Card image">
	<?php
	}else{
		print '<img class="card-img-top rounded-circle" src="img/user.png" alt="Card image">';
	}
	?>
	</td>
	<td>&nbsp;</td><td width='45%'>
		<div class="form-group">
		<label>Nomor Induk Karyawan</label>
			<input class="form-control" value="<?php print $nik;?>" readonly/>
		</div>
		<div class="form-group">
		<label>Nama Lengkap</label>
			<input class="form-control" value="<?php print $qpe['nama'];?>" readonly/>
		</div>
		<div class="form-group">
		<label>Jabatan</label>
			<input class="form-control" value="<?php print $qpe['jabatan'];?>" readonly/>
		</div>
		<div class="form-group">
		<label>Departemen</label>
			<input class="form-control" value="<?php print $qpe['departemen'];?>" readonly/>
		</div>
	</td>
	<td style="vertical-align:top;" width='35%'>
		<div class="form-group">
		<label>Sandi Baru <em style='color:red;'>(hanya angka)</em></label>
			<input type='password' id="sandi" name="sandi" onkeypress="return hanyaAngka(event)" class="form-control"/>
			<input type='hidden' id="id" name="id" value="<?php print base64_encode($nik);?>"/>
		</div>
		<div class="form-group">
		<label>Ulangi Sandi Baru <em style='color:red;'>(hanya angka)</em></label>
			<input type='password' id="resandi" name="resandi" onkeypress="return hanyaAngka(event)" class="form-control"/>
		</div>
	</td></tr>
	<tr><td></td><td></td><td colspan=2>
		<div class="form-group">
		<span class='btn btn-block btn-warning' onClick="ubah();">Ubah Sandi</span>
		</div><span id="pesan" class='badge badge-success'></span>
	</td></tr>
	</table>
	</div>
</div>
</form>
<script>
	function hanyaAngka(evt) {
		var charCode = (evt.which) ? evt.which : event.keyCode
		if (charCode > 31 && (charCode < 48 || charCode > 57))

		return false;
		return true;
	}
	function ubah(){
		$.ajax({
			data:$(":input").serializeArray(),
			url:"ubahSandi.php",
			cache:false,
			type:"POST",
			success:function(dt){
				$("#pesan").html(dt);
				setTimeout(function(){$("#pesan").html("");},3000);
			}
		});
	}
</script>