<?php 
include_once("dbcon.php");
$id = isset($_POST['id'])?$_POST['id']:'';
if($id!=''){
$q = $db->query("SELECT * FROM tipe where idtipe='$id'");
if($q){
	$rs=$q->fetch_array();
	?>
<form name="forme" id="forme" method='POST' action='#'>
	
<input id='idtipe' name='idtipe' type='hidden' class='form-control' value='<?php print $id?>'/>
<div class='form-group'><label>Tipe*</label>
    <input class='form-control' type='text' id='tipe' name='tipe' value='<?php print $rs['deskripsi'];?>' required/>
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
			url:"ubahTipeKKJ.php",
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