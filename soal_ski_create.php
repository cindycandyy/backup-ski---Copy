<?php
include_once("dbcon.php");
?>
<div class='card'>
	<div class='card-body table-responsive'>
	    <form id='myFormCari' method='POST'>
	    <div class='form-group'><label>Periode Soal</label>
		<select id='tahun' name='tahun' class='form-control'><option value=''>Periode</option>
			<?php
			$tahun = date('Y')-4;
			for($i=1;$i<=5;$i++){
				print "<option value='".$tahun."'>".$tahun."</option>";
				$tahun++;
			}
			?>
		</select></div>
	    <?php
	    session_start();
	    $iddep=isset($_SESSION['depart'])?$_SESSION['depart']:'';
	   	
	    print "<div class='form-group'><label>Departemen</label><select id='iddep' name='iddep' class='form-control' required><option value=''>Departemen</option>";
	    if($iddep==''){
	    	$q = $db->query("SELECT * FROM departemen2 where departemen!='Semua'");
	    }else{
	    	$q = $db->query("SELECT * FROM departemen2 where departemen='$iddep'");    
	    }
	    while($r=$q->fetch_array()){
	        print "<option value='$r[iddep]'>$r[departemen]</option>";
	    }
	    print "</select></div>";
	    ?>
	    <?php
	    session_start();
	    $nik=isset($_SESSION['nik'])?$_SESSION['nik']:'';
	   	
	    print "<div class='form-group'><label>Pegawai</label><select id='nik' name='nik' class='form-control' required><option value=''>Pegawai</option>";
	    if($nik=='TP1'){
	    	$q = $db->query("SELECT * FROM pegawai2 where akses ='user' AND aktif='y'");
	    }else{
	    	$q = $db->query("SELECT * FROM pegawai2 where nik='$nik'");    
	    }
	    while($r=$q->fetch_array()){
	        print "<option value='".enkrip($r["nik"])."'>$r[nama] - $r[nik]</option>";
	    }
	    print "</select></div>";
	    ?>
	    <input id='act' name='act' type='hidden' value='cari'/>
	    </form>
		<div class='form-group'>
			<button class='pull-right btn btn-success btn-sm' id='cari' onClick="pencarian();">Pencarian</button>
		</div>
	</div>
</div>
</br>
<div class='card'>
	<div class='card-header'>SOAL SKI</div>
	<div class='card-body table-responsive' id="hasilTabel">
	    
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
		type:'GET',
		cahce:false,
		success:function(html){
			$("#isi").html(html);
		}
	});
}
function hpSoalSki(a){
	$("#myModal").modal("show");
	$("#isi").html("Yakin ingin menghapus data ini ?<br/><span class='btn btn-danger btn-sm' onClick=\"hapusSoal('"+a+"');\">Ya</span>&nbsp;<span class='btn btn-warning btn-sm' data-dismiss='modal' >Tidak</span>");
}
function hapusSoal(a){
	$.ajax({
		data:'id='+a,
		url:'hapusSoalSki.php',
		cache:false,
		type:'POST',
		success:function(xx){
			alert(xx);
			setTimeout(function(){$("#myModal").modal('hide');pencarian();},1000);
		}
	});
}
function pencarian(){
    $.ajax({
        url:'soal_ski_user.php',
        data:$("#myFormCari").serializeArray(),
        cache:false,
        type:'POST',
        beforeSend:function(){
            $("#hasilTabel").html("Progress");
        },success:function(dd){
            $("#hasilTabel").html(dd);
        }
    });
}
$(document).ready(function(){
  
});
</script>