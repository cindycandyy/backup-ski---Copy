<?php
session_start();
$n = isset($_POST['id']) ? base64_decode($_POST['id']):'';
$s = isset($_POST['sandi']) ? trim($_POST['sandi']):'';
$r = isset($_POST['resandi']) ? trim($_POST['resandi']) : '';

if($n !== $_SESSION['nik']){
    echo "Akses tidak sah";
    exit;
}
if($s !== $r){
    print "Konfirmasi sandi tidak cocok";
    exit;
}
if(!ctype_digit($s)){
	print "Sandi hanya boleh angka";
	exit;
}
if($n!='' && $s!=''){
	include_once("dbcon.php");
	// hash password
    // $hash = password_hash($s, PASSWORD_DEFAULT);

    // $stmt = $db->prepare("UPDATE pegawai2 SET sandi=? WHERE nik=?");
    // $stmt->bind_param("ss", $hash, $n);

    // if($stmt->execute()){
    //     echo "Sandi berhasil dirubah";
    // } else {
    //     echo "Gagal merubah sandi";
    // }
	$q = $db->query("UPDATE pegawai2 SET sandi=MD5('".$s."') WHERE nik='$n'");
	if($q){
		print "Sandi berhasil dirubah";
	}else{
		print "Gagal merubah sandi";
	}
}
?>