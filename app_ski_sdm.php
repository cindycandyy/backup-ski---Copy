<div class="card">
	<div class="card-body">
		<div class="form-group">
		<label>Periode</label>
		<select id='periode' name='periode' class="form-control">
			<option value="">Pilih Tahun</option>
			<option value="2022">2022</option>
			<option value="2023">2023</option>
			<option value="2024">2024</option>
			<option value="2025">2025</option>
			<option value="2026">2026</option>
		</select>
			<input type="hidden" id="nik" name="nik" value="<?php session_start();print $_SESSION['nik'];?>" required />
		</div>
		<div class="form-group">
		<label>Departemen</label>
		<select id="departemen" class='form-control' onChange="cariDep(this.value)">  
			<option value=''>Pilih Departemen</option>
				<?php
				include_once("dbcon.php");
				$q = $db->query("SELECT * FROM departemen2 where departemen not in ('semua','direksi')");
				while($r = $q->fetch_assoc()){
					print "<option value='$r[iddep]'>$r[departemen]</option>";
				}
				?>
		</select>
		</div>
		<div class="form-group">
		<label>Karyawan</label>
		<span id='pegawais'>
		<select name='pegawais' class="form-control">
			<option value="">Pilih Pegawai</option>
		</select>
		</span>
		<input type="hidden" id="nik" name="nik" value="<?php session_start();print $_SESSION['nik'];?>" required />
		</div>
	</div>
</div>
<div class="card">
	<div id="dataTabel" class="card-body">
		
	</div>
</div>
<div id="myModal" class="modal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Soal SKI</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body" id="bodi">
        <p>memuat data...</p>
      </div>
    </div>
  </div>
</div>
<script>
var getUrlParameter = function getUrlParameter(sParam) {
    var sPageURL = window.location.search.substring(1),
        sURLVariables = sPageURL.split('&'),
        sParameterName,
        i;

    for (i = 0; i < sURLVariables.length; i++) {
        sParameterName = sURLVariables[i].split('=');
        if (sParameterName[0] === sParam) {
            return sParameterName[1] === undefined ? true : decodeURIComponent(sParameterName[1]);
        }
    }
    return false;
};
function carikan(b){
	periode = $("#periode").val();
	var page = getUrlParameter('p');
	$.ajax({
		url:'getDataTargetSKI_sdm.php',
		data:"nik="+b+"&tahun="+periode+"&page="+page,
		type:'POST',
		cache:false,
		success:function(htm){
			$("#dataTabel").html(htm);
		}
	});
}
function cariDep(a){
	var data=a;
	if(data!==''){
		$.ajax({
			url:"getDataPegawai.php",
			data:"p="+data,
			type:"POST",
			cache:false,
			beforeSend:function(){
			
			},success:function(datax){
				$("#pegawais").html(datax);		
			}
		});
	}
}
function pegawai(a){
	$.ajax({
		url:'getDataPegawai.php',
		data:"p="+a,
		type:'POST',
		cache:false,
		success:function(htm){
			$("#pegawais").html(htm);
		}
	});
}
<?php
$tahun=isset($_GET['tahun'])?$_GET['tahun']:'';
$nik=isset($_GET['nik'])?$_GET['nik']:'';
if($tahun !='' && $nik!=''){
?>
	let searchParams = new URLSearchParams(window.location.search);
	if(searchParams.has('tahun')){
		let tahun = searchParams.get('tahun');
		var th = tahun;
		let n = searchParams.get('nik');
		var nik = n;
		$("#periode option[value="+tahun+"]").attr('selected', 'selected');
		pegawai('<?php print $_SESSION['dep'];?>');
		carikan('<?php print $nik;?>');	
		setTimeout(function(){
			$("#pegawai").val(nik);			
		},3000);
	}
<?php
}
?>
</script>