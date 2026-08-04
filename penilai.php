<?php 
include_once("dbcon.php");
$nik = isset($_GET['nik'])?$_GET['nik']:'';
$years= isset($_GET['year'])?$_GET['year']:'';

if($nik!=''&& $years!=''){
$qPeg = $db->query("SELECT p.nik, p.nama, j.bagian, p.iddep, d.direktorat FROM pegawai2 p 
LEFT JOIN jabatan2 j ON p.idjabatan=j.idjab LEFT JOIN departemen2 d ON p.iddep=d.iddep WHERE nik = '$nik'");
$peg = $qPeg->fetch_assoc();

$bagian = $peg['bagian'];
$iddep = $peg['iddep'];
$direktorat = $peg['direktorat'];

$q = $db->query("SELECT m.*,p.nama FROM menilai2 m left join pegawai2 p on p.nik = m.penilai WHERE m.penilai='$nik' and m.periode='".$years."' ");
if($q){
$r=$q->fetch_array();
?>
	<form id="myForm" name="myForm">
	<div class="form-group">
	<label>NIK</label>
		<input id="nik" name="nik" class="form-control" value="<?php print $r['penilai'];?>" readonly />
	</div>
	<div class="form-group">
	<label>Nama Lengkap</label>
		<input class="form-control" value="<?php print $r['nama'];?>" readonly />
	</div>
	<div class="form-group">
	<?php 
	$qOpt = $db->query("SELECT p.nik, p.nama,
			CASE
				WHEN j.bagian = '$bagian' THEN 1
				WHEN p.iddep = '$iddep' THEN 2
				WHEN d.direktorat = '$direktorat' THEN 3
				ELSE 4
			END AS urutan FROM pegawai2 p LEFT JOIN jabatan2 j ON p.idjabatan=j.idjab 
			LEFT JOIN departemen2 d ON p.iddep=d.iddep WHERE p.nik!='$nik' AND p.akses='user' 
			ORDER BY urutan, p.nik");
	?>
	<label>Penilai 1*</label>
		<select id="menilai1" name="menilai1" class="form-control" required>
			<option value="">-- Pilih Penilai --</option>
			<?php
			$qOpt->data_seek(0);
			while($o = $qOpt->fetch_assoc()){
				$sel = ($o['nik'] == $r['menilai1']) ? "selected" : "";
				echo "<option value='{$o['nik']}' $sel>{$o['nik']} - {$o['nama']}</option>";
			}
			?>
		</select>
	</div>
	<div class="form-group">
	<label>Penilai 2</label>
		<select id="menilai2" name="menilai2" class="form-control">
			<option value="">-- Pilih Penilai --</option>
			<?php
			$qOpt->data_seek(0);
			while($o = $qOpt->fetch_assoc()){
				$sel = ($o['nik'] == $r['menilai2']) ? "selected" : "";
				echo "<option value='{$o['nik']}' $sel>{$o['nik']} - {$o['nama']}</option>";
			}
			?>
		</select>
	</div>
	<div class="form-group">
	<label>Penilai 3</label>
		<select id="menilai3" name="menilai3" class="form-control">
			<option value="">-- Pilih Penilai --</option>
			<?php
			$qOpt->data_seek(0);
			while($o = $qOpt->fetch_assoc()){
				$sel = ($o['nik'] == $r['menilai3']) ? "selected" : "";
				echo "<option value='{$o['nik']}' $sel>{$o['nik']} - {$o['nama']}</option>";
			}
			?>
		</select>
	</div>
	<div class="form-group">
	<label>Penilai 4</label>
		<select id="menilai4" name="menilai4" class="form-control">
			<option value="">-- Pilih Penilai --</option>
			<?php
			$qOpt->data_seek(0);
			while($o = $qOpt->fetch_assoc()){
				$sel = ($o['nik'] == $r['menilai4']) ? "selected" : "";
				echo "<option value='{$o['nik']}' $sel>{$o['nik']} - {$o['nama']}</option>";
			}
			?>
		</select>
	</div>
	<div class="form-group">
	<label>Penilai 5</label>
		<select id="menilai5" name="menilai5" class="form-control">
			<option value="">-- Pilih Penilai --</option>
			<?php
			$qOpt->data_seek(0);
			while($o = $qOpt->fetch_assoc()){
				$sel = ($o['nik'] == $r['menilai5']) ? "selected" : "";
				echo "<option value='{$o['nik']}' $sel>{$o['nik']} - {$o['nama']}</option>";
			}
			?>
		</select>
	</div>
	<div class="form-group">
	<label>Penilai 6</label>
		<select id="menilai6" name="menilai6" class="form-control">
			<option value="">-- Pilih Penilai --</option>
			<?php
			$qOpt->data_seek(0);
			while($o = $qOpt->fetch_assoc()){
				$sel = ($o['nik'] == $r['menilai6']) ? "selected" : "";
				echo "<option value='{$o['nik']}' $sel>{$o['nik']} - {$o['nama']}</option>";
			}
			?>
		</select>
	</div>
	<div class="form-group">
	<label>Penilai 7</label>
		<select id="menilai7" name="menilai7" class="form-control">
			<option value="">-- Pilih Penilai --</option>
			<?php
			$qOpt->data_seek(0);
			while($o = $qOpt->fetch_assoc()){
				$sel = ($o['nik'] == $r['menilai7']) ? "selected" : "";
				echo "<option value='{$o['nik']}' $sel>{$o['nik']} - {$o['nama']}</option>";
			}
			?>
		</select>
	</div>
	<div class="form-group">
	<label>Penilai 8</label>
		<select id="menilai8" name="menilai8" class="form-control">
			<option value="">-- Pilih Penilai --</option>
			<?php
			$qOpt->data_seek(0);
			while($o = $qOpt->fetch_assoc()){
				$sel = ($o['nik'] == $r['menilai8']) ? "selected" : "";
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
			url:"ubahPenilai.php",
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