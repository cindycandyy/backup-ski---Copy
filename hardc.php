<div class="card" style="box-shadow: 0 0 10px 0 rgba(100, 100, 100, 0.26);">
<div class="card-header"><span style='font-weight:bold;color:red;'>PETUNJUK PENILAIAN HARD COMPETENCY</span></div>
<div class="card-body">
<p style='text-align:justify;'>
<ol style="font-size:10pt;margin-top:-20px;">
<li>Pada penilaian berikut ini, Anda akan dihadapkan dengan beberapa pertanyaan tentang Hard Competency. Hard Competency merupakan <b>Kemampuan dan Pengetahuan Teknis</b> yang dibutuhkan suatu jabatan untuk menunjang kinerjanya</li>
<li>Penilaian Hard Competency PT Petrosida Gresik terdiri dari dua set soal yaitu:</br>
	<ul><li>Soal Product Knowledge (pengetahuan umum mengenai produk – produk PT Petrosida Gresik)</li>
	<li>Soal Sistem Manajemen Perusahaan dan Health Safety Environment (pengetahuan umum mengenai K3 dan Lingkungan Hidup)</li>
	</ul>
</li>
<li>Tugas Anda adalah mengejarkan kedua set soal tersebut dengan memilih jawaban yang tepat pada setiap pertanyaan – pertanyaan yang ada selama durasi waktu yang telah ditentukan yaitu 15 menit setiap set soal</li>
<li>Apabila dalam waktu 15 menit Anda belum selesai mengerjakan sebuah set soal, maka sistem akan dengan sendirinya menyimpan seluruh jawaban yang telah Anda pilih dan memindahkan Anda ke Halaman Utama</li>
<li>Anda harus melakukan <b>Simpan</b> Jawaban setiap kali selesai mengerjakan set soal atau apabila ingin menutup aplikasi dan keluar dari halaman website penilaian Hard Competency saat masih dalam proses mengerjakan set soal.</li>
<li>Durasi waktu akan tetap berjalan saat Anda dengan sengaja maupun tidak sengaja menutup aplikasi atau halaman website penilaian Hard Competency</li>
<li>Urutan pilihan jawaban akan selalu diacak setiap kali Anda dengan sengaja maupun tidak sengaja menutup aplikasi atau halaman website penilaian Hard Competency</li>
<li>Harap  mengerjakan soal sesuai dengan hari, tanggal dan waktu yang telah ditentukan</li>
</ol>
</p>
</div>
</div>
</br>
<?php
include_once("dbcon.php");
session_start();
$qzs = $db->query("SELECT id,mulai_jam,berakhir_jam,jam_awal,jam_akhir,now() AS skrg FROM t_setting_nilai limit 1")->fetch_array();
$mulai = strtotime($qzs['mulai_jam']);
$berakhir= strtotime($qzs['berakhir_jam']);
$jamawal = strtotime($qzs['jam_awal']);
$jamakhir = strtotime($qzs['jam_akhir']);
$skrg = strtotime($qzs['skrg']);

//$datemulai = date('Y-m-d', $qzs['mulai_jam']);
//$dateberakhir = date('Y-m-d', $berakhir);
$timemulai = date('H:i', $jamawal);
$timeberakhir = date('H:i', $jamakhir);
$times=date('H:i', $skrg);
$dates=date('Y-m-d', $skrg);
 
//if(($qzs['mulai_jam']<=$dates)&&($dates<=$qzs['berakhir_jam']) && ($_SESSION['nik']=='TP19417')){
	if(($qzs['mulai_jam']<=$dates)&&($dates<=$qzs['berakhir_jam'])){
	if(($timemulai<=$times)&&($times<=$timeberakhir)){
		
?>
<div class="card" style="box-shadow: 0 0 10px 0 rgba(100, 100, 100, 0.26);">
<div class="card-header"><h4 style='color:red;'>Soal Hard Competency</h4></div>
<div class="card-body table-responsive">
<table id="myTable" width='100%' style='border:1px solid rgb(220,220,220);' class='table table-striped'>
<?php 

$q = $db->query("SELECT p.*,j.jabatan FROM pegawai p left join jabatan j on j.id = p.idjabatan WHERE nik='$_SESSION[nik]'");
if($q){
while($r1 = $q->fetch_array()){
	?>
		<tr>
		<td width="10%"><?php
		if(file_exists("employee/".$r1['nik'].".png")==1){
		?>
		<center><div class="avatar avatar-xxl">
											<img src="employee/<?php print $r1['nik'].'.png';?>" alt="..." class="avatar-img rounded-circle bg-dark">
										</div></center>
		<?php
		}else{
		    print '<img style="width:150px;height:200px;" class="rounded-circle" src="img/user.png" alt="Card image">';
		}
		?>
		</td>
		<td>
		<strong>NIK :</strong> <?php print $r1['nik'];?><strong>&nbsp;&nbsp;&nbsp;Nama :</strong> <?php print $r1['nama']?></br><strong>Jabatan :</strong> <?php print $r1['jabatan']?></br>
		<table>
		<?php
		    $st='<em class="glyphicon glyphicon-times"></em> Belum dinilai</br>';
		    $xx='<em class="glyphicon glyphicon-times"></em> Belum disimpan';
			$tipe= $db->query("SELECT idtipe,tipe FROM tipe_hard order by idtipe");
			$as=1;
			while($rtipe=$tipe->fetch_array()){
				$s= $db->query("SELECT idnilai,periode,proses FROM penilaian_hard WHERE idtipe=$rtipe[idtipe] and nik='$_SESSION[nik]' and periode='$year'")->fetch_array();
								
				if(!empty($s['idnilai'])){
					
					$jmlsoal= $db->query("SELECT count(idnilai) as jml FROM penilaiandetail_hard WHERE idnilai='$s[idnilai]' group by idnilai")->fetch_array();	
					
					if($s['proses']!='disimpan'){
						print "<tr><td>$as. $rtipe[tipe]</td><td><span style='width:200px;' class='btn btn-warning btn-sm' data-toggle=\"modal\" data-target=\"#myModal\" onClick=\"location.href='index.php?p=hardk&periode=$s[periode]&tipe=$rtipe[idtipe]&id=$s[idnilai]';\">LANJUTKAN</span><span class='btn btn-sm'>Terjawab: $jmlsoal[jml]</span></td></tr>";
					}else{
						
						$jmlsoale= $db->query("SELECT count(idsoal) as jml FROM soal_hard WHERE idtipe='$rtipe[idtipe]'")->fetch_array();	
						$jmljawabe= $db->query("SELECT sum(nilai) as jml FROM penilaiandetail_hard ph left join soal_hard sh on sh.idsoal = ph.idsoal WHERE sh.idtipe='$rtipe[idtipe]' and ph.idnilai='$s[idnilai]' group by sh.idtipe")->fetch_array();	
					
						print "<tr><td>$as. $rtipe[tipe]</td><td><span style='width:200px;' class='btn-sm btn btn-primary'>TERSIMPAN</span>&nbsp;<span class='btn btn-sm btn-warning'>Benar : ".($jmljawabe['jml']/5)." Salah : ".($jmlsoale['jml']-($jmljawabe['jml']/5))."</span></td></tr>";
					}
				}else{
					print "<tr><td>$as. $rtipe[tipe]</td><td><span style='width:200px;' class='btn btn-sm btn-success' data-toggle=\"modal\" data-target=\"#myModal\" onClick=\"kerjakan('".$year."','$rtipe[idtipe]')\">KERJAKAN</span></td></tr>";
				}
				$as++;
			}//endwhile
		?></table>
		</td>
		<td>
		</td>
		</tr>
		<?php
	
	}//end while
}//end if
	
?>

</table>
</div>
</div><!--end pengerjaan soal-->
<?php
}//end if time
}//end if tgl
?>
</br>
<div class="modal" id="myModal">
  <div class="modal-dialog">
    <div class="modal-content">
      <!-- Modal body -->
      <div class="modal-body">
       <p><strong></strong></p>
	   <p id="isi">
      </p>
	  </div>
    </div>
  </div>
</div>
<script>
function kerjakan(a,b){
	$.ajax({
		data:'p=kerjakan'+'&periode='+a+"&tipe="+b,
		url:"kerja_hard.php",
		type:'POST',
		dataType:'JSON',
		cache:false,
		beforeSend:function(){
			$("#isi").html("Memuat Data...");
		},
		success:function(datax){
			if(datax.pesan==='berhasil'){
				location.href="index.php?p=hardk&periode="+a+"&tipe="+b+"&id="+datax.id;
			}
		}
	});
}
function simpan(){
	$.ajax({
		url:"simpanSoal_hard.php",
		cache:false,
		success:function(data){
			console.log(data);
		}
	});
	setTimeout(function(){simpan();},8000);
}
simpan();
</script>