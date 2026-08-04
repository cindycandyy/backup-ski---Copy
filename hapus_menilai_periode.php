<?php
include_once "dbcon.php";
$periode = isset($_POST['periode'])?$_POST['periode']:'';
if($periode == ''){
    echo json_encode([
        "status" => "error",
        "msg" => "Periode tidak valid"
    ]);
    exit;
}
if($periode === 'semua'){
    $sql = $db->query("TRUNCATE TABLE menilai2");
    $msg = "Semua data menilai pegawai berhasil dihapus";
}else{
    $stmt = $db->prepare("DELETE FROM menilai2 WHERE periode = ?");
    $stmt->bind_param("s", $periode);
    $stmt->execute();
    $msg = "Data menilai pegawai periode $periode berhasil dihapus";
}

echo json_encode([
    "status" => "ok",
    "msg" => $msg
]);