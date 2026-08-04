<?php
include_once("dbcon.php");
$idsoal = isset($_POST['id'])?base64_decode($_POST['id']):'';
$periode = isset($_POST['periode'])?$_POST['periode']:'';
$nik = isset($_POST['nik'])?$_POST['nik']:'';
$tipe= isset($_POST['tipe'])?$_POST['tipe']:'';
if($periode!='' && $nik!=''){
    if($tipe==1){
		$sql=$db->query("SELECT * FROM jawab_ski_pegawai WHERE idsoal='".$idsoal."' and nik='".$nik."' and period='".$periode."'");
    }else{
		$qp = $db->query("SELECT j.jabatan from pegawai2 p LEFT JOIN jabatan2 j ON j.idjab=p.idjabatan where p.nik ='$nik'")->fetch_array();
		if(stripos($qp['jabatan'], 'DPB') !== false){
			$sql=$db->query("SELECT * FROM jawab_ski_pegawai WHERE idsoal='".$idsoal."' and nik='".$nik."' and period='".$periode."'");
		}else{
			$sql=$db->query("SELECT * FROM jawab_ski_kewajiban WHERE idsoal='".$idsoal."' and period='".$periode."'");
		}
	}
	if($sql){
        $a=1;
        print "<table id='myTable' class='table-responsive display table table-striped table-hover'><thead><tr><th>Nama Evidence</th><th>File</th><th></th></tr></thead><tbody>";
        while($r=$sql->fetch_array()){
			$nama="Nama file kosong";
			if($r['nama_file']!=''){$nama=$r['nama_file'];}
			if($tipe==1){
				$filee="fileSki/$r[file_upload]";
			}else{
				if(stripos($qp['jabatan'], 'DPB') !== false){
					$filee="fileSki/$r[file_upload]";
				}else{
					$filee="fileKewajiban/$r[file_upload]";
				}
			}
		    print "<tr><td><i>$nama</i></td><td>$r[file_upload]</td><td><a class='btn btn-primary btn-sm fa fa-download' href='$filee' target='_blank'></a><span onClick='hp($r[id]);' id='hapus' class='btn btn-danger btn-sm fa fa-trash'></span></td></tr>"; 
		$a++;   
        }
		print "</tbody></table></br></br>";   
    }
}
?>
<script></script>