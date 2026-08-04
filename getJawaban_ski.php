<?php
$k = isset($_POST['k'])?$_POST['k']:'';
if($k!=''){
	include_once("dbcon.php");
	session_start();
	$year=$_SESSION['tahun'];
	$qtipe = $db->query("SELECT * FROM tipe_ski");
	$y=array();
	$x=array();
	$m=array();
	while($rt=$qtipe->fetch_array()){
	if($rt['idtipe']==1){	
		$q = $db->query("SELECT count(js.id) as jml,js.nik,js.period,js.idsoal,js.id,s.idtipe,js.penjelasan,js.file_upload,s.soal FROM jawab_ski_pegawai js left join soal_ski2 s on s.idsoal = js.idsoal where js.period='$year' and js.nik='".base64_decode($k)."' group by js.idsoal");
		if($q){
			if($q->num_rows!=0){
				while($rs= $q->fetch_assoc()){
					$x[] = $rs;
				}
			}
		}
	}else{
		//cek pegawai yasida atau jawaban ski
		$qp = $db->query("SELECT j.jabatan from pegawai2 p LEFT JOIN jabatan2 j ON j.idjab=p.idjabatan where p.nik ='".base64_decode($k)."'")->fetch_array();
		if(stripos($qp['jabatan'], 'DPB') !== false){
			$q = $db->query("SELECT count(js.id) as jml,js.period,js.idsoal,js.id,s.idtipe,js.file_upload,js.penjelasan,s.soal FROM jawab_ski_pegawai js left join soal_ski2 s on s.idsoal = js.idsoal where js.period='$year' and js.nik='".base64_decode($k)."' group by js.idsoal");
		}else{
			$q = $db->query("SELECT count(js.id) as jml,js.period,js.idsoal,js.id,s.idtipe,js.file_upload,js.penjelasan,s.soal FROM jawab_ski_kewajiban js left join soal_ski2 s on s.idsoal = js.idsoal where js.period='$year' group by js.idsoal");
		}
		if($q){
			if($q->num_rows!=0){			
				while($rs= $q->fetch_assoc()){
					$y[] = $rs;
				}
			}
		}
	}
	}
	if($y){
		$m = array_merge($x,$y);
	}else{
		$m =$x;	
	}
	$dat=array("pesan"=>"berhasil","data"=>$m);
	print json_encode($dat);
}
?>