<?php
include_once("dbcon.php");
$id = isset($_POST['id'])?$_POST['id']:'';
if($id){
    $direktori="fileKewajiban/";
    $q = $db->query("select file_upload from jawab_ski_kewajiban where id='$id'");
    $r = $q->fetch_array();
    $qx = $db->query("delete from jawab_ski_kewajiban where id='$id'");
    if($qx){
        if (file_exists($direktori.$r['file_upload'])) {
            unlink($direktori.$r['file_upload']);
        } else {
            //echo "File tidak ditemukan";
        }
    }
    //print "delete from jawab_ski_pegawai where id='$id'";
    print "oke";
}
?>