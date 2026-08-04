<?php
	include_once("dbcon.php");

$pesan='';
if($_POST['simpan']){
	$bobot = isset($_POST['bobot'])?$_POST['bobot']:'';
	$idsoal = isset($_POST['idsoal'])?$_POST['idsoal']:'';
	$jwb = isset($_POST['jawab'])?$_POST['jawab']:'';
	if($idsoal!='' && $jwb!=''){
		$q = $db->query("INSERT INTO jawaban_hard SET jawaban='$jwb',bobot='$bobot',idsoal='$idsoal'");
		if($q){
			print '<script language="javascript" type="text/javascript">
                alert("Berhasil disimpan.");</script>';
			print "<meta http-equiv='refresh' content='0; url=index.php?p=soal_jawaban_hard&id=".$_GET['id']."'>";
		}else{
			$pesan = "Pesan : Gagal disimpan. Error: " . $db->error;
		}
	}
}
?>
<div class='card'><div class='card-header'>INPUT SOAL HARD COMPETENCY</div>
<div class='card-body'>
<form method='POST' action='#'>
<div class='form-group'><label>Kategori Soal</label>
<select id='idsoal' name='idsoal' class='form-control' required>
<?php

$soale = isset($_GET['id'])?$_GET['id']:'';
$q = $db->query("SELECT * FROM soal_hard WHERE idsoal='$soale'");
while($r = $q->fetch_assoc()){
	print "<option selected value='$r[idsoal]'>$r[soal]</option>";
}
?>
</select>
</div>
<div class='form-group'><label>Jawaban</label>
<textarea id='jawab' name='jawab' placeholder='Deskripsi jawaban' class='form-control'>
</textarea>
</div>
<div class='form-group'><label>Nilai</label>
<input id='bobot' name='bobot' type='number' placeholder='isi angka bobot' class='form-control' value=''/>
</div>
<div class='form-group'>
<input type='submit' id='simpan' name='simpan' class='btn btn-success' value='Simpan'/>
<span class='btn btn-warning' onClick="location.href='index.php?p=master_soalhard'">Kembali</span>
</div>
</form></div>
<div class='card-footer'><?php 
print $pesan;
?></div>
</div>
<br/>
<div class='card'>
	<div class='card-header'>JAWABAN</div>
	<div class='card-body'>
	<table class='table table-striped'>
	<thead class='bg-info text-light'><tr><th>No.</th><th>Jawaban</th><th>Bobot</th><th>Departemen</th><th>Aksi</th></tr></thead>
	<tbody>
	<?php
	$c=1;
	$qj=$db->query("SELECT j.*,t.tipe as tipe,j.jawaban,d.departemen,j.bobot FROM jawaban_hard j left join soal_hard s on s.idsoal = j.idsoal left join tipe_hard t on t.idtipe = s.idtipe left join departemen2 d on d.iddep = s.iddep where s.idsoal='$soale' order by j.bobot desc");
	while($rj=$qj->fetch_assoc()){
	    print "<tr><td>$c</td><td>$rj[jawaban]</td><td>$rj[bobot]</td><td>$rj[departemen]</td><td><span onClick=\"editjawab('$rj[idjawab]');\" data-toggle='modal' data-target='#myModal' class='btn btn-warning btn-sm'><em class='fa fa-edit'></em></span>&nbsp;&nbsp;<span data-toggle='modal' data-target='#myModal' onClick=\"hapusH('$rj[idjawab]');\" class='btn btn-danger btn-sm'><em class='fa fa-trash'></em></span></td></tr>";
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
		url:"editJawabHard.php",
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
function hapusH(a){
	$("#isi").html('Yakin data ini dihapus ? <br><span onClick="hapusHard(\''+a+'\');" class="btn btn-danger btn-sm">Ya</span>&nbsp;<span class="btn btn-success btn-sm" data-dismiss="modal">Tidak</span>');
}
function hapusHard(a){
	$.ajax({
		url:"hapusHard.php",
		data:"id="+a,
		type:"POST",
		cache:false,
		beforeSend:function(){
			$("#isi").html('sedang memuat data..');
		},success:function(datax){
			//$("#isi").html(datax);
			location.reload();			
		}
	});
}
</script>
