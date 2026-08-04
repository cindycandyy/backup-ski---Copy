<table id="myTablex" class='table table-striped'>
	<thead class='bg-info text-light'><tr><th>No.</th><th>Periode</th><th>NIK</th><th>Nama</th><th>Jabatan</th><th>Kategori</th><th>Soal</th><th>Aksi</th></tr></thead>
	<tbody>
	<?php
	include_once('dbcon.php');
	$iddep=isset($_POST['iddep'])?$_POST['iddep']:'';
	$c=1;
	$qj=$db->query("SELECT sk.id,sk.nik,sk.idsoal,LEFT(s.soal,50) as soal,d.departemen,p.nama,jb.jabatan,t.tipe,sk.periode FROM standarpeg_ski2 sk left join pegawai2 p on p.nik = sk.nik left join jabatan2 jb on jb.idjab=p.idjabatan left join soal_ski2 s on s.idsoal = sk.idsoal left join tipe_ski t on t.idtipe = s.idtipe left join departemen2 d on d.iddep = p.iddep where p.iddep='$iddep' order by p.nik,t.idtipe asc");
	while($rj=$qj->fetch_assoc()){
	    print "<tr><td>$c</td><td>$rj[periode]</td><td>$rj[nik]</td><td>$rj[nama]</td><td width='200px'>$rj[jabatan]</td><td>$rj[tipe]</td><td width='300px'>$rj[idsoal] - $rj[soal]....</td><td><span onClick=\"editjawab('$rj[id]');\" data-toggle='modal' data-target='#myModal' class='btn btn-warning btn-sm'><em class=\"fa fa-edit\"></em></span>&nbsp;&nbsp;<span class='btn btn-danger btn-sm' data-toggle='modal' data-target='#peringatan' onClick='hapusStd(\"$rj[id]\")'><em class=\"fa fa-trash\"></em></span></td></tr>";
		$c++;
	}
	?>
	</tbody>
	</table>
	<div class="modal" id="peringatan">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <!-- Modal body -->
      <div class="modal-body">
       <p><strong>Info</strong></p>
	   <p id="isine">
      </p>
	  </div>
    </div>
  </div>
</div>
	<script>
	function hapusStd(x){
		$("#isine").html("Yakin Soal Pegawai ini dihapus ? <br/><span onClick=\"hapusoke('"+x+"');\" class='btn btn-sm btn-danger'>Ya</span>&nbsp;<span class='btn btn-warning btn-sm' data-dismiss='modal'>Tidak</span>");
	}
	function hapusoke(y){
		$.ajax({
			data:'id='+y,
			url:'hapusStdSki.php',
			cache:false,
			type:'POST',
			success:function(x){
				$("#isine").html(x);
				var xx = $("#departemen").val();
				setTimeout(function(){location.reload();},1000);
			}
		});
	}
    $('#myTablex').DataTable({
        searching: true,
        ordering:  true,
        paging:true,
        pagingType:"simple_numbers",
        "bPaginate": false,
        "bLengthChange": false,
        "bFilter": true,
        "bInfo": false,
        "bAutoWidth": false
        });
	</script>
	
	