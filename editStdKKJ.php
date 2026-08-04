<?php 
include_once("dbcon.php");
$id = isset($_POST['id'])?$_POST['id']:'';
if($id!=''){
    $q = $db->query("SELECT * FROM standarpeg2 WHERE id ='$id'");
    if($q){
        $rs=$q->fetch_array();
	?>
<form name="forme" id="forme" method='POST' action='#'>	
    <input id='idstd' name='idstd' type='hidden' class='form-control' value='<?php print $id?>'/>
    <div class='form-group'>
        <label>Departemen*</label>
        <select id='dep' name='dep' onChange="getJabatan(this.value);" class='form-control' required>
            <?php
            $q1 = $db->query("SELECT * FROM departemen2 where departemen != 'semua' order by iddep");
            while($r1 = $q1->fetch_assoc()){
                if ($r1['iddep'] == $rs['iddep']) {
                    print "<option selected value='$r1[iddep]'>$r1[departemen]</option>";
                }else {
                    print "<option value='$r1[iddep]'>$r1[departemen]</option>";
                }
            }
            ?>
        </select>
    </div>
    <div class='form-group'>
        <label>Jabatan*</label>
        <select id='idjab' name='idjab' onchange="setNamaJabatan()" class='form-control' required >
        <?php
        $qd = $db->query("SELECT * FROM jabatan2 WHERE iddep=".$rs['iddep']." ORDER BY idjab");
        while($r = $qd->fetch_array()){
            if($r['idjab'] === $rs['idjabatan']){
                print "<option value='$r[idjab]' data-nama='{$r['jabatan']}' selected>$r[jabatan]</option>";
            }else{
                print "<option value='$r[idjab]' data-nama='{$r['jabatan']}'>$r[jabatan]</option>";
            }
        }
        ?>
        </select>
        <input id='jabatan' name='jabatan' type='hidden' class='form-control' value='<?php print $rs['jabatan']?>'/>
    </div>
    <div class='form-group'>
        <label>Soal*</label>
        <select id='idsoal' name='idsoal' class='form-control' required>
        <?php
        $q = $db->query("SELECT * FROM soal");
        while($r = $q->fetch_assoc()){
            if ($r['idsoal'] == $rs['idsoal']) {
                print "<option selected value='$r[idsoal]'>$r[kompetensi]</option>";
            }else {
                print "<option value='$r[idsoal]'>$r[kompetensi]</option>";
            }
        }
        ?>
        </select>
    </div>
    <div class='form-group'>
        <label>Std*</label>
        <input id='std' name='std' type='text' class='form-control' value='<?php print $rs['std'];?>' required/>
    </div>
    <div class='form-group'>
        <span id='ubah' name='ubah' onClick="ubah();" class='btn btn-success'>Ubah</span>
        <span class='btn btn-warning' data-dismiss='modal'>Keluar</span>
    </div>
</form>
<p id='pesane'></p>
<script>
function ubah(){
    $.ajax({
        url:"ubahStdKKJ.php",
        data:$("#forme").serializeArray(),
        type:"POST",
        cache:false,
        beforeSend:function(){
            $("#pesan").html("proses ubah..");
        },
        success:function(datas){
            //	$("#pesane").html(datas);
            location.reload();
        }
    });
}
function setNamaJabatan(){
    let select = document.getElementById('idjab');
    let nama = select.options[select.selectedIndex].getAttribute('data-nama');
    document.getElementById('jabatan').value = nama ?? '';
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
    }//end query
}
?>