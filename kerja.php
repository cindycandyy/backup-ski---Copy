<?php
$nikmenilai = isset($_GET['menilai'])?$_GET['menilai']:'';
$periode = isset($_GET['periode'])?$_GET['periode']:'';
session_start();
include_once("dbcon.php");
$q = $db->query("SELECT nik,nama FROM pegawai2 where nik='$nikmenilai'")->fetch_assoc();
?>
<form><p>Pilihan tidak dapat diubah lagi setelah saudara menekan tombol <b>Lanjutkan.</b></p><strong>KONFIRMASI HUBUNGAN KERJA :</strong>
	   <input type='hidden' id='nikpenilai' name='nikpenilai' value='<?php print isset($_SESSION['nik'])?$_SESSION['nik']:'';?>'/>
	   <input type='hidden' id='nikmenilai' name='nikmenilai' value='<?php print $nikmenilai;?>'/>
	   <input type='hidden' id='periode' name='periode' value='<?php print $periode;?>'/>
	   <br/>1. Apakah saudara mengenal <?php print $q['nama'];?> ?</br>
	   <span><input type='radio' id='kenal' name='kenal' value='y'/> <strong>Ya</span> <span><input  id='kenal' name='kenal' type='radio' value='n'/> Tidak</strong></span>
	   </br>
	   2. Apakah saudara berhubungan secara kedinasan dengan <?php print $q['nama'];?> dalam 6 bulan terakhir ?</br>
	   <span><input id='hub' name='hub' type='radio' value='y'/> <strong>Ya</span> <span><input id='hub' name='hub' type='radio' value='n'/> Tidak</strong></span></br>
	   <div style='width:100%;' class='pull-right'><span onClick='lanjut()' class="btn btn-success">LANJUTKAN</span>&nbsp;<button type="button" class="btn btn-success" data-dismiss="modal">BATAL</button></div>
</form>
<script>
function lanjut(){
	var kenal = $('#kenal:checked').val();
	var hub = $('#hub:checked').val();
	var nikpenilai = $('#nikpenilai').val();
	var nikmenilai = $('#nikmenilai').val();
	var periode = $('#periode').val();
	
	$.ajax({
		data:'kenal='+kenal+'&hub='+hub+'&nikpenilai='+nikpenilai+'&nikmenilai='+nikmenilai+'&periode='+periode+'&p=nilai',
		url:'entri.php',
		cache:false,
		type:'POST',
		dataType:'json',
		success:function(data){
			console.log(data);
			if(data.pesan==='berhasil'){
				location.href='index.php?p=petunjuknilai&k='+btoa(data.id);
			}else{
				alert('Gagal');
			}
		}
	});
}
</script>