<?php
$p = isset($_POST['p'])?$_POST['p']:'';

if($p=='verifikasi_ski'){
	$data = isset($_POST['jwb'])?$_POST['jwb']:'';
	$id = isset($_POST['k'])?$_POST['k']:$_GET['k'];
	$ver = isset($_POST['ver'])?$_POST['ver']:'n';
	$x = explode(",",$data);
	$datax=[];
	include_once("dbcon.php");
	session_start();
    $nik = isset($_SESSION['nik'])?$_SESSION['nik']:'';

	$qcek = $db->query("SELECT * FROM penilaiandetail_ski WHERE idpenilaian='$id'");
	if($qcek->num_rows!=0){
		$q = $db->query("DELETE FROM penilaiandetail_ski WHERE idpenilaian='$id'");
	}
	foreach($x as $key=>$value){
		$dat = explode(".",$value);
		$q = $db->query("INSERT INTO penilaiandetail_ski SET idpenilaian='$id',idsoal='$dat[0]',idjawaban='$dat[1]',bobot='$dat[2]'");
	}
	$qq = $db->query("UPDATE penilaian_ski SET verifikasi='$ver',verifikator='$nik',tgl_verifikasi=NOW() WHERE idpenilaian='$id'");

	$qp = $db->query(query: "SELECT periode,quarter,nik FROM penilaian_ski WHERE idpenilaian='$id'")->fetch_array();
	$nikpegawai = $qp['nik'];
	$periode=$qp['periode'];
	$kuartal=$qp['quarter'];

	$sql = $db->query("select p.nik,p.jml,p.penilai,m.jmlm,if(m.jmlm = p.jml,1,0) as proses from 
	(SELECT nik,(if(tersimpan!='n',1,0)+if(verifikasi!='n',1,0)) as jml,GROUP_CONCAT(nikpenilai) as penilai FROM `penilaian_ski` where periode='$periode' and quarter='$kuartal' and verifikasi='y' and nik='$nikpegawai' group by nik,quarter) p 
	left join (SELECT nikmenilai,(if(penilai!='',1,0)+if(approver!='',1,0)) as jmlm FROM `menilai_ski` where periode='$periode' and nikmenilai='$nikpegawai') m on m.nikmenilai = p.nik where p.nik='$nikpegawai'");

	$sukses=0;
	$gagal=0;
	if($sql){
		$qr = $db->query("DELETE FROM proses_penilaian_ski2 WHERE periode='$periode' and nik='$nikpegawai' and quarter='$kuartal'");
		while($r=$sql->fetch_array()){
			if($r['proses']==1){
				$data = explode(',',$r['penilai']);
				$p1=isset($data[0])?$data[0]:'';
					
				$sukses=0;
				$gagal=0;
				$q = $db->query("SELECT concat(p.periode,p.quarter,p.nik,p.idjabatan,'.',pd.idsoal) as id,p.nik as nik,p.periode,p.quarter,p.idjabatan,pd.idsoal, 
					sum(if('$p1'<>'',if(p.nikpenilai='$p1',pd.bobot,0),0)) as penilai
						FROM penilaiandetail_ski pd join penilaian_ski p on p.idpenilaian = pd.idpenilaian where p.nik='$nikpegawai' and p.periode='$periode' group by idsoal,p.quarter order by p.nikpenilai,pd.idsoal asc");
				while($rs = $q->fetch_array()){
					$data = $db->query("REPLACE INTO proses_penilaian_ski2 SET periode='$rs[periode]',quarter='$rs[quarter]',id='$rs[id]',nik='$rs[nik]',idjabatan='$rs[idjabatan]',idsoal='$rs[idsoal]',penilai='$rs[penilai]'");
					if($data){
						$sukses++;
					}else{
						$gagal++;
					}
				}
				//    print json_encode($datax);
			}//lakukanperhitungan apabila penilai lengkap
		}
		//print "Sukses: ".$sukses."<br/>Gagal: ".$gagal;
		print "sukses";
	}
}
?>