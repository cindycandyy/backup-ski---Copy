<div class='card'>
	<div class='card-header'><h3>SKI Karyawan</h3></div>
	<div class="card-body">
<table class='table table-responsive'>
<tbody>
<tr><th>NIK</th><td><span id="niks"></span></td><td rowspan=4>
<div class="avatar avatar-xxl">
	<img id="foto" name="foto" src="img/user.png" alt="..." class="avatar-img rounded-circle bg-dark">
	</div></td></tr>
<tr><th>Nama</th><td><span id="namas"></span></td></tr>
<tr><th>Jabatan</th><td><span id="jbts"></span></td></tr>
<tr><th>Departemen</th><td><span id="deps"></span></td></tr>
</tbody>
</table>
<h4>Soal SKI :</h4>
<!-- Nav tabs -->
  <ul class="nav nav-tabs" role="tablist">
    <?php
	include_once("dbcon.php");
	$qsoal = $db->query("SELECT * FROM tipe_ski order by idtipe asc");
	$x=1;
	if($qsoal){
		while($rsoal = $qsoal->fetch_array()){
	?>
	<li class="nav-item" >
      <a class="nav-link" id='x<?php print $x;?>' data-toggle="tab" href="#soal<?php print $rsoal['idtipe'];?>"><?php print strtoupper($rsoal['tipe']);?></a>
    </li>
  <?php
  $x++;
		}
	}
  ?>
  </ul>
  <input type='hidden' id='k' name='k' value='<?php print $_GET['k']?>'/>
  <!-- Tab panes -->
  <div class="tab-content">
<?php 
$qtipe = $db->query("SELECT * FROM tipe_ski");
$jml_tipe = $db->query("SELECT count(idtipe) as jml FROM tipe_ski")->fetch_array();
$tipes = 1;
$c=1;
		while($rtipe= $qtipe->fetch_array()){
?>
    <div id="soal<?php print $rtipe['idtipe'];?>" class="tab-pane" style='cursor:pointer'><br>
     <div class='form-group'>
		<ul class='list-group'>
		<?php
		session_start();
		$pegawai=isset($_GET['menilai'])?base64_decode($_GET['menilai']):'';
		$qpeg = $db->query("SELECT peg.idjabatan,peg.nik,j.jabatan,j.idjab as idjab,peg.nama,d.departemen from pegawai2 peg left join jabatan2 j on j.idjab = peg.idjabatan left join departemen2 d on d.iddep = peg.iddep where peg.nik='$pegawai'")->fetch_array();
		$q = $db->query("SELECT s.* FROM standarpeg_ski2 st left join soal_ski2 s on s.idsoal = st.idsoal left join tipe_ski t on t.idtipe = s.idtipe where s.idtipe='$rtipe[idtipe]' and st.nik='".$qpeg['nik']."' order by s.idsoal asc");
		$a=1;
		$b=1;
		$fotos = file_exists("employee/".$qpeg['nik'].".png") ? "$('#foto').attr('src','employee/".$qpeg['nik'].".png');" : "$('#foto').attr('src','img/user.png');";

		print "<script>".$fotos."$('#niks').html('".$qpeg['nik']."');$('#namas').html(".json_encode($qpeg['nama']).");$('#jbts').html('".$qpeg['jabatan']."');$('#deps').html('".$qpeg['departemen']."');</script>";

		while($r = $q->fetch_array()){
		?>
		<li id='soale<?php print $r['idsoal'];?>' class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
		   <span data-toggle="collapse" data-target="#no<?php print $c;?>"> 
		   <?php print $a;?>. <?php print $r['soal'];?></span>
		   <span class="badge badge-pill" id='soals<?php print $r['idsoal'];?>'>Tidak ada file</span>
		 </li>
		 <div id="no<?php print $c;?>" class="collapse">
			<ol type='A'>
			<?php
				$qs = $db->query("SELECT * FROM jawaban_ski2 WHERE idsoal='$r[idsoal]' order by bobot desc");
			    while($rs = $qs->fetch_array()){	
			?>
				<li><input onClick="cek(<?php print "$r[idsoal]";?>,'<?php print "$r[idsoal]_$rs[idjawab]_$rs[bobot]";?>','des<?php print "$r[idsoal]_$b";?>')" id='jwb[]' name='<?php print "$r[idsoal]";?>' class='<?php print "$r[idsoal]_$rs[idjawab]_$rs[bobot]";?>' value='<?php print "$r[idsoal].$rs[idjawab].$rs[bobot]";?>' class="form-check-input" type="checkbox"> 
				<span data-target="#des<?php print "$r[idsoal]_$b";?>"><?php print $rs['jawaban'];?></span></li>
			<?php
			$b++;
				}//end while 2
			?>
			</ol>
			<div class='form-group'>
				<label>Penjelasan Ketercapaian:</label>
				<?php 		
				print '<textarea  id="jelas_'.$r['idsoal'].'" name="jelas_'.$r['idsoal'].'" class="form-control" readonly></textarea>';
					?>
			</div>
		    </div>
		<?php
    		$a++;
    		$c++;
		}//end while 1
		?>
		 </ul>
		 <br/>
		 <?php
		 if($tipes!=$jml_tipe['jml']){
			?>
			<div class='form-group'><span id='fungsi' class='btn btn-success' onClick="lanjut(<?php print $tipes+1;?>);">LANJUTKAN</span></div>
			<?php
		 }else{
			 ?>
			 <div class='form-group'><span id='fungsi' class='btn btn-success' onClick="lanjut(<?php print $tipes+1;?>);">SIMPAN</span></div>
			 <?php
		 }
		 ?>
		 </div>
	</div>
<?php
$tipes++;
		}//end while soal
$c = $c-1;
?>
  </div> 
<div class="modal" id="myModal">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <!-- Modal Header -->
      <div class="modal-header">
        <h4 class="modal-title"></h4>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
      <!-- Modal body -->
      <div class="modal-body" id="pdfe">
      </div>
    </div>
  </div>
</div>
</div><!--end body-->
</div>
<script>
var x=1;
$(document).ready(function(){
	$("#x1").tab('show');
	var k ='<?php print $_GET['k'];?>';
	if(k!=''){
		$.ajax({
			data:'k='+k,
			url:'getDataJawaban_ski.php',
			cache:false,
			type:'POST',
			dataType:'json',
			success:function(html){
				if(html.pesan==='berhasil'){
					var soal=0;
					for (var y in html.data) {
						$("."+html.data[y]).attr('checked', true);
						var s = html.data[y].split("_");
						if(soal!==s[0]){
							$("#soale"+s[0]).css("background-color","rgba(255,0,0,0.3)");
							soal = s[0];
						}else{
							$("#soale"+s[0]).css("background-color","rgba(0,0,255,0.3)");
						}
					} 
					if((parseInt(k)+1)===<?php print $c;?>){
						var xy='p=cek&d=1&k='+k;
					}else{
						var xy='p=cek&d=2&k='+k;
					}
					$.ajax({
						data:xy,
						url:'entri_ski.php',
						cache:false,
						type:'POST',
						success:function(x){
							if(x=='sukses'){
								//location.href='index.php?p=penilaian';
							}
						}
					});					
				}
			}
		});
	}//end if
	var peg ='<?php print base64_encode($pegawai);?>';
	var folder = '<?php if(stripos($qpeg['jabatan'],'DPB') !== false){print 'fileSki';}else{ print 'fileKewajiban';}?>';
	$.ajax({
		data:'k='+peg,
		url:'getJawaban_ski.php',
		cache:false,
		type:'POST',
		dataType:'json',
		success:function(html){
			if(html.pesan==='berhasil'){
				for (var y in html.data) {
					if(html.data[y]['idtipe']==='1'){
						$("#soals"+html.data[y]['idsoal']).html('<span class="btn btn-sm btn-success" data-toggle="modal" data-target="#myModal" onClick=\'lihatDetail("'+btoa(html.data[y]['idsoal'])+'","'+btoa(html.data[y]['nik'])+'","'+btoa(html.data[y]['period'])+'");\'><em class="fa fa-upload"></em></span>');
					}else{
						$("#soals"+html.data[y]['idsoal']).html('<span class="btn btn-sm btn-success" data-toggle="modal" data-target="#myModal" onClick=\'viewPDF("'+folder+'/'+html.data[y]['file_upload']+'");\'>PDF</span>');
						$("#jelas_"+html.data[y]['idsoal']).val(html.data[y]['penjelasan']);
					}
				}
			}
		}
	});//end ajax
	$.ajax({
		data:'k='+peg,
		url:'getPenjelasanJawabanSKI.php',
		cache:false,
		type:'POST',
		dataType:'json',
		success:function(html){
			if(html.pesan==='berhasil'){					
				for (var y in html.data) {
					$("#jelas_"+html.data[y]['idsoal']).val(html.data[y]['penjelasan']);
				}
			}
		}
	});
});
function viewPDF(a){
	$("#pdfe").html('<embed id="pdfpdf" type="application/pdf" src="'+a+'" width="100%" height="400px"></embed>');
}
function cek(x,y,z){
	var maxpil = 1;
	var jml = $("input[name='"+x+"']:checked").length;
	if(jml > maxpil){
		//$(this).prop("checked","");
		alert('Maaf anda menjawab lebih dari satu');
		$("."+y).prop('checked',"");
	}
	if($('.'+y).is(':checked')){
		$("#"+z).collapse('show');
	}else{
		$("#"+z).collapse('hide');
	}
}
function lihatDetail(a,b,c){
	$.ajax({
		data:{id:a,nik:atob(b),periode:atob(c)},
		url:'dataSKI.php',
		cache:false,
		type:"POST",
		beforeSend:function(){
			$("#pdfe").html("Memuat data..");			 
		},
		success:function(dataxx){
			// console.log(dataxx);
			$("#pdfe").html(dataxx);
			$("[id=hapus]").hide();
		}
	});
}
function lanjut(a){
	$("#x"+a).tab("show");
	disimpan(a);
}
function disimpan(a){
	var ids = new Array();
	$('input[id="jwb[]"]:checked').each(function(){
		ids.push($(this).val());
	});
	var dataString = 'jwb='+ ids;
	$.ajax({
		data:dataString+'&p=soal_ski&k='+$("#k").val(),
		url:'entri_ski.php',
		cache:false,
		type:"POST",
		success:function(dataxx){
			//	 location.href='index.php?p=soal&k='+$("#k").val();
			if(a===3){
				location.href='index.php?p=penilaian_ski';
			}
		}
	});
}
</script>