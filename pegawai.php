<div class='card'>
	<div class='card-header'>DATA PEGAWAI <div class='pull-right btn btn-success btn-sm' style='right:0;left:auto;' onClick="location.href='index.php?p=pegawai_add'">Tambah</div></div>
	<div class='card-body table-responsive'>
	<table class='display table table-striped table-hover' id="myTable">
	<thead class='bg-info text-light'><tr><th>No.</th><th style="width:200px;">Foto</th><th>NIK</th><th>Nama</th><th>Jabatan</th><th>Departemen</th><th>Aksi</th></tr></thead>
	<tbody>
	<?php
	include_once("dbcon.php");
	$q = $db->query("select p.*,d.departemen,j.jabatan from pegawai2 p left join departemen2 d on d.iddep = p.iddep left join jabatan2 j on j.idjab=p.idjabatan where p.aktif='y'");
	$a=1;
	while($r = $q->fetch_assoc()){
	   	$fotos = file_exists("employee/".$r['nik'].".png") ? "employee/".$r['nik'].".png" : "img/user.png";
		print "<tr><td>$a</td><td><img id=\"foto\" name=\"foto\" src=\"$fotos\" alt=\"...\" class=\"avatar-img\"></td><td>$r[nik]</td><td>$r[nama]</td><td width='200px'>$r[jabatan]</td><td width='200px'>$r[departemen]</td><td>";
	?>
	<div class="form-button-action">
		<button data-toggle='modal' data-target='#myModal' onClick="editPegawai('<?php print $r['nik'];?>');" type="button" title="" class="btn btn-link btn-primary btn-lg" data-original-title="Ubah Pegawai">
			<i class="fa fa-edit"></i>
		</button>
		<button onClick="hp('<?php print $r['idpegawai']?>','pegawai');" type="button" data-toggle="tooltip" title="" class="btn btn-link btn-danger" data-original-title="Hapus Pegawai">
		<i class="fa fa-times"></i>
		</button>
	</div>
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
      <!-- Modal Header -->
      <div class="modal-header">
        <h4 class="modal-title"></h4>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
      <!-- Modal body -->
      <div class="modal-body" id="isi">
      </div>
      <!-- Modal footer -->
      <div class="modal-footer">
        <button type="button" class="btn btn-danger" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>
<div id="customToast" 
style="position:fixed; top:20px; right:20px; z-index:9999; display:none; min-width:250px;">
</div>

<script>
function editPegawai(a){
    $.ajax({
        data:'id='+a,
        url:"pegawai_edit.php",
        type:'POST',
        cache:false,
        beforeSend:function(){
            $("#isi").html("proses memuat data..");
        },success:function(htmlx){
            $("#isi").html(htmlx);
        }
    });
}
$(document).ready( function () {
    $('#myTable').DataTable({
      
    });
} );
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