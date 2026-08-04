<?php
$act = isset($_POST['act'])?$_POST['act']:'';
if($act==''){
?>
<div class="card">
<div class="card-body">
	<form>
	<div class="form-group">
		<select id="tahun" class="form-control" required>
			<option>Pilih Tahun</option>		
			<option value='2022'>2022</option>
			<option value='2023'>2023</option>
			<option value='2024'>2024</option>
			<option value='2025'>2025</option>
			<option value='2026'>2026</option>
		</select>
	</div>
	<div class="form-group">
		<select id="dep" class="form-control" onChange="depx(this.value);"><option>Pilih Departemen</option>
		<?php
		include_once("dbcon.php");
		$xx = $db->query("SELECT * FROM departemen2 WHERE departemen != 'semua'");
		while($rx = $xx->fetch_array()){
			print "<option value=\"$rx[iddep]\">$rx[departemen]</option>";
		}
		?>
		</select>
	</div>
	<div class="form-group">
	<div id="peg">
		<select class="form-control"><option>Pilih Karyawan</option></select>
		</div>
	</div>
	</form>
</div>
</div>
<span id="tampilx"></span>
<script>
function depx(a){
	$.ajax({
		url:"getDataPegawai.php",
		data:"p="+a,
		cache:false,
		type:'POST',
		success:function(datax){
			$("#peg").html(datax);
		}
	});
}
function carikan(a){
	var dep = $("#dep").val();
	var th = $("#tahun").val();
	var peg = a;
	$.ajax({
		url:"raportAdmin.php",
		data:"act=cari"+"&dep="+dep+"&peg="+peg+"&th="+th,
		cache:false,
		type:'POST',
		success:function(datax){
			$("#tampilx").html(datax);
		}
	});
}
</script>
<?php
}
if($act=='cari'){
	include_once("dbcon.php");
	session_start();
	$tahune=isset($_SESSION['tahun'])?$_SESSION['tahun']:'';
	$dep = isset($_POST['dep'])?$_POST['dep']:'';	
	$nikk=isset($_POST['peg'])?$_POST['peg']:'';
	$th=isset($_POST['th'])?$_POST['th']:'';
	if($nikk=='semua'){
		$qt=$db->query("SELECT p.nik,p.nama,d.departemen,j.jabatan,j.idjab FROM pegawai2 p left join departemen2 d on d.iddep = p.iddep left join jabatan2 j on j.idjab = p.idjabatan where d.iddep='$dep'");
		$a=1;
		while($qp=$qt->fetch_array()){
		?>
			</br><span class='btn btn-sm btn-default' onClick="printDiv('raporte<?php print $a;?>');"><em class='fa fa-print'></em>&nbsp;Cetak </span>
			<div class='card' id="raporte<?php print $a;?>">
			<div class='card-body' style="background-color:white;">
			<center><h4>PENILAIAN AKHIR KINERJA (PAK)</h4>
					<h4>PT PETROSIDA GRESIK PERIODE <?php print $th;?></h4>
			</center>
			<?php
			?>
			<table border='0' class='table'>
				<tr><td>
					<table><tr><td>Nama</td><td>:</td><td><?php print $qp['nama'];?></td></tr>
						<tr><td>NIK</td><td>:</td><td><?php print $qp['nik'];?></td></tr>
						<tr><td>Jabatan</td><td>:</td><td><?php print $qp['jabatan'];?></td></tr>
						<tr><td>Departemen</td><td>:</td><td><?php print $qp['departemen'];?></td></tr>
					</table>
				</td>
				<td><img class='rounded-circle bg-dark' src="employee/<?php print $qp['nik'].'.png';?>" width='150px' height='150px'/></td></tr>
				<table width='100%'>
					<tr style='vertical-align:top;'><td width='60%'>
						<table border=1 width='100%'>
							<tr style="background-color:gray;color:white;"><td style='text-align:center'>NO</td><td style='text-align:center'>RINCIAN TARGET</td><td style='text-align:center'>NILAI</td></tr>
							<tr><td colspan=3><b>Target Kinerja</b></td></tr>
							<?php
							$totski=0;
							$jmlski=0;
							$q=$db->query("SELECT s.idsoal,s.soal,sk.nik FROM standarpeg_ski2 sk left join soal_ski2 s on s.idsoal = sk.idsoal where sk.periode='$th' and s.idtipe=1 and sk.nik='$qp[nik]'");
							$a=1;
							while($r=$q->fetch_array()){
								//cek nilai
								$qq=$db->query("SELECT SUM(penilai) as total_nilai, COUNT(penilai) as jumlah_nilai from proses_penilaian_ski2 s where s.periode='$th' and s.idsoal='$r[idsoal]' and s.nik='$r[nik]'");
								$nil=0;
								$jml=0;
								if($qq && $qq->num_rows > 0){
									$rr=$qq->fetch_array();
									$nil=$rr['total_nilai'];
									$jml=$rr['jumlah_nilai'];
								}
								$nilaiRata = 0;
								if($jml > 0){$nilaiRata = $nil / $jml;}
								print "<tr><td>$a</td><td>$r[soal]</td><td>".@number_format($nilaiRata,2)."</td></tr>";
								$a++;
								$totski=$totski+$nilaiRata;
							}
							$jmlski=$jmlski+$a-1;
							?>
							<tr><td colspan='3'><b>Target Wajib</b></td></tr>
							<?php
							$qz=$db->query("SELECT s.idsoal,s.soal,sk.nik FROM standarpeg_ski2 sk left join soal_ski2 s on s.idsoal = sk.idsoal where sk.periode='$th' and s.idtipe=2 and sk.nik='$qp[nik]'");
							$a=1;
							while($rz=$qz->fetch_array()){
								//cek nilai
								$qs=$db->query("SELECT SUM(penilai) as total_nilai, COUNT(penilai) as jumlah_nilai from proses_penilaian_ski2 s where s.periode='$th' and s.idsoal='$rz[idsoal]' and s.nik='$rz[nik]'");
								$nils=0;
								$jmls=0;
								if($qs && $qs->num_rows > 0){
									$rs=$qs->fetch_array();
									$nils=$rs['total_nilai'];
									$jmls=$rs['jumlah_nilai'];
								}
								$nilaiRata = 0;
								if($jmls > 0){$nilaiRata = $nils / $jmls;}
								print "<tr><td>$a</td><td>$rz[soal]</td><td>".@number_format($nilaiRata,2)."</td></tr>";
								$a++;
								$totski=$totski+$nilaiRata;
							}
							$jmlski=$jmlski+$a-1;
							?>
						</table>
					</td></tr>
					<tr><td width='40%'>
						<table border=1 width='100%'>
							<tr style="background-color:gray;color:white;"><td style='text-align:center'>NO</td><td style='text-align:center'>RINCIAN KOMPETENSI</td><td style='text-align:center'>NILAI</td></tr>
							<tr><td colspan=3><b>Kompetensi Inti</b></td></tr>
							<?php
							include_once("dbcon.php");
							include_once("filterOutlier.php");
							$q=$db->query("SELECT s.idsoal,s.kompetensi,sk.idjabatan FROM standarpeg2 sk left join soal s on s.idsoal = sk.idsoal where s.idtipe=1 and sk.idjabatan='$qp[idjab]'");
							$a=1;
							$jmlkkj=0;
							$totalkkj=0;
							while($rr=$q->fetch_array()){
								//cek nilai
								$qq=$db->query("SELECT std,penilai1,penilai2,penilai3,penilai4,penilai5,penilai6,penilai7,penilai8 from proses_penilaian2 s where s.periode='$th' and s.idsoal='$rr[idsoal]' and s.nik='$qp[nik]'");
								$kkj=0;
								if($qq && $qq->num_rows > 0){
									$rsx=$qq->fetch_array();
									$nilaiPenilai = [
										$rsx['penilai1'], $rsx['penilai2'], $rsx['penilai3'], 
										$rsx['penilai4'], $rsx['penilai5'], $rsx['penilai6'], 
										$rsx['penilai7'], $rsx['penilai8']
									];
									$rerata = hitungRataTanpaOutlier($nilaiPenilai);
									$nilaiKKJ = ($rsx['std'] > 0) ? min(4, ($rerata / $rsx['std']) * 4) : 0;
									$kkj=$nilaiKKJ;
								}
								if($kkj!=0){
									print "<tr><td>$a</td><td>$rr[kompetensi]</td><td>".@number_format($kkj,2)."</td></tr>";
									$a++;
									$totalkkj=$totalkkj+$kkj;
								}
							}
							$jmlkkj=$jmlkkj+$a-1;			
							?>
							<tr><td colspan='3'><b>Kompetensi Peran</b></td></tr>
							<?php
							$qz=$db->query("SELECT s.idsoal,s.kompetensi,sk.idjabatan FROM standarpeg2 sk left join soal s on s.idsoal = sk.idsoal where s.idtipe=2 and sk.idjabatan='$qp[idjab]'");
							$a=1;
							while($rz=$qz->fetch_array()){
								//cek nilai
								$qs=$db->query("SELECT std,penilai1,penilai2,penilai3,penilai4,penilai5,penilai6,penilai7,penilai8 from proses_penilaian2 s where s.periode='$th' and s.idsoal='$rz[idsoal]' and s.nik='$qp[nik]'");
								$kkj=0;
								if($qs && $qs->num_rows > 0){
									$rs=$qs->fetch_array();
									$nilaiPenilai = [
										$rs['penilai1'], $rs['penilai2'], $rs['penilai3'], 
										$rs['penilai4'], $rs['penilai5'], $rs['penilai6'], 
										$rs['penilai7'], $rs['penilai8']
									];
									$rerata = hitungRataTanpaOutlier($nilaiPenilai);
									$nilaiKKJ = ($rs['std'] > 0) ? min(4, ($rerata / $rs['std']) * 4) : 0;
									$kkj=$nilaiKKJ;
								}
								if($kkj!=0){
									print "<tr><td>$a</td><td>$rz[kompetensi]</td><td>".@number_format($kkj,2)."</td></tr>";
									$a++;
									$totalkkj=$totalkkj+$kkj;				
								}
							}
							$jmlkkj=$jmlkkj+$a-1;
							?>
							<tr><td colspan='3'><b>Kompetensi Pendukung</b></td></tr>
							<?php
							$qz=$db->query("SELECT s.idsoal,s.kompetensi,sk.idjabatan FROM standarpeg2 sk left join soal s on s.idsoal = sk.idsoal where s.idtipe=3 and sk.idjabatan='$qp[idjab]'");
							$a=1;
							while($rz=$qz->fetch_array()){
								//cek nilai
								$qs=$db->query("SELECT std,penilai1,penilai2,penilai3,penilai4,penilai5,penilai6,penilai7,penilai8 from proses_penilaian2 s where s.periode='$th' and s.idsoal='$rz[idsoal]' and s.nik='$qp[nik]'");
								$kkj=0;
								if($qs && $qs->num_rows > 0){
									$rs=$qs->fetch_array();
									$nilaiPenilai = [
										$rs['penilai1'], $rs['penilai2'], $rs['penilai3'], 
										$rs['penilai4'], $rs['penilai5'], $rs['penilai6'], 
										$rs['penilai7'], $rs['penilai8']
									];
									$rerata = hitungRataTanpaOutlier($nilaiPenilai);
									$nilaiKKJ = ($rs['std'] > 0) ? min(4, ($rerata / $rs['std']) * 4) : 0;
									$kkj=$nilaiKKJ;
								}
								if($kkj!=0){
									print "<tr><td>$a</td><td>$rz[kompetensi]</td><td>".@number_format($kkj,2)."</td></tr>";
									$a++;
									$totalkkj=$totalkkj+$kkj;
								}
							}
							$jmlkkj=$jmlkkj+$a-1;
							?>
							<tr><td colspan='3'><b>Hard Competency</b></td></tr>
							<?php
							$qz=$db->query("SELECT th.tipe,th.idtipe FROM penilaian_hard p left join tipe_hard th on th.idtipe = p.idtipe where p.periode='$th' and p.nik='$qp[nik]' group by th.idtipe");
							$a=1;
							$jmlhard=0;
							$tothard=0;
							while($rz=$qz->fetch_array()){
								//cek nilai
								$qs=$db->query("SELECT sum(ph.nilai) as jml,if(sum(ph.nilai)/100*4>4,4,sum(ph.nilai)/100*4) as hard from penilaiandetail_hard ph left join penilaian_hard p on p.idnilai = ph.idnilai where p.periode='$th' and p.idtipe='$rz[idtipe]' and p.nik = '$qp[nik]' group by p.idtipe,p.nik");
								$nils=0;
								$jmls=0;
								if($qs && $qs->num_rows >0){
									$rs=$qs->fetch_array();
									$nil=$rs['hard'];
								}
								print "<tr><td>$a</td><td>$rz[tipe]</td><td>".@number_format($nil,2)."</td></tr>";
								$a++;
								$tothard=$tothard+$nil;
							}
							$jmlhard=$jmlhard+$a-1;
							?>
						</table>
					</td></tr>
					<tr style='vertical-align:top;'>
					<td>
						<table border=1 width='100%'>
						<tr><td><b>Total</td><td><?php print $totski;?></td></tr>
						<tr><td><b>Rata-rata</td><td><?php print ($jmlski>0) ? @number_format($totski/$jmlski,2):0;?></td></tr>
						<tr><td><b>Nilai Prestasi Pencapaian Target Bobot = ( 70% x Rata-Rata)</td>
							<td><?php print ($jmlski>0)?@number_format(0.7*($totski/$jmlski),2):0;?></td>
						</tr>
						<tr><td>&nbsp;</td><td></td></tr>
						<tr><td>&nbsp;</td><td></td></tr>
						</table>
					</td>
					<td>
						<table border=1 width='100%'>
						<tr><td><b>Total</td><td><?php print @number_format(($totalkkj+$tothard),2);?></td></tr>
						<tr><td><b>Rata-rata</td><td><?php print (($jmlkkj+$jmlhard)>0)?@number_format(($totalkkj+$tothard)/($jmlkkj+$jmlhard),2):0;?></td></tr>
						<tr><td><b>Soft Competencies (Bobot 20%)</td><td><?php print ($jmlkkj>0)?@number_format(0.2*($totalkkj/$jmlkkj),2):0;?></td></tr>
						<tr><td><b>Hard Competencies (Bobot 10%)</td><td><?php print ($jmlhard>0)?@number_format(0.1*($tothard/$jmlhard),2):0;?></td></tr>
						<tr><td><b>Nilai Prestasi Pencapaian Kompetensi Bobot = ( 30% x Rata-Rata)</td><td><?php print (($jmlkkj+$jmlhard)>0)?@number_format(0.3*($totalkkj+$tothard)/($jmlkkj+$jmlhard),2):0;?></td></tr>
						</table>
					</td>
					</tr>
					<tr><td colspan=2>
						<table width='100%' border=1><tr><td><b>Nilai PAK = Nilai Prestasi Pencapaian Target + Nilai Prestasi Pencapaian Kompetensi</b> : 
						<?php 
						$hasilakhir=0;
						$hasilakhir=(($jmlski>0)?@number_format(0.7*($totski/$jmlski),2):0)+(($jmlkkj>0)?@number_format(0.2*($totalkkj/$jmlkkj),2):0)+(($jmlhard>0)?@number_format(0.1*($tothard/$jmlhard),2):0);
						switch($hasilakhir){
							case $hasilakhir <=2.8:
							$abjad='<span class="badge badge-danger">(D) Kurang<span>';
							break;
							case $hasilakhir >2.8 && $hasilakhir <=3.2:
							$abjad='<span class="badge badge-warning">(C) Sedang</span>';
							break;
							case $hasilakhir >3.2 && $hasilakhir <=3.6:
							$abjad='<span class="badge badge-primary">(B) Baik</span>';
							break;
							case $hasilakhir >3.6 && $hasilakhir <=4.0:
							$abjad='<span class="badge badge-success">(A) Sangat Baik</span>';
							break;
						}
						print '<b>'.$hasilakhir.'</b> '.$abjad;
						?> </td></tr></table>
					</td></tr>
				</table>
			</table>
			<p>
			Keterangan<br/>
			1.	PAK adalah penilaian akhir terhadap pencapaian target dan kompetensi yang disepakati dalam Sasaran Kinerja Individu.<br/>
			2.	Pemberian nilai didasarkan atas kriteria penilaian yang telah disepakati pada saat penetapan Sasaran Kinerja Individu.<br/>
			3.	Diskripsi Nilai PAK :	<br/>
				Nilai PAK : > 3,6 - 4,0	Huruf : A : Sangat Baik<br/>
				Nilai PAK : > 3,2 - 3,6	Huruf : B : Baik<br/>		
				Nilai PAK : > 2,8 - 3,2	Huruf : C : Sedang<br/>
				Nilai PAK : < 2,8		Huruf : D : Kurang<br/>	
			</p>
			</div></div>
			<script>
			function printDiv(divName) {
				var printContents = document.getElementById(divName).innerHTML;
				var originalContents = document.body.innerHTML;
				document.body.innerHTML = printContents;
				window.print();
				document.body.innerHTML = originalContents;
			}
			</script>
			<?php
		}//end while
	}else{
	?>
</br><span class='btn btn-sm btn-default' onClick="printDiv('raporte');"><em class='fa fa-print'></em>&nbsp;Cetak </span>
<div class='card' id="raporte">
<div class='card-body' style="background-color:white;">
<center><h4>PENILAIAN AKHIR KINERJA (PAK)</h4>
		<h4>PT PETROSIDA GRESIK PERIODE <?php print $th;?></h4>
</center>
<?php
$qp=$db->query("SELECT p.nik,p.nama,d.departemen,j.jabatan,j.idjab FROM pegawai2 p left join departemen2 d on d.iddep = p.iddep left join jabatan2 j on j.idjab = p.idjabatan where p.nik='$nikk'")->fetch_array();	
?>
<table border=0 class='table'>
	<tr><td>
		<table><tr><td>Nama :</td><td><?php print $qp['nama'];?></td></tr>
		<tr><td>NIK :</td><td><?php print $qp['nik'];?></td></tr>
		<tr><td>Jabatan :</td><td><?php print $qp['jabatan'];?></td></tr>
		<tr><td>Departemen :</td><td><?php print $qp['departemen'];?></td></tr>
		</table>
	</td><td><img class='rounded-circle bg-dark' src="employee/<?php print $qp['nik'].'.png';?>" width='150px' height='150px'/></td></tr>
	<table width='100%'>
		<tr style='vertical-align:top;'>
			<td width='60%'>
			<table border=1 width='100%'>
				<tr style="background-color:gray;color:white;"><td style='text-align:center'>NO</td><td style='text-align:center'>RINCIAN TARGET</td><td style='text-align:center'>NILAI</td></tr>
				<tr><td colspan=3><b>Target Kinerja</b></td></tr>
				<?php
				$totski=0;
				$jmlski=0;
				$q=$db->query("SELECT s.idsoal,s.soal,sk.nik FROM standarpeg_ski2 sk left join soal_ski2 s on s.idsoal = sk.idsoal where sk.periode='$th' and s.idtipe=1 and sk.nik='$nikk'");
				$a=1;
				while($r=$q->fetch_array()){
					//cek nilai
					$qq=$db->query("SELECT SUM(penilai) as total_nilai, COUNT(penilai) as jumlah_nilai from proses_penilaian_ski2 s where s.periode='$th' and s.idsoal='$r[idsoal]' and s.nik='$r[nik]'");
					$nil=0;
					$jml=0;
					if($qq && $qq->num_rows > 0){
						$rr=$qq->fetch_array();
						$nil=$rr['total_nilai'];
						$jml=$rr['jumlah_nilai'];
					}
					$nilaiRata = 0;
					if($jml > 0){$nilaiRata = $nil / $jml;}
					print "<tr><td>$a</td><td>$r[soal]</td><td>".@number_format($nilaiRata,2)."</td></tr>";
					$a++;
					$totski=$totski+$nilaiRata;
				}
				$jmlski=$jmlski+$a-1;
				?>
				<tr><td colspan='3'><b>Target Wajib</b></td></tr>
				<?php
				$qz=$db->query("SELECT s.idsoal,s.soal,sk.nik FROM standarpeg_ski2 sk left join soal_ski2 s on s.idsoal = sk.idsoal where sk.periode='$th' and s.idtipe=2 and sk.nik='$nikk'");
				$a=1;
				while($rz=$qz->fetch_array()){
					//cek nilai
					$qs=$db->query("SELECT SUM(penilai) as total_nilai, COUNT(penilai) as jumlah_nilai from proses_penilaian_ski2 s where s.periode='$th' and s.idsoal='$rz[idsoal]' and s.nik='$rz[nik]'");
					$nils=0;
					$jmls=0;
					if($qs && $qs->num_rows > 0){
						$rs=$qs->fetch_array();
						$nils=$rs['total_nilai'];
						$jmls=$rs['jumlah_nilai'];
					}
					$nilaiRata = 0;
					if($jmls > 0){$nilaiRata = $nils / $jmls;}
					print "<tr><td>$a</td><td>$rz[soal]</td><td>".@number_format($nilaiRata,2)."</td></tr>";
					$a++;
					$totski=$totski+$nilaiRata;
				}
				$jmlski=$jmlski+$a-1;
				?>
			</table>
			</td>
			<td width='40%'>
			<table border=1 width='100%'>
				<tr style="background-color:gray;color:white;"><td style='text-align:center'>NO</td><td style='text-align:center'>RINCIAN KOMPETENSI</td><td style='text-align:center'>NILAI</td></tr>
				<tr><td colspan=3><b>Kompetensi Inti</b></td></tr>
				<?php
				include_once("dbcon.php");
				include_once("filterOutlier.php");
				$q=$db->query("SELECT s.idsoal,s.kompetensi,sk.idjabatan FROM standarpeg2 sk left join soal s on s.idsoal = sk.idsoal where s.idtipe=1 and sk.idjabatan='$qp[idjab]'");
				$a=1;
				$jmlkkj=0;
				$totalkkj=0;
				while($rr=$q->fetch_array()){
					//cek nilai
					$qq=$db->query("SELECT std,penilai1,penilai2,penilai3,penilai4,penilai5,penilai6,penilai7,penilai8 from proses_penilaian2 s where s.periode='$th' and s.idsoal='$rr[idsoal]' and s.nik='$qp[nik]'");
					$kkj=0;
					if($qq && $qq->num_rows > 0){
						$rsx=$qq->fetch_array();
						$nilaiPenilai = [
							$rsx['penilai1'], $rsx['penilai2'], $rsx['penilai3'], $rsx['penilai4'], 
							$rsx['penilai5'], $rsx['penilai6'], $rsx['penilai7'], $rsx['penilai8']
						];
						$rerata = hitungRataTanpaOutlier($nilaiPenilai);
						$nilaiKKJ = ($rsx['std'] > 0) ? min(4, ($rerata / $rsx['std']) * 4) : 0;
						$kkj=$nilaiKKJ;
					}
					if($kkj!=0){
						print "<tr><td>$a</td><td>$rr[kompetensi]</td><td>".@number_format($kkj,2)."</td></tr>";
						$a++;
						$totalkkj=$totalkkj+$kkj;
					}
				}
				$jmlkkj=$jmlkkj+$a-1;			
				?>
				<tr><td colspan='3'><b>Kompetensi Peran</b></td></tr>
				<?php
				$qz=$db->query("SELECT s.idsoal,s.kompetensi,sk.idjabatan FROM standarpeg2 sk left join soal s on s.idsoal = sk.idsoal where s.idtipe=2 and sk.idjabatan='$qp[idjab]'");
				$a=1;
				while($rz=$qz->fetch_array()){
					//cek nilai
					$qs=$db->query("SELECT std,penilai1,penilai2,penilai3,penilai4,penilai5,penilai6,penilai7,penilai8 from proses_penilaian2 s where s.periode ='$th' and s.idsoal='$rz[idsoal]' and s.nik='$qp[nik]'");
					$kkj=0;
					if($qs && $qs->num_rows > 0){
						$rs=$qs->fetch_array();
						$nilaiPenilai = [
							$rs['penilai1'], $rs['penilai2'], $rs['penilai3'], $rs['penilai4'], 
							$rs['penilai5'], $rs['penilai6'], $rs['penilai7'], $rs['penilai8']
						];
						$rerata = hitungRataTanpaOutlier($nilaiPenilai);
						$nilaiKKJ = ($rs['std'] > 0) ? min(4, ($rerata / $rs['std']) * 4) : 0;
						$kkj=$nilaiKKJ;
					}
					if($kkj!=0){
						print "<tr><td>$a</td><td>$rz[kompetensi]</td><td>".@number_format($kkj,2)."</td></tr>";
						$a++;
						$totalkkj=$totalkkj+$kkj;				
					}
				}
				$jmlkkj=$jmlkkj+$a-1;
				?>
				<tr><td colspan='3'><b>Kompetensi Pendukung</b></td></tr>
				<?php
				$qz=$db->query("SELECT s.idsoal,s.kompetensi,sk.idjabatan FROM standarpeg2 sk left join soal s on s.idsoal = sk.idsoal where s.idtipe=3 and sk.idjabatan='$qp[idjab]'");
				$a=1;
				while($rz=$qz->fetch_array()){
					//cek nilai
					$qs=$db->query("SELECT std,penilai1,penilai2,penilai3,penilai4,penilai5,penilai6,penilai7,penilai8 from proses_penilaian2 s where s.periode ='$th' and s.idsoal='$rz[idsoal]' and s.nik='$qp[nik]'");
					$kkj=0;
					if($qs && $qs->num_rows > 0){
						$rs=$qs->fetch_array();
						$nilaiPenilai = [
							$rs['penilai1'], $rs['penilai2'], $rs['penilai3'], $rs['penilai4'], 
							$rs['penilai5'], $rs['penilai6'], $rs['penilai7'], $rs['penilai8']
						];
						$rerata = hitungRataTanpaOutlier($nilaiPenilai);
						$nilaiKKJ = ($rs['std'] > 0) ? min(4, ($rerata / $rs['std']) * 4) : 0;
						$kkj=$nilaiKKJ;
					}
					if($kkj!=0){
						print "<tr><td>$a</td><td>$rz[kompetensi]</td><td>".@number_format($kkj,2)."</td></tr>";
						$a++;
						$totalkkj=$totalkkj+$kkj;
					}
				}
				$jmlkkj=$jmlkkj+$a-1;
				?>
				<tr><td colspan='3'><b>Hard Competency</b></td></tr>
				<?php
				$qz=$db->query("SELECT th.tipe,th.idtipe FROM penilaian_hard p left join tipe_hard th on th.idtipe = p.idtipe where p.periode='$th' and p.nik='$qp[nik]' group by th.idtipe");
				$a=1;
				$jmlhard=0;
				$tothard=0;
				while($rz=$qz->fetch_array()){
					//cek nilai
					$qs=$db->query("SELECT sum(ph.nilai) as jml,if(sum(ph.nilai)/100*4>4,4,sum(ph.nilai)/100*4) as hard from penilaiandetail_hard ph left join penilaian_hard p on p.idnilai = ph.idnilai where p.periode='$th' and p.idtipe='$rz[idtipe]' and p.nik = '$qp[nik]' group by p.idtipe,p.nik");
					$nils=0;
					$jmls=0;
					if($qs && $qs->num_rows > 0){
						$rs=$qs->fetch_array();
						$nil=$rs['hard'];
					}
					print "<tr><td>$a</td><td>$rz[tipe]</td><td>".@number_format($nil,2)."</td></tr>";
					$a++;
					$tothard=$tothard+$nil;
				}
				$jmlhard=$jmlhard+$a-1;
				?>
			</table>
			</td>
		</tr>
		<tr style='vertical-align:top;'>
		<td>
			<table border=1 width='100%'>
			<tr><td><b>Total</td>
				<td><?php print $totski;?></td></tr>
			<tr><td><b>Rata-rata</td>
				<td><?php print ($jmlski>0) ? @number_format($totski/$jmlski,2):0;?></td></tr>
			<tr><td><b>Nilai Prestasi Pencapaian Target Bobot = ( 70% x Rata-Rata)</td>
				<td><?php print ($jmlski>0) ? @number_format(0.7*($totski/$jmlski),2):0;?></td></tr>
			<tr><td>&nbsp;</td><td></td></tr>
			<tr><td>&nbsp;</td><td></td></tr>
			</table>
		</td>
		<td>
		<table border=1 width='100%'>
		<tr><td><b>Total</td>
			<td><?php print @number_format(($totalkkj+$tothard),2);?></td></tr>
		<tr><td><b>Rata-rata</td>
			<td><?php print (($jmlkkj+$jmlhard)>0)?@number_format(($totalkkj+$tothard)/($jmlkkj+$jmlhard),2):0;?></td></tr>
		<tr><td><b>Soft Competencies (Bobot 20%)</td>
			<td><?php print ($jmlkkj>0)?@number_format(0.2*($totalkkj/$jmlkkj),2):0;?></td></tr>
		<tr><td><b>Hard Competencies (Bobot 10%)</td>
			<td><?php print ($jmlhard>0)?@number_format(0.1*($tothard/$jmlhard),2):0;?></td></tr>
		<tr><td><b>Nilai Prestasi Pencapaian Kompetensi Bobot = ( 30% x Rata-Rata)</td>
			<td><?php print (($jmlkkj+$jmlhard)>0)?@number_format(0.3*($totalkkj+$tothard)/($jmlkkj+$jmlhard),2):0;?></td></tr>
		</table>
		</td>
		</tr>
		<tr>
		<td colspan=2>
			<table width='100%' border=1><tr><td><b>Nilai PAK = Nilai Prestasi Pencapaian Target + Nilai Prestasi Pencapaian Kompetensi</b> : 
			<?php 
			$hasilakhir=0;
			$hasilakhir=(($jmlski>0)?@number_format(0.7*($totski/$jmlski),2):0)+(($jmlkkj>0)?@number_format(0.2*($totalkkj/$jmlkkj),2):0)+(($jmlhard>0)?@number_format(0.1*($tothard/$jmlhard),2):0);
			switch($hasilakhir){
				case $hasilakhir <=2.8:
				$abjad='<span class="badge badge-danger">(D) Kurang<span>';
				break;
				case $hasilakhir >2.8 && $hasilakhir <=3.2:
				$abjad='<span class="badge badge-warning">(C) Sedang</span>';
				break;
				case $hasilakhir >3.2 && $hasilakhir <=3.6:
				$abjad='<span class="badge badge-primary">(B) Baik</span>';
				break;
				case $hasilakhir >3.6 && $hasilakhir <=4.0:
				$abjad='<span class="badge badge-success">(A) Sangat Baik</span>';
				break;
			}
			print '<b>'.$hasilakhir.'</b> '.$abjad;
			?> </td></tr></table>
		</td></tr>
	</table>
</table>
<p>
Keterangan<br/>
1.	PAK adalah penilaian akhir terhadap pencapaian target dan kompetensi yang disepakati dalam Sasaran Kinerja Individu.<br/>
2.	Pemberian nilai didasarkan atas kriteria penilaian yang telah disepakati pada saat penetapan Sasaran Kinerja Individu.<br/>
3.	Diskripsi Nilai PAK :	<br/>
	Nilai PAK : > 3,6 - 4,0	Huruf : A : Sangat Baik<br/>
	Nilai PAK : > 3,2 - 3,6	Huruf : B : Baik<br/>		
	Nilai PAK : > 2,8 - 3,2	Huruf : C : Sedang<br/>
	Nilai PAK : < 2,8		Huruf : D : Kurang	
</p>
</div></div>
<script>
function printDiv(divName) {
	var printContents = document.getElementById(divName).innerHTML;
	var originalContents = document.body.innerHTML;
	document.body.innerHTML = printContents;
	window.print();
	document.body.innerHTML = originalContents;
}
</script>
<?php
}//else semua
}
?>