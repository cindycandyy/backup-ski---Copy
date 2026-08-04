<?php
	include_once("dbcon.php");
	$act = isset($_POST['act'])?$_POST['act']:'';
	if($act=='edit'){
		$id = isset($_POST['id'])?$_POST['id']:'';
		if($id){
		$q = $db->query("SELECT * from setting2 where id='$id'")->fetch_array();
		?>
		<form id="myform" method="POST">
		<div class="form-group"><label>Keterangan</label>
			<input class="form-control" id="ket" name="ket" type="text" value="<?php print $q['keterangan'];?>"/>
		</div>
		<div class="form-group"><label>Value</label>
			<input class="form-control" id="value" name="value" type="text" value="<?php print $q['value'];?>"/>
			<input class="form-control" id="id" name="id" type="hidden" value="<?php print $q['id'];?>"/>
		<input class="form-control" id="act" name="act" type="hidden" value="edit_submit"/>
		</div>
		<div class="form-group">
			<span class="btn btn-success btn-sm" onClick="proses();">Simpan</span>
		</div>
		</form>
		<div id="pesan"></div>
		<script>
		function proses(){
			$.ajax({
				url:"setting_edit.php",
				data:$("#myform").serializeArray(),
				cache:false,
				type:'POST',
				success:function(x){
					$("#pesan").html(x);
					setTimeout(function(){location.reload();},1000);
				}
			});
		}
		</script>
		<?php
		}//end 
	}//end edit
	if($act=='edit_submit'){
		$id = isset($_POST['id'])?$_POST['id']:'';
		$ket = isset($_POST['ket'])?$_POST['ket']:'';
		$value = isset($_POST['value'])?$_POST['value']:'';
		if($id!==''){
			$q = $db->query("UPDATE setting2 SET keterangan='$ket',value='$value' where id='$id'");
			if($q){
				print "Data berhasil disimpan";
			}
		}//end 
	}//end editsubmit
	
?>
	