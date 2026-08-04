<?php
$pesan='';
if($_POST['simpan']){
	$kat = isset($_POST['kategori'])?$_POST['kategori']:'';
	if($kat){
		include_once("dbcon.php");
		$q = $db->query("INSERT INTO tipe_hard SET tipe='$kat'");
		if($q){
			print '<script language="javascript" type="text/javascript">
                alert("Berhasil disimpan.");</script>';
            print "<meta http-equiv='refresh' content='0; url=index.php?p=soal_tipe_hard'>";
		}else{
			$pesan = "Pesan : Gagal disimpan. Error: " . $db->error;
		}
	}
}
?>
<div class='card'>
    <div class='card-header'>INPUT KATEGORI HARD COMPETENCY</div>
    <div class='card-body'>
        <form method='POST' action='#'>
            <div class='form-group'><label>Kategori</label>
                <input id='kategori' name='kategori' class='form-control' value='' />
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