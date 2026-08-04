<?php
include_once("dbcon.php");
?>
<div class='row col-md-12'>
	<div class='form-group'><label>Parameter Pencarian</label>
		<select id='periode' class='form-control'>
			<option value=''>Periode</option>
			<option value='2022'>2022</option>
			<option value='2023'>2023</option>
			<option value='2024'>2024</option>
			<option value='2025'>2025</option>
            <option value='2026'>2026</option>
		</select>
	</div>&nbsp;
	<div class='form-group'><label>&nbsp;</label>
		<select id="dep" name="dep" class='form-control'>
			<option value='semua'>All Departemen</option>
		<?php
		$sql =$db->query("SELECT * FROM departemen2 where departemen!='semua' order by iddep asc");
		if($sql){
			while($r=$sql->fetch_array()){
				print "<option value='$r[iddep]'>$r[departemen]</option>";
			}
		}
		?>
			</select>
	</div>&nbsp;
	<div class='form-group'><label>&nbsp;</label>
		<span class='form-control btn btn-success' onClick="cari();">Proses Cari</span>
	</div><div class='form-group'><label>&nbsp;</label>
		<span class='form-control btn btn-primary' onClick="don();">Download</span>
	</div>
</div>
<div class="card">
	<div class="card-body">
		<div id="datax" class="table-responsive"></div>
	</div>
</div>
<div class="modal" id="myModal">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">

      <!-- Modal Header -->
      <div class="modal-header">
        <h4 class="modal-title"></h4>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>

      <!-- Modal body -->
      <div class="modal-body" >

      </div>
<a id="anchorID" href="mynewurl" target="_blank"></a>
      <!-- Modal footer -->
      <div class="modal-footer">
        <button type="button" class="btn btn-danger" data-dismiss="modal">Close</button>
      </div>

    </div>
  </div>
</div>
<script>
    function cari(){
        var periode = $("#periode").val();
        var dep = $("#dep").val();
        $.ajax({
            data:"periode="+periode+"&dep="+dep,
            url:"hasilNilaiDownload_kkjski.php",
            type:"POST",
            cache:false,
            beforeSend:function(){
                $("#datax").html("Proses memuat data mungkin membutuhkan waktu beberapa menit");
            },
            success:function(html){
                $("#datax").html(html);    
            }
        });
    }
	function don(){
        var periode = $("#periode").val();
        var dep = $("#dep").val();
        let a= document.createElement('a');
		a.target= '_blank';
		a.href= 'hasilPAK.php?periode='+periode+'&dep='+dep;
		a.click();
    }
	function detailNilaiK(a,b){
		var periode = b;
        var id = a;
        $.ajax({
            data:"periode="+periode+"&id="+id,
            url:"detailNilai.php",
            type:"POST",
            cache:false,
            beforeSend:function(){
                $(".modal-title").html("<b>Detail Nilai Soft</b>");
				$(".modal-body").html("Proses memuat data..");
            },
            success:function(datax){
                $(".modal-body").html(datax);
				$(".modal-dialog").css("width","100%");
            }
        });
	}
	function detailNilaiH(a,b){
		var periode = b;
        var id = a;
        $.ajax({
            data:"periode="+periode+"&id="+id,
            url:"detailNilai_hard.php",
            type:"POST",
            cache:false,
            beforeSend:function(){
                $(".modal-title").html("<b>Detail Nilai Hard</b>");
				$(".modal-body").html("Proses memuat data..");
            },
            success:function(datax){
                $(".modal-body").html(datax);
				$(".modal-dialog").css("width","100%");
            }
        });
	}
	function detailNilaiS(a,b,c){
        var id = a;
		var periode = b;
        $.ajax({
            data:"periode="+periode+"&id="+id+"&act="+c,
            url:"detailNilai_ski.php",
            type:"POST",
            cache:false,
            beforeSend:function(){
                $(".modal-title").html("<b>Detail Nilai "+c.toUpperCase()+"</b>");
				$(".modal-body").html("Proses memuat data..");
            },
            success:function(datax){
                $(".modal-body").html(datax);
				$(".modal-dialog").css("width","100%");
            }
        });
	}
</script>