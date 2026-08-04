<div class="card"><div class="card-body">
<?php
include_once("dbcon.php");
	$q = $db->query("SELECT * from setting2");
	if($q){
		print "<table class='table'><tr><th>No</th><th>Keterangan</th><th>Value</th><th>Action</th></tr>";
		$a=1;
		while($r=$q->fetch_array()){
			print "<tr><td>$a</td><td>$r[keterangan]</td><td>$r[value]</td><td><span onClick=\"editd($r[id]);\" class='btn btn-warning btn-sm' data-toggle='modal' data-target='#myModal'>Edit</span></td></tr>";
		$a++;
		}
		print "</table>";
	}
	?>
	</div></div>
<div class="modal" id="myModal">
  <div class="modal-dialog">
    <div class="modal-content">
	<div class="modal-header"><h4>Edit :</h4></div>
      <!-- Modal body -->
      <div class="modal-body">
	   <p id="isi">
      </p>
	  </div>
    </div>
  </div>
</div>
<script>
function editd(a){
	$.ajax({
		url:"setting_edit.php",
		data:'id='+a+"&act=edit",
		cache:false,
		type:'POST',
		beforeSend:function(){
			$("#isi").html("");
		},
		success:function(dat){
			$("#isi").html(dat);	
		}
	});
}
</script>