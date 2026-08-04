<?php
	include_once("dbcon.php");
	$id=isset($_POST['id'])?$_POST['id']:'';
	if($id){
		$q= $db->query("SELECT sk.*,s.idtipe,s.iddep FROM standarpeg_ski2 sk left join soal_ski2 s on s.idsoal = sk.idsoal where sk.id='$id'")->fetch_array();
?>
<div class='card'><div class='card-header'>EDIT STANDARD SKI</div>
<div class='card-body'>
<form id="formEdit" method='POST' action='#'>
	<div class='form-group'><label>Soal</label>
	<input type='hidden' id="idstd" name="idstd" value="<?php print $id;?>" required />
	<select id='idsoal' onChange="tampiljawab(this.value)" name='idsoal' class='form-control' required>
	<option value="">Pilih soal</option>
	<?php
		$qs=$db->query("SELECT * FROM soal_ski2 where iddep='$q[iddep]' and idtipe='$q[idtipe]'");
		while($rs=$qs->fetch_array()){
			if($rs['idsoal']==$q['idsoal']){
				print "<option value='$rs[idsoal]' selected>$rs[idsoal] - $rs[soal]</option>";
			}else{	
				print "<option value='$rs[idsoal]'>$rs[idsoal] - $rs[soal]</option>";
			}
		}
	?>
	</select>
	</div>
</form>
<div class='form-group'>
<span class="btn btn-warning btn-sm btn-block" onClick="ubahStd()">Ubah</span>
</div>
</div>
<div class='card-footer' id="foter">
<?php
$qx = $db->query("SELECT jawaban FROM jawaban_ski2 where idsoal='$id'");

print "<ul>";
while($rx=$qx->fetch_array()){
	print "<li>$rx[jawaban]</li>";
}
print "</ul>";
?>
</div>
</div>
<br/>
<script>
function ubahStd(){
	$.ajax({
		data:$("#formEdit").serializeArray(),
		url:"editStdSki.php",
		type:"POST",
		cache:false,
		beforeSend:function(){
			$("#foter").html("Sedang mengubah data...");
		},
		success:function(html){
			$("#foter").html(html);
		}
	});
}
function tampiljawab(a){
	$.ajax({
		data:"id="+a,
		url:"getJawabSKI.php",
		type:"POST",
		cache:false,
		beforeSend:function(){
			$("#foter").html("Sedang memuat data...");
		},
		success:function(html){
			$("#foter").html(html);
		}
	});
}
</script>
<?php
		}
?>