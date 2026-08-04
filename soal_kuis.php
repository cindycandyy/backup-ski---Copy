<?php
include_once("dbcon.php");

$pesan='';
if($_POST['simpan']){
	$kat = isset($_POST['kategori'])?$_POST['kategori']:'';
	$soal = isset($_POST['soal'])?$_POST['soal']:'';
	$komp = isset($_POST['komp'])?$_POST['komp']:'';
	if($kat!='' && $soal!=''){
		$q = $db->query("INSERT INTO soal SET deskripsi='$soal',idtipe='$kat',kompetensi='$komp'");
		if($q){
			print '<script language="javascript" type="text/javascript">
                alert("Berhasil disimpan.");</script>';
			print "<meta http-equiv='refresh' content='0; url=index.php?p=soal_kuis'>";
		}else{
			$pesan = "Pesan : Gagal disimpan. Error: " . $db->error;
		}
	}
}
?>
<div class='card'><div class='card-header'>INPUT SOAL SOFT COMPETENCY</div>
<div class='card-body'>
<form method='POST' action='#'>
<div class='form-group'><label>Tipe Soal*</label>
<select id='kategori' name='kategori' class='form-control' required>
<option value=''>Pilih Tipe Soal</option>
<?php
$q = $db->query("SELECT * FROM tipe");
while($r = $q->fetch_assoc()){
	print "<option value='$r[idtipe]'>$r[deskripsi]</option>";
}
?>
</select>
</div>
<div class='form-group'><label>Kompetensi*</label>
<input type='text' id='komp' name='komp' class='form-control' required/>
</div>
<div class='form-group'><label>Soal*</label>
<textarea id='soal' name='soal' class='form-control' required>
</textarea>
</div>
<div class='form-group'>
<input type='submit' id='simpan' name='simpan' class='btn btn-success' value='Simpan'/>
<span class='btn btn-warning' onClick="location.href='index.php?p=master_soal'">Kembali</span>
</div>
</form></div>
<div class='card-footer'><?php 
print $pesan;
?></div>
</div>
