<?php
include_once("dbcon.php");
	$id=isset($_POST['i'])?$_POST['i']:'';
	$pilih = isset($_POST['get'])?$_POST['get']:'';
	if($id!='' && $pilih!=''){
	    switch($pilih){
			case "tipe_kkj":
				$q = $db->query("DELETE FROM tipe WHERE idtipe='$id'");
			break;
			case "soal_kkj":
				$qs = $db->query("DELETE FROM standarpeg2 WHERE idsoal='$id'");
				$qj = $db->query("DELETE FROM jawaban WHERE idsoal='$id'");
				$q = $db->query("DELETE FROM soal WHERE idsoal='$id'");
			break;
			case "jawabkkj":
				$q = $db->query("DELETE FROM jawaban WHERE idjawaban='$id'");
			break;
			case "std_kkj":
				$q = $db->query("DELETE FROM standarpeg2 WHERE id='$id'");
			break;
			case "tipe_ski":
				$q = $db->query("DELETE FROM tipe_ski WHERE idtipe='$id'");
			break;
			case "soal_ski":
				$q = $db->query("DELETE FROM soal_ski WHERE idsoal='$id'");
			break;
			case "jawabski":
				$q = $db->query("DELETE FROM jawaban_ski WHERE idjawab='$id'");
			break;
			case "tipe_hard":
				$q = $db->query("DELETE FROM tipe_hard WHERE idtipe='$id'");
			break;
			// case "soal_hard":
			//     $q = $db->query("DELETE FROM soal_hard WHERE idsoal='$id'");
			// break;
			case "jawabhard":
				$q = $db->query("DELETE FROM jawaban_hard WHERE idjawab='$id'");
			break;
			case "jabatan":
				$q = $db->query("DELETE FROM jabatan2 WHERE idjab='$id'");
			break;
			case "departemen":
				$q = $db->query("DELETE FROM departemen2 WHERE iddep='$id'");
			break;
			case "pegawai":
				$q = $db->query("DELETE FROM pegawai2 WHERE idpegawai='$id'");
			break;
			case "penilaian":
				$qz = $db->query("SELECT periode,penilai FROM menilai2 WHERE id='$id'");
				if($qz){
					$rz=$qz->fetch_array();
					$nik = $rz['penilai'];
					$tahun = $rz['periode'];
				}
				$idpenilaian = [];
				$qp = $db->query("SELECT idpenilaian FROM penilaian2 WHERE nikmenilai='$nik' 
					AND periode='$tahun'");
				while($row = $qp->fetch_assoc()){
					$idpenilaian[] = (int)$row['idpenilaian'];
				}
				if(!empty($idpenilaian)){
					$ids = implode(",", $idpenilaian);
					$db->query("DELETE FROM penilaiandetail2 WHERE idpenilaian IN ($ids)");
					$db->query("DELETE FROM penilaian2 WHERE idpenilaian IN ($ids)");
				}
				$db->query("DELETE FROM prosespenilaian2 WHERE nik='$nik' AND periode='$tahun'");
				$q = $db->query("DELETE FROM menilai2 WHERE id='$id'");
			break;
			case "penilaian_ski":
				$q = $db->query("DELETE FROM menilai_ski WHERE id='$id'");
			break;
	    }
	    if($q){
			print 'Berhasil dihapus';
		}else{
			print 'Gagal dihapus';
		}
		
	}else{
	    print 'Gagal dihapus';
	}
?>