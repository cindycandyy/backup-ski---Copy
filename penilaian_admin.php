<?php
$dep = isset($_POST['departemen'])?$_POST['departemen']:'';
$periode = isset($_POST['periode'])?$_POST['periode']:'';
if($dep){
?>
	<table id="myTable" width='100%' style='border:1px solid rgb(220,220,220);' class='table table-striped'>
	<thead><tr><th>Foto</th><th>Pegawai</th><th>Penilai</th><th>Sudah</th></tr></thead><tbody>
	<?php 
	include_once("dbcon.php");
	$q = $db->query("select peg.nik,peg.nama,d.departemen,j.jabatan,IFNULL(m.jmlm,0) as penilai,IFNULL(p.jml,0) as jml,if(m.jmlm = p.jml,1,0) as proses from pegawai2 peg left join jabatan2 j on j.idjab = peg.idjabatan left join departemen2 d on d.iddep = peg.iddep left join (SELECT penilai,(if(menilai1!='',1,0)+if(menilai2!='',1,0)+if(menilai3!='',1,0)+if(menilai4!='',1,0)+if(menilai5!='',1,0)+if(menilai6!='',1,0)+if(menilai7!='',1,0)+if(menilai8!='',1,0)) as jmlm FROM `menilai2` where periode='$periode') m on m.penilai=peg.nik left join (SELECT nikmenilai,count(nikmenilai) as jml,GROUP_CONCAT(nikpenilai) as penilai FROM `penilaian2` where periode='$periode' and tersimpan='y' group by nikmenilai) p on m.penilai = p.nikmenilai where d.iddep='$dep' order by jml desc, penilai desc");
	if($q){
	//tampilkan all pegawai
	while($r1 = $q->fetch_array()){
	?>
		<tr>
		<td width="10%">
		<center><div class="avatar avatar-xxl">							
		<?php
		if(file_exists("employee/".$r1['nik'].".png")==1){
		?>
		<img id="foto" name="foto" class='avatar-img rounded-circle bg-dark' src='employee/<?php print $r1['nik'].'.png';?>'/>
		<?php
			}else{
			print '<img class="avatar-img rounded-circle bg-dark" src="img/user.png" alt="Card image">';
		}
		?></div></center>
		</td>
		<td>
		<strong>NIK :</strong> <?php print $r1['nik'];?><strong>&nbsp;&nbsp;&nbsp;Nama :</strong> 
		<?php print $r1['nama']?></br><strong>Jabatan :</strong> <?php print $r1['jabatan']?></br>
		<strong>Departemen :</strong> <?php print $r1['departemen']?></br>
		</td>
		<td style="text-align:center;"><span onClick="view('<?php print $r1['nik']?>','lihat_soft','<?php print $periode?>');" data-toggle="modal" data-target="#myModal" style="cursor:pointer;"><?php print $r1['penilai']?></span></td>
		<td style="text-align:center;">
		<?php 
		if($r1['jml']>0){
			print "<span class='btn btn-md' data-toggle='modal' data-target='#myModal' onClick='view(\"$r1[nik]\",\"soft\",\"$periode\");'>".$r1['jml']."</span>";
		}else{
			print "<span class='btn btn-md'>".$r1['jml']."</span>";
		}
		?></td>
		</tr>
		<?php
		}//end while
	}//end if
	?>
	</tbody>
	</table>
	<script>
	$(document).ready( function () {
		$('#myTable').DataTable();
	} );
	</script>
<?php
}else{
?>
<h3 class='border-bottom'>Status Penilaian Soft Competency</h3>
<div class="form-group">
	<select id="periode" class='form-control'>
		<option value=''>Pilih Periode</option>
		<option value='2022'>2022</option>
		<option value='2023'>2023</option>
		<option value='2024'>2024</option>
		<option value='2025'>2025</option>
		<option value='2026'>2026</option>
	</select><br>
	<select id="departemen" class='form-control' onChange="cariDep()">  
		<option value=''>Pilih Departemen</option>
			<?php
			include_once("dbcon.php");
			$q = $db->query("SELECT * FROM departemen2 where departemen != 'semua'");
			while($r = $q->fetch_assoc()){
				print "<option value='$r[iddep]'>$r[departemen]</option>";
			}
			?>
	</select>
</div>
<div class="card">
<div class="card-body">
	<div id="tampilSKI">
	</div>
	</div>
</div>

<div class="modal" id="myModal">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <!-- Modal body -->
      <div class="modal-body">
       <p><strong></strong></p>
	   <p id="isi"></p>
	  </div>
    </div>
  </div>
</div>
<script>
function cariDep(){
    var dep = $("#departemen").val();
    var periode = $("#periode").val();

    if(dep !== '' && periode !== ''){
        $.ajax({
            url: "penilaian_admin.php",
            data: {
                departemen: dep,
                periode: periode
            },
            type: "POST",
            cache: false,
            beforeSend: function(){
                $("#tampilSKI").html('sedang memuat data..');
            },
            success: function(datax){
                $("#tampilSKI").html(datax);
            }
        });
    } else {
        $("#tampilSKI").html("<span class='text-danger'>Pilih periode dan departemen terlebih dahulu</span>");
    }
}
function simpan(k){
	$.ajax({
		url:"openPenilaianKKJ.php",
		data:"k="+k,
		type:'GET',
		cache:false,
		beforeSend:function(){
			$("#isi").html("");
		},
		success:function(data){
			$("#isi").html(data);
		}
	});
}
function view(a,b,c){
	$.ajax({
		url:"lihatPenilai.php",
		data:"nik="+a+"&tipe="+b+"&periode="+c,
		type:'POST',
		cache:false,
		beforeSend:function(){
			$("#isi").html("Memuat data...");
		},
		success:function(data){
			$("#isi").html(data);
		}
	});
}
</script>
<?php
}
?>