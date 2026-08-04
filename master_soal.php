<?php
include_once("dbcon.php");
?>
<div class='card'>
	<div class='card-header'>KATEGORI SOAL SOFT COMPETENCY<div class='btn btn-success btn-sm pull-right' style='right:0;left:auto;' onClick="location.href='index.php?p=soal_tipe'">Tambah</div></div>
	<div class='card-body table-responsive'>	
	<table class='table table-striped table-hover display'>
	<thead class='bg-info text-light'><tr><th>No.</th><th>Deskripsi</th><th>Aksi</th></tr></thead>
	<tbody>
	<?php
	$a=1;
	$qtipe=$db->query("SELECT * FROM tipe");
	while($rtipe=$qtipe->fetch_assoc()){
	    print "<tr><td>$a</td><td>$rtipe[deskripsi]</td><td><span class='btn btn-warning btn-sm' data-toggle='modal' data-target='#myModal' onClick=\"edittipe('".$rtipe['idtipe']."')\"><em class='fas fa-edit'></em></span>&nbsp;&nbsp;<span class='btn btn-danger btn-sm' data-toggle='tooltip' onClick=\"hp('".$rtipe['idtipe']."','tipe_kkj')\"><em class='fa fa-trash'></em></span></td></tr>";
	$a++;
	}
	?>
	</tbody>
	</table>
	</div>
</div>
</br>
<div class='card'>
	<div class='card-header'>SOAL SOFT COMPETENCY<div class='btn btn-success btn-sm pull-right' style='right:0;left:auto;' onClick="location.href='index.php?p=soal_kuis'">Tambah</div></div>
	<div class='card-body table-responsive'>	
	<table id="myTable" class='table table-striped table-hover'>
	<thead class='bg-info text-light'><tr><th>No.</th><th>Soal</th><th>Kompetensi</th><th>Tipe</th><th>Aksi</th></tr></thead>
	<tbody>
	<?php
	$b=1;
	$qsoal=$db->query("SELECT s.*,t.deskripsi as tipe FROM soal s left join tipe t on t.idtipe = s.idtipe");
	while($rsoal=$qsoal->fetch_assoc()){
	    print "<tr><td width='10px'>$b</td><td width='400px'>$rsoal[deskripsi]</td><td width='200px'>$rsoal[kompetensi]</td><td>$rsoal[tipe]</td><td>";
		?>
		<div class="form-button-action">
		<a href="index.php?p=soal_jawaban&id=<?php print $rsoal['idsoal'];?>" title="" class="btn btn-link btn-primary btn-md" data-original-title="Lihat">
			<i class="fa fa-file"></i>
		</a>
		<a data-toggle='modal' data-target='#myModal' onClick="editsoal(<?php print $rsoal['idsoal'];?>);" title="" class="btn btn-link btn-warning btn-md" data-original-title="Ubah">
			<i class="fa fa-edit"></i>
		</a>
		<a onClick="hp('<?php print $rsoal['idsoal']?>','soal_kkj');" data-toggle="tooltip" title="" class="btn btn-link btn-md btn-danger" data-original-title="Hapus">
		<i class="fa fa-times"></i>
		</a>
	</div>
		<?php
	$b++;
	}
	?>
	</tbody>
	</table>
	</div>
</div>
</br>
<div class="modal" id="myModal">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <!-- Modal body -->
      <div class="modal-body">
       <p></p>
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

function editsoal(a){
	$.ajax({
		url:"editSoalKKJ.php",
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
function edittipe(a){
	$.ajax({
		url:"editTipeKKJ.php",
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
$(document).ready( function () {
    $('#myTable').DataTable({
    });
} );
</script>