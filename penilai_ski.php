<?php 
include_once("dbcon.php");
$nik = isset($_GET['nik'])?$_GET['nik']:'';
$years= isset($_GET['year'])?$_GET['year']:'';

if($nik!=''&& $years!=''){
$qPeg = $db->query("SELECT p.nik, p.nama, j.bagian, p.iddep, d.direktorat FROM pegawai2 p 
LEFT JOIN jabatan2 j ON p.idjabatan=j.idjab LEFT JOIN departemen2 d ON p.iddep=d.iddep WHERE p.nik = '$nik'");
$peg = $qPeg->fetch_assoc();
$direktorat = $peg['direktorat'];

$q = $db->query("SELECT m.*,p.nama FROM menilai_ski m left join pegawai2 p on p.nik = m.nikmenilai WHERE m.nikmenilai='$nik' and m.periode='".$years."' ");
if($q){
$r=$q->fetch_array();
?>
	<form id="myForm" name="myForm">
	<div class="form-group">
	<label>NIK</label>
		<input id="nik" name="nik" class="form-control" value="<?php print $r['nikmenilai'];?>" readonly />
	</div>
	<div class="form-group">
	<label>Nama Lengkap</label>
		<input class="form-control" value="<?php print $r['nama'];?>" readonly />
	</div>
	<div class="form-group">
	<?php 
	$qOpt = $db->query("SELECT p.nik, p.nama FROM pegawai2 p LEFT JOIN jabatan2 j 
		ON p.idjabatan=j.idjab LEFT JOIN departemen2 d ON p.iddep=d.iddep WHERE p.nik!='$nik' 
		AND d.direktorat='$direktorat' AND p.akses='user' AND j.jabat IN ('KABAG','MANAGER','DIREKTUR') 
		ORDER BY p.nik");
	?>
	<label>Penilai*</label>
		<select id="penilai" name="penilai" class="form-control" required>
			<option value="">-- Pilih Penilai --</option>
			<?php
			$qOpt->data_seek(0);
			while($o = $qOpt->fetch_assoc()){
				$sel = ($o['nik'] == $r['penilai']) ? "selected" : "";
				echo "<option value='{$o['nik']}' $sel>{$o['nik']} - {$o['nama']}</option>";
			}
			?>
		</select>
	</div>
	<div class="form-group">
	<label>Approver</label>
		<select id="approver" name="approver" class="form-control">
			<option value="">-- Pilih Approver --</option>
			<?php
			$qOpt->data_seek(0);
			while($o = $qOpt->fetch_assoc()){
				$sel = ($o['nik'] == $r['approver']) ? "selected" : "";
				echo "<option value='{$o['nik']}' $sel>{$o['nik']} - {$o['nama']}</option>";
			}
			?>
		</select>
	</div>
	<div class="form-group">
	<span class="btn btn-success" onClick="ubah();">Ubah</span>&nbsp;&nbsp;&nbsp;<span id="pesan"></span>
	</div>
	</form>
	<script>
	function ubah(){
		$.ajax({
			url:"ubahPenilai_ski.php",
			data:$("#myForm").serializeArray(),
			type:"POST",
			cache:false,
			beforeSend:function(){
				$("#pesan").html("proses ubah..");
			},
			success:function(datas){
				location.reload();
			}
		});
	}
	</script>
	<?php
}//end query
}
?>