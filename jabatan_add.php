<?php
include_once("dbcon.php");

$pesan='';
if($_POST['simpan']){
	$dep = isset($_POST['dep'])?$_POST['dep']:'';
	$idjab = isset($_POST['idjab'])?$_POST['idjab']:'';
	$jabatan = isset($_POST['jabatan'])?$_POST['jabatan']:'';
	$posjab = isset($_POST['posjab'])?$_POST['posjab']:'';
	$bagian = isset($_POST['bagian'])?$_POST['bagian']:'';
	if($idjab!='' && $jabatan!=''){
        $cek = $db->query("SELECT * FROM jabatan2 WHERE idjab='$idjab' OR jabatan='$jabatan'")->num_rows;
		if($cek > 0){
            $pesan = "Kode jabatan atau nama jabatan sudah ada!";
		} else {
            $q = $db->query("INSERT INTO jabatan2 SET idjab='$idjab',iddep='$dep',jabatan='$jabatan',jabat='$posjab',bagian='$bagian'");
            if($q){
                print '<script language="javascript" type="text/javascript">
                alert("Berhasil disimpan.");</script>';
                print "<meta http-equiv='refresh' content='0; url=index.php?p=jabatan_add'>";
            }else{
                $pesan = "Pesan : Gagal disimpan. Error: " . $db->error;
            }
        }
	}
}
?>
<div class='card'><div class='card-header'>TAMBAH MASTER JABATAN</div>
<div class='card-body'>
<form method='POST' action='#'>
    <div class='form-group'><label>Departemen*</label>
        <select id='dep' name='dep' class='form-control' onchange="updateFields()" required >
            <option value=''>Pilih Departemen</option>
            <?php
            $q = $db->query("SELECT * FROM departemen2 order by iddep");
            while($r = $q->fetch_assoc()){
                print "<option value='$r[iddep]'>$r[departemen]</option>";
            }
            ?>
        </select>
    </div>
    <div class='form-group'>
        <label>Bagian*</label>
        <input id='bagian' name='bagian' placeholder='Bagian' class='form-control' type='text' required />
    </div>
    <div class='form-group'>
        <label>Kode Jabatan*</label>
        <input id='idjab' name='idjab' placeholder='Kode Jabatan' class='form-control' type='text' required />
    </div>
    <div class='form-group'>
        <label>Jabatan*</label>
        <input id='jabatan' name='jabatan' placeholder='Nama Jabatan' class='form-control' type='text' required />
    </div>
    <div class='form-group'>
        <label>Posisi*</label>
        <select id='posjab' name='posjab' class='form-control' required >
            <option value=''>Pilih Posisi</option>
            <option value='Direktur'>Direktur</option>
            <option value='Manager'>Manager</option>
            <option value='Kabag'>Kabag</option>
            <option value='Kasi'>Kasi</option>
            <option value='Karu'>Karu</option>
            <option value='Pelaksana'>Pelaksana</option>
        </select>
    </div>
    <div class='form-group'>
        <input type='submit' id='simpan' name='simpan' class='btn btn-success' value='Simpan'/>
        <span class='btn btn-warning' onClick="location.href='index.php?p=jabatan'">Kembali</span>
    </div>
</form></div>
<div class='card-footer'><?php 
print $pesan;
?></div>
</div>
<script>
    function updateFields() {
        const select = document.getElementById('dep');
        const selectedOption = select.options[select.selectedIndex];
        
        const kodeJab = selectedOption.value;
        if(kodeJab!=''){
            document.getElementById('idjab').value = kodeJab + ".";
        }else {
            document.getElementById('idjab').value = "";
        }
    }
</script>
