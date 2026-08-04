<?php
include_once("dbcon.php");
?>
<div class='card'>
	<div class='card-header'>KATEGORI SOAL HARD COMPETENCY<div class='btn btn-success btn-sm pull-right' style='right:0;left:auto;' onClick="location.href='index.php?p=soal_tipe_hard'">Tambah</div></div>
	<div class='card-body table-responsive'>
	
	<table class='table table-striped table-hover'>
	<thead class='bg-info text-light'><tr><th>No.</th><th>Deskripsi</th><th>Aksi</th></tr></thead>
	<tbody>
	<?php
	$a=1;
	$qtipe=$db->query("SELECT * FROM tipe_hard");
	while($rtipe=$qtipe->fetch_assoc()){
	    print "<tr><td>$a</td><td>$rtipe[tipe]</td><td><span data-toggle='modal' data-target='#myModal' onClick=\"editTipe('$rtipe[idtipe]');\" class='btn btn-warning btn-sm'><em class='fa fa-edit'></em></span>&nbsp;&nbsp;<span class='btn btn-danger btn-sm' data-toggle='tooltip' onClick=\"hp('".$rtipe['idtipe']."','tipe_hard')\"><em class='fa fa-trash'></em></span></td></tr>";
	$a++;
	}
	?>
	</tbody>
	</table>
	</div>
</div>
</br>
<div class='card'>
	<div class='card-header'>SOAL HARD COMPETENCY
	<div class='btn btn-success btn-sm pull-right' style='right:0;left:auto;' onClick="location.href='index.php?p=soal_kuis_hard'">Tambah</div></div>
	<div class='card-body table-responsive'>
	<table id="myTable" class='table table-striped table-hover display'>
	<thead class='bg-info text-light'><tr><th>No</th><th>Tipe</th><th>No Soal</th><th>Soal</th><th>Aksi</th></tr></thead>
	<tbody>
	<?php
	$b=1;
	$qsoal=$db->query("SELECT s.*,t.tipe as tipe FROM soal_hard s left join tipe_hard t on t.idtipe = s.idtipe order by s.idtipe");
	while($rsoal=$qsoal->fetch_assoc()){
	    print "<tr><td>$b</td><td width='120px'>$rsoal[tipe]</td><td>$rsoal[no_soal]</td><td>$rsoal[soal]</td><td>";
	?>
	<div class="form-button-action">
		<a href='index.php?p=soal_jawaban_hard&id=<?php print $rsoal['idsoal'];?>'title="" class="btn btn-primary btn-link btn-md" data-original-title="Lihat Detail">
			<i class="fa fa-file"></i>
		</a>
		<button data-toggle='modal' data-target='#myModal' onClick="editSoal('<?php print $rsoal['idsoal'];?>');" type="button" title="" class="btn btn-link btn-primary btn-md" data-original-title="Ubah Soal">
			<i class="fa fa-edit"></i>
		</button>
		<button type="button" data-toggle="tooltip" onClick="hpSoale('<?php print $rsoal['idsoal'];?>');" title="" class="btn btn-link btn-danger btn-md" data-original-title="Hapus Soal">
		<i class="fa fa-times"></i>
		</button>
	</div></td></tr>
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
       <p id='judule'><strong>Edit Soal :</strong></p>
	   <p id="isi">
      </p>
	  </div>
    </div>
  </div>
</div>
<script>
$(document).ready( function () {
    $('#myTable').DataTable({
     "order": [[ 0, "asc" ], [ 2, "asc" ]],
    });
} );
function editSoal(a){
	$.ajax({
		url:"soal_hard_edit.php",
		data:"id="+a,
		type:"POST",
		cache:false,
		beforeSend:function(){
			$("#judule").html("Edit Soal");
			$("#isi").html('sedang memuat data..');
		},success:function(datax){
			$("#isi").html(datax);		
		}
	});
}
function editTipe(a){
	$.ajax({
		url:"soal_hardtipe_edit.php",
		data:"id="+a,
		type:"POST",
		cache:false,
		beforeSend:function(){
			$("#judule").html("Edit Tipe");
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
			$("#isi").html('sedang diproses..');
		},success:function(datax){
			if(datax==="Berhasil dihapus"){
			    $("#isi").html(datax);
			    setTimeout(function(){location.reload();},1000);
			}else{
			    $("#myModal").modal('hide');
			}
		}
	});
}
function hpSoale(a){
	$("#judule").html("Hapus Soal");
	$("#myModal").modal("show");
	$("#isi").html('Anda yakin menghapus soal ini ?<br> <span class="btn btn-sm btn-danger" onClick="hpSoal('+a+')">Ya</span>&nbsp;<span data-dismiss="modal" class="btn btn-sm btn-warning">Tidak</span>');
}
function hpSoal(a){
	$.ajax({
		url:"hpSoalHard.php",
		data:"id="+a,
		type:"POST",
		cache:false,
		beforeSend:function(){
			$("#isi").html('sedang menghapus data..');
		},success:function(datax){
			location.reload();		
		}
	});
}
</script>