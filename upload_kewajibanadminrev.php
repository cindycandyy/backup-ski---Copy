<style>
.modal-body {
   max-height: calc(100vh - 180px); /* to adjust you can change 180px */
   overflow-y: auto;
   }
</style>
<div class="card" style="box-shadow: 0 0 10px 0 rgba(100, 100, 100, 0.26);">
	<div class='card-header'><h4>SKI Kewajiban</h4></div>
	<div class="card-body">		
	<form>
	    <div class="form-group"><label>Periode</label><select class="form-control">
	        <option value="">Periode</option>
	        <?php
	        $tahun=2021;
	        for($i=1;$i<5;$i++){
	        print "<option value='$tahun'>$tahun</option>";  
	         $tahun=2021+$i;
	        }
	        ?>
	    </select></div>
	    <div class="form-group"><label>Departemen</label><select onChange="getPegawai(this.value);" class="form-control">
	        <option value="">Pilih Departemen</option>
	        <?php
	      	include_once("dbcon.php");
	      	$query = $db->query("SELECT * FROM departemen");
	      	
	      	if($query){
	      	    while($r=$query->fetch_assoc()){
	      	        print "<option value='$r[iddep]'>$r[departemen]</option>";
	      	    }
	      	}
	        ?>
	    </select></div>
	    <div id="pegawaii">
	        <div class="form-group"><label>Pegawai</label><select class="form-control">
	        <option value="">Pilih Pegawai</option>
	       </select></div>
	    </div>
	    <div class="form-group"><span class="btn btn-sm btn-success ">Cari</span></div>
	</form>
	</div>
 </div><!--end card-->
 <script>
     function getPegawai(a){
         $.ajax({
             data:'data=pegawai&iddep='+a,
             url:'upload_kewajiban_data.php',
             cache:false,
             type:'POST',
             beforeSend:function(){
                 $("#pegawaii").html("");
             },
             success:function(datax){
                 $("#pegawaii").html(datax);
             }
         });
     }
 </script>
