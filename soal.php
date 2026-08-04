<div class="card">
<div class="card-header"><h3>Menilai Karyawan</h3></div>
<div class="card-body">
	<table class='table'>
	<tbody>
	<tr><th>NIK</th><td><span id="niks"></span></td><td rowspan=4>
	<div class="avatar avatar-xxl">
	<img id="foto" name="foto" src="img/user.png" alt="..." class="avatar-img rounded-circle bg-dark">
	</div>
	</td></tr>
	<tr><th>Nama</th><td><span id="namas"></span></td></tr>
	<tr><th>Jabatan</th><td><span id="jbts"></span></td></tr>
	<tr><th>Departemen</th><td><span id="deps"></span></td></tr>
	</tbody>
	</table>
	<h4>Soal Penilaian :</h4>
	<!-- Nav tabs -->
	  <ul class="nav nav-tabs" role="tablist">
		<?php
		include_once("dbcon.php");
		$qsoal = $db->query("SELECT * FROM tipe order by nourut asc");
		$x=1;
		if($qsoal){
			while($rsoal = $qsoal->fetch_array()){
		?>
		<li class="nav-item" >
		  <a class="nav-link" id='x<?php print $x;?>' data-toggle="tab" href="#soal<?php print $rsoal['idtipe'];?>"><?php print strtoupper($rsoal['deskripsi']);?></a>
		</li>
	  <?php
	  $x++;
			}
		}
	  ?>
	  </ul>
		  <form>
		  <input type='hidden' id='k' name='k' value='<?php print $_GET['k']?>'/>
		  <!-- Tab panes -->
		  <div class="tab-content">
		<?php 
		$qtipe = $db->query("SELECT * FROM tipe");
		$jml_tipe = $db->query("SELECT count(idtipe) as jml FROM tipe")->fetch_array();
		$tipes = 1;
		$c=1;
		while($rtipe= $qtipe->fetch_array()){
		?>
			<div id="soal<?php print $rtipe['idtipe'];?>" class="tab-pane" style='cursor:pointer'><br>
				<div class='form-group'>
					<ul start="1" class='list-group'>
						<?php
						$qpeg = $db->query("SELECT peg.idjabatan,peg.nik,j.jabatan,j.idjab,peg.nama,d.departemen from penilaian2 p left join pegawai2 peg on peg.nik = p.nikmenilai left join jabatan2 j on j.idjab = peg.idjabatan left join departemen2 d on d.iddep = peg.iddep where idpenilaian='".base64_decode($_GET['k'])."'")->fetch_array();
						$q = $db->query("SELECT s.* FROM standarpeg2 st left join soal s on s.idsoal = st.idsoal left join tipe t on t.idtipe = s.idtipe where s.idtipe='$rtipe[idtipe]' and st.idjabatan='".$qpeg['idjab']."' and st.std>0 order by s.idsoal asc");
						$a=1;
						$b=1;
						$fotos = file_exists("employee/".$qpeg['nik'].".png") ? "$('#foto').attr('src','employee/".$qpeg['nik'].".png');" :"$('#foto').attr('src','img/user.png');";
						
						print "<script>".$fotos."$('#niks').html('".$qpeg['nik']."');$('#namas').html(".json_encode($qpeg['nama']).");$('#jbts').html('".$qpeg['jabatan']."');$('#deps').html('".$qpeg['departemen']."');</script>";
						while($r = $q->fetch_array()){
						?>
						<li class="list-group-item list-group-item-action d-flex justify-content-between" id='soals<?php print $r['idsoal'];?>'>
							<span data-toggle="collapse" data-target="#no<?php print $c;?>"><?php print $a.". "; print $r['deskripsi'];?></span>
						</li>
						<div id="no<?php print $c;?>" class="collapse">
							<ol type='A'>
							<?php
								$qs = $db->query("SELECT * FROM jawaban WHERE idsoal='$r[idsoal]' order by rand()");
							
								while($rs = $qs->fetch_array()){	
							?>
								<li><input onClick="cek(<?php print "$r[idsoal]";?>,'<?php print "$r[idsoal]_$rs[idjawaban]_$rs[bobot]";?>','des<?php print "$r[idsoal]_$b";?>')" id='jwb[]' name='<?php print "$r[idsoal]";?>' class='<?php print "$r[idsoal]_$rs[idjawaban]_$rs[bobot]";?>' value='<?php print "$r[idsoal].$rs[idjawaban].$rs[bobot]";?>' class="form-check-input" type="checkbox"> 
									<p data-toggle="collapse" data-target="#des<?php print "$r[idsoal]_$b";?>"><?php print $rs['deskripsi'];?></p>
								</li>
								<div style='background-color:rgba(255,255,0,0.3);' id="des<?php print "$r[idsoal]_$b";?>" class="collapse">
									<?php print $rs['ket_jawaban'];?>
									</div>
							<?php
							$b++;
								}//end while 2
							?>
							</ol>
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
		 </div><!--end content-->
		 </form>
	</div>
 </div><!--end-->
 <script>
 var x=1;
 $(document).ready(function(){
	$("#x1").tab('show');
	var k ='<?php print $_GET['k'];?>';
	if(k!=''){
		$.ajax({
			data:'k='+k,
			url:'getDataJawaban.php',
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
							$("#soals"+s[0]).css("background-color","rgba(255,0,0,0.3)");
							soal = s[0];
						}else{
							$("#soals"+s[0]).css("background-color","rgba(0,0,255,0.3)");
						}
					}
					if((parseInt(k)+1)===<?php print $c;?>){
						var xy='p=cek&d=1&k='+k;
					}else{
						var xy='p=cek&d=2&k='+k;
					}
					$.ajax({
						data:xy,
						url:'entri.php',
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
	}
 });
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
		data:dataString+'&p=soal&k='+$("#k").val(),
		url:'entri.php',
		cache:false,
		type:"POST",
		success:function(data){
		//	 location.href='index.php?p=soal&k='+$("#k").val();
		if(a===4){
			location.href='index.php?p=penilaian';
		}
		}
	});
 }
 </script>