<?php 
include_once("dbcon.php");
$id = isset($_POST['id'])?$_POST['id']:'';
if($id!=''){
$q = $db->query("SELECT * FROM jawaban WHERE idjawaban='$id'");
if($q){
	$rs=$q->fetch_array();
	
	?>
	<form name="forme" id="forme" method='POST' action='#'>
	
<input id='idjawab' name='idjawab' type='hidden' class='form-control' value='<?php print $id?>'/>
<div class='form-group'><label>Kategori Soal*</label>
<select id='idsoal' name='idsoal' class='form-control' required>
<?php

$q = $db->query("SELECT * FROM soal WHERE idsoal='$rs[idsoal]'");
while($r = $q->fetch_assoc()){
	print "<option selected value='$r[idsoal]'>$r[deskripsi]</option>";
}
?>
</select>
</div>
<div class='form-group'><label>Jawaban*</label>
<textarea id='jawab' name='jawab' placeholder='Deskripsi jawaban' class='form-control' required><?php print $rs['deskripsi'];?>
</textarea>
</div>
<div class='form-group'><label>Penjelasan Jawaban*</label>
<textarea id='keterangan' placeholder='penjelasan dari jawaban' name='keterangan' class='form-control' required><?php print $rs['ket_jawaban'];?>
</textarea>
</div>
<div class='form-group'><label>Huruf</label>
<input id='huruf' name='huruf' type='text' placeholder='isi huruf jawaban' class='form-control' value='<?php print $rs['huruf'];?>'/>
</div>
<div class='form-group'><label>Bobot*</label>
<input id='bobot' name='bobot' type='number' placeholder='isi angka bobot' class='form-control' value='<?php print $rs['bobot'];?>' required/>
</div>
<div class='form-group'><label>Departemen</label>
<select id='dep' name='dep' class='form-control' required>
<option value='1'>Departemen Administrasi Keuangan</option>
<?php
$q1 = $db->query("SELECT * FROM departemen2 where iddep!=1 order by iddep");
while($r1 = $q1->fetch_assoc()){
	print "<option value='$r1[iddep]'>$r1[departemen]</option>";
}
?>
</select>
<script>
$("#dep").val("<?php print $rs['iddep'];?>");
</script>
</div>
<div class='form-group'>
<span id='ubah' name='ubah' onClick="ubah();" class='btn btn-success'>Ubah</span>
<span class='btn btn-warning' data-dismiss='modal'>Keluar</span>
</div>
</form>
<p id='pesane'></p>
	<script>
	function ubah(){
		$.ajax({
			url:"ubahJawabanKKJ.php",
			data:$("#forme").serializeArray(),
			type:"POST",
			cache:false,
			beforeSend:function(){
				$("#pesane").html("proses ubah..");
			},
			success:function(datas){
				//	$("#pesane").html(datas);
				location.reload();
			}
		});
	}
	</script>
	<?php
}//end query
}
?>