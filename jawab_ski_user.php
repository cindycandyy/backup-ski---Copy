<?php
include_once("dbcon.php");

$act = isset($_POST['act'])?$_POST['act']:'';

if($act=='edit'){
	$id = isset($_POST['id'])?$_POST['id']:'';
	$idsoal = isset($_POST['idsoal'])?$_POST['idsoal']:'';

	$q = $db->query("SELECT idjawab,jawaban,bobot,nourut from jawaban_ski2 where idjawab='$id' and idsoal='$idsoal'");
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
		</div>
		<div class='form-group'><label>Urut</label>
			<input type='text' class='form-control' id='urut' name='urut' value="<?php print $r['nourut'];?>"/>
		</div>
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
	$qss = $db->query("SELECT bobot FROM jawaban_ski2 WHERE idsoal='$idsoal'");
	while($rs = $qss->fetch_array()){
		$data[] = $rs['bobot'];
	}
	$dx = array_diff($data,array($r['bobot']));
	?>
	var js_array = [<?php echo '"'.implode('","', $dx).'"' ?>];
	$.each(js_array, function(index, value ) {
		$("#bobot option[value="+value+"]").remove();
	});
	</script>
	<?php
}
if($act=='add'){
	$idsoal = isset($_POST['id'])?$_POST['id']:'';
	$tahun = isset($_POST['periode'])?$_POST['periode']:'';
	?>
	<form method='POST' id='myForm'>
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
		</div>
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
	$qss = $db->query("SELECT bobot FROM jawaban_ski2 WHERE idsoal='$idsoal'");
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
	$bobot = isset($_POST['bobot'])?$_POST['bobot']:'';
	$urut = isset($_POST['urut'])?$_POST['urut']:'';
	$jawaban= isset($_POST['jawaban'])?trim($_POST['jawaban']):'';
	$q=$db->query("UPDATE jawaban_ski2 SET nourut='$urut',bobot='$bobot',jawaban='$jawaban' where idjawab='$id'");
	if($q){
		print "Berhasil diproses..<script>location.reload();</script>";
	}
}if($act=='add_ok'){
	//$id = isset($_POST['id'])?$_POST['id']:'';
	$idsoal = isset($_POST['idsoal'])?$_POST['idsoal']:'';
	$bobot = isset($_POST['bobot'])?$_POST['bobot']:'';
	$urut = 5 - $bobot;
	$jawaban= isset($_POST['jawaban'])?trim($_POST['jawaban']):'';
	$q=$db->query("INSERT INTO jawaban_ski2 SET nourut='$urut',bobot='$bobot',jawaban='$jawaban',idjawab='$urut-$idsoal',idsoal='$idsoal'");
	if($q){
		print "Berhasil diproses..<script>location.reload();</script>";
	}
}if($act=='hp_ok'){
	$id = isset($_POST['id'])?$_POST['id']:'';
	$idsoal = isset($_POST['idsoal'])?$_POST['idsoal']:'';
	
	$q = $db->query("DELETE FROM jawaban_ski2 WHERE idjawab='$id' AND idsoal='$idsoal'");
	if($q){
		print "Berhasil dihapus..<script>location.reload();</script>";
	}
}
if($act=='simpanJawaban'){
	$jwb[1] = isset($_POST['jawab1'])?$_POST['jawab1']:'';
	$jwb[2] = isset($_POST['jawab2'])?$_POST['jawab2']:'';
	$jwb[3] = isset($_POST['jawab3'])?$_POST['jawab3']:'';
	$jwb[4] = isset($_POST['jawab4'])?$_POST['jawab4']:'';
	$idsoal = isset($_POST['idsoale'])?$_POST['idsoale']:'';
	$urut = 4;
	for($i=1;$i<5;$i++){
	    $qsoal=$db->query("REPLACE INTO jawaban_ski2 SET idjawab='$urut-$idsoal', nourut='$urut',jawaban='$jwb[$i]', bobot='$i', idsoal='$idsoal'");
		$urut--;
	}
	if($qsoal){
	    print "berhasil";
	}

}
?>