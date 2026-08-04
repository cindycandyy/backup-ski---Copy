<?php
include_once("dbcon.php");
$id = isset($_GET['id'])?dekrip(base64_decode($_GET['id'])):'';
if($id!=''){
$s = $db->query("SELECT idsoal,trim(soal) as soal,idtipe,iddep FROM soal_ski2 where idsoal='$id'");
if($s){
	$r = $s->fetch_array();
?>
<form id="soalski" name="soalski" action="ubahSoalSki.php" method="POST">
<input type='hidden' id="idsoal" name="idsoal" value="<?php print base64_encode(enkrip($r['idsoal']));?>"/>
<div class="form-group"><label>Soal SKI*</label>
	<textarea id="soal" name="soal" class="form-control" required>
		<?php print trim($r['soal']);?>
	</textarea>
</div>
<div class='form-group'>
	<span class="btn btn-md btn-success" onClick="simpan();">Ubah</span>
	<span class="btn btn-md btn-warning" data-dismiss='modal'>Keluar</span>
</div>
</form>
<div id="pesn"></div>
<script>
function simpan(){
	$.ajax({
		url:'ubahSoalSki.php',
		data:$("#soalski").serializeArray(),
		cache:false,
		type:'POST',
		beforeSend:function(){
			$("#pesn").html('');
		},
		success:function(datax){
			if(datax==='Berhasil'){
				$("#pesn").html(datax);
				setTimeout(function(){location.reload();},1000);
			}
		}
	});
}
</script>
<?php
}
}//end if
if($_SERVER['REQUEST_METHOD'] === 'POST'){
$idx = isset($_POST['idsoal'])?dekrip(base64_decode($_POST['idsoal'])):'';
$soal = isset($_POST['soal'])?trim($_POST['soal']):'';
$s = $db->query("UPDATE soal_ski2 SET soal='$soal' where idsoal='$idx'");	
if($s){
	print "Berhasil";
}
}//end post
?>