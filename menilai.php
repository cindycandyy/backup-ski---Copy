<div class='card'>
	<div class='card-header'>PENILAIAN PEGAWAI<div class='btn btn-success btn-sm pull-right' style='right:0;left:auto;' onClick="location.href='index.php?p=menilai_add'">Tambah</div></div>
	<div class='card-body table-responsive'>
		<button onclick="massGenerate()" id="btnMassGenerate" class="btn btn-warning">
			Generate Penilai ALL
		</button>
		<?php
		include_once "dbcon.php";
		
		$qCountMenilai = $db->query("SELECT COUNT(*) AS total FROM menilai2");
		$dCount = $qCountMenilai->fetch_assoc();
		$totalMenilai = (int)$dCount['total'];
		if ($totalMenilai > 0): ?>
		<button onclick="openHapusModal()" id="btnTruncate" class="btn btn-danger ml-2">
			Hapus Penilaian
		</button>
		<?php endif;
		?>
		<span id="massStatus" class="ml-2"></span>
	<table class='display table table-striped table-hover' id='myTable'>
	<thead class='bg-info text-light'>
		<tr>
			<th>No.</th>
			<th>Periode</th>
			<th>Dept.</th>
			<th>Yang dinilai</th>
			<th>Nama</th>
			<th>Penilai1</th><th>Penilai2</th><th>Penilai3</th><th>Penilai4</th><th>Penilai5</th>
			<th>Penilai6</th><th>Penilai7</th><th>Penilai8</th>
			<th>Aksi</th>
		</tr>
	</thead>
	<tbody>
	<tr>
	<?php
	include_once("dbcon.php");
    session_start();
	$q = $db->query("select m.*,p.nama,d.departemen from menilai2 m left join pegawai2 p on p.nik = m.penilai left join departemen2 d on d.iddep=p.iddep order by periode desc");
	$a=1;
	while($r = $q->fetch_assoc()){
		print "<td>$a</td><th>$r[periode]</th><td>$r[departemen]</td><td>$r[penilai]</td><td>$r[nama]</td>
		<td>$r[menilai1]</td><td>$r[menilai2]</td><td>$r[menilai3]</td><td>$r[menilai4]</td><td>$r[menilai5]</td>
		<td>$r[menilai6]</td><td>$r[menilai7]</td><td>$r[menilai8]</td>
	<td>";
	?>
	<div class="form-button-action">
		<button type="button" onClick='isi("<?php print $r['penilai'];?>","<?php print $r['periode'];?>");' data-toggle='modal' data-target='#myModal' title="" class="btn btn-link btn-primary btn-lg" data-original-title="Ubah">
			<i class="fa fa-edit"></i>
		</button>
		<button onClick="hp('<?php print $r['id']?>','penilaian');" type="button" data-toggle="tooltip" title="" class="btn btn-link btn-danger" data-original-title="Hapus">
		<i class="fa fa-times"></i>
		</button>
	</div>
	
	</td></tr>
	<?php
	$a++;
	}
	?>
    	</tbody>
    	</table>
	</div>
</div>
<div class="modal" id="myModal">
  <div class="modal-dialog">
    <div class="modal-content">
      <!-- Modal Header -->
      <div class="modal-header">
        <h4 class="modal-title">Edit Penilaian</h4>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>

      <!-- Modal body -->
      <div class="modal-body" id="isikanx">
        Modal body..
      </div>

    </div>
  </div>
</div>
<div class="modal fade" id="modalHapusPeriode">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Hapus Data Penilaian</h5>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
      <div class="modal-body">
        <label>Pilih Periode</label>
        <select id="hapusPeriode" class="form-control">
          <option value="">-- Pilih Periode --</option>
          <option value="2022">2022</option>
          <option value="2023">2023</option>
          <option value="2024">2024</option>
          <option value="2025">2025</option>
          <option value="2026">2026</option>
          <option value="semua">SEMUA PERIODE</option>
        </select>
        <small class="text-danger d-block mt-2">
          ⚠ Data yang dihapus tidak dapat dikembalikan
        </small>
      </div>
      <div class="modal-footer">
        <button class="btn btn-success" data-dismiss="modal">Batal</button>
        <button class="btn btn-danger" onclick="hapusMenilaiByPeriode()">Hapus</button>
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
function isi(a,b){
	$.ajax({
		url:'penilai.php',
		data:'nik='+a+"&year="+b,
		type:'GET',
		cache:false,
		beforeSend:function(){
		    $("#isikanx").html("Memuat data...");	
		},
		success:function(datax){
			$("#isikanx").html(datax);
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
function massGenerate(){
    if(!confirm("Jalankan generate penilai untuk semua pegawai?\nPeriode : <?php print isset($_SESSION['tahun'])?$_SESSION['tahun']:''; ?>\nProses ini tidak bisa dibatalkan.")) return;

    $("#btnMassGenerate").prop("disabled", true);
    $("#massStatus").html("<span class='text-info'>⏳ Proses generate sedang berjalan...</span>");

    $.ajax({
        url: "generate_penilai_bulk.php",
        type: "POST",
        dataType: "json",
        timeout: 0,
        success: function(res){
            if(res.status === "ok"){
                $("#massStatus").html(
                    "<span class='text-success'>✅ Selesai. Berhasil: "
                    + res.berhasil + ", Gagal: " + res.gagal + "</span>"
                );
                alert(
                    "Generate selesai!\n\n" +
                    "Periode  : <?php print isset($_SESSION['tahun'])?$_SESSION['tahun']:''; ?>\n" +
                    "Berhasil : " + res.berhasil + "\n" +
                    "Gagal    : " + res.gagal
                );
                setTimeout(function(){
                    location.reload();
                }, 1000);
            } else {
                $("#massStatus").html("<span class='text-danger'>❌ Gagal menjalankan generate</span>");
                alert(res.msg || "Terjadi kesalahan.");
                $("#btnMassGenerate").prop("disabled", false);
            }
        },
        error: function(xhr){
            $("#massStatus").html("<span class='text-danger'>❌ AJAX Error</span>");
            alert("AJAX Error:\n" + xhr.responseText);
            $("#btnMassGenerate").prop("disabled", false);
        }
    });
}
function openHapusModal(){
    $("#hapusPeriode").val("");
    $("#modalHapusPeriode").modal("show");
}
function hapusMenilaiByPeriode(){
    var periode = $("#hapusPeriode").val();
    if(periode === ""){
        showToast("Silahkan pilih periode terlebih dahulu!", "warning");
        return;
    }
    let pesan = (periode === "semua")
        ? "SEMUA DATA penilaian akan dihapus!\nYakin?"
        : "Data penilaian periode " + periode + " akan dihapus.\nYakin?";
    if(!confirm(pesan)) return;

    $("#btnTruncate").prop("disabled", true);
    $.ajax({
        url: "hapus_menilai_periode.php",
        type: "POST",
        dataType: "json",
        data: { periode: periode },
        success: function(res){
            if(res.status === "ok"){
                showToast(res.msg, "success");
                setTimeout(function(){location.reload();}, 1500);
            }else{
                showToast(res.msg || "Gagal menghapus data", "danger");
                $("#btnTruncate").prop("disabled", false);
            }
        },
        error: function(xhr){
            alert("AJAX Error:\n" + xhr.responseText);
            $("#btnTruncate").prop("disabled", false);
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