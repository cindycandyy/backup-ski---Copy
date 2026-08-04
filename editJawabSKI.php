<?php 
include_once("dbcon.php");
$id = isset($_POST['id'])?$_POST['id']:'';
if($id!=''){
$q = $db->query("SELECT idjawab,jawaban,bobot,nourut FROM jawaban_ski2 WHERE idjawab='$id'");
if($q){
	$rs=$q->fetch_array();
	
	?>
	<form name="forme" id="forme" method='POST' action='#'>
	
<input id='idjawab' name='idjawab' type='hidden' class='form-control' value='<?php print $id?>'/>
</div>
<div class='form-group'><label>Jawaban*</label>
<textarea id='jawab' name='jawab' placeholder='Deskripsi jawaban' class='form-control' required><?php print $rs['jawaban'];?>
</textarea>
</div>
<div class='form-group'><label>No Urut</label>
<input id='huruf' name='huruf' type='text' placeholder='isi huruf jawaban' class='form-control' value='<?php print $rs['nourut'];?>'/>
</div>
<div class='form-group'><label>Bobot*</label>
<input id='bobot' name='bobot' type='number' placeholder='isi angka bobot' class='form-control' value='<?php print $rs['bobot'];?>' required/>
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
			url:"ubahJawabanSKI.php",
			data:$("#forme").serializeArray(),
			type:"POST",
			cache:false,
			beforeSend:function(){
				$("#pesan").html("proses ubah..");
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