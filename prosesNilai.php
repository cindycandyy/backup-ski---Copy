<?php
include_once("dbcon.php");
$periode=isset($_POST['periode'])?$_POST['periode']:'';
$sql = $db->query("select p.nikmenilai,p.jml,p.penilai,m.jmlm,if(m.jmlm = p.jml,1,0) as proses from 
(SELECT nikmenilai,count(nikmenilai) as jml,GROUP_CONCAT(nikpenilai) as penilai FROM `penilaian2` where periode='$periode' and tersimpan='y' group by nikmenilai) p 
left join (SELECT penilai,(if(menilai1!='',1,0)+if(menilai2!='',1,0)+if(menilai3!='',1,0)+if(menilai4!='',1,0)+if(menilai5!='',1,0)+if(menilai6!='',1,0)+if(menilai7!='',1,0)+if(menilai8!='',1,0)+if(menilai9!='',1,0)+if(menilai10!='',1,0)) as jmlm FROM `menilai2` where periode='$periode') m 
on m.penilai = p.nikmenilai");
$sukses=0;
$gagal=0;
if($sql){
	$qr = $db->query("DELETE FROM proses_penilaian2 WHERE periode='$periode'"); 
    while($r=$sql->fetch_array()){
		if($r['proses']==1){
			$data = explode(',',$r['penilai']);
			$p1=isset($data[0])?$data[0]:'';
			$p2=isset($data[1])?$data[1]:'';
			$p3=isset($data[2])?$data[2]:'';
			$p4=isset($data[3])?$data[3]:'';
			$p5=isset($data[4])?$data[4]:'';
			$p6=isset($data[5])?$data[5]:'';
			$p7=isset($data[6])?$data[6]:'';
			$p8=isset($data[7])?$data[7]:'';
			$p9=isset($data[8])?$data[8]:'';
			$p10=isset($data[9])?$data[9]:'';
			$nik = $r['nikmenilai'];
			$sukses=0;
			$gagal=0;
			$q = $db->query("SELECT concat(p.periode,p.nikmenilai,p.idjabatan,pd.idsoal) as id,p.nikmenilai as nik,p.periode,p.idjabatan,pd.idsoal,pd.std, 
				sum(if('$p1'<>'',if(p.nikpenilai='$p1',pd.bobot,0),0)) as penilai1, sum(if('$p2'<>'',if(p.nikpenilai='$p2',pd.bobot,0),0)) as penilai2, 
				sum(if('$p3'<>'',if(p.nikpenilai='$p3',pd.bobot,0),0)) as penilai3, sum(if('$p4'<>'',if(p.nikpenilai='$p4',pd.bobot,0),0)) as penilai4, 
				sum(if('$p5'<>'',if(p.nikpenilai='$p5',pd.bobot,0),0)) as penilai5,sum(if('$p6'<>'',if(p.nikpenilai='$p6',pd.bobot,0),0)) as penilai6,
				sum(if('$p7'<>'',if(p.nikpenilai='$p7',pd.bobot,0),0)) as penilai7,sum(if('$p8'<>'',if(p.nikpenilai='$p8',pd.bobot,0),0)) as penilai8,
				sum(if('$p9'<>'',if(p.nikpenilai='$p9',pd.bobot,0),0)) as penilai9,sum(if('$p10'<>'',if(p.nikpenilai='$p10',pd.bobot,0),0)) as penilai10
				FROM penilaiandetail2 pd join penilaian2 p on p.idpenilaian = pd.idpenilaian where p.nikmenilai='$nik' and p.periode='$periode' group by idsoal order by p.nikpenilai,pd.idsoal asc");
			while($rs = $q->fetch_array()){
				$data = $db->query("REPLACE INTO proses_penilaian2 SET periode='$rs[periode]',id='$rs[id]',nik='$rs[nik]',idjabatan='$rs[idjabatan]',idsoal='$rs[idsoal]',std='$rs[std]',
				penilai1='$rs[penilai1]',penilai2='$rs[penilai2]',penilai3='$rs[penilai3]',penilai4='$rs[penilai4]',penilai5='$rs[penilai5]',penilai6='$rs[penilai6]',penilai7='$rs[penilai7]'
				,penilai8='$rs[penilai8]',penilai9='$rs[penilai9]',penilai10='$rs[penilai10]'");
				if($data){
					$sukses++;
				}else{
					$gagal++;
				}
			}
//    print json_encode($datax);
		}//jika jumlah penilai=menilai maka lakukanproses
    }
print "Sukses: ".$sukses."<br/>Gagal: ".$gagal;
}
?>
