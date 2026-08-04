<?php

$idsoal = isset($_POST['idjawab'])?base64_decode($_POST['idjawab']):'';
$nik = isset($_POST['nik'])?$_POST['nik']:'';
$nama = isset($_POST['nama'])?$_POST['nama']:'';
$period = isset($_POST['period'])?$_POST['period']:'';
$jelas = isset($_POST['jelas'])?$_POST['jelas']:'';

$fileName = isset($_FILES['filee'])?$_FILES['filee']['name']:'';
$temp = explode(".", $fileName);

$allowTypes = array('pdf', 'doc', 'docx', 'jpg', 'png', 'jpeg', 'gif','xls','xlsx'); 
     
if($fileName!='' && $nik!='' && $idsoal!='' && $period!='' ){
	if(end($temp)=='pdf' || end($temp)=='xls' || end($temp)=='xlsx'){ 
		
		//print $newfilename;
		include_once("dbcon.php");
		$q = $db->query("SELECT fileke from jawab_ski_pegawai WHERE period='$period' and nik ='$nik' and idsoal='$idsoal' ORDER BY fileke desc limit 0,1");
		$fileke=1;	
		if($q){
			$r = $q->fetch_array();
			$fileke=$r['fileke']+1;
		}
		$newfilename = $period . '_' . $nik . '_' . $idsoal .'_'.$fileke .'.' . end($temp);

		//if($q==0){
		$qx = $db->query("INSERT INTO jawab_ski_pegawai SET fileke='$fileke',penjelasan='$jelas',nama_file='$nama',period='$period', nik ='$nik', idsoal='$idsoal', file_upload='$newfilename'");
		if($qx){
			move_uploaded_file($_FILES["filee"]["tmp_name"], "fileSki/" . $newfilename);
			print "oke";
		}else{
			print "err";
		}
	}//jika nama file pdf atau exlcs
}
?>