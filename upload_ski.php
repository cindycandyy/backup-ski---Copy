<style>
.modal-body {
   max-height: calc(100vh - 180px); /* to adjust you can change 180px */
   overflow-y: auto;
   }
</style>
<?php
session_start();
$pegawai=isset($_SESSION['nik'])?$_SESSION['nik']:'';
$tahun=isset($_SESSION['tahun'])?$_SESSION['tahun']:'';
?>
<div class="card" style="box-shadow: 0 0 10px 0 rgba(100, 100, 100, 0.26);">
	<div class='card-header'><h4>SKI Karyawan Tahun <?php print $tahun;?></h4></div>
	<div class="card-body">					
		<table class='table table-responsive display' width>
		<tbody>
		<tr><th>NIK</th><td><span id="nikes"></span></td>
		<td rowspan=4><div class="avatar avatar-xxl"><img id="foto" src="img/user.png" alt="..." class="avatar-img rounded-circle bg-dark"></div></td></tr>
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
				
				$qpeg = $db->query("SELECT peg.idjabatan,peg.nik,j.jabatan,j.idjab as idjab,peg.nama,d.departemen from pegawai2 peg left join jabatan2 j on j.idjab = peg.idjabatan left join departemen2 d on d.iddep = peg.iddep where peg.nik='$pegawai'")->fetch_array();
				$q = $db->query("SELECT s.* FROM standarpeg_ski2 st left join soal_ski2 s on s.idsoal = st.idsoal left join tipe_ski t on t.idtipe = s.idtipe where s.periode='$tahun' and s.idtipe='$rtipe[idtipe]' and st.nik='".$qpeg['nik']."' order by s.idsoal asc");
				$a=1;
				$fotos = file_exists("employee/".$qpeg['nik'].".png") ? "$('#foto').attr('src','employee/".$qpeg['nik'].".png');":"$('#foto').attr('src','img/user.png');";
				
				print "<script>".$fotos."$('#nikes').html('".$qpeg['nik']."');$('#namas').html(".json_encode($qpeg['nama']).");$('#jbts').html('".$qpeg['jabatan']."');$('#deps').html('".$qpeg['departemen']."');</script>";
				if($rtipe['idtipe']=='1'){
				if($q->num_rows == 0){
					echo "<li class='list-group-item text-danger'>
							Anda belum upload soal SKI
						</li>";
				}else{
					$cekApp = $db->query("SELECT app FROM standarpeg_ski2 WHERE nik='".$qpeg['nik']."' AND periode='$tahun' LIMIT 1")->fetch_array();

					if($cekApp['app']!='y'){
						echo "<li class='list-group-item text-warning'>
								Soal SKI belum diapprove oleh atasan
							</li>";
					}else{
					while($r = $q->fetch_array()){
					?>
					<li id='soale<?php print $r["idsoal"];?>' class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
						<span data-toggle="collapse" data-target="#no<?php print $c;?>"> 
						<?php print $a;?>. <?php print $r['soal'];?></span>
						<span class="badge badge-pill" id='soals<?php print $r['idsoal'];?>'><em data-toggle="tooltip" title="Upload Evidence" data-feather="upload"></em>&nbsp;
							<font id="xx<?php print $r['idsoal'];?>" onClick="soales('<?php print base64_encode($r['soal']);?>','<?php print base64_encode($r['idsoal']);?>','<?php print base64_encode($pegawai);?>','<?php print base64_encode($tahun);?>');"><span name="upp"><em data-toggle="tooltip" title="Upload Evidence" class="fa fa-upload btn btn-sm btn-warning"></em></span></font> 
							<span class="btn btn-sm btn-primary" id='jelas<?php print $r['idsoal'];?>' data-toggle="modal" data-target="#myUpload" onClick="jelas('<?php print base64_encode($r['soal']);?>','<?php print base64_encode($r['idsoal']);?>','<?php print base64_encode($pegawai);?>','<?php print base64_encode($tahun);?>')"><em class="fa fa-book" data-toggle="tooltip" title="Penjelasan!"></em></span>
						</span>
						<!-- <span class="badge badge-pill" id='soalx<?php print $r['idsoal'];?>'></span> -->
					</li>
					<div id="no<?php print $c;?>" class="collapse">
						<ol type='A'>
						<?php
							$qs = $db->query("SELECT * FROM jawaban_ski2 WHERE idsoal='$r[idsoal]' order by nourut asc");
							while($rs = $qs->fetch_array()){	
						?>
							<li>		 
								<p><?php print $rs['jawaban'];?></p>
							</li>
						<?php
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
					}
				}
				}else {
					while($r = $q->fetch_array()){
					?>
					<li id='soale<?php print $r["idsoal"];?>' class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
						<span data-toggle="collapse" data-target="#no<?php print $c;?>"> 
						<?php print $a;?>. <?php print $r['soal'];?></span>
						<span class="badge badge-pill" id='soalx<?php print $r['idsoal'];?>'></span>
					</li>
					<div id="no<?php print $c;?>" class="collapse">
						<ol type='A'>
						<?php
							$qs = $db->query("SELECT * FROM jawaban_ski2 WHERE idsoal='$r[idsoal]' order by nourut asc");
							while($rs = $qs->fetch_array()){	
						?>
						<li><p><?php print $rs['jawaban'];?></p></li>
						<?php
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
					}
				}
					?>
				</ul>
				<br/>
				<?php
				if($tipes!=$jml_tipe['jml']){
				?>
				<!--	<div class='form-group'><span id='fungsi' class='btn btn-success' onClick="lanjut(<?php print $tipes+1;?>);">LANJUTKAN</span></div>-->
				<?php
				}else{
					?>
					<!--<div class='form-group'><span id='fungsi' class='btn btn-success' onClick="lanjut(<?php print $tipes+1;?>);">SIMPAN</span></div>-->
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
	</div>
 </div><!--end card-->
 <div class="modal" id="myUpload">
  <div class="modal-dialog">
    <div class="modal-content">
	  <!-- Modal Header -->
      <div class="modal-header">
        <h4 class="modal-title">Penjelasan Soal</h4>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
      <!-- Modal body -->
      <div class="modal-body" id="uploadtan">
		<div class="form-group">
			<label>Soal:</label>
			<p id='soale'></p>
		</div>		
		<form id='formees' name='formees' enctype="multipart/form-data">
			<input id="niks" name="niks" type="hidden" value=''/>
			<input id="periodes" name="periodes" type="hidden" value=''/>
			<input id="idsoals" name="idsoals" type="hidden" value=''/>
			<div class="form-group">
				<label>Penjelasan Ketercapaian</label>
				<textarea class="form-control" id="jelase" name="jelase"></textarea>
			</div>
        </form>
        <div class='modal-footer'>
          <span id="btnsimpane" onClick="simpanjelas();" class="pull-left btn btn-md btn-success">Simpan</span>
		  </br><div id='pesans'></div>
      </div>
    </div>
  </div>
</div>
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
      <div class="modal-body" >
	  <div id="pdfe"></div> <div id="data"></div>
	  </div>
      <!-- Modal footer -->
      <div class="modal-footer">
        <button type="button" class="btn btn-danger" onClick="window.location.reload();" >Close</button>
      </div>
    </div>
  </div>
</div>
 
<script>
function soales(a,b,c,d){
	var soal=atob(a);
	var ids = b;
	var nik = c;
	var periode = d;
	$.ajax({
		data:{id:ids,n:nik,p:periode},
		url:"upload_skidetail.php",
		type:'POST',
		cache:false,
		beforeSend:function(){
			$("#myModal").modal('show');
			$("#pdfe").html("");
			$("#data").html("");
		},
		success:function(htmlx){
			$("#pdfe").html(htmlx);
		}
	});
}
function jelas(a,b,c,d){
	$('#formees')[0].reset();
	$("#idsoals").val(b);
	$("#niks").val(c);
	$("#periodes").val(d);
	$("#soale").html(atob(a));
}
function simpanjelas(){
	var ids = $("#idsoals").val();
	var nik = $("#niks").val();
	var periode = $("#periodes").val();
	var jelas = $("#jelase").val();

	$.ajax({
		data:{ids:ids,n:nik,p:periode,j:jelas},
		url:"jawabSKI.php",
		type:'POST',
		cache:false,
		success:function(htmlx){
			$("#pesans").html(htmlx);
			setTimeout(function(){location.reload();},1000);
		}
	});
}

var x=1;
$(document).ready(function(){
	$("#x1").tab('show');
	var k ='<?php print base64_encode($pegawai);?>';
	var folder = '<?php if(stripos($qpeg['jabatan'],'DPB') !== false){print 'fileSki';}else{ print 'fileKewajiban';}?>';
	if(k!=''){
	$.ajax({
		data:'k='+k,
		url:'getJawaban_ski.php',
		cache:false,
		type:'POST',
		dataType:'json',
		success:function(html){
			if(html.pesan==='berhasil'){					
				for (var y in html.data) {
					if(html.data[y]['idtipe']==='1'){
						$("#xx"+html.data[y]['idsoal']+" [name=upp]").html('<em data-toggle="tooltip" title="Upload Evidence" class="btn btn-sm btn-success btn-circle fa fa-download"><em>');
					}else{
					//jawaban wajib ski
						$("#soalx"+html.data[y]['idsoal']).html('<span class="btn btn-sm btn-success" data-toggle="modal" data-target="#myModal" onClick=\'viewPDF("'+folder+'/'+html.data[y]['file_upload']+'");\'>PDF</span>&nbsp;&nbsp;<span class="btn btn-sm btn-primary" id="jelas'+html.data[y]['idsoal']+'" data-toggle="modal" data-target="#myUpload" onClick=\'jelas("'+window.btoa(html.data[y]["soal"])+'","'+window.btoa(html.data[y]["idsoal"])+'","<?php print base64_encode($pegawai);?>","'+window.btoa(html.data[y]["period"])+'")\'><em class="fa fa-book" data-toggle="tooltip" title="Penjelasan!"></em></span>');
						$("#jelas_"+html.data[y]['idsoal']).val(html.data[y]['penjelasan']);
					}
					$("#soale"+html.data[y]['idsoal']).css("background-color","rgba(255,0,0,0.3)");
				}
			}
		}
	});
	$.ajax({
		data:'k='+k,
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
	}

});
function viewPDF(a){	 
	$("#pdfe").html("");
	$("#pdfe").html('<embed id="pdfpdf" type="application/pdf" src="'+a+'" width="100%" height="400px"></embed>');
	$("#data").html("");
}

</script>