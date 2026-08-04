<?php
include_once("dbcon.php");
$periode=isset($_POST['periode'])?$_POST['periode']:'';
$sql = $db->query("select p.nik,p.jml,p.penilai,m.jmlm,if(m.jmlm = p.jml,1,0) as proses from 
(SELECT nik,(if(tersimpan!='n',1,0)+if(verifikasi!='n',1,0)) as jml,GROUP_CONCAT(nikpenilai) as penilai FROM `penilaian_ski` where periode='$periode' and verifikasi='y' group by nik,quarter) p 
left join (SELECT nikmenilai,(if(penilai!='',1,0)+if(approver!='',1,0)) as jmlm FROM `menilai_ski` where periode='$periode') m on m.nikmenilai = p.nik");
$sukses=0;
$gagal=0;
if($sql){
	$qr = $db->query("DELETE FROM proses_penilaian_ski2 WHERE periode='$periode'"); 
    while($r=$sql->fetch_array()){
		if($r['proses']==1){
			$data = explode(',',$r['penilai']);
			$p1=isset($data[0])?$data[0]:'';

			$nik = $r['nik'];
			$sukses=0;
			$gagal=0;
			$q = $db->query("SELECT concat(p.periode,p.quarter,p.nik,p.idjabatan,'.',pd.idsoal) as id,p.nik as nik,p.periode,p.quarter,p.idjabatan,pd.idsoal, 
				sum(if('$p1'<>'',if(p.nikpenilai='$p1',pd.bobot,0),0)) as penilai
					FROM penilaiandetail_ski pd join penilaian_ski p on p.idpenilaian = pd.idpenilaian where p.nik='$nik' and p.periode='$periode' group by idsoal,p.quarter order by p.nikpenilai,pd.idsoal asc");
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
print "Sukses: ".$sukses."<br/>Gagal: ".$gagal;
}
?>
