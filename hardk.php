  <?php
	include_once("dbcon.php");
    session_start();
    $nik = isset($_SESSION['nik'])?$_SESSION['nik']:'';
    $tipe=isset($_GET['tipe'])?$_GET['tipe']:'';
    $id=isset($_GET['id'])?$_GET['id']:'';
    $waktu=isset($_GET['periode'])?$_GET['periode']:'';
    $qs = $db->query("SELECT TIMEDIFF(waktu_akhir,now()) AS timer FROM penilaian_hard WHERE periode='$waktu' AND nik='$nik' AND idnilai='$id' AND idtipe='$tipe'");
if($qs){
    $rs = $qs->fetch_array();
    $a = substr($rs['timer'],0,1);
if($a=='-'){
    print "Loading data..";
    //jika waktu habis
    redirect("index.php?p=hardc");
    
}//end
    $q = $db->query("SELECT * FROM soal_hard where idtipe='$tipe' order by no_soal asc");
    ?>
    <h4>Waktu Pengerjaan : <span class="badge badge-success" id='waktu'>00:00:00</span></h4>
     <input type='hidden' id='k' name='k' value='<?php print base64_encode($id);?>'/>
    <table id="myTable" class="table">
    <thead>
    <tr>
    <th>Soal</th>
    </tr>
    </thead>
    <tbody>
    
    <?php
    $a=1;
    $b=1;
    while($r=$q->fetch_array()){
    $x='';
    $x.='<span class="fa fa-chevron-circle-down" style="cursor:pointer;" data-toggle="collapse" data-target="#demo'.$b.'"></span>';
    $x.= '<div id="demo'.$b.'" class="collapse"><ol type="A">';
    $xx= $db->query("SELECT idjawab,idsoal,jawaban,nilai FROM jawaban_hard where idsoal='$r[idsoal]' order by rand()");
		while($rx=$xx->fetch_array()){
			$x.="<li><input onClick=\"cek('$r[idsoal]','$r[idsoal]_$rx[idjawab]','des$r[idsoal]_$b')\" id='jwb[]' name='$r[idsoal]' class='$r[idsoal]_$rx[idjawab]' value='$r[idsoal].$rx[idjawab]' class='form-check-input' type='checkbox'> 
						<span data-target='#des$r[idsoal]_$b'>$rx[jawaban]</span></li>";
		}
    $x .="</ol></div>";
    print "<tr id='soals".$r['idsoal']."'><td>$b) $r[soal] $x</td></tr>";
    $b++;
    }
    print "<tr><td><span class='btn btn-success btn-sm' data-toggle='modal' data-target='#mySimpan' onClick=\"Sev('')\">Simpan</span></td></tr>";
    ?>
    </tbody>
    </table>
	 <div class="modal" id="myUpload">
	  <div class="modal-dialog">
		<div class="modal-content">
		  <!-- Modal Header -->
		  <div class="modal-header">Proses...
		  </div> 
		</div>
	 </div> 
	 </div>
	 <div class="modal" id="mySimpan">
	  <div class="modal-dialog">
		<div class="modal-content">
		  <!-- Modal Header -->
		  <div class="modal-header">Peringatan</div>
		  <div class="modal-body"><p id="psn"></p></div> 
		</div>
	 </div> 
	 </div>
    <script>
    function timer(ax,z){
    $.ajax({
        data:'period='+ax+"&tipe="+z,
        type:'POST',
    	url:'waktu.php',
    	cache:false,
    	dataType:'JSON',
    	success:function(datax){
    		$("#waktu").html(datax.timer);
    		let k = datax.timer;
    		let result = k.substring(0,1);
    		if(result==='-'){
    			$('input[type=checkbox]').attr('disabled','true');
    			disimpan('end');
    		}else{
    			$('input[type=checkbox]').removeAttr('disabled');
    		}
    	}
    });
    setTimeout(function(){timer(ax,z);},5000);
    }
	function Sev(){
		$("#psn").html("Apakah Anda yakin untuk menyimpan jawaban ini ? Apabila sudah tersimpan, jawaban tidak bisa diubah kembali !! <br/><span onClick='popSimpan(1)' class='btn btn-sm btn-danger'>Ya</span>&nbsp;<span class='btn btn-sm btn-warning' data-dismiss='modal'>Tidak</span>");
	}
    function popSimpan(a){
		if(a===1){
			disimpan('end');
		}else{
			$("#mySimpan").modal('hide');
		}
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
    
    $(document).ready(function(){
        var w = "<?php print $waktu;?>";var t = "<?php print $tipe;?>";
			timer(w,t);
			$('#myTable').DataTable({
				searching: false,
				ordering:  false,
				paging:true,
				pageLength:50,
				pagingType:"simple",
				"bPaginate": false,
				"bLengthChange": false,
				"bFilter": true,
				"bInfo": false,
				"bAutoWidth": false
				});
        
			$("#x1").tab('show');
			 var k ='<?php print base64_encode($id);?>';
			 if(k!=''){
				$.ajax({
					data:'k='+k,
					url:'getDataJawabanhard.php',
					cache:false,
					type:'POST',
					dataType:'json',
					success:function(html){
						if(html.pesan==='berhasil'){
							var soal=0;
							for (var y in html.data) {
							  $("."+html.data[y]).attr('checked', true);
							  var s = html.data[y].split("_");
								if(soal!==s[0]){
									$("#soals"+s[0]).css("background-color","rgba(255,0,0,0.3)");
									soal = s[0];
								}else{
									$("#soals"+s[0]).css("background-color","rgba(0,0,255,0.3)");
								}
							} //end for
								
						}//end if
					}
				}); //end ajax
			}//end if
    });
    
    function disimpan(a){
    	var ids = new Array();
          $('input[id="jwb[]"]:checked').each(function(){
             ids.push($(this).val());
          });
        var dataString = 'jwb='+ ids;
         $.ajax({
        	 data:dataString+'&p=soal&k='+$("#k").val()+"&y="+a,
        	 url:'kerja_hard.php',
        	 cache:false,
        	 type:"POST",
        	 success:function(data){
				// console.log(data);
        	 if(data==='sukses'){
				 $("#myUpload").modal("show");
        	    setTimeout(function(){location.href="index.php?p=hardc";},1000);
        	 }
        	 }
         });
     }
    </script>
    <?php
}else{
    //jika waktu habis
    redirect("index.php?p=hardc");
}
    ?>