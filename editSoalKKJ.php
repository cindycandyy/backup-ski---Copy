<?php 
include_once("dbcon.php");
$id = isset($_POST['id'])?$_POST['id']:'';
if($id!=''){
$q = $db->query("SELECT s.* FROM soal s where s.idsoal='$id'");
if($q){
	$rs=$q->fetch_array();
	
	?>
	<form name="forme" id="forme" method='POST' action='#'>
	
<input id='idsoal' name='idsoal' type='hidden' class='form-control' value='<?php print $id?>'/>
<div class='form-group'><label>Soal*</label>
<textarea class='form-control' id='soal' name='soal' required>
    <?php print $rs['deskripsi'];?>
</textarea></div>
<div class='form-group'><label>Kompetensi*</label>
<input class='form-control' type='text' id='komp' name='komp' value='<?php print $rs['kompetensi'];?>' required/>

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
			url:"ubahSoalKKJ.php",
			data:$("#forme").serializeArray(),
			type:"POST",
			cache:false,
			beforeSend:function(){
				$("#pesane").html("proses ubah..");
			},
			success:function(datas){
				location.reload();
			}
		});
	}
	</script>
	<?php
}//end query
}
?>