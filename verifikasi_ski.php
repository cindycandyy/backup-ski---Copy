<h3 class='border-bottom'>Status Penilaian SKI</h3>
<div class="card">
	<div class="card-body">
		<div class="form-group">
			<select id='periode' name='periode' class="form-control">
				<option value="">Pilih Periode</option>
				<?php
				$tahun = date('Y')-4;
				for($i=1;$i<=5;$i++){
					print "<option value='".$tahun."'>".$tahun."</option>";
					$tahun++;
				}
				?>
			</select>
		</div>
		<div class="form-group">
			<select id='quarter' name='quarter' class="form-control">
				<option value="Q1">Kuartal 1 (Q1)</option>
				<option value="Q2">Kuartal 2 (Q2)</option>
				<option value="Q3">Kuartal 3 (Q3)</option>
				<option value="Q4">Kuartal 4 (Q4)</option>
			</select>
		</div>
		<div class="form-group" id="karyawan">
    	    <select id="kar" name='kar' class="form-control" onchange="penilai(this.value)">
				<option value="">Pilih Karyawan</option>
				<?php
				include_once("dbcon.php");
				$q = $db->query("SELECT p.nik,p.nama FROM pegawai2 p LEFT JOIN menilai_ski m ON m.nikmenilai=p.nik WHERE m.approver='$nik'");
				while($r=$q->fetch_array()) {
					print "<option value='$r[nik]'>$r[nik] $r[nama]</option>";
				}
				?>
			</select>
    	</div>
		<div class="form-group" id="penilai">
    	    <select id="penil" class='form-control'>
				<option value=''>Pilih Penilai</option>
            </select>
    	</div>
		<div class="form-group">
    		<button class="btn btn-success" onClick="lihat()">Proses</button>
		</div>
	</div>	
</div>
<div class="card">
	<div class="card-body">
		<div id="tampilSKI">
		</div>
	</div>
</div>
<div class="modal" id="myModal">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <!-- Modal body -->
      <div class="modal-body">
       	<p><strong></strong></p>
		<p id="isi"></p>
	  </div>
    </div>
  </div>
</div>
<script>
function penilai(a){
    var data=a;
	var year = $("#periode").val();
    if(data!=='' && year!=''){
        $.ajax({
    		url:"cari_penilai.php",
    		data:"nik="+data+"&periode="+year,
    		type:"POST",
    		cache:false,
    		beforeSend:function(){
		
			},success:function(datax){
    			$("#penilai").html(datax);		
    		}
    	});
    }
}
function lihat(){
	var a = $("#pen").val();
	var b = $("#kar").val();
	var year = $("#periode").val();
	$.ajax({
		url:"lihatSoal_ski2.php",
		data:"nik="+b+"&penilai="+a+"&periode="+year,
		type:'GET',
		cache:false,
		beforeSend:function(){
			$("#tampilSKI").html("Proses memuat data...");
		},success:function(data){
			$("#tampilSKI").html(data);
			cariJawab();
		}
	});
}
function simpan(){
	if(!$("#ver").is(":checked")){
        alert("Checkbox harus dicentang terlebih dahulu!");
        return false;
    }

	var ids = new Array();
	$('input[id="jwb[]"]:checked').each(function(){
		ids.push($(this).val());
	});
    var dataString = 'jwb='+ ids;
	var verValue = $("#ver").is(":checked") ? 'y' : 'n';
	$.ajax({
		data:dataString+'&p=verifikasi_ski&k='+$("#idnilai").val()+"&ver="+verValue,
		url:'verifikasi_nilai_ski.php',
		cache:false,
		type:"POST",
		success:function(dataxx){
			if(dataxx=='sukses'){
				alert('Berhasil disimpan');
				setTimeout(function(){location.reload();},1000);
			}
		}
	});
}
function cariJawab(){
	var periode=$("#periode").val();
	var kuartal=$("#quarter").val();
	var nik=$("#kar").val();
	var penilai=$("#pen").val();
	$.ajax({
		url:"jawaban_penilaian.php",
		data:"nik="+nik+"&penilai="+penilai+"&periode="+periode+"&kuartal="+kuartal,
		type:'POST',
		dataType:'json',
		cache:false,
		beforeSend:function(){
			//$("#isi").html("");
		},
		success:function(html){
			//jawab perulangan
			if(html.pesan==='berhasil'){
				var soal=0;
				for (var y in html.data) {
					$("."+html.data[y]).attr('checked', true);
					var s = html.data[y].split("_");
					if(soal!==s[0]){
						$("#soale"+s[0]).css("background-color","rgba(255,0,0,0.3)");
						soal = s[0];
					}else{
						$("#soale"+s[0]).css("background-color","rgba(0,0,255,0.3)");
					}
				}
				$("#idnilai").val(html.idnilai);
				if(html.ver==='y'){
					$("#ver").prop("checked",true);
					$("#verifikator").html("<b>Verifikator: </b>"+html.veri);
					$("#tgl_veri").html("<b>Tgl Diverifikasi: </b>"+html.tg);
				}else{
					$("#ver").prop("checked",false);
					$("#verifikator").html("");
					$("#tgl_veri").html("");
				}
				if(html.tersimpan === 'y'){
					$("#ver").prop("disabled",false);
					$("#btn-ver").prop("hidden",false);
				}else{
					$("#ver").prop("disabled", true);
					$("#btn-ver").prop("hidden", true);
				}
			}
		}
	});
	//cari penjelasan
	$.ajax({
		data:'k='+btoa(nik),
		url:'getPenjelasanJawabanSKI.php',
		cache:false,
		type:'POST',
		dataType:'json',
		success:function(html){
			if(html.pesan==='berhasil'){
				for (var y in html.data) {
					$("#jelas_"+html.data[y]['idsoal']).val(html.data[y]['penjelasan']);
				}
			}
		}
	});
}
function lihatDetail(a,b,c,d){
	$.ajax({
		data:{id:a,nik:atob(b),periode:atob(c),tipe:d},
		url:'dataSKI2.php',
		cache:false,
		type:"POST",
		beforeSend:function(){
			$("#isi").html("Memuat data..");
			$("#myModal").modal('show');			
		},
		success:function(dataxx){
			$("#isi").html(dataxx);
			$("[id=hapus]").hide();
		}
	});
 }
function cek(x,y,z){
	var maxpil = 1;
	var jml = $("input[name='"+x+"']:checked").length;
	if(jml > maxpil){
		//$(this).prop("checked","");
		alert('Maaf anda menjawab lebih dari satu');
		$("."+y).prop('checked',"");
	}
	if($('.'+y).is(':checked')){
		$("#"+z).collapse('show');
	}else{
		$("#"+z).collapse('hide');
	}
}
</script>
