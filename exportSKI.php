<?php
$dep = isset($_GET['dep'])?$_GET['dep']:'';
$periode = isset($_GET['periode'])?$_GET['periode']:'';
if($dep){
	header("Content-type: application/vnd-ms-excel");
	header("Content-Disposition: attachment; filename=exportSKI.xls");
		?>
	<table id="myTable" width='100%' border=1 class='table table-striped'>
		<thead><tr><th>NIK</th><th>Nama</th><th>Jabatan</th><th>Departemen</th><th>Jml Soal</th><th>File Terupload</th><th>%</th></tr></thead><tbody>
	<?php 
	include_once("dbcon.php");
	session_start();
	$q = $db->query("SELECT p.nik,p.nama,d.departemen,j.jabatan,IFNULL(stki.jmlsoal,0) as jmlsoal,IFNULL(ski.jmlski,0) as jmlski FROM pegawai2 p left join jabatan2 j on j.idjab = p.idjabatan left join departemen2 d on d.iddep = p.iddep left join (select count(sk.idsoal) as jmlsoal,sk.nik from standarpeg_ski2 sk left join soal_ski2 s on s.idsoal = sk.idsoal where s.idtipe='1' and sk.periode = '$periode' group by sk.nik) stki on stki.nik = p.nik left join (select count(file_upload) as jmlski,nik from jawab_ski_pegawai where period='$periode' and fileke=1 group by nik) ski on ski.nik = stki.nik where d.iddep = '$dep' order by d.iddep asc");
	if($q){
	//tampilkan all pegawai
	while($r1 = $q->fetch_array()){
	?>
		<tr>
			<td><?php print $r1['nik'];?></td><td><?php print $r1['nama'];?></td><td><?php print $r1['jabatan'];?></td><td><?php print $r1['departemen'];?></td>
			<td><?php print $r1['jmlsoal'];?></td>
			<td><?php print $r1['jmlski'];?></td>
			<?php 
			if(number_format(($r1['jmlski']/$r1['jmlsoal'])*100,0)>100){
				$prosent =100;
			}else{
				$prosent=number_format(($r1['jmlski']/$r1['jmlsoal'])*100,0);
			}
			?>
			<td><?php print $prosent;?></td>
		</tr>
		<?php
		}//end while
	}//end if
	?>
	</tbody>
	</table>
<?php
}
?>