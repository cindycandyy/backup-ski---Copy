<?php
function getStdByJabatan($jabatan) {
    $jabatan = strtolower($jabatan);

    if (stripos($jabatan, 'Manager') !== false || stripos($jabatan, 'Staf Utama') !== false) {
        return 5;
    }
    if (stripos($jabatan, 'Kabag') !== false || stripos($jabatan, 'Staf Madya') !== false) {
        return 4;
    }
    if (stripos($jabatan, 'Kasi') !== false || stripos($jabatan, 'Staf Muda') !== false) {
        return 3;
    }
    if (stripos($jabatan, 'Staf Pemula') !== false) {
        return 2;
    }
    if (stripos($jabatan, 'Pelaksana') !== false) {
        return 1;
    }
    return 0;
}
session_start();
$year = isset($_SESSION['tahun'])?$_SESSION['tahun']:'';

include_once("dbcon.php");
$pesan='';
if ($_POST['simpan']) {
    $iddep = isset($_POST['dep'])?$_POST['dep']:'';
    $jabs = isset($_POST['idjab'])?$_POST['idjab']:[];
    $soals = isset($_POST['idsoal'])?$_POST['idsoal']:[];

    if (!$iddep || empty($jabs) || empty($soals)) {
        $pesan = "Departemen, Jabatan, dan Soal wajib dipilih !!";
    } else {
		$inserted = 0;
        foreach ($jabs as $idjabatan) {
            $qj = $db->query("SELECT jabatan FROM jabatan2 WHERE idjab='$idjabatan' LIMIT 1");
            if (!$qj || $qj->num_rows == 0) continue;
            $jabatan_nama = $qj->fetch_assoc()['jabatan'];
			$std = getStdByJabatan($jabatan_nama);

            foreach ($soals as $idsoal) {
                $cek = $db->query("SELECT 1 FROM standarpeg2 WHERE idjabatan='$idjabatan' AND iddep='$iddep'
                    AND idsoal='$idsoal' LIMIT 1");
                if ($cek->num_rows > 0) continue;

                $db->query("INSERT INTO standarpeg2 (idjabatan, jabatan, iddep, idsoal, std)
                    VALUES ('$idjabatan','$jabatan_nama','$iddep','$idsoal','$std')");
                $inserted++;
            }
        }
        print '<script language="javascript" type="text/javascript">
            alert("Berhasil menyimpan '.$inserted.' data.");</script>';
        print "<meta http-equiv='refresh' content='0; url=index.php?p=standard_kkj_add'>";
    }
}
?>
<div class='card'><div class='card-header'>INPUT STANDARD KKJ</div>
<div class='card-body'>
	<form method='POST' action='#'>
	<div class="form-group">
		<label>Pilih Soal Dibawah Ini</label>
		<div style="max-height:300px; overflow:auto; border:1px solid #ddd; padding:10px;">
			<?php
			$qSoal = $db->query("SELECT * FROM soal ORDER BY idsoal");
			while ($s = $qSoal->fetch_assoc()) {
            ?>
                <div style="margin-bottom:10px;">
                    <label style="cursor:pointer; display:block;">
                        <input type="checkbox" name="idsoal[]" value="<?= $s['idsoal']; ?>" style="margin-right:8px;" <?= ($s['idtipe'] == 1 ? 'checked' : '') ?>>
                        <strong><?= $s['kompetensi']; ?></strong><br>
                        <small style="display:block; white-space: normal; word-wrap: break-word;
                            overflow-wrap: break-word; max-width: 100%;"><?= $s['deskripsi']; ?>
                        </small>
                    </label>
                </div>
                <hr>
            <?php } ?>
		</div><br>
		<button type="button" class="btn btn-sm btn-info" onclick="checkAll()">Pilih Semua</button>
		<button type="button" class="btn btn-sm btn-secondary" onclick="uncheckAll()">Hapus Semua</button>
	</div>
	<div class="form-group"><label>Departemen*</label>
		<select id="dep" name="dep" class="form-control" onChange="depx(this.value);" required>
			<option>Pilih Departemen</option>
		<?php
		$xx = $db->query("SELECT * FROM departemen2 WHERE departemen != 'semua'");
		while($rx = $xx->fetch_array()){
			print "<option value=\"$rx[iddep]\">$rx[departemen]</option>";
		}
		?>
		</select>
	</div>
	<div class="form-group"><label>Jabatan*</label>
	<div id="jabatan">
		<em class="text-muted">Pilih departemen terlebih dahulu</em>
	</div>
	</div>
	<div class='form-group'>
		<input type='submit' id='simpan' name='simpan' class='btn btn-success' value='Simpan'/>
		<span class='btn btn-warning' onClick="location.href='index.php?p=standard_kkj'">Kembali</span>
	</div>
	</form>
</div>
	<div class='card-footer'>
		<?php 
		print $pesan;
		?>
	</div>
</div>
<br/>
<script>
function depx(a){
	$.ajax({
		url:"checkboxJabatan.php",
		data:"p="+a,
		cache:false,
		type:'POST',
		success:function(datax){
			$("#jabatan").html(datax);
		}
	});
}
function checkAll(){
    document.querySelectorAll("input[name='idsoal[]']").forEach(cb => cb.checked = true);
}
function uncheckAll(){
    document.querySelectorAll("input[name='idsoal[]']").forEach(cb => cb.checked = false);
}
</script>
