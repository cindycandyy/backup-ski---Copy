<style>
.modal-body {
   max-height: calc(100vh - 180px); /* to adjust you can change 180px */
   overflow-y: auto;
}
</style>
<div class="card" style="box-shadow: 0 0 10px 0 rgba(100, 100, 100, 0.26);">
	<div class='card-header'><h4>SKI Kewajiban</h4></div>
	<div class="card-body">					
		<h4>Soal SKI :</h4>		
		  <input type='hidden' id='k' name='k' value='<?php print $_GET['k']?>'/>
		  <!-- Tab panes -->
		 <div class='form-group'>
			<ul class='list-group'>
				<?php
					//session_start();
					include_once("dbcon.php");
					
					$year = $_SESSION['tahun'];
					$q = $db->query("SELECT * FROM soal_ski2 where idtipe=2 and periode='$year'");
					$a=1;
					while($r= $q->fetch_array()){
				?>
				<li id="soale<?php print $r['idsoal'];?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
				   <span style="cursor:pointer;" data-toggle="collapse" data-target="#no<?php print $c;?>"> 
				   <?php print $a;?>. <?php print $r['soal'];?></span> 
					   <span class="badge badge-pill" id='soals<?php print $r['idsoal'];?>'><em data-feather="upload"></em>&nbsp;
						<font data-toggle="modal" data-target="#myUpload" onClick="soal('<?php print base64_encode($r['soal']);?>','<?php print base64_encode($r['idsoal']);?>','<?php print base64_encode($year);?>');">Upload</font>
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
					<div class='form-group'>
						<label>Penjelasan Ketercapaian:</label>
						<?php 		
						print '<textarea  id="jelas_'.$r['idsoal'].'" name="jelas_'.$r['idsoal'].'" class="form-control" readonly></textarea>';
						?>
					</div>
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
 </div><!--end card-->
 
 <div class="modal" id="myUpload">
  <div class="modal-dialog">
    <div class="modal-content">
      <!-- Modal Header -->
      <div class="modal-header">
        <h4 class="modal-title">Kewajiban SKI</h4>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
      <!-- Modal body -->
      <div class="modal-body" id="uploadtan">
        <p id='soale'></p>
        <form id='formee' name='formee' enctype="multipart/form-data">
            <input id='period' name='period' type='hidden' value=''/>
            <input id='idjawab' name='idjawab' type='hidden' value=''/>
            <div class="form-group"><label>Penjelasan</label>
                <textarea id="jelas" name="jelas" class="form-control"></textarea>
            </div>
            <div class="form-group">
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
          <span onClick="location.reload();" class="pull-left btn btn-warning">Keluar</span>
      </div>
    </div>
  </div>
</div> 
<script>
function soal(a,b,d){
    $('#formee')[0].reset();
    var soal=atob(a);
    $("#soale").html(atob(a));
    $("#idjawab").val(b);
    $("#period").val(atob(d));
}
function simpanjawab(){
    var formData = new FormData();
    formData.append('idjawab', $("#idjawab").val());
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
        url: 'uploadJawaban_ski2.php',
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
    $.ajax({
        url:'getJawaban_skiwajib.php',
        cache:false,
        type:'POST',
        dataType:'json',
        success:function(html){
            console.log(html);
            if(html.pesan==='berhasil'){
                for (var y in html.data) {
                    $("#soals"+html.data[y]['idsoal']).html('<a href="fileKewajiban/'+html.data[y]['file_upload']+'" class="btn btn-sm btn-success" download>PDF</a><span onClick="hpus('+html.data[y]['id']+');" class="btn btn-sm btn-danger">X</span>');
                    $("#jelas_"+html.data[y]['idsoal']).val(html.data[y]['penjelasan']);
                    $("#soale"+html.data[y]['idsoal']).css("background-color","rgba(255,0,0,0.3)");
                }
            }
        }
    });
});
function hpus(a){
    if(!confirm("Apakah anda yakin ingin menghapus data ini?")) return;
    $.ajax({
        url:'hp_upload_ski2.php',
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