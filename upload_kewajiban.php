<span class='badge badge-success m-1' onClick="location.href='index.php?p=penilaian_admin_ski';" style="cursor:pointer;">Kembali</span><br>
<h4>SKI Karyawan : </h4>
<table class='table'>
<tbody>
<tr><th>NIK</th><td><span id="niks"></span></td><td rowspan=4><img id="foto" style="width:50%;border:1px solid rgb(180,180,180);" src="img/user.png"/></td></tr>
<tr><th>Nama</th><td><span id="namas"></span></td></tr>
<tr><th>Jabatan</th><td><span id="jbts"></span></td></tr>
<tr><th>Departemen</th><td><span id="deps"></span></td></tr>
</tbody>
</table>
<h4>Soal SKI :</h4>
<!-- Nav tabs -->
  <ul class="nav nav-tabs" role="tablist">
    <?php
	include_once("dbcon.php");
	
	$qsoal = $db->query("SELECT * FROM tipe_ski where idtipe=2 order by idtipe asc");
	$x=1;
	if($qsoal){
		while($rsoal = $qsoal->fetch_array()){
	?>
	<li class="nav-item" >
      <a class="nav-link" id='x<?php print $x;?>' data-toggle="tab" href="#soal<?php print $rsoal['idtipe'];?>"><?php print strtoupper($rsoal['tipe']);?></a>
    </li>
  <?php
  $x++;
		}
	}
  ?>
  </ul>
  <input type='hidden' id='k' name='k' value='<?php print $_GET['k']?>'/>
  <!-- Tab panes -->
  <div class="tab-content">
<?php 
$qtipe = $db->query("SELECT * FROM tipe_ski WHERE idtipe='2'");
$jml_tipe = $db->query("SELECT count(idtipe) as jml FROM tipe_ski")->fetch_array();
$tipes = 1;
$c=1;
		while($rtipe= $qtipe->fetch_array()){
?>
    <div id="soal<?php print $rtipe['idtipe'];?>" class="tab-pane" style='cursor:pointer'><br>
     <div class='form-group'>
		<ul class='list-group'>
		<?php
		session_start();
		$year = isset($_SESSION['tahun'])?$_SESSION['tahun']:'';
		$pegawai=isset($_GET['nik'])?$_GET['nik']:'';
		$qpeg = $db->query("SELECT peg.idjabatan,peg.nik,j.jabatan,j.idjab,peg.nama,d.departemen from pegawai2 peg left join jabatan2 j on j.idjab = peg.idjabatan left join departemen2 d on d.iddep = peg.iddep where peg.nik='$pegawai'")->fetch_array();
		$q = $db->query("SELECT s.* FROM standarpeg_ski2 st left join soal_ski2 s on s.idsoal = st.idsoal left join tipe_ski t on t.idtipe = s.idtipe where s.idtipe='$rtipe[idtipe]' and st.nik='".$qpeg['nik']."' order by s.idsoal asc");
		$a=1;
		$b=1;
		$fotos = file_exists("employee/".$qpeg['nik'].".png") ? "$('#foto').attr('src','employee/".$qpeg['nik'].".png');":"$('#foto').attr('src','img/user.png');";
		
		print "<script>".$fotos."$('#niks').html('".$qpeg['nik']."');$('#namas').html(".json_encode($qpeg['nama']).");$('#jbts').html('".$qpeg['jabatan']."');$('#deps').html('".$qpeg['departemen']."');</script>";

		while($r = $q->fetch_array()){
		?>
		<li id='soale<?php print $r["idsoal"];?>' class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
		   <span data-toggle="collapse" data-target="#no<?php print $c;?>"> 
		   <?php print $a;?>. <?php print $r['soal'];?></span>
		   
		   <span class="badge badge-pill" id='soals<?php print $r['idsoal'];?>'><em data-feather="upload"></em>&nbsp;
		    <font data-toggle="modal" data-target="#myUpload" onClick="soal('<?php print base64_encode($r['soal']);?>','<?php print base64_encode($r['idsoal']);?>','<?php print base64_encode($pegawai);?>','<?php print base64_encode($year);?>');">Upload</font>
		   </span>
		   
		 </li>
		 <div id="no<?php print $c;?>" class="collapse">
			<ol type='A'>
			<?php
				$qs = $db->query("SELECT * FROM jawaban_ski2 WHERE idsoal='$r[idsoal]' order by bobot desc");
			    while($rs = $qs->fetch_array()){	
			?>
				<li>		 
    				<p><?php print $rs['jawaban'];?></p>
				</li>
			<?php
			$b++;
				}//end while 2
			?>
			</ol>
		    </div>
		 
		<?php
		$a++;
		$c++;
		}//end while 1
		?>
		 </ul>
		 <br/>
		 </div>
	</div>
<?php
$tipes++;
}//end while soal
$c = $c-1;
?>
  </div>
 <div class="modal" id="myUpload">
  <div class="modal-dialog">
    <div class="modal-content">
      <!-- Modal Header -->
      <div class="modal-header">
        <h4 class="modal-title">Menjawab Soal</h4>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
      <!-- Modal body -->
      <div class="modal-body" id="uploadtan">
        <p id='soale'></p>
        <form id='formee' name='formee' enctype="multipart/form-data">
            <input id='period' name='period' type='hidden' value=''/>
            <input id='nik' name='nik' type='hidden' value=''/>
            <input id='idjawab' name='ididjawab' type='hidden' value=''/>
            <div class='form-group'>
			<textarea id='jelas' name='jelas' class='form-control'></textarea>
			</div>
			<div class='form-group'>
            <input id='filee' name='filee' type='file' accept='application/pdf' required />
			</div>
        </form>
        <div class="progress" style='width:0%;'>
            <div class="progress-bar"></div>
        </div>
        <div id="uploadStatus"></div>
      </div>
      <div class='modal-footer'>
          <span onClick="simpanjawab();" class="pull-left btn btn-success">Simpan</span>
      </div>
    </div>
  </div>
</div> 
<script>
function soal(a,b,c,d){
    $('#formee')[0].reset();
    var soal=atob(a);
    $("#soale").html(atob(a));
    $("#idjawab").val(b);
    $("#nik").val(atob(c));
    $("#period").val(atob(d));
}
function simpanjawab(){
    var formData = new FormData();
    formData.append('idjawab', $("#idjawab").val());
    formData.append('nik', $("#nik").val());
    formData.append('period', $("#period").val());
    formData.append('jelas', $("#jelas").val());
    // Attach file
    formData.append('filee', $('input[type=file]')[0].files[0]); 
    $.ajax({
        xhr: function() {
            var xhr = new window.XMLHttpRequest();
            xhr.upload.addEventListener("progress", function(evt) {
                if (evt.lengthComputable) {
                    var percentComplete = ((evt.loaded / evt.total) * 100);
                    $(".progress-bar").width(percentComplete + '%');
                    $(".progress-bar").html(percentComplete+'%');
                }
            }, false);
            return xhr;
        },
        type: 'POST',
        url: 'uploadJawaban_ski.php',
        data:formData,
        enctype:'multipart/form-data',
        contentType: false,
        cache: false,
        processData:false,
        beforeSend: function(){
            $(".progress-bar").width('0%');
            $(".progress").width('100%');
            $('#uploadStatus').html('loading...');
        },
        error:function(){
            $('#uploadStatus').html('<p style="color:#EA4335;">File upload failed, please try again.</p>');
        },
        success: function(resp){
            console.log(resp);
            if(resp == 'oke'){
                $('#formee')[0].reset();
                $('#uploadStatus').html('<p style="color:#28A74B;">File has uploaded successfully!</p>');
            }else if(resp == 'err'){
                $('#uploadStatus').html('<p style="color:#EA4335;">Please select a valid file to upload.</p>');
            }
            setTimeout(function(){
                $(".progress-bar").width('0%');
                $('#uploadStatus').html('');
                $(".progress").width('0%');
                location.reload();
            },1500);
        }
    });
}
var x=1;
$(document).ready(function(){
    $("#x1").tab('show');
    var k ='<?php print base64_encode($pegawai);?>';
    var folder = '<?php if(stripos($qpeg['jabatan'],'DPB') !== false){print 'fileSki';}else{ print 'fileKewajiban';}?>';
    if(k!=''){
    $.ajax({
        data:'k='+k,
        url:'getJawaban_ski.php',
        cache:false,
        type:'POST',
        dataType:'json',
        success:function(html){
            if(html.pesan==='berhasil'){
                console.log(html);
                for (var y in html.data) {
                    $("#soals"+html.data[y]['idsoal']).html('<a href="'+folder+'/'+html.data[y]['file_upload']+'" class="btn btn-sm btn-success" download>PDF</a><span onClick="hpus('+html.data[y]['id']+');" class="btn btn-sm btn-danger">X</span>');
                    $("#soale"+html.data[y]['idsoal']).css("background-color","rgba(255,0,0,0.3)");
                }
            }
        }
    });
    }
});
function hpus(a){
if(!confirm("Apakah anda yakin ingin menghapus data ini?")) return;
    $.ajax({
    url:'hp_upload_ski.php',
    data:"id="+a,
    cache:'false',
    type:'POST',
    beforeSend:function(){
        
    },success:function(htmlx){
        // console.log(htmlx);
        location.reload();
    }
});
}
</script>