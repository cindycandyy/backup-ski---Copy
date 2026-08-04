<?php
$dep = isset($_POST['departemen'])?$_POST['departemen']:'';
if($dep){
?>
	<table id="myTable" class='table table-striped table-hover'>
	<thead class='bg-info text-light'><tr><th>No.</th><th>Departemen</th><th>Jabatan</th><th>Soal</th><th>Std</th><th>Aksi</th></tr></thead>
	<tbody>
		<?php
		include_once("dbcon.php");
		$c=1;
		$qj=$db->query("SELECT ss.*,s.kompetensi as soal,d.departemen,jb.jabatan FROM standarpeg2 ss left join jabatan2 jb on jb.idjab=ss.idjabatan left join soal s on s.idsoal = ss.idsoal left join departemen2 d on d.iddep = ss.iddep where d.iddep='$dep' order by jb.idjab,s.idsoal");
		while($rj=$qj->fetch_assoc()){
			print "<tr><td>$c</td><td>$rj[departemen]</td><td>$rj[jabatan]</td><td>$rj[soal]</td><td>$rj[std]</td><td><span onClick=\"editstandar('$rj[id]');\" data-toggle='modal' data-target='#myModal' class='btn btn-warning btn-sm'>Edit</span>&nbsp;&nbsp;<span class='btn btn-danger btn-sm' data-toggle='tooltip' onClick=\"hp('".$rj['id']."','std_kkj')\">Hapus</span></td></tr>";
		$c++;
		}
		?>
	</tbody>
	</table>
	<script>
	$(document).ready( function () {
		$('#myTable').DataTable();
	} );
	</script>
<?php
}else{
?>
<div class='card'>
	<div class='card-header'>STANDARD KKJ <div class='pull-right btn btn-success btn-sm' style='right:0;left:auto;' onClick="location.href='index.php?p=standard_kkj_add'">Tambah</div></div>
	<div class='card-body table-responsive'>
		<select id="departemen" class='form-control' onChange="cariDep()">  
			<option value=''>Pilih Departemen</option>
				<?php
				include_once("dbcon.php");
				$q = $db->query("SELECT * FROM departemen2 where departemen != 'semua'");
				while($r = $q->fetch_assoc()){
					print "<option value='$r[iddep]'>$r[departemen]</option>";
				}
				?>
		</select><br>
		<div id="tampilSKI">
		</div>
	</div>
</div><br/>

<div class="modal" id="myModal">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <!-- Modal body -->
      <div class="modal-body">
       <p><strong>Edit Standard :</strong></p>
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
function cariDep(){
    var dep = $("#departemen").val();
    if(dep !== ''){
        $.ajax({
            url: "standard_kkj.php",
            data: { departemen: dep },
            type: "POST",
            cache: false,
            beforeSend: function(){
                $("#tampilSKI").html('sedang memuat data..');
            },
            success: function(datax){
                $("#tampilSKI").html(datax);
            }
        });
    } else {
        $("#tampilSKI").html("<span class='text-danger'>Pilih departemen terlebih dahulu</span>");
    }
}
function editstandar(a){
	$.ajax({
		url:"editStdKKJ.php",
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
$(document).ready( function () {
    $('#myTable').DataTable({
    });
} );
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
<?php
}
?>
