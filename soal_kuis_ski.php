<?php
include_once("dbcon.php");

$pesan='';
if($_POST['simpan']){
	$kat = isset($_POST['kategori'])?$_POST['kategori']:'';
	$soal = isset($_POST['soal'])?$_POST['soal']:'';
	$dep = isset($_POST['iddep'])?$_POST['iddep']:'';
	$periode = isset($_POST['periode'])?$_POST['periode']:'';
	$nik = isset($_POST['nik'])?$_POST['nik']:'';
	$jabatan = isset($_POST['jabatan'])?$_POST['jabatan']:'';
	if($kat!='' && $soal!='' && $dep!=''){
		$q = $db->query("INSERT INTO soal_ski2 SET periode='$periode', soal='$soal',iddep='$dep',idtipe='$kat',nik='$nik',jabatan='$jabatan'");
		if($q){
			print '<script language="javascript" type="text/javascript">
                alert("Berhasil disimpan.");</script>';
			print "<meta http-equiv='refresh' content='0; url=index.php?p=soal_kuis_ski'>";
		}else{
			$pesan = "Pesan : Gagal disimpan. Error: " . $db->error;
		}
	}
}
?>
<div class='card'><div class='card-header'>INPUT SOAL SKI</div>
<div class='card-body'>
<form method='POST' action='#'>
<div class='form-group'><label>Kategori Soal*</label>
<select id='kategori' name='kategori' class='form-control' required>
<option value=''>Pilih Kategori Soal</option>
<?php
$q = $db->query("SELECT * FROM tipe_ski");
while($r = $q->fetch_assoc()){
	print "<option value='$r[idtipe]'>$r[tipe]</option>";
}
?>
</select>
</div>
<div class='form-group'><label>Soal SKI*</label>
<textarea id='soal' name='soal' class='form-control' required>
</textarea>
</div>
<div class='form-group'><label>Departemen*</label>
<select id='iddep' name='iddep' class='form-control' onChange="depx(this.value);" required>
<option value=''>Pilih Departemen</option>
<?php
$q = $db->query("SELECT * FROM departemen2");
while($r = $q->fetch_assoc()){
	print "<option value='$r[iddep]'>$r[departemen]</option>";
}
?>
</select>
</div>
<div class='form-group'><label>Pegawai</label>
<select id='nik' name='nik' class='form-control' onchange="getJabatan(this.value)">
<option value=''>Pilih Pegawai</option>
</select>
</div>
<div class='form-group'><label>Jabatan</label>
	<input id='jabatan' name='jabatan' placeholder='Jabatan' class='form-control' type='text' readonly />
</div>
<div class='form-group'><label>Periode*</label>
<select id='periode' name='periode' class='form-control' required>
<option value=''>Pilih Periode</option>
<?php
$tahun = date('Y')-4;
for($i=1;$i<=5;$i++){
	print "<option value='".$tahun."'>".$tahun."</option>";
	$tahun++;
}
?>
</select>
</div>
<div class='form-group'>
<input type='submit' id='simpan' name='simpan' class='btn btn-success' value='Simpan'/>
<span class='btn btn-warning' onClick="location.href='index.php?p=master_soal_ski'">Kembali</span>
</div>
</form></div>
<div class='card-footer'><?php 
print $pesan;
?></div>
</div>
<script>
function depx(a){
	$.ajax({
		url:"getPegawaiSKI.php",
		data:"p="+a,
		cache:false,
		type:'POST',
		success:function(datax){
			$("#nik").html(datax);
			$("#jabatan").val('');
		}
	});
}
function getJabatan(a){
	if(a == ''){
        $("#jabatan").val('');
        return;
    }
	$.ajax({
		url:"getJabatanSKI.php",
		data:"p="+a,
		cache:false,
		type:'POST',
		success:function(datax){
			$("#jabatan").val(datax);
		}
	});
}
</script>