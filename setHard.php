<?php
include_once("dbcon.php");
$tglmulai=$_POST['tglmulai'];
$simpan=$_POST['simpan'];
$tglberakhir=$_POST['tglberakhir'];
$jammulai=$_POST['jammulai'];
$jamberakhir=$_POST['jamberakhir'];
$tgljammulai=$tglmulai.' '.$jammulai.':00';
$tglberakhirjam=$tglberakhir.' '.$jamberakhir.':00';
if($simpan=='Ubah'){
	//print "UPDATE FROM t_setting_nilai SET mulai_jam='$tgljammulai',berakhir_jam='$tglberakhirjam'";
	$q = $db->query("UPDATE t_setting_nilai SET mulai_jam='$tgljammulai',berakhir_jam='$tglberakhirjam',jam_awal='$jammulai',jam_akhir='$jamberakhir'");
}
$s = $db->query("SELECT * FROM t_setting_nilai limit 1")->fetch_array();

$mulai = strtotime($s['mulai_jam']);
$berakhir = strtotime($s['berakhir_jam']);
$jamawal = strtotime($s['jam_awal']);
$jamakhir = strtotime($s['jam_akhir']);
$datemulai = date('Y-m-d', $mulai);
$dateberakhir = date('Y-m-d', $berakhir);
$timemulai = date('H:i', $jamawal);
$timeberakhir = date('H:i', $jamakhir);
?>
<div class="card">
<form action="" METHOD="POST">
<div class="card-header"><h3>Seting Pengerjaan Hard Competency</h3></div>
<div class="card-body">
	<div class='form-group'>
	<label>Mulai Pengerjaan</label>
	<input type="date" id="tglmulai" name="tglmulai" class="form-control" value="<?php print $datemulai;?>"/>
	<input type="time" id="jammulai" name="jammulai" class="form-control" value="<?php print $timemulai;?>"/>
	</div>
	<div class='form-group'>
	<label>Berakhir Pengerjaan</label>
	<input type="date" id="tglberakhir" name="tglberakhir" class="form-control" value="<?php print $dateberakhir;?>"/>
	<input type="time" id="jamberakhir" name="jamberakhir" class="form-control" value="<?php print $timeberakhir;?>"/>
	</div>
	<div class='form-group'>
	<input type="submit" id="simpan" name="simpan" class="btn btn-sm btn-success" value="Ubah"/>
	</div>
	</div>
</form>