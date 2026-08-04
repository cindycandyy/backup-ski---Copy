<?php
$nik = isset($_POST['nik'])?$_POST['nik']:'';
$periode = isset($_POST['periode'])?$_POST['periode']:'';
if($nik){
	include_once("dbcon.php");
	$r = $db->query("SELECT m.penilai,p.nama FROM menilai_ski m left join pegawai2 p on p.nik = m.penilai WHERE m.nikmenilai='$nik' AND m.periode='$periode'")->fetch_array();
	?>
	<select id="pen" name="pen" class='form-control'>
		<?php
			print "<option value='$r[penilai]'>$r[nama] - $r[penilai]</option>";
		?>
	</select>
	<?php
}
?>