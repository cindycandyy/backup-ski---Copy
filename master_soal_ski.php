<?php
include_once("dbcon.php");
?>
<div class='card'>
	<div class='card-header'>KATEGORI SOAL SKI<div class='pull-right btn btn-success btn-sm' style='right:0;left:auto;' onClick="location.href='index.php?p=soal_tipe_ski'">Tambah</div></div>
	<div class='card-body table-responsive'>
	<table class='table table-striped table-hover'>
	<thead class='bg-info text-light'><tr><th>No.</th><th>Deskripsi</th><th>Aksi</th></tr></thead>
	<tbody>
	<?php
	$a=1;
	$qtipe=$db->query("SELECT * FROM tipe_ski");
	while($rtipe=$qtipe->fetch_assoc()){
	    print "<tr><td>$a</td><td>$rtipe[tipe]</td><td><span class='btn btn-warning btn-sm' data-toggle='modal' data-target='#myModal' onClick=\"edittipe('".$rtipe['idtipe']."')\">Edit</span>&nbsp;&nbsp;<span class='btn btn-danger btn-sm' data-toggle='tooltip' onClick=\"hp('".$rtipe['idtipe']."','tipe_ski')\">Hapus</span></td></tr>";
		$a++;
	}
	?>
	</tbody>
	</table>
	</div>
</div>
</br>
<div class='card'>
	<div class='card-header'>SOAL SKI<div class='pull-right btn btn-success btn-sm' style='right:0;left:auto;' onClick="location.href='index.php?p=soal_kuis_ski'">Tambah</div></div>
	<div class='card-body table-responsive'>
	
	<table id="myTable" class='table table-hover display table-striped'>
	<thead class='bg-info text-light'><tr><th>No.</th><th>Periode</th><th>Soal</th><th>Tipe</th><th>Dept</th><th>NIK</th><th>Aksi</th></tr></thead>
	<tbody>
	<?php
	$b=1;
	$qsoal=$db->query("SELECT s.*,t.tipe as tipe,d.departemen FROM soal_ski2 s left join tipe_ski t on t.idtipe = s.idtipe left join departemen2 d on d.iddep = s.iddep");
	while($rsoal=$qsoal->fetch_assoc()){
	    print "<tr><td>$b</td><td>$rsoal[periode]</td><td width='300px'>$rsoal[soal]</td><td>$rsoal[tipe]</td><td>$rsoal[departemen]</td><td>$rsoal[nik]</td><td>";
		?>
		<div class="form-button-action">
		<a href='index.php?p=soal_jawaban_ski&id=<?php print base64_encode(enkrip($rsoal['idsoal']));?>' title="" class="btn btn-link btn-primary btn-lg" data-original-title="Lihat Detail">
			<i class="fa fa-file"></i>
		</a>
		<button data-toggle='modal' data-target='#myModal' onClick="ubahSoalski('<?php print base64_encode(enkrip($rsoal['idsoal']));?>');" type="button" title="" class="btn btn-link btn-primary btn-lg" data-original-title="Ubah Data">
			<i class="fa fa-edit"></i>
		</button>
		<button type="button" data-toggle="tooltip" onClick="hpSoalSki('<?php print base64_encode(enkrip($rsoal['idsoal']));?>')" title="" class="btn btn-link btn-danger" data-original-title="Hapus Soal">
		<i class="fa fa-trash"></i>
		</button>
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
	<div class="modal-dialog">
		<div class="modal-content">
			<!-- Modal body -->
			<div class="modal-body">
				<p><strong></strong></p>
				<p id="isi"></p>
			</div>
		</div>
	</div>
</div>
<script>
function ubahSoalski(a){
	$.ajax({
		url:'ubahSoalSki.php',
		data:"id="+a,
		cahce:false,
		type:'GET',
		success:function(html){
			$("#isi").html(html);
		}
	});
}
function edittipe(a){
	$.ajax({
		url:"editTipeSKI.php",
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
function hpSoalSki(a){
	$("#myModal").modal("show");
	$("#isi").html('Yakin ingin dihapus ?<br/><span class="btn btn-danger btn-sm" onClick="hapusSoal(\''+a+'\')">Ya</span>&nbsp;<span class="btn btn-warning btn-sm" data-dismiss="modal">Tidak</span>');
}
function hapusSoal(a){
	$.ajax({
		data:'id='+a,
		url:'hapusSoalSki.php',
		cache:false,
		type:'POST',
		success:function(xx){
			alert(xx);
			setTimeout(function(){location.reload();},1000);
		}
	});
}
$(document).ready( function () {
    $('#myTable').DataTable({
    });
} );
</script>