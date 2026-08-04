<?php
include_once("dbcon.php");
$data=isset($_POST['data'])?$_POST['data']:'';;
if($data!=''){
	$dep = isset($_POST['dep'])?$_POST['dep']:'';
	$bagian = isset($_POST['bagian'])?$_POST['bagian']:'';
	$idjab = isset($_POST['idjab'])?$_POST['idjab']:'';
    $jabatan = isset($_POST['jabatan'])?$_POST['jabatan']:'';
	$posjab = isset($_POST['posjab'])?$_POST['posjab']:'';
	if($idjab!='' && $jabatan!='' && $dep!=''){
        $cek = $db->query("SELECT * FROM jabatan2 WHERE idjab='$idjab' OR jabatan='$jabatan'")->num_rows;
		if($cek > 0){
            $pesan = "Kode jabatan atau nama jabatan sudah ada!";
		}else {
            $q = $db->query("UPDATE jabatan2 SET idjab='$idjab',jabatan='$jabatan',iddep='$dep',jabat='$posjab',bagian='$bagian'");
            if($q){
                $pesan='Pesan : Berhasil disimpan';
            }else{
                $pesan = "Pesan : Gagal disimpan. Error: " . $db->error;
            }
        }
	}
}else{
    $idjab = isset($_POST['id'])?$_POST['id']:'';
    $q = $db->query("SELECT * FROM jabatan2 WHERE idjab='$idjab'")->fetch_array();
    	
?>
<div class='card'><div class='card-header'>EDIT MASTER JABATAN</div>
<div class='card-body'>
<form id="forme" name="forme" method='POST' action='#'>
<input type="hidden" id="data" name="data" value="ubah"/>
<div class='form-group'><label>Departemen*</label>
    <select id='dep' name='dep' class='form-control' required >
        <option value=''>Pilih Departemen</option>
        <?php
        $qd = $db->query("SELECT * FROM departemen2 order by iddep desc");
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
<div class='form-group'>
    <label>Bagian*</label>
    <input id='bagian' name='bagian' placeholder='Bagian' class='form-control' type='text' value="<?php print $q['bagian'];?>" required />
</div>
<div class='form-group'>
    <label>Kode Jabatan*</label>
    <input id='idjab' name='idjab' placeholder='Kode Jabatan' class='form-control' type='text' value="<?php print $q['idjab'];?>" required />
</div>
<div class='form-group'>
    <label>Jabatan*</label>
    <input id='jabatan' name='jabatan' placeholder='Nama Jabatan' class='form-control' type='text' value="<?php print $q['jabatan'];?>" required />
</div>
<div class='form-group'>
    <label>Posisi*</label>
    <select id='posjab' name='posjab' class='form-control' required >
        <option value=''>Pilih Posisi</option>
        <option <?php if($q['jabat'] == "Direktur"){ print "selected";} ?> value='Direktur'>Direktur</option>
        <option <?php if($q['jabat'] == "Manager"){ print "selected";} ?> value='Manager'>Manager</option>
        <option <?php if($q['jabat'] == "Kabag"){ print "selected";} ?> value='Kabag'>Kabag</option>
        <option <?php if($q['jabat'] == "Kasi"){ print "selected";} ?> value='Kasi'>Kasi</option>
        <option <?php if($q['jabat'] == "Karu"){ print "selected";} ?> value='Karu'>Karu</option>
        <option <?php if($q['jabat'] == "Pelaksana"){ print "selected";} ?> value='Pelaksana'>Pelaksana</option>
    </select>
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
            url: 'jabatan_edit.php',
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
                setTimeout(function(){location.reload();},3000);
            }
        });
    });
});
function ubah(){
	$.ajax({
		url:'jabatan_edit.php',
		data:$("#forme").serializeArray(),
		type:'POST',
		cache:false,
		success:function(datax){
			$("#pesane").html(datax);
		//	setTimeout(function(){location.reload();},3000);
		}
	});
}
</script>
<?php
}//end
?>