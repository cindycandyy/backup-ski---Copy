<p>
Perlu Saudara ketahui penilaian yang Saudara lakukan menjadi dasar penerapan remunerasi dan pengembangan karir karyawan yang dinilai. Mohon pastikan Saudara melakukan penilaian
jujur dan seobyektif mungkin. Penilaian yang sudah tersimpan tidak dapat diubah kembali.
</p>
<p>
<?php
include_once("dbcon.php");
session_start();
$id = isset($_GET['k'])?$_GET['k']:'';
$q = $db->query("SELECT m.*,p.nama FROM penilaianHard m left join pegawai p on p.nik = m.nikmenilai where m.idpenilaian='".base64_decode($id)."'");
if($q){
    $r = $q->fetch_array();
}
?>
Apakah saudara yakin ingin menyimpan untuk <b><?php print strtoupper($r['nama']);?></b> ?
</p>
	   <div style='width:100%;' class='pull-right'><span onClick="jawab('<?php print $id;?>');" class="btn btn-success">SIMPAN</span>&nbsp;<button type="button" class="btn btn-success" data-dismiss="modal">BATAL</button></div>
	   <br/><div class='badge badge-warning' style='width:100%;' id="pesan2"></div>
<script>
function jawab(x){
	$.ajax({
		url:"selesaiHard.php?k="+x,
		type:'GET',
		beforeSend:function(){
			$("#pesan2").html("Memuat Data...");
		},
		success:function(html){
			$("#pesan2").html(html);
		}
	});
}
</script>