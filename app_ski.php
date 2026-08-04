<div class="card">
	<div class="card-body">
		<div class="form-group">
		<label>Periode</label>
		<select id='periode' name='periode' class="form-control">
			<option value="">Pilih Tahun</option>
			<?php
			session_start();
			$tahun = date('Y')-4;
			$nik=isset($_SESSION['nik'])?$_SESSION['nik']:'';
			for($i=1;$i<=5;$i++){
				print "<option value='".$tahun."'>".$tahun."</option>";
				$tahun++;
			}
			?>
		</select>
			<input type="hidden" id="nik" name="nik" value="<?php print $nik;?>" required />
		</div>
		<div class="form-group">
		<label>Pegawai</label>
		<select name='pegawais' class="form-control" onchange="carikan(this.value)">
			<option value="">Pilih Pegawai</option>
			<?php
			include_once("dbcon.php");
			$q = $db->query("SELECT p.nik,p.nama FROM pegawai2 p LEFT JOIN menilai_ski m ON m.nikmenilai=p.nik WHERE m.approver='$nik'");
			while($r=$q->fetch_array()) {
				print "<option value='$r[nik]'>$r[nik] $r[nama]</option>";
			}
			?>
		</select>
		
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
			sURLVariables = sPageURL.split('&'), sParameterName, i;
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
			url:'getDataTargetSKI.php',
			data:"nik="+b+"&tahun="+periode+"&page="+page,
			type:'POST',
			cache:false,
			success:function(htm){
				$("#dataTabel").html(htm);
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
			carikan('<?php print $nik;?>');	
			setTimeout(function(){
				$("#pegawai").val(nik);			
			},3000);
		}
	<?php
	}
	?>
</script>