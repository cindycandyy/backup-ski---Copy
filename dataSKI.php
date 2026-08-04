<?php
include_once("dbcon.php");
$idsoal = isset($_POST['id'])?base64_decode($_POST['id']):'';
$periode = isset($_POST['periode'])?$_POST['periode']:'';
$nik = isset($_POST['nik'])?$_POST['nik']:'';
//print $periode.'-'.$nik;
if($periode!='' && $nik!=''){
    $sql=$db->query("SELECT * FROM jawab_ski_pegawai WHERE idsoal='".$idsoal."' and nik='".$nik."' and period='".$periode."'");
    if($sql){
        $a=1;
        print "<table id='myTable' class='table-responsive display table table-striped table-hover'><thead><tr><th>Nama Evidence</th><th>File</th><th></th></tr></thead><tbody>";
        while($r=$sql->fetch_array()){
			$nama="Nama file kosong";
			if($r['nama_file']!=''){$nama=$r['nama_file'];}
			
		    print "<tr><td><i>$nama</i></td><td>$r[file_upload]</td><td><a class='btn btn-primary btn-sm fa fa-download' href='fileSki/$r[file_upload]' target='_blank'></a><span onClick='hp($r[id]);' id='hapus' class='btn btn-danger btn-sm fa fa-trash'></span></td></tr>"; 
		    $a++;
        }
		print "</tbody></table></br></br>";
    }
}
?>
<script></script>