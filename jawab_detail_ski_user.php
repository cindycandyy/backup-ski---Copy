<?php
include_once("dbcon.php");

$act = isset($_POST['act'])?$_POST['act']:'';

if($act=='edit'){
$id = isset($_POST['id'])?$_POST['id']:'';
$idsoal = isset($_POST['idsoal'])?$_POST['idsoal']:'';
$tahun = isset($_POST['periode'])?$_POST['periode']:'';

	//print "SELECT idjawab,jawaban,bobot,nourut from jawaban_ski where idjawab='$id' and idsoal='$idsoal'";
$q = $db->query("SELECT idjawab,jawaban,bobot,nourut from jawaban_ski where idjawab='$id' and idsoal='$idsoal'");
$r = $q->fetch_array();
?>
<form method='POST' id='myForm'>
<input type='hidden' class='form-control' id='id' name='id' value="<?php print $id;?>"/>
<input type='hidden' class='form-control' id='act' name='act' value="edit_ok"/>
<div class='form-group'><label>Soal</label>
<textarea id='jawaban' name='jawaban' class='form-control'>
<?php print $r['jawaban'];?>
</textarea>
</div>
<div class='form-group'><label>Bobot</label>
<select class="form-control" id="bobot" name="bobot">
	<option value='1'>1</option>
	<option value='2'>2</option>
	<option value='3'>3</option>
	<option value='4'>4</option>
</select>
<!--<input type='text' class='form-control' id='bobot' name='bobot' value="<?php print $r['bobot'];?>"/>-->
</div>
<!--<div class='form-group'><label>Urut</label>
<input type='text' class='form-control' id='urut' name='urut' value="<?php print $r['nourut'];?>"/>
</div>-->
<div class='form-group'>
<span class='btn btn-success' onClick='simpanedit();'>Simpan</span>
<span class='btn btn-warning' data-dismiss='modal' >Kembali</span>
</div>
</form>
<div id="pesan"></div>
<script>
function simpanedit(){
	$.ajax({
		data:$("#myForm").serializeArray(),
		url:"jawab_ski_user.php",
		type:'POST',
		cache:false,
		beforeSend:function(){
			$("#pesan").html("proses...");
		},
		success:function(datax){
			$("#pesan").html(datax);
		}
	});
}
$("#bobot").val("<?php print $r['bobot'];?>");
<?php
	$qss = $db->query("SELECT bobot FROM jawaban_ski WHERE idsoal='$idsoal'");
	while($rs = $qss->fetch_array()){
		$data[] = $rs['bobot'];
	}
	$dx = array_diff($data,array($r['bobot']));
?>
var js_array = [<?php echo '"'.implode('","', $dx).'"' ?>];
$.each(js_array, function(index, value ) {
		$("#bobot option[value="+value+"]").remove();
});
	//$(".ct option[value='X']").remove();
<?php
	
?>
</script>
<?php
}
if($act=='add'){
//$id = isset($_POST['id'])?$_POST['id']:'';
$idsoal = isset($_POST['id'])?$_POST['id']:'';
$tahun = isset($_POST['periode'])?$_POST['periode']:'';
	?>	
<form method='POST' id='myForm'>
<!--<input type='hidden' class='form-control' id='id' name='id' value="<?php print $id;?>"/>-->
<input type='hidden' class='form-control' id='idsoal' name='idsoal' value="<?php print $idsoal;?>"/>
<input type='hidden' class='form-control' id='act' name='act' value="add_ok"/>
<div class='form-group'><label>Jawaban</label>
<textarea id='jawaban' name='jawaban' class='form-control' required>
</textarea>
</div>
<div class='form-group'><label>Bobot</label>
<select class="form-control" id="bobot" name="bobot" required>
	<option value='1'>1</option>
	<option value='2'>2</option>
	<option value='3'>3</option>
	<option value='4'>4</option>
</select>
<!--<input type='text' class='form-control' id='bobot' name='bobot' value="<?php print $r['bobot'];?>"/>-->
</div>
<!--<div class='form-group'><label>Urut</label>
<input type='text' class='form-control' id='urut' name='urut' value="" placeholder="Urut"/>
</div>
-->
<div class='form-group'>
<span class='btn btn-success' onClick='simpanadd();'>Simpan</span>
<span class='btn btn-warning' data-dismiss='modal' >Kembali</span>
</div>
</form>

<div id="pesan"></div>
<script>
function simpanadd(){
	$.ajax({
		data:$("#myForm").serializeArray(),
		url:"jawab_ski_user.php",
		type:'POST',
		cache:false,
		beforeSend:function(){
			$("#pesan").html("proses...");
		},
		success:function(datax){
			$("#pesan").html(datax);
		}
	});
}
<?php
	
	$qss = $db->query("SELECT bobot FROM jawaban_ski WHERE idsoal='$idsoal'");
if($qss->num_rows!=0){
	while($rs = $qss->fetch_array()){
		$data[] = $rs['bobot'];
	}
?>
var js_array = [<?php echo '"'.implode('","', $data).'"' ?>];
$.each(js_array, function(index, value ) {
		$("#bobot option[value="+value+"]").remove();
});
</script>
	<?php
	}//end cek bobot
}
if($act=='edit_ok'){
	$id = isset($_POST['id'])?$_POST['id']:'';
	$idsoal = isset($_POST['idsoal'])?$_POST['idsoal']:'';
	$bobot = isset($_POST['bobot'])?$_POST['bobot']:'';
	$urut = 5 - $bobot;
	$jawaban= isset($_POST['jawaban'])?$_POST['jawaban']:'';
	//print "UPDATE jawaban_ski SET nourut='$urut',bobot='$bobot',jawaban='$jawaban' where idjawab='$id'";
	$q=$db->query("UPDATE jawaban_ski SET nourut='$urut',bobot='$bobot',jawaban='$jawaban' where idjawab='$id'");
	if($q){
		print "Berhasil diproses..<script>location.reload();</script>";
	}
}if($act=='add_ok'){
	//$id = isset($_POST['id'])?$_POST['id']:'';
	$idsoal = isset($_POST['idsoal'])?$_POST['idsoal']:'';
	$bobot = isset($_POST['bobot'])?$_POST['bobot']:'';
	$urut = 5 - $bobot;
	$jawaban= isset($_POST['jawaban'])?$_POST['jawaban']:'';
	$q=$db->query("INSERT INTO jawaban_ski SET nourut='$urut',bobot='$bobot',jawaban='$jawaban',idjawab='$idsoal-$urut',idsoal='$idsoal'");
	if($q){
		print "Berhasil diproses..<script>location.reload();</script>";
	}
}if($act=='hp_ok'){
	$id = isset($_POST['id'])?$_POST['id']:'';
	$idsoal = isset($_POST['idsoal'])?$_POST['idsoal']:'';
	$qsoal=$db->query("SELECT * FROM jawaban_ski WHERE idsoal='$idsoal'");
	if($qsoal){
		if($qsoal['app']=='n'){
			$q=$db->query("DELETE jawaban_ski WHERE idjawab='$id' and app='y'");
			if($q){
				print "Berhasil dihapus..<script>location.reload();</script>";
			}
		}
	}else{
		print "Maaf soal sudah di approve oleh atasan..";
	}
}
?>