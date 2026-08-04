<?php 
include_once("dbcon.php");
$id = isset($_POST['id'])?$_POST['id']:'';
if($id!=''){
$q = $db->query("SELECT idjawab,bobot,idsoal,jawaban FROM jawaban_hard WHERE idjawab='$id'");
if($q){
	$rs=$q->fetch_array();
	
	?>
	<form name="forme" id="forme" method='POST' action='#'>
	
<input id='idjawab' name='idjawab' type='hidden' class='form-control' value='<?php print $id?>'/>

<div class='form-group'><label>Jawaban</label>
<textarea id='jawab' name='jawab' placeholder='Deskripsi jawaban' class='form-control'><?php print $rs['jawaban'];?>
</textarea>
</div>
<div class='form-group'><label>Nilai</label>
<input id='bobot' name='bobot' type='number' placeholder='isi angka nilai' class='form-control' value='<?php print $rs['bobot'];?>'/>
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
			url:"ubahJawabanHard.php",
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