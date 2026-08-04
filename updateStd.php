<?php
include_once("dbcon.php");
$q=$db->query("SELECT st.* FROM standarpeg st left join jabatan j on j.idjab1 = st.idjabatan left join pegawai p on p.idjabatan = j.id WHERE nik='TP13246'");
$id='3592';
while($r = $q->fetch_array()){
$q1 = $db->query("INSERT INTO standarpeg SET id='$id',idjabatan='14.4',iddep='14',idsoal='$r[idsoal]',std='$r[std]'");
$id++;
}
?>