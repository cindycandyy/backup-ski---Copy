<?php
include_once("dbcon.php");

$act = isset($_POST['act'])?$_POST['act']:'';

if($act=="ubah"){
$id = isset($_POST['id'])?$_POST['id']:'';
$q = $db->query("SELECT * FROM departemen2 where iddep='$id'")->fetch_array();
?>
	<div class="form-group">
		<label>Nama Departemen*</label>
		<input class="form-control" type='hidden' id='iddep' name='iddep' value='<?php print $q['iddep'];?>'/>
		<input class="form-control" type='text' id='dep' name='dep' value='<?php print $q['departemen'];?>' required />
	</div>
	<div class='form-group'><label>Direktorat*</label>
		<select id='direk' name='direk' class='form-control' required >
			<option value=''>Pilih Direktorat</option>
			<option value='Direktorat Utama' <?= ($q['direktorat']=='Direktorat Utama') ? 'selected' : '' ?>>Direktorat Utama</option>
			<option value='Direktorat Keuangan' <?= ($q['direktorat']=='Direktorat Keuangan') ? 'selected' : '' ?>>Direktorat Keuangan</option>
			<option value='Direktorat Operasi' <?= ($q['direktorat']=='Direktorat Operasi') ? 'selected' : '' ?>>Direktorat Operasi</option>
		</select>
	</div>
	<div class="form-group">
		<span class="btn btn-sm btn-success" onClick="simpan('ubah_ok');">Simpan</span>
	</div>
	<script>
	function simpan(a){
		var id=$("#iddep").val();
		var dep=$("#dep").val();
		var direk=$("#direk").val();
		$.ajax({
			data:"act="+a+"&id="+id+"&dep="+dep+"&direk="+direk,
			url:"departemen_edit.php",
			cache:false,
			type:'POST',
			beforeSend:function(){
				$("#tampil").html("");
			},
			success:function(dx){
				$("#tampil").html(dx);
			}
		});
	}
	</script>
	<?php
}
if($act=="ubah_ok"){
	$id = isset($_POST['id'])?$_POST['id']:'';
	$dep= isset($_POST['dep'])?$_POST['dep']:'';
	$direk= isset($_POST['direk'])?$_POST['direk']:'';
	$q = $db->query("UPDATE departemen2 SET departemen='$dep',direktorat='$direk' where iddep='$id'");
	if($q){
		print "Berhasil disimpan<script>setTimeout(function(){location.reload();},500);</script>";
	}

}
if($act=="tambah"){
?>
	<div class="form-group">
		<label>Nama Departemen*</label>
		<input class="form-control" type='text' id='dep' name='dep' value='' required />
	</div>
	<div class='form-group'><label>Direktorat*</label>
		<select id='direk' name='direk' class='form-control' required >
			<option value=''>Pilih Direktorat</option>
			<option value='Direktorat Utama'>Direktorat Utama</option>
			<option value='Direktorat Keuangan'>Direktorat Keuangan</option>
			<option value='Direktorat Operasi'>Direktorat Operasi</option>
		</select>
	</div>
	<div class="form-group">
		<span type="submit" class="btn btn-sm btn-success" onClick="simpan('tambah_ok');">Simpan</span>
	</div>
	<script>
	function simpan(a){
		var dep=$("#dep").val();
		var direk=$("#direk").val();
		$.ajax({
			data:"act="+a+"&dep="+dep+"&direk="+direk,
			url:"departemen_edit.php",
			cache:false,
			type:'POST',
			beforeSend:function(){
				$("#tampil").html("");
			},
			success:function(dx){
				$("#tampil").html(dx);
			}
		});
	}
	</script>
	<?php
}
if($act=="tambah_ok"){
	$dep= isset($_POST['dep'])?$_POST['dep']:'';
	$direk= isset($_POST['direk'])?$_POST['direk']:'';
	$q = $db->query("INSERT INTO departemen2 SET departemen='$dep',direktorat='$direk'");
	if($q){
		print "Berhasil disimpan<script>setTimeout(function(){location.reload();},3000);</script>";
	}

}
?>