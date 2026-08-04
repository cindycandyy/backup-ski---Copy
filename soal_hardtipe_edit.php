<?php 
include_once("dbcon.php");
$id = isset($_POST['id'])?$_POST['id']:'';
if($id!=''){
$q = $db->query("SELECT * FROM tipe_hard WHERE idtipe='$id'");
if($q){
	$rs=$q->fetch_array();
	
	?>
	<form name="forme" id="forme" method='POST' action='#'>
	
<input id='idtipe' name='idtipe' type='hidden' class='form-control' value='<?php print $id?>'/>
</div>

<div class='form-group'><label>Tipe</label>
<textarea id='tipe' name='tipe' placeholder='Soal' class='form-control'><?php print $rs['tipe'];?></textarea>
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
			url:"ubahTipeHard.php",
			data:$("#forme").serializeArray(),
			type:"POST",
			cache:false,
			beforeSend:function(){
				$("#pesan").html("proses ubah..");
			},
			success:function(datas){
			//console.log(datas);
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