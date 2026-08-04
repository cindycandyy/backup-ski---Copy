<?php
$k = isset($_POST['id'])?$_POST['id']:'';
if($k!=''){
	include_once("dbcon.php");
	$q = $db->query("SELECT jawaban FROM jawaban_ski2 where idsoal='$k'");
	if($q){
		print "<ul>";
		if($q->num_rows!=0){
			while($rs= $q->fetch_assoc()){
				print "<li>$rs[jawaban]</li>";
			}
		}
		print "</ul>";
	}
}
?>