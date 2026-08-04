<?php 
include_once("dbcon.php");
$id = isset($_POST['id'])?$_POST['id']:'';
if($id!=''){
$q = $db->query("SELECT * FROM soal_hard WHERE idsoal='$id'");
if($q){
	$rs=$q->fetch_array();
	
	?>
	<form name="forme" id="forme" method='POST' action='#'>
	
<input id='idsoal' name='idsoal' type='hidden' class='form-control' value='<?php print $id?>'/>
</div>

<div class='form-group'><label>No Soal</label>
<input type='number' id='nosoal' name='nosoal' value='<?php print $rs['no_soal'];?>' placeholder='isi urutan nomor Soal' class='form-control' required />
</div>
<div class='form-group'><label>Soal</label>
<textarea id='soal' name='soal'  placeholder='Soal' class='form-control' required ><?php print $rs['soal'];?></textarea>
</div>
<div class='form-group'><label>Tipe</label>
<select id='tipe' name='tipe' class='form-control' required >
	<option value="">Pilih Tipe</option>
	<?php
	$qs = $db->query("SELECT * FROM tipe_hard");
	while($rt =$qs->fetch_array()){
		if($rt['idtipe']==$rs['idtipe']){
			print "<option selected value='$rt[idtipe]'>$rt[tipe]</option>";
		}else{
			print "<option value='$rt[idtipe]'>$rt[tipe]</option>";
		}
	}
	?>
</select>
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
			url:"ubahSoalHard.php",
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