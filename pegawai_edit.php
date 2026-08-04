<?php
include_once("dbcon.php");
$data=isset($_POST['data'])?$_POST['data']:'';;
if($data!=''){
	$nik = isset($_POST['nik'])?strtoupper($_POST['nik']):'';
	$nama = isset($_POST['nama'])?$_POST['nama']:'';
	$sandi = isset($_POST['sandi'])?$_POST['sandi']:'';
	$dep = isset($_POST['dep'])?$_POST['dep']:'';
	$idjab = isset($_POST['idjab'])?$_POST['idjab']:'';
	
	if($sandi!=''){
		$q = $db->query("UPDATE pegawai2 SET nik='$nik',idjabatan='$idjab',iddep='$dep',sandi=MD5('".$sandi."'),nama='$nama' WHERE nik='$nik'");
        if($q){
            $pesan='Pesan : Berhasil disimpan';
        }else{
            $pesan='Pesan : Gagal disimpan';
        }
	}else{
		$q = $db->query("UPDATE pegawai2 SET nik='$nik',idjabatan='$idjab',iddep='$dep',nama='$nama' WHERE nik='$nik'");
        if($q){
            $pesan='Pesan : Berhasil disimpan';
        }else{
            $pesan='Pesan : Gagal disimpan';
        }
	}
    //perfilean
    $newBahan = '';
    //bahan
    if(isset($_FILES['foto'])){
        $temp_1 = explode(".", $_FILES["foto"]["name"]);
        $ekstensi = end($temp_1);
        if($ekstensi=='png' && $_FILES['foto']['size'] < 2485760){
            $newBahan = $nik.".png";
            move_uploaded_file($_FILES["foto"]["tmp_name"], "employee/".$newBahan);
        }
    }
}else{
    $nik = isset($_POST['id'])?$_POST['id']:'';
    $q = $db->query("SELECT * FROM pegawai2 WHERE nik='$nik'")->fetch_array();
    	
?>
<div class='card'><div class='card-header'>EDIT MASTER PEGAWAI</div>
<div class='card-body'>
<form id="forme" name="forme" method='POST' action='#'>
<input type="hidden" id="data" name="data" value="ubah"/>
<div class='form-group'><label>NIK Pegawai*</label>
<input id='nik' name='nik' placeholder='Nomor Induk Karyawan' class='form-control' type='text' value="<?php print $q['nik'];?>" required readonly />
</div>
<div class='form-group'><label>Nama Pegawai*</label>
<input id='nama' name='nama' placeholder='Nama Lengkap Pegawai' class='form-control' value="<?php print $q['nama'];?>" type='text' required />
</div>
<div class='form-group'><label>Departemen*</label>
<select id='dep' name='dep' onChange="getJabatan(this.value);" class='form-control' required >
<option value=''>Pilih Departemen</option>
<?php

$qd = $db->query("SELECT * FROM departemen2 order by iddep");
while($r = $qd->fetch_array()){
if($q['iddep']==$r['iddep']){
	print "<option value='$r[iddep]' selected>$r[departemen]</option>";
}else{
    print "<option value='$r[iddep]'>$r[departemen]</option>";
}
}
?>
</select>
</div>
<div class='form-group'><label>Jabatan*</label>
<select id='idjab' name='idjab' class='form-control' required >
<option value=''>Pilih Jabatan</option>
<?php
$qd = $db->query("SELECT * FROM jabatan2 WHERE iddep=".$q['iddep']." ORDER BY idjab");
while($r = $qd->fetch_array()){
    if($q['idjabatan']==$r['idjab']){
        print "<option value='$r[idjab]' selected>$r[jabatan]</option>";
    }else{
        print "<option value='$r[idjab]'>$r[jabatan]</option>";
    }
}
?>
</select>
</div>

<div class='form-group'><label>File Foto (Max : 2 MB)</label>
<input id='foto' name='foto' class='form-control' type='file' placeholder="max size 2 MB"/>
</div>
<div class='form-group'><label>Reset Sandi (Jika disi maka sandi direset)</label>
<input id='sandi' name='sandi' placeholder='isi kata sandi' class='form-control' type='password'/>
</div>
<div class='form-group'>
 <input type="submit" name="submit" class="btn btn-success" value="Simpan"/>
</div>
</form></div>
<div class='card-footer' id='pesane'>
    <div class="progress">
            <div class="progress-bar progress-bar-primary progress-bar-striped" role="progressbar" aria-valuenow="40" aria-valuemin="0" aria-valuemax="100" style="width: 0%">
                <span class="sr-only">0% Complete (success)</span>
            </div>
        </div>
    </div>
</div>
<script>
$(document).ready(function(){
    $("#forme").on('submit', function(e){
        e.preventDefault();
        $.ajax({
            xhr: function() {
                var xhr = new window.XMLHttpRequest();
                xhr.upload.addEventListener("progress", function(evt) {
                    if (evt.lengthComputable) {
                        var percentComplete = evt.loaded / evt.total;
                        percentComplete = parseInt(percentComplete * 100);
                        $('.progress-bar').width(percentComplete+'%');
                        $('.progress-bar').html(percentComplete+'%');
                    }
                }, false);
                return xhr;
            },
            type: 'POST',
            url: 'pegawai_edit.php',
            data: new FormData(this),
            contentType: false,
            cache: false,
            processData:false,
            beforeSend: function(){
                $('.progress-bar').width('0%');
                $('.progress-bar').html('0%');
            },
            success: function(response){
                $("#pesane").html(response);
                setTimeout(function(){location.reload();},1500);
            }
        });
    });
});
function ubah(){
	$.ajax({
		url:'pegawai_edit.php',
		data:$("#forme").serializeArray(),
		type:'POST',
		cache:false,
		success:function(datax){
			$("#pesane").html(datax);
		//	setTimeout(function(){location.reload();},3000);
		}
	});
}
function getJabatan(a){
	$.ajax({
		url:"getDataJabatan.php",
		data:"p="+a,
		cache:false,
		type:'POST',
		success:function(datax){
			$("#idjab").html(datax);
		}
	});
}
</script>
<?php
}//end
?>