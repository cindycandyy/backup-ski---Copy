<?php
include_once("dbcon.php");
$periode = isset($_GET['tahun'])?$_GET['tahun']:'';
$nik = isset($_GET['nik'])?$_GET['nik']:'';
$id = isset($_GET['id'])?$_GET['id']:'';
$page = isset($_GET['b'])?$_GET['b']:'';
$hal = isset($_GET['p'])?$_GET['p']:'';
if($periode!='' && $nik!='' && $id!=''){
	$q=$db->query("SELECT app FROM standarpeg_ski2 where periode='$periode' and idsoal='$id' and nik='$nik'")->fetch_array();
   	if($q['app']=='n'){
	   $tb = "<a class='btn btn-success btn-sm text-light' data-toggle='modal' data-target='#myModal' onClick=\"tambahSoal('$id','$periode')\">Tambah</a>";
	}else{
		$tb='';
	}
	$qpeg=$db->query("SELECT * FROM jawaban_ski2 where idsoal='$id' order by nourut asc");
	print "<div class='card'><div class='card-body'>$tb &nbsp;<a class='btn btn-info btn-sm text-light' href='index.php?p=".$page."&tahun=".$periode."&nik=".$nik."'>Kembali</a>
	<table class='table table-hover'><thead><tr><th>ID</th><th>Jawaban</th><th>Bobot</th><th>Urut</th><th>Action</th></tr></thead><tbody>";
	while($rw = $qpeg->fetch_array()){
	    if($q['app']=='n'){
	        $act = "<span class='btn btn-warning btn-xs' onClick=\"editSoal('$rw[idjawab]','$rw[idsoal]')\" data-toggle=\"modal\" data-target=\"#myModal\"><em class='fa fa-edit'></em></span>&nbsp;&nbsp;<span class='btn btn-danger btn-xs'class='btn btn-warning btn-xs' onClick=\"hp('$rw[idjawab]','$rw[idsoal]')\" data-toggle=\"modal\" data-target=\"#myModal\"><em class='fa fa-trash'></em></span>";
	    }else{
	        $act ="";
	    }
	    print "<tr><td width='200px'>$rw[idjawab]</td><td width='400px'>$rw[jawaban]</td><td>$rw[bobot]</td><td>$rw[nourut]</td><td>$act</td></tr>";
	}
	print "</tbody></table></div></div>";
	?>
	<div id="myModal" class="modal" tabindex="-1" role="dialog">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
		<div class="modal-header">
			<h5 class="modal-title">Jawaban SKI</h5>
			<button type="button" class="close" data-dismiss="modal" aria-label="Close">
			<span aria-hidden="true">&times;</span>
			</button>
		</div>
		<div class="modal-body" id="bodi">
			<p>memuat data...</p>
		</div>
		</div>
	</div>
	</div>
	<script>
	function editSoal(a,b){
		$.ajax({
			url:'jawab_ski_user.php',
			data:"act=edit"+"&idsoal="+b+"&id="+a,
			type:'POST',
			cache:false,
			beforeSend:function(){
				$("#bodi").html('');		
			},
			success:function(htm){
				$("#bodi").html(htm);
			}
		});
	}
	function tambahSoal(a,b){
		$.ajax({
			url:'jawab_ski_user.php',
			data:"act=add"+"&tahun="+b+"&id="+a,
			type:'POST',
			cache:false,
			beforeSend:function(){
				$("#bodi").html('');		
			},
			success:function(htm){
				$("#bodi").html(htm);
			}
		});
	}
	function hp(a,b){
		$("#bodi").html('Apakah anda yakin data ID <b>'+a+'</b> dihapus ?<br/><span class="btn btn-warning btn-sm" onClick="hp_ok(\''+a+'\',\''+b+'\')">Hapus</span>&nbsp;&nbsp;<span class="btn btn-danger btn-sm" data-dismiss="modal">Cancel</span>');
	}
	function hp_ok(a,b){
		$.ajax({
			url:'jawab_ski_user.php',
			data:"act=hp_ok"+"&idsoal="+b+"&id="+a,
			type:'POST',
			cache:false,
			beforeSend:function(){
				$("#bodi").html('');		
			},
			success:function(htm){
				$("#bodi").html(htm);
			}
		});
	}
	</script>
	<?php
}else{
    print "Cek inputan pencarian apakah sudah benar ?";
}
?>