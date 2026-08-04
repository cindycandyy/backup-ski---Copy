<?php
include_once("dbcon.php");
$periode = isset($_POST['tahun'])?$_POST['tahun']:'';
$nik = isset($_POST['nik'])?$_POST['nik']:'';
$page = isset($_POST['page'])?$_POST['page']:'';
if($periode!='' && $nik!=''){
    $tombol='';
	$qpeg=$db->query("SELECT sp.app_sdm,sp.periode,s.soal,s.idsoal,p.nik,sp.app,p.nama,sp.nama_jabatan as jabatan,d.departemen FROM standarpeg_ski sp left join soal_ski s on s.idsoal = sp.idsoal left join pegawai p on p.nik = sp.nik join departemen d on d.iddep = p.iddep join jabatan1 j on j.idjab = p.idjabatan where p.nik='$nik' and sp.periode='$periode' and s.idtipe !='2'");
	$tombol="<a class='btn btn-success btn-sm text-light' data-toggle='modal' data-target='#myModal' onClick=\"tambahSoal('','$periode','$nik','$page')\">Tambah</a> &nbsp;";
	//session_start();
	//if($_SESSION['jabatan']=='Manager'){
		$tombol .="<a class='btn btn-primary btn-sm text-light' data-toggle='modal' data-target='#myModal' onClick=\"appSoal('','$periode','$nik','$page')\">Approve</a> &nbsp;<a class='btn btn-danger btn-sm text-light' data-toggle='modal' data-target='#myModal' onClick=\"unappSoal('','$periode','$nik','$page')\">UnApprove</a>";
	//}
	if($qpeg->num_rows!=0){
		print $tombol;
		print "<table class='table table-hover'><thead><tr><th>Jabatan</th><th>No. Soal</th><th>Soal</th><th>App Menager</th><th>App SDM</th><th>Action</th></tr></thead><tbody>";
		while($rw = $qpeg->fetch_array()){
			if($rw['app']=='n'){
				$act = "<span class='btn btn-warning btn-xs' onClick=\"editSoal('$rw[idsoal]','$periode','$rw[nik]','$page')\" data-toggle=\"modal\" data-target=\"#myModal\"><em class='fa fa-edit'></em></span>&nbsp;&nbsp;<span class='btn btn-danger btn-xs' data-toggle='modal' data-target='#myModal' onClick=\"hp_('$rw[idsoal]','$periode','$rw[nik]')\"><em class='fa fa-trash'></em></span>";
			}else{
				$act ="";
			}
			print "<tr><td width='200px'>$rw[jabatan]</td><td>$rw[idsoal]</td><td width='400px'>$rw[soal]</td><td>$rw[app]</td><td>$rw[app_sdm]</td><td><span onClick=\"location.href='index.php?p=detailTargetSKI&tahun=$periode&nik=$nik&id=$rw[idsoal]&b=$page'\" class='btn btn-xs btn-primary fa fa-table'></span>&nbsp;&nbsp;$act</td></tr>";
		}
		print "</tbody></table>";
	}else{
		print "Data belum dibuat / belum di setujui admin SDM";
	}
	?>
	<script>
	function editSoal(a,b,c,d){
		$.ajax({
			url:'soal_ski_user_sdm.php',
			data:"act=edit"+"&tahun="+b+"&nik="+c+"&id="+a+"&page="+d,
			type:'POST',
			cache:false,
			success:function(htm){
				$("#bodi").html(htm);
			}
		});
	}
	function tambahSoal(a,b,c,d){
		$.ajax({
			url:'soal_ski_user_sdm.php',
			data:"act=add"+"&tahun="+b+"&nik="+c+"&id="+a+"&page="+d,
			type:'POST',
			cache:false,
			success:function(htm){
				$("#bodi").html(htm);
			}
		});
	}
	function appSoal(a,b,c,d){
		$.ajax({
			url:'soal_ski_user_sdm.php',
			data:"act=app"+"&tahun="+b+"&nik="+c+"&page="+d,
			type:'POST',
			cache:false,
			success:function(htm){
				$("#bodi").html(htm);
			}
		});
	}
	function unappSoal(a,b,c,d){
		$.ajax({
			url:'soal_ski_user_sdm.php',
			data:"act=unapp"+"&tahun="+b+"&nik="+c+"&page="+d,
			type:'POST',
			cache:false,
			success:function(htm){
				$("#bodi").html(htm);
			}
		});
	}
	function hp_(a,b,c){
		var dt = "Apakah anda yakin data Soal <b>"+a+"</b> di hapus ?<br/><span class='btn btn-warning btn-sm' onClick=\"hp_ok("+b+","+a+",'"+c+"')\">Hapus</span>&nbsp;&nbsp;<span class='btn btn-danger btn-sm' data-dismiss='modal'>Cancel</span>";
		$("#bodi").html(dt);
	}
	function hp_ok(a,b,c){
		$.ajax({
			url:'soal_ski_user_sdm.php',
			data:"act=hp_ok"+"&tahun="+a+"&id="+b+"&nik="+c,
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