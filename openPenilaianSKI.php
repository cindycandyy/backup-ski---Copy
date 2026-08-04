<?php
include_once("dbcon.php");
session_start();

$idx=isset($_POST['k'])?$_POST['k']:'';
$tipe=isset($_POST['tipe'])?$_POST['tipe']:'';
if($idx==''){
    ?>
    <p>
    <?php
    $id = isset($_GET['k'])?$_GET['k']:'';
    $tipe = isset($_GET['tipe'])?$_GET['tipe']:'';
   
    $q = $db->query("SELECT m.*,p.nama FROM penilaian_ski m left join pegawai2 p on p.nik = m.nik where m.idpenilaian='".base64_decode($id)."'");
    if($q){
        $r = $q->fetch_array();
    }
    if($tipe == 'penilai' && $r['verifikasi'] == 'y'){
        print "Membuka penilaian pegawai dengan status <b>PENILAI</b> juga akan berdampak pada status <b>APPROVER</b>. Apakah saudara yakin ingin melanjutkan ?";
    } else {
        print "Apakah saudara yakin ingin open penilaian untuk <b>".strtoupper($r['nama'])."</b> ?</p>";
    }
    ?>
        <div style='width:100%;' class='pull-right'><span onClick="jawab('<?php print $id;?>','<?php print $tipe;?>');" class="btn btn-success">OPEN</span>&nbsp;<button type="button" class="btn btn-success" data-dismiss="modal">BATAL</button></div>
        <br/><div class='badge badge-warning' style='width:100%;' id="pesan2"></div>
    <script>
    function jawab(x,y){
    	$.ajax({
    		url:"openPenilaianSKI.php",
			data:"k="+x+"&tipe="+y,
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
    $qs = $db->query("SELECT pn.nikpenilai,p.idjabatan,sp.jml FROM penilaian_ski pn left join pegawai2 p on p.nik = pn.nik left join (select peg.nik as nik,count(stdx.idsoal) as jml from standarpeg_ski2 stdx left join pegawai2 peg on peg.nik = stdx.nik group by peg.nik) sp on sp.nik = p.nik WHERE pn.idpenilaian='".base64_decode($idx)."'")->fetch_array();
    $qj = $db->query("SELECT count(idsoal) as jml from penilaiandetail_ski WHERE idpenilaian='".base64_decode($idx)."' GROUP BY idpenilaian")->fetch_array();
    if($qs['jml']==$qj['jml']){
        if($tipe !== 'penilai'){
            $q = $db->query("UPDATE penilaian_ski SET verifikasi='n', verifikator='' WHERE idpenilaian='".base64_decode($idx)."'");
        } else {
            $q = $db->query("UPDATE penilaian_ski SET tersimpan='n', status='proses', verifikasi='n', verifikator='' WHERE idpenilaian='".base64_decode($idx)."'");
        }
    	print "<script>location.href='index.php?p=penilaian_adminski';</script>";
    }else{
    	print "Cek kembali Soal Anda, apakah ada soal yang belum dijawab atau kelebihan menjawab !";
    }
}
?>