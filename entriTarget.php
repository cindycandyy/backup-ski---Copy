<div class="card">
	<div class="card-body">
		<div class="form-group">
		<label>Periode</label>
		<select id='periode' name='periode' class="form-control" onChange="carikan()">
			<option value="">Pilih Tahun</option>
			<?php
			$tahune='2021';
			for($i=1;$i<5;$i++){
			    print "<option value='$tahune'>$tahune</option>";
			    $tahune=$tahune+$i;
			}
			?>
		</select>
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
	function carikan(){
		periode = $("#periode").val();		
		nik = $("#nik").val();
		var page = getUrlParameter('p');
		$.ajax({
			url:'getDataTargetSKI.php',
			data:"nik="+nik+"&tahun="+periode+"&page="+page,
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
			$("#periode").val(<?php print $tahun;?>);
			carikan('<?php print $nik;?>');		
	<?php
	}
	?>
</script>