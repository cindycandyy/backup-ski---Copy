<?php
include_once("dbcon.php");

$pesan='';
if($_POST['simpan']){
	$kat = isset($_POST['idsoal'])?$_POST['idsoal']:'';
	$bobot = isset($_POST['bobot'])?$_POST['bobot']:'';
	$jwb = isset($_POST['jawab'])?$_POST['jawab']:'';
	$urut = isset($_POST['urut'])?$_POST['urut']:'';
	if($kat!='' && $jwb!=''){
		$q = $db->query("INSERT INTO jawaban_ski2 SET idjawab='$urut-$kat',nourut='$urut',jawaban='$jwb',bobot='$bobot',idsoal='$kat'");
		if($q){
			print '<script language="javascript" type="text/javascript">
                alert("Berhasil disimpan.");</script>';
			print "<meta http-equiv='refresh' content='0; url=index.php?p=soal_jawaban_ski&id=".$_GET['id']."'>";
		}else{
			$pesan = "Pesan : Gagal disimpan. Error: " . $db->error;
		}
	}
}
?>
<?php
$soale = isset($_GET['id'])?dekrip(base64_decode($_GET['id'])):'';
//cek approval soal
$qs = $db->query("SELECT app FROM soal_ski2 WHERE idsoal='$soale'");
$s = $qs->fetch_array();
if($_SESSION['akses']=='admin' || $_SESSION['akses']=='ver' || $s['app']=='n' ){
?>
<div class='card'><div class='card-header'>INPUT JAWABAN SKI</div>
<div class='card-body'>
<form method='POST' action=''>
<div class='form-group'><label>Kategori Soal*</label>
<select id='idsoal' name='idsoal' class='form-control' required>
<?php
$q = $db->query("SELECT * FROM soal_ski2 WHERE idsoal='$soale'");
while($r = $q->fetch_array()){
	print "<option selected value='$r[idsoal]'>$r[soal]</option>";
}
?>
</select>
</div>
<div class='form-group'><label>Jawaban*</label>
<textarea id='jawab' name='jawab' placeholder='Deskripsi jawaban' class='form-control' required>
</textarea>
</div>
<div class='form-group'><label>Bobot*</label>
<input id='bobot' name='bobot' type='number' placeholder='isi angka bobot' class='form-control' value='' required />
</div>
<div class='form-group'><label>No Urut</label>
<input id='urut' name='urut' type='number' placeholder='isi no urut jawaban' class='form-control' value='' required />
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
<?php
} // end cek aproval soal
?>
<br/>
<div class='card'>
	<div class='card-header'>JAWABAN</div>
	<div class='card-body'>
	<table class='table table-striped'>
	<thead class='bg-info text-light'><tr><th>No.</th><th>Jawaban</th><th>Bobot</th><th>Aksi</th></tr></thead>
	<tbody>
	<?php
	$c=1;
	$qj=$db->query("SELECT j.idjawab,j.jawaban,j.bobot,j.nourut FROM jawaban_ski2 j where j.idsoal='$soale'");
	while($rj=$qj->fetch_assoc()){
	    print "<tr><td>$rj[nourut]</td><td>$rj[jawaban]</td><td>$rj[bobot]</td><td><span onClick=\"editjawab('$rj[idjawab]');\" data-toggle='modal' data-target='#myModal' class='btn btn-warning btn-sm'>Edit</span>&nbsp;&nbsp;<span class='btn btn-danger btn-sm' onClick=\"hpss('$rj[idjawab]');\">Hapus</span></td></tr>";
		$c++;
	}
	?>
	</tbody>
	</table>
	</div>
</div><br/>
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
function editjawab(a){
	$.ajax({
		url:"editJawabSKI.php",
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
function hpss(a){
	if(!confirm("Apakah anda yakin ingin menghapus data ini?")) return;
	$.ajax({
		url:"hpJawabSKI.php",
		data:"id="+a,
		type:"POST",
		cache:false,
		beforeSend:function(){
			$("#isi").html('sedang memuat data..');
		},success:function(datax){
			$("#isi").html(datax);
			setTimeout(function(){location.reload();},1500);
		}
	});
}
</script>