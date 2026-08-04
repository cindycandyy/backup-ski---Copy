<?php
include_once("dbcon.php");
$act = isset($_POST['act'])?$_POST['act']:'';
if($act=='edit'){
	$id = isset($_POST['id'])?$_POST['id']:'';
	$tahun = isset($_POST['tahun'])?$_POST['tahun']:'';
	$nik = isset($_POST['nik'])?$_POST['nik']:'';
	$page = isset($_POST['page'])?$_POST['page']:'';
	$q = $db->query("SELECT idsoal,soal from soal_ski where idsoal='$id' and periode='$tahun'");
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
		$qp = $db->query("SELECT j.jabatan,j.iddep FROM pegawai p left join jabatan j on j.id = p.idjabatan where nik='$nik'")->fetch_array();
		$q = $db->query("insert into soal_ski set nik='$nik',soal='$soal',idtipe=1,iddep='".$qp['iddep']."',app='n',jabatan='".$qp['jabatan']."',periode='$tahun'");
		if($q){
			$qs = $db->query("SELECT idsoal FROM soal_ski where nik='$nik' and periode='$tahun' and soal='$soal'")->fetch_array();
			$qo = $db->query("insert into standarpeg_ski set nik='$nik',nama_jabatan='".$qp['jabatan']."',iddep='".$qp['iddep']."',idsoal='".$qs['idsoal']."',periode='$tahun'");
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
		$soal = isset($_POST['soal'])?base64_decode($_POST['soal']):'';
		$qp = $db->query("SELECT j.jabatan,j.iddep FROM pegawai p left join jabatan j on j.id = p.idjabatan where nik='$nik'")->fetch_array();
		$q = $db->query("update soal_ski set soal='$soal',idtipe=1,iddep='".$qp['iddep']."',jabatan='".$qp['jabatan']."',periode='$tahun' where idsoal='$id'");
		if($q){
			print "Data telah diubah<script>location.href='index.php?p=".$page."&tahun=".$tahun."&nik=".$nik."';</script>";
		}
	}
	if($act=='app'){
		$tahun = isset($_POST['tahun'])?$_POST['tahun']:'';
		$nik = isset($_POST['nik'])?$_POST['nik']:'';
		$page = isset($_POST['page'])?$_POST['page']:'';
		$q = $db->query("update standarpeg_ski set app_sdm='y' where nik='$nik' and periode='$tahun'");
		$qx = $db->query("update soal_ski set app='y' where nik='$nik' and periode='$tahun'");
		if($q){
			print "Data telah diubah<script>location.href='index.php?p=".$page."&tahun=".$tahun."&nik=".$nik."';</script>";
		}
	}
	if($act=='unapp'){
		$tahun = isset($_POST['tahun'])?$_POST['tahun']:'';
		$page = isset($_POST['page'])?$_POST['page']:'';
		$nik = isset($_POST['nik'])?$_POST['nik']:'';
		$q = $db->query("update standarpeg_ski set app_sdm='n',app='n' where nik='$nik' and periode='$tahun'");
		$qx = $db->query("update soal_ski set app='n' where nik='$nik' and periode='$tahun'");
		if($q){
			print "Data telah diubah<script>location.href='index.php?p=".$page."&tahun=".$tahun."&nik=".$nik."';</script>";
		}
	}
	if($act=='hp_ok'){
		$tahun = isset($_POST['tahun'])?$_POST['tahun']:'';
		$id = isset($_POST['id'])?$_POST['id']:'';
		$nik = isset($_POST['nik'])?$_POST['nik']:'';
		
		$q = $db->query("DELETE FROM soal_ski WHERE idsoal='$id'");
		if($q){			
		
			$qs = $db->query("DELETE FROM standarpeg_ski WHERE nik='$nik' and periode='$tahun' and idsoal='$id'");
			print "Data telah dihapus<script>location.reload();</script>";
		}
	}
?>