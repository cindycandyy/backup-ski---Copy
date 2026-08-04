<?php
include_once("dbcon.php");

if($_POST['simpan']){
	$kat = isset($_POST['idsoal'])?$_POST['idsoal']:'';
	$dep = isset($_POST['dep'])?$_POST['dep']:'';
	$ket = isset($_POST['keterangan'])?$_POST['keterangan']:'';
	$bobot = isset($_POST['bobot'])?$_POST['bobot']:'';
	$jwb = isset($_POST['jawab'])?$_POST['jawab']:'';
	$hrf = isset($_POST['huruf'])?$_POST['huruf']:'';
	if($kat!='' && $jwb!=''){
		$q = $db->query("INSERT INTO jawaban SET huruf='$hrf',deskripsi='$jwb',ket_jawaban='$ket',iddep='$dep',bobot='$bobot',idsoal='$kat'");
		if($q){
			print '<script language="javascript" type="text/javascript">
                alert("Berhasil disimpan.");</script>';
		}else{
			print '<script language="javascript" type="text/javascript">
                alert("Gagal disimpan.");</script>';
		}
		print "<meta http-equiv='refresh' content='0; url=index.php?p=soal_jawaban&id=".$_GET['id']."'>";
	}
}
?>
<div class='card'><div class='card-header'>INPUT JAWABAN SOFT COMPETENCY</div>
<div class='card-body'>
<form method='POST' action='#'>
<div class='form-group'><label>Kategori Soal*</label>
<select id='idsoal' name='idsoal' class='form-control' required>
<?php

$soale = isset($_GET['id'])?$_GET['id']:'';
$q = $db->query("SELECT * FROM soal WHERE idsoal='$soale'");
while($r = $q->fetch_assoc()){
	print "<option selected value='$r[idsoal]'>$r[deskripsi]</option>";
}
?>
</select>
</div>
<div class='form-group'><label>Jawaban*</label>
<textarea id='jawab' name='jawab' placeholder='Deskripsi jawaban' class='form-control' required>
</textarea>
</div>
<div class='form-group'><label>Penjelasan Jawaban*</label>
<textarea id='keterangan' placeholder='penjelasan dari jawaban' name='keterangan' class='form-control' required>
</textarea>
</div>
<div class='form-group'><label>Huruf</label>
<input id='huruf' name='huruf' type='text' placeholder='isi huruf jawaban' class='form-control' value=''/>
</div>
<div class='form-group'><label>Bobot*</label>
<input id='bobot' name='bobot' type='number' placeholder='isi angka bobot' class='form-control' value='' required/>
</div>
<div class='form-group'><label>Departemen</label>
<select id='dep' name='dep' class='form-control' required>
<option value='1'>Departemen Administrasi Keuangan</option>
<?php
$q1 = $db->query("SELECT * FROM departemen2 where iddep!=1 order by iddep");
while($r1 = $q1->fetch_assoc()){
	print "<option value='$r1[iddep]'>$r1[departemen]</option>";
}
?>
</select>
</div>
<div class='form-group'>
<input type='submit' id='simpan' name='simpan' class='btn btn-success' value='Simpan'/>
<span class='btn btn-warning' onClick="location.href='index.php?p=master_soal'">Kembali</span>
</div>
</form></div>
</div>
<br/>
<div class='card'>
	<div class='card-header'>JAWABAN</div>
	<div class='card-body'>
	<table class='table table-striped'>
	<thead class='bg-info text-light'><tr><th>No.</th><th>Jawaban</th><th>Keterangan</th><th>Bobot</th><th>Departemen</th><th>Aksi</th></tr></thead>
	<tbody>
	<?php
	$c=1;
	$qj=$db->query("SELECT j.*,d.departemen FROM jawaban j left join soal s on s.idsoal = j.idsoal left join departemen2 d on d.iddep = j.iddep where s.idsoal='$soale' order by j.bobot");
	while($rj=$qj->fetch_assoc()){
	    print "<tr><td>$c</td><td width='300px'>$rj[deskripsi]</td><td width='300px'>$rj[ket_jawaban]</td><td>$rj[bobot]</td><td>$rj[departemen]</td><td><span onClick=\"editjawab('$rj[idjawaban]');\" data-toggle='modal' data-target='#myModal' class='btn btn-warning btn-xs'><em class='fa fa-edit'></em></span>&nbsp;&nbsp;<span class='btn btn-danger btn-xs' data-toggle='tooltip' onClick=\"hp('".$rj['idjawaban']."','jawabkkj')\"><em class='fa fa-trash'></em></span></td></tr>";
	$c++;
	}
	?>
	</tbody>
	</table>
	</div>
</div><br/>
<div class="modal" id="myModal">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <!-- Modal body -->
      <div class="modal-body">
       <p><strong>Edit Jawaban :</strong></p>
	   <p id="isi">
      </p>
	  </div>
    </div>
  </div>
</div>
<div id="customToast" 
style="position:fixed; top:20px; right:20px; z-index:9999; display:none; min-width:250px;">
</div>

<script>
function editjawab(a){
	$.ajax({
		url:"editJawabKKJ.php",
		data:"id="+a,
		type:"POST",
		cache:false,
		beforeSend:function(){
			$("#isi").html('sedang memuat data..');
		},success:function(datax){
			$("#isi").html(datax);		
		}
	});
}
function hp(a,b){
	if(!confirm("Apakah anda yakin ingin menghapus data ini?")) return;
    $.ajax({
		url:"hap.php",
		data:"i="+a+"&get="+b,
		type:"POST",
		cache:false,
		beforeSend:function(){
			showToast("Sedang diproses...", "info");
		},success:function(datax){
			if(datax==="Berhasil dihapus"){
			    showToast(datax, "success");
			    setTimeout(function(){location.reload();},1500);
			}else{
			    $("#myModal").modal('hide');
			}
		}
	});
}
function showToast(message, type){
	let bg = {success: "bg-success",danger: "bg-danger",warning: "bg-warning",info: "bg-info"};
	let toast = `
		<div class="alert ${bg[type]} text-white shadow">
			${message}
		</div>`;
	$("#customToast").html(toast).fadeIn();
	setTimeout(function(){
		$("#customToast").fadeOut();
	},3000);
}
</script>
