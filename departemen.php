<div class='card'>
	<div class='card-header'>DATA DEPARTEMEN<div class='btn btn-success btn-sm pull-right' style='right:0;left:auto;' data-toggle='modal' data-target='#myModal' onClick="dep('','tambah')">Tambah</div></div>
	<div class='card-body table-responsive'>	
	<table class='display table table-striped table-hover' id="myTable">
	<thead class='bg-info text-light'><tr><th>No</th><th>Departemen</th><th>Aksi</th></tr></thead>
	<tbody>
	<?php
	include_once("dbcon.php");
	$q = $db->query("SELECT iddep,departemen FROM departemen2");
	$a=1;
	while($r = $q->fetch_assoc()){
	print "<tr><td>$a</td><td>$r[departemen]</td><td>";?><div class="form-button-action">
		<button type="button" data-toggle="modal" data-target="#myModal" onClick="dep('<?php print $r['iddep'];?>','ubah')" title="ubah" class="btn btn-link btn-primary btn-lg" data-original-title="Ubah">
			<i class="fa fa-edit"></i>
		</button>
		<button onClick="hp('<?php print $r['iddep']?>','departemen');" type="button" data-toggle="tooltip" title="" class="btn btn-link btn-danger" data-original-title="Hapus">
		<i class="fa fa-times"></i>
		</button>
	</div></td></tr>
	<?php
	$a++;
	}
	?>
	
	</tbody>
	</table>
	</div>
</div>

<div class="modal" id="myModal">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <!-- Modal body -->
      <div class="modal-body">
       <p></p>
	   <p id="isi">
		<p id="tampil"></p>
      </p>
	  </div>
    </div>
  </div>
</div>
<div id="customToast" 
style="position:fixed; top:20px; right:20px; z-index:9999; display:none; min-width:250px;">
</div>

<script>
$(document).ready( function () {
    $('#myTable').DataTable({
   
    });
} );
function dep(a,b){
	$.ajax({
		url:"departemen_edit.php",
		data:"id="+a+"&act="+b,
		type:'POST',
		cache:false,
		beforeSend:function(){
			$("#isi").html("");
		},
		success:function(datax){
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