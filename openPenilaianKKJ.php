<?php
include_once("dbcon.php");
session_start();

$idx=isset($_POST['k'])?$_POST['k']:'';
if($idx==''){
    ?>
    <p>
    <?php
    $id = isset($_GET['k'])?$_GET['k']:'';
   
    $q = $db->query("SELECT m.*,p.nama FROM penilaian2 m left join pegawai2 p on p.nik = m.nikmenilai where m.idpenilaian='".base64_decode($id)."'");
    if($q){
        $r = $q->fetch_array();
    }
    ?>
    Apakah saudara yakin ingin open penilaian untuk <b><?php print strtoupper($r['nama']);?></b> ?
    </p>
    <div style='width:100%;' class='pull-right'><span onClick="jawab('<?php print $id;?>');" class="btn btn-success">OPEN</span>&nbsp;<button type="button" class="btn btn-success" data-dismiss="modal">BATAL</button></div><br/>
    <div class='badge badge-warning' style='width:100%;' id="pesan2"></div>
    <script>
    function jawab(x){
    	$.ajax({
    		url:"openPenilaianKKJ.php",
			data:"k="+x,
    		type:'POST',
    		cache:false,
    		beforeSend:function(){
    			$("#pesan2").html("Memuat Data...");
    		},
    		success:function(html){
    			$("#pesan2").html(html);
    		}
    	});
    }
    </script>
<?php
}else{
    //open kembali
    $qs = $db->query("SELECT pn.nikpenilai,p.idjabatan,sp.jml FROM penilaian2 pn left join pegawai2 p on p.nik = pn.nikmenilai left join (select jb.idjab as idjabatan,count(stdx.idsoal) as jml from standarpeg2 stdx left join jabatan2 jb on jb.idjab = stdx.idjabatan where stdx.std>0 group by jb.idjab) sp on sp.idjabatan = p.idjabatan WHERE pn.idpenilaian='".base64_decode($idx)."'")->fetch_array();
    $qj = $db->query("SELECT count(idsoal) as jml from penilaiandetail2 WHERE idpenilaian='".base64_decode($idx)."' GROUP BY idpenilaian")->fetch_array();
    if($qs['jml']==$qj['jml']){
    	$q = $db->query("UPDATE penilaian2 SET tersimpan='n', status='' WHERE idpenilaian='".base64_decode($idx)."'");
    	print "<script>location.href='index.php?p=penilaian_admin';</script>";
    }else{
    	print "Cek kembali Soal Anda, apakah ada soal yang belum dijawab atau kelebihan menjawab !";
    }
}
?>