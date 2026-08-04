<?php
include_once("dbcon.php");
?>
<div class="card">
<div class='card-body'>
<form id="myForm" name="myForm" action="#" method="POST">
<div class='form-group'><label>Parameter Reset Penilaan</label>
    <select id='periode' name="periode" class='form-control' required>
        <option value=''>Periode</option>
        <option value='2022'>2022</option>
        <option value='2023'>2023</option>
        <option value='2024'>2024</option>
        <option value='2025'>2025</option>
        <option value='2026'>2026</option>
    </select>
</div>
<div class='form-group'><label>Departemen</label>
    <select id="dep" name="dep" onChange="getEmployee(this.value)" class='form-control' required>
        <option value=''>Pilih Departemen</option>
    <?php
    $sql =$db->query("SELECT * FROM departemen2 where iddep!=13 order by iddep asc");
    if($sql){
        while($r=$sql->fetch_array()){
            print "<option value='$r[iddep]'>$r[departemen]</option>";
        }
    }
    ?>
        </select>
</div>
<div class='form-group'><label>Pegawai</label>
   <span id='xz'> <select id="pegawai" name="pegawai" class='form-control' required>
        <option value='semua'>Semua didepartemen ini</option>
	    </select></span>
</div>
<div class='form-group'><label>Soal</label>
    <select id="nilai" name="nilai" class='form-control' required>
        <!-- <option value='semua'>All Penilaian</option> -->
		<option value='soft'>Soft Comp</option>
		<option value='ski'>SKI</option>
		<option value='skiupload'>SKI File</option>
		<option value='hard'>Hard Comp</option>
	    </select>
</div>
<div class='form-group'><label>&nbsp;</label>
    <span class='form-control btn btn-danger' onClick="openReset();">Lakukan Reset</span></div>
</div>
</form>
</div><!--end card-->
<div class="modal fade" id="confirmResetModal">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title">Konfirmasi Reset</h5>
            <button type="button" class="close" data-dismiss="modal">&times;</button>
        </div>
        <div class="modal-body text-center">
            <p class="mb-1">Yakin ingin mereset penilaian?</p>
            <small class="text-danger">Data yang dihapus tidak dapat dikembalikan.</small>
        </div>
        <div class="modal-footer justify-content-center">
            <button class="btn btn-warning btn-sm" data-dismiss="modal">Batal</button>
            <button class="btn btn-danger btn-sm" onclick="resetNilai()">Ya, Reset</button>
        </div>
        </div>
    </div>
</div>
<div id="customToast" 
style="position:fixed; top:20px; right:20px; z-index:9999; display:none; min-width:250px;">
</div>

<script>
    function openReset(){
        if($("#periode").val()=='' || $("#dep").val()==''){
            showToast("Lengkapi periode dan departemen terlebih dahulu!", "warning");
            return;
        }
        $("#confirmResetModal").modal("show");
    }
    function resetNilai(){     
        $("#confirmResetModal").modal("hide");   
        $.ajax({
            data:$("#myForm").serializeArray(),
            url:"hasilResetNilai.php",
            type:"POST",
            cache:false,
            beforeSend:function(){
                showToast("Sedang memproses reset...", "info");
            },
            success:function(html){
				showToast(html, "success");
                setTimeout(function(){location.reload();}, 1000);
            },
            error:function(){
                showToast("Terjadi kesalahan sistem!", "danger");
            }
        });
    }
	function getEmployee(x){
        $.ajax({
            data:"p="+x,
            url:"getEmployee.php",
            type:"POST",
            cache:false,
            success:function(dataxx){
				$("#xz").html(dataxx);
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