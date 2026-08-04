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
    $sql = $db->query("TRUNCATE TABLE menilai_ski");
    $msg = "Semua data menilai ski pegawai berhasil dihapus";
}else{
    $stmt = $db->prepare("DELETE FROM menilai_ski WHERE periode = ?");
    $stmt->bind_param("s", $periode);
    $stmt->execute();
    $msg = "Data menilai ski pegawai periode $periode berhasil dihapus";
}

echo json_encode([
    "status" => "ok",
    "msg" => $msg
]);