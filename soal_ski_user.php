<?php
include_once("dbcon.php");
$act = isset($_POST['act'])?$_POST['act']:'';
if($act=='edit'){
	$id = isset($_POST['id'])?$_POST['id']:'';
	$tahun = isset($_POST['tahun'])?$_POST['tahun']:'';
	$nik = isset($_POST['nik'])?$_POST['nik']:'';
	$page = isset($_POST['page'])?$_POST['page']:'';
	$q = $db->query("SELECT idsoal,soal from soal_ski2 where idsoal='$id' and periode='$tahun'");
	$r = $q->fetch_array();
?>
	<form method='POST' id="myForm">
	<input type='hidden' id='id' name='id' value='<?php print $id;?>'/>
	<input type='hidden' id='page' name='page' value='<?php print $page;?>'/>
	<input type='hidden' id='tahun' name='tahun' value='<?php print $tahun;?>'/>
	<input type='hidden' id='niks' name='niks' value='<?php print $nik;?>'/>
	<div class='form-group'><label>Soal</label>
	<textarea id='soale' name='soale' class='form-control'>
		<?php 
		print $r['soal'];
		?>
	</textarea>
	</div>
	<div class='form-group'>
	<span id='simpan' name='simpan' class='btn btn-success' onClick="simpanedit()">Simpan</span>
	<span class='btn btn-warning' data-dismiss='modal' >Kembali</span>
	</div>
	</form><div id="pesan"></div>
	<script>
	function simpanedit(){
		var soal=btoa($("#soale").val());
		var b=$("#tahun").val();
		var c=$("#niks").val();
		var a=$("#id").val();
		var page=$("#page").val();
		$.ajax({
			url:'soal_ski_user.php',
			data:"act=edit_ok"+"&tahun="+b+"&id="+a+"&nik="+c+"&soal="+soal+"&page="+page,
			type:'POST',
			cache:false,
			success:function(htm){
				$("#pesan").html(htm);
			}
		});
	}
	</script>
	<?php
}
if($act=='add'){
	$id = isset($_POST['id'])?$_POST['id']:'';
	$tahun = isset($_POST['tahun'])?$_POST['tahun']:'';
	$nik = isset($_POST['nik'])?$_POST['nik']:'';
	$page = isset($_POST['page'])?$_POST['page']:'';
?>	
	<form method='POST' id="myForm">
	<input type='hidden' id='page' name='page' value='<?php print $page;?>'/>
	<input type='hidden' id='tahun' name='tahun' value='<?php print $tahun;?>'/>
	<input type='hidden' id='niks' name='niks' value='<?php print $nik;?>'/>
	<div class='form-group'><label>Soal</label>
	<textarea id='soale' name='soale' class='form-control'>
	</textarea>
	</div>
	<div class='form-group'>
	<span id='simpan' name='simpan' class='btn btn-success' onClick="simpanadd()">Simpan</span>
	<span class='btn btn-warning' data-dismiss='modal'>Kembali</span>
	</div>
	</form>
	<div id="pesan"></div>
	<script>
	function simpanadd(){
		var soal=btoa($("#soale").val());
		var b=$("#tahun").val();
		var c=$("#niks").val();
		$.ajax({
			url:'soal_ski_user.php',
			data:"act=add_ok"+"&tahun="+b+"&nik="+c+"&soal="+soal,
			type:'POST',
			cache:false,
			success:function(htm){
				$("#pesan").html(htm);
			}
		});
	}
	</script>
<?php
}
if($act=='add_ok'){
	$tahun = isset($_POST['tahun'])?$_POST['tahun']:'';
	$nik = isset($_POST['nik'])?$_POST['nik']:'';
	$page = isset($_POST['page'])?$_POST['page']:'';
	$soal = isset($_POST['soal'])?base64_decode($_POST['soal']):'';
	$qp = $db->query("SELECT j.jabatan,j.iddep FROM pegawai2 p left join jabatan2 j on j.idjab = p.idjabatan where p.nik='$nik'")->fetch_array();
	$q = $db->query("insert into soal_ski2 set nik='$nik',soal='$soal',idtipe=1,iddep='".$qp['iddep']."',app='n',jabatan='".$qp['jabatan']."',periode='$tahun'");
	if($q){
		$qs = $db->query("SELECT idsoal FROM soal_ski2 where nik='$nik' and periode='$tahun' and soal='$soal'")->fetch_array();
		$qo = $db->query("insert into standarpeg_ski2 set id=\"$qs[idsoal]-$qs[iddep]-$nik\",nik='$nik',nama_jabatan='".$qp['jabatan']."',iddep='".$qp['iddep']."',idsoal='".$qs['idsoal']."',periode='$tahun'");
		if($qo){
			print "Data berhasil ditambahkan<script>location.href='index.php?p=".$page."&tahun=".$tahun."&nik=".$nik."';</script>";
		}
	}
}
if($act=='edit_ok'){
	$tahun = isset($_POST['tahun'])?$_POST['tahun']:'';
	$nik = isset($_POST['nik'])?$_POST['nik']:'';
	$id = isset($_POST['id'])?$_POST['id']:'';
	$page = isset($_POST['page'])?$_POST['page']:'';
	$soal = isset($_POST['soal'])?trim(base64_decode($_POST['soal'])):'';
	$qp = $db->query("SELECT j.jabatan,j.iddep FROM pegawai2 p left join jabatan2 j on j.idjab = p.idjabatan where nik='$nik'")->fetch_array();
	$q = $db->query("update soal_ski2 set soal='$soal',idtipe=1,iddep='".$qp['iddep']."',jabatan='".$qp['jabatan']."',periode='$tahun' where idsoal='$id'");
	if($q){
		print "Data telah diubah<script>location.href='index.php?p=".$page."&tahun=".$tahun."&nik=".$nik."';</script>";
	}
}
if($act=='app'){
	$tahun = isset($_POST['tahun'])?$_POST['tahun']:'';
	$nik = isset($_POST['nik'])?$_POST['nik']:'';
	$page = isset($_POST['page'])?$_POST['page']:'';
	$q = $db->query("update standarpeg_ski2 set app='y' where nik='$nik' and periode='$tahun'");
	$qx = $db->query("update soal_ski2 set app='y' where nik='$nik' and periode='$tahun'");
	if($q){
		print "Data telah diubah<script>location.href='index.php?p=".$page."&tahun=".$tahun."&nik=".$nik."';</script>";
	}
}
if($act=='unapp'){
	$tahun = isset($_POST['tahun'])?$_POST['tahun']:'';
	$page = isset($_POST['page'])?$_POST['page']:'';
	$nik = isset($_POST['nik'])?$_POST['nik']:'';
	$q = $db->query("update standarpeg_ski2 set app='n' where nik='$nik' and periode='$tahun'");
	$qx = $db->query("update soal_ski2 set app='n' where nik='$nik' and periode='$tahun'");
	if($q){
		print "Data telah diubah<script>location.href='index.php?p=".$page."&tahun=".$tahun."&nik=".$nik."';</script>";
	}
}
if($act=='hp_ok'){
	$tahun = isset($_POST['tahun'])?$_POST['tahun']:'';
	$id = isset($_POST['id'])?$_POST['id']:'';
	$nik = isset($_POST['nik'])?$_POST['nik']:'';
	
	$q = $db->query("DELETE FROM soal_ski2 WHERE idsoal='$id'");
	if($q){
		$qs = $db->query("DELETE FROM standarpeg_ski2 WHERE nik='$nik' and periode='$tahun' and idsoal='$id'");
		$qs = $db->query("DELETE FROM jawaban_ski2 WHERE idsoal='$id'");
		print "Data telah dihapus<script>location.reload();</script>";
	}
}
if($act=='simpanSoal'){
	$tahun = isset($_POST['tahune'])?$_POST['tahune']:'';
	$nik = isset($_POST['nike'])?$_POST['nike']:'';
	$dep = isset($_POST['dep'])?$_POST['dep']:'';
	$soal = isset($_POST['soal'])?htmlspecialchars($_POST['soal']):'';
	
	$qp = $db->query("SELECT j.jabatan,j.iddep FROM pegawai2 p left join jabatan2 j on j.idjab = p.idjabatan where p.nik='$nik'");
	if($qp){
		$rp=$qp->fetch_array();
	}
	$q = $db->query("insert into soal_ski2 set nik='$nik',soal='$soal',idtipe=1,iddep='".$rp['iddep']."',app='n',jabatan='".$rp['jabatan']."',periode='$tahun'");
	
	if($q){
		$qs = $db->query("SELECT idsoal FROM soal_ski2 where nik='$nik' and periode='$tahun' and soal='$soal'")->fetch_array();
		$qo = $db->query("insert into standarpeg_ski2 set id='$qs[idsoal]-$rp[iddep]-$nik',nik='$nik',nama_jabatan='".$rp['jabatan']."',iddep='".$rp['iddep']."',idsoal='".$qs['idsoal']."',periode='$tahun'");
		if($qo){
			print "Data berhasil ditambahkan";
		}
	}//endif
}
if($act=='cari'){
	$tahun = isset($_POST['tahun'])?$_POST['tahun']:'';
	$nik = isset($_POST['nik'])?dekrip($_POST['nik']):'';
	$iddep = isset($_POST['iddep'])?$_POST['iddep']:'';
	
	?>
	<div class="modal" id="myJawaban">
		<div class="modal-dialog modal-lg">
			<div class="modal-content">
				<!-- Modal body -->
				<div class="modal-body">
					<form id='jawabanx' method='POST'>
					<div class="row">
						<div class="col-sm-9">
						<div class='form-group'>
						<input class="form-control" type="text" id='jawab1' name='jawab1' placeholder="Kriteria penilaian" required/>
						</div>
						<div class='form-group'>
						<input class="form-control" type="text" id='jawab2' name='jawab2' placeholder="Kriteria penilaian" required/>
						</div>
						<div class='form-group'>
						<input class="form-control" type="text" id='jawab3' name='jawab3' placeholder="Kriteria penilaian" required/>
						</div>
						<div class='form-group'>
						<input class="form-control" type="text" id='jawab4' name='jawab4' placeholder="Kriteria penilaian" required/>
						</div>
						</div>
						<div class="col-sm-3">
						<div class='form-group'>
						<input class="form-control" type="text" id='jawab1_1' name='jawab1_1' value="1" readonly/>
						</div>
						<div class='form-group'>
						<input class="form-control" type="text" id='jawab2_2' name='jawab2_2' value="2" readonly/>
						</div>
						<div class='form-group'>
						<input class="form-control" type="text" id='jawab3_3' name='jawab3_3' value="3" readonly/>
						</div>
						<div class='form-group'>
						<input class="form-control" type="text" id='jawab4_4' name='jawab4_4' value="4" readonly/>
						<input class="form-control" type="hidden" id='idsoale' name='idsoale' value="" readonly/>
						</div>
						</div>
						<div id='tb' class="col-sm-12">
							<div class="form-group"><span class="btn btn-sm btn-success" onClick="simpanJawaban();">Simpan</span>&nbsp;&nbsp;&nbsp;<span data-dismiss='modal' class="btn btn-sm btn-warning">Keluar</span></div>
						</div>
					</div>
					</form> 
				</div>
			</div>
		</div>
	</div>
	<div class='form-group'><button class='pull-right btn btn-success btn-sm' data-toggle='modal' data-target='#myModalSoal' onClick="tambahSoal('<?php print $tahun;?>','<?php print $nik;?>','<?php print $iddep;?>');">Tambah</button></div></br></br>
	<table id="myTable" class='table table-hover display table-striped'>
		<thead class='bg-info text-light'><tr><th>No.</th><th>Soal</th><th>Tipe</th><th>NIK</th><th>Bagian</th><th>Dept</th><th>Status</th><th>Aksi</th></tr></thead>
		<tbody>
		<?php
		$b=1;
		if($iddep=='13'){
			$qsoal=$db->query("SELECT s.*,t.tipe as tipe,d.departemen FROM soal_ski2 s left join tipe_ski t on t.idtipe = s.idtipe left join departemen2 d on d.iddep = s.iddep where s.periode='$tahun' and s.iddep='$iddep' order by nik asc, idsoal asc");
		}else{
			$qsoal=$db->query("SELECT s.*,t.tipe as tipe,d.departemen FROM soal_ski2 s left join tipe_ski t on t.idtipe = s.idtipe left join departemen2 d on d.iddep = s.iddep where s.periode='$tahun' and s.iddep='$iddep' and s.nik='$nik' order by nik asc, idsoal asc");
		}
		$app='Belum Approve';
		while($rsoal=$qsoal->fetch_assoc()){
			if($rsoal['app']=='n'){
				$app='Belum Approve';
			}else{
				$app='Sudah Approve';
			}
			print "<tr><td>$b</td><td width='300px'>$rsoal[soal]</td><td>$rsoal[tipe]</td><td>$rsoal[nik]</td><td>$rsoal[jabatan]</td><td>$rsoal[departemen]</td><td>$app</td><td>";
			?>
			<div class="form-button-action">
				<a class="btn btn-link btn-primary btn-lg" data-toggle="modal" data-target="#myJawaban" onClick="getJawaban('<?php print $rsoal['idsoal'];?>','<?php print base64_encode($rsoal['app']);?>')"><i class="fa fa-file"></i></a>
			<?php if($rsoal['app']=='n'){?>	
				<button data-toggle='modal' data-target='#myModal' onClick="ubahSoalski('<?php print base64_encode(enkrip($rsoal['idsoal']));?>');" type="button" title="" class="btn btn-link btn-primary btn-lg" data-original-title="Ubah Data">
					<i class="fa fa-edit"></i>
				</button>
				<button type="button" data-toggle="tooltip" onClick='hpSoalSki("<?php print base64_encode(enkrip($rsoal['idsoal']));?>")' title="" class="btn btn-link btn-danger" data-original-title="Hapus Soal">
					<i class="fa fa-trash"></i>
				</button>
			<?php } ?>
		</div>
			<?php
		$b++;
		}
		?>
		</tbody>
	</table>
	<div class="modal" id="myModalSoal">
		<div class="modal-dialog">
		<div class="modal-content">
			<!-- Modal body -->
			<div class="modal-body">
				<form id='buatSoal'>
					<div class="form-group"><label>Departemen</label><input id='dep' name='dep' class='form-control' type='text' readonly/></div>
					<div class="form-group"><label>NIK</label><input id='nike' name='nike' class='form-control' type='text' readonly/></div>
					<div class="form-group"><label>Jabatan</label><input id='jab' name='jab' class='form-control' type='text' readonly/></div>
					<div class="form-group"><label>Soal</label><textarea id='soal' name='soal' class='form-control' ></textarea></div>
					<input type='hidden' id='tahune' name='tahune' value=''/>
				</form>
				<div class="form-group"><span class='btn btn-success btn-sm' onClick='simpanSoal("buatSoal");'>Simpan</span>&nbsp;&nbsp;<span class='btn btn-warning btn-sm' data-dismiss='modal'>Keluar</span></div>
			</div>
		</div>
		</div>
	</div>
<script>
function simpanJawaban(){
	var az = $("#jawabanx").serializeArray();
	az.push({"name":"act","value":"simpanJawaban"});
	$.ajax({
		data:az,
		url:"jawab_ski_user.php",
		type:'POST',
		cache:false,
		success:function(dd){
			if(dd==='berhasil'){
				alert("Berhasil");
				for (let i = 1; i < 5; i++) {
					$("#jawab"+i).val('');
				}
				setTimeout(function(){location.reload();},1000);
			}
		}
	});
}
function getJawaban(a,b){
	$.ajax({
		data:'idsoal='+a+'&act=cariJawaban',
		url:'soal_ski_user.php',
		type:'POST',
		cache:false,
		dataType:'JSON',
		beforeSend:function(){
			if(window.atob(b)==='n'){
				$("#tb").css("display","block");
				for (let i = 1; i < 5; i++) {
					$("jawab"+i).val('');
					document.getElementById("jawab"+i).removeAttribute("readonly", false);
				}
			}else{
				$("#tb").css("display","none");
				for (let i = 1; i < 5; i++) {
					$("jawab"+i).val('');
					document.getElementById("jawab"+i).setAttribute("readonly", true);
				}
				
			}
		},
		success:function(xd){
			for(let y = 0; y < 5; y++){
				$("#jawab"+y).val("");
			}
			$("#idsoale").val(a);
			let x=1;
			for(i in xd){
				$("#jawab"+x).val(xd[i].jawaban);
				x=x+1;
			}
		}
	});
}
function tambahSoal(a,b,c){
	$.ajax({
		data:'act=tambah'+'&tahun='+a+'&nik='+b+'&dep='+c,
		url:'soal_ski_user.php',
		cache:false,
		type:'POST',
		dataType:'JSON',
		beforeSend:function(){
			
		},success:function(dat){
			$.each(dat, function( index, value ) {
				$("#dep").val(value.departemen);
				$("#nike").val(value.nik);
				$("#jab").val(value.jabatan);
				$("#tahune").val(a);
			});
		}
	});
}
function simpanSoal(a){
	var datae = $("#"+a).serializeArray();
	datae.push({"name":"act","value":"simpanSoal"});
	$.ajax({
		data:datae,
		url:'soal_ski_user.php',
		cache:false,
		type:'POST',
		beforeSend:function(){
			
		},success:function(dat){
			alert(dat);
			setTimeout(function(){$("#myModalSoal").modal('hide');pencarian();},1000);
		}
	});
}
</script>
	<?php
}//end cari
if($act=='cariJawaban'){
	$idsoal = isset($_POST['idsoal'])?$_POST['idsoal']:'';
	$q = $db->query("SELECT * FROM jawaban_ski2 where idsoal='$idsoal' order by bobot asc");
	$data=array();
	while($r = $q->fetch_assoc()){
		$data[] = $r;
	}
	print json_encode($data);
}
if($act=='tambah'){
	$nik = isset($_POST['nik'])?$_POST['nik']:'';
	$dep = isset($_POST['dep'])?$_POST['dep']:'';
	$q = $db->query("SELECT p.nik,p.nama,j.jabatan,d.departemen FROM pegawai2 p left join departemen2 d on d.iddep = p.iddep left join jabatan2 j on j.idjab = p.idjabatan where p.nik='$nik'");
	if($q){
		$data=array();
		while($r=$q->fetch_assoc()){
			$data[] = $r;
		}
		print json_encode($data);
	}
}
?>