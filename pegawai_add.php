<?php
include_once("dbcon.php");

$pesan='';
if($_POST['simpan']){
	$nik = isset($_POST['nik'])?strtoupper($_POST['nik']):'';
	$nama = isset($_POST['nama'])?$_POST['nama']:'';
	$sandi = isset($_POST['sandi'])?$_POST['sandi']:'';
	$resandi = isset($_POST['resandi'])?$_POST['resandi']:'';
	$dep = isset($_POST['dep'])?$_POST['dep']:'';
	$jabatan = isset($_POST['idjab'])?$_POST['idjab']:'';
	if($sandi!='' && $nama!=''){
		if($sandi==$resandi){
			$q = $db->query("INSERT INTO pegawai2 SET nik='$nik',iddep='$dep',sandi=MD5('".$sandi."'),nama='$nama',idjabatan='$jabatan',akses='user',aktif='y',kuota=5");
			if($q){
				print '<script language="javascript" type="text/javascript">
                alert("Berhasil disimpan.");</script>';
				print "<meta http-equiv='refresh' content='0; url=index.php?p=pegawai_add'>";
			}else{
				$pesan = "Pesan : Gagal disimpan. Error: " . $db->error;
			}
		}
	}
}
?>
<div class='card'><div class='card-header'>TAMBAH MASTER PEGAWAI</div>
<div class='card-body'>
<form method='POST' action='#'>
<div class='form-group'><label>NIK Pegawai*</label>
<input id='nik' name='nik' placeholder='Nomor Induk Karyawan' class='form-control' type='text' required />
</div>
<div class='form-group'><label>Nama Pegawai*</label>
<input id='nama' name='nama' placeholder='Nama Lengkap Pegawai' class='form-control' type='text' required />
</div>
<div class='form-group'><label>Departemen*</label>
<select id='dep' name='dep' onChange="getJabatan(this.value);" class='form-control' required >
<option value=''>Pilih Departemen</option>
<?php
$q = $db->query("SELECT * FROM departemen2 order by iddep");
while($r = $q->fetch_assoc()){
	print "<option value='$r[iddep]'>$r[departemen]</option>";
}
?>
</select>
</div>
<div class='form-group'><label>Jabatan*</label>
<select id='idjab' name='idjab' class='form-control' required >
<option value=''>Pilih Jabatan</option>
</select>
</div>

<div class='form-group'><label>Sandi*</label>
<input id='sandi' name='sandi' placeholder='isi kata sandi' class='form-control' type='password' required />
</div>
<div class='form-group'><label>Ulangi Sandi*</label>
<input id='resandi' name='resandi' placeholder='isi kata sandi' class='form-control' type='password' required />
</div>

<div class='form-group'>
<input type='submit' id='simpan' name='simpan' class='btn btn-success' value='Simpan'/>
<span class='btn btn-warning' onClick="location.href='index.php?p=pegawai'">Kembali</span>
</div>
</form></div>
<div class='card-footer'><?php 
print $pesan;
?></div>
</div>
<script>
function getJabatan(a){
	$.ajax({
		url:"getDataJabatan.php",
		data:"p="+a,
		cache:false,
		type:'POST',
		success:function(datax){
			$("#idjab").html(datax);
		}
	});
}
</script>