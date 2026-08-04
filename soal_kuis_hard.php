<?php
include_once("dbcon.php");

$pesan = '';
if ($_POST['simpan']) {
	$kat = isset($_POST['kategori']) ? $_POST['kategori'] : '';
	$soal = isset($_POST['soal']) ? $_POST['soal'] : '';
	$nosoal = isset($_POST['nosoal']) ? $_POST['nosoal'] : '';
	if ($kat != '' && $soal != '') {
		$q = $db->query("INSERT INTO soal_hard SET no_soal='$nosoal',soal='$soal',idtipe='$kat',iddep='13',aktif='y'");
		if ($q) {
			print '<script language="javascript" type="text/javascript">
                alert("Berhasil disimpan.");</script>';
			print "<meta http-equiv='refresh' content='0; url=index.php?p=soal_kuis_hard'>";
		} else {
			$pesan = "Pesan : Gagal disimpan. Error: " . $db->error;
		}
	}
}
?>
<div class='card'>
	<div class='card-header'>INPUT SOAL HARD COMPETENCY</div>
	<div class='card-body'>
		<form method='POST' action='#'>
			<div class='form-group'>
				<label>Kategori Soal</label>
				<select id='kategori' name='kategori' class='form-control'>
					<option value=''>Pilih Kategori Soal</option>
					<?php
					$q = $db->query("SELECT * FROM tipe_hard");
					while ($r = $q->fetch_assoc()) {
						print "<option value='$r[idtipe]'>$r[tipe]</option>";
					}
					?>
				</select>
			</div>
			<div class='form-group'><label>No Soal</label>
				<input type='number' id='nosoal' placeholder='isi no urutan soal' name='nosoal' class='form-control' />
			</div>
			<div class='form-group'><label>Soal Hard Competency</label>
				<textarea id='soal' name='soal' class='form-control'></textarea>
			</div>
			<div class='form-group'>
				<input type='submit' id='simpan' name='simpan' class='btn btn-success' value='Simpan' />
				<span class='btn btn-warning' onClick="location.href='index.php?p=master_soalhard'">Kembali</span>
			</div>
		</form>
	</div>
	<div class='card-footer'>
		<?php print $pesan;?>
	</div>
</div>