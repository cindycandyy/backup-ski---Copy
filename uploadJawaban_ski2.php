<?php

$idsoal = isset($_POST['idjawab'])?base64_decode($_POST['idjawab']):'';
$period = isset($_POST['period'])?$_POST['period']:'';
$jelas= isset($_POST['jelas'])?$_POST['jelas']:'';
$fileName = isset($_FILES['filee'])?$_FILES['filee']['name']:'';
$temp = explode(".", $fileName);

$allowTypes = array('pdf', 'doc', 'docx', 'jpg', 'png', 'jpeg', 'gif','xls','xlsx'); 
     
if($fileName!='' && $idsoal!='' && $period!='' ){
	if(end($temp)=='pdf' || end($temp)=='xls' || end($temp)=='xlsx'){ 
		
		//print $newfilename;
		include_once("dbcon.php");
		$q = $db->query("SELECT file_upload from jawab_ski_kewajiban WHERE period='$period' and idsoal='$idsoal'");
		
		$newfilename = $period . '_' . $idsoal .'.' . end($temp);
		//if($q==0){
			$qx = $db->query("INSERT INTO jawab_ski_kewajiban SET penjelasan='$jelas',period='$period', idsoal='$idsoal', file_upload='$newfilename'");
			if($qx){
				//upload filenya
				move_uploaded_file($_FILES["filee"]["tmp_name"], "fileKewajiban/" . $newfilename);
				print "oke";
			}else{
				print "err";
			}
	}//jika nama file pdf atau exlcs
}
?>