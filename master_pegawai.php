<?php
$dep = isset($_POST['departemen'])?$_POST['departemen']:'';
if($dep){
	include_once("dbcon.php");
		$q = $db->query("SELECT * FROM pegawai WHERE iddep='$dep'");
	?>
	 	    <select id="kar" class='form-control' onChange="penilai(this.value)">
				<option value=''>Pilih Karyawan</option>
		
	<?php
	while($r =$q->fetch_array()){
		print "<option value='$r[nik]'>$r[nama]- $r[nik]</option>";
		}
	?>
	    </select>
		
	<?php
}
?>