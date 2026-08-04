<?php
include_once("dbcon.php");
$data = isset($_POST['data'])?$_POST['data']:'';
switch($data){
    case "pegawai":
        $iddep = isset($_POST['iddep'])?$_POST['iddep']:'';
        $s = $db->query("SELECT * FROM pegawai WHERE iddep='$iddep' order by nama asc");
        if($s){
            print "<div class='form-group'><label>Pegawai</label><select id='nik' name='nik' class='form-control'><option value=''>Pilih Pegawai</option>";
            while($r=$s->fetch_assoc()){
                print "<option value='$r[nik]'>$r[nama] - $r[nik]</option>";
            }
            print "</select></div>";
        }
        break;
         case "getKewajiban":
        $iddep = isset($_POST['iddep'])?$_POST['iddep']:'';
        $periode = isset($_POST['periode'])?$_POST['periode']:'';
        $nik = isset($_POST['nik'])?$_POST['nik']:'';
        if($iddep=='15'){
        $s = $db->query("SELECT * FROM soal_ski_wajib WHERE iddep='$iddep' and idtipe='2' and nik='$nik' and periode='$periode' order by nama asc");
        }else{
            $s = $db->query("SELECT * FROM soal_ski_wajib WHERE iddep='$iddep' and idtipe='2' and periode='$periode' order by nama asc");
        }
        if($s){
            print "<table><tr><th>No</th><th>Soal</th></tr>";
            while($r=$s->fetch_assoc()){
                print "<option value='$r[nik]'>$r[nama] - $r[nik]</option>";
            }
            print "</select></div>";
        }
        break;
}
?>