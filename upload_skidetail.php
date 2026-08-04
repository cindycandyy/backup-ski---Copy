<form id='formee' name='formee' enctype="multipart/form-data">
	<div class="form-group">
		<label>Nama Evidence</label>
		<input class="form-control" id="nama" name="nama" type="text" placeholder="nama evidence harap diisi" required />
	</div>
	<div class="form-group">
		<input id='period' name='period' type='hidden' value=''/>
		<input id='nik' name='nik' type='hidden' value=''/>
		<input id='idjawab' name='idjawab' type='hidden' value=''/>
		<input id='filee' name='filee' type='file' accept='application/pdf,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel' required /><em id="pesan" style="color:red;">Bentuk PDF/XLS! MAX 5 MB dan hindari penamaan file tanda (.)</em>
	</div>
	<div class="form-group">
		<span id="btnsimpan" style="display:none;" onClick="simpanjawab();" class="pull-left btn btn-success">Simpan</span>
	</div>
</form>
<div class="progress" style='width:0%;'>
	<div class="progress-bar"></div>
</div>
<div id="uploadStatus" width="100%"></div>
 
<script>
function refreshData(){
	var n = $("#nik").val();
	var c = $("#period").val();
	var b = $("#idjawab").val();
	$("#filee").val('');
	$.ajax({
		url:"dataSKI.php",
		data:{id:b,periode:c,nik:n},
		type:'POST',
		cache:false,
		beforeSend:function(){
			$("#data").html("memuat data ...");
		},
		success:function(datax){
			$("#data").html(datax);
		}
	});
}

function simpanjawab(){
	var b = $("#idjawab").val();
	var formData = new FormData();
	formData.append('idjawab', $("#idjawab").val());
	formData.append('nik', $("#nik").val());
	formData.append('period', $("#period").val());
	formData.append('nama', $("#nama").val());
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
			setTimeout(function(){$('#uploadStatus').html("");},2000);
		},
		success: function(resp){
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
				refreshData();
			},1500);
		}
	});
}

function hp(a){
	$.ajax({
		url:'hp_upload_ski.php',
		data:{id:a},
		cache:'false',
		type:'POST',
		success:function(html){
			refreshData();
		}
	});
}
$(document).ready(function(){
	$('#formee')[0].reset();
	var soal="<?php print isset($_POST['id'])?$_POST['id']:'';?>";
	$("#idjawab").val(soal);
	$("#nik").val("<?php print isset($_POST['n'])?base64_decode($_POST['n']):'';?>");
	$("#period").val("<?php print isset($_POST['p'])?base64_decode($_POST['p']):'';?>");
	$('INPUT[type="file"]').change(function () {
		var ext = this.value.match(/\.(.+)$/)[1];
		//alert(ext);
		switch (ext) {
			case 'pdf':
				if(this.files[0].size < 33997152){
					$('#pesan').html("");		
					$('#btnsimpan').css('display', 'block');
				}else{
					alert("File is too big!");
					this.value = "";
				}
				break;
			case 'xls':
				if(this.files[0].size < 33997152){
					$('#pesan').html("");		
					$('#btnsimpan').css('display', 'block');
				}else{
					alert("File is too big!");
					this.value = "";
				}
				break;
			case 'xlsx':
				if(this.files[0].size < 33997152){
					$('#pesan').html("");		
					$('#btnsimpan').css('display', 'block');
				}else{
					alert("File is too big!");
					this.value = "";
				}
				break;
			default:
				$('#pesan').html("Error Upload hanya menerima file xls,xlsx, dan pdf!!");
				$('#btnsimpan').css('display', 'none');
				//alert('This is not an allowed file type.');
				this.value = '';
		}
	});
	refreshData();
});
</script>
