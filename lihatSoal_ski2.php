<h4>Soal SKI : <input id="ver" name="ver" type="checkbox" value="y" disabled> <label>Terverifikasi</label> <span id="btn-ver" class="btn btn-success btn-sm" onClick="simpan()" hidden>Simpan</span> <span id='verifikator' name="verifikator" style="font-size:8pt;"></span> <span  style="font-size:8pt;" name="tgl_veri" id='tgl_veri'></span></h4>
    <?php
	include_once("dbcon.php");
	$nik = isset($_GET['nik'])?$_GET['nik']:'';
	$penilai = isset($_GET['penilai'])?$_GET['penilai']:'';
	$periode = isset($_GET['periode'])?$_GET['periode']:'';
	$q = $db->query("SELECT s.*,t.idtipe,t.tipe,ski.uplod,ski.period,ski2.uplod2,ski2.period as period2 FROM standarpeg_ski2 sk left join soal_ski2 s on s.idsoal=sk.idsoal left join tipe_ski t on t.idtipe = s.idtipe left join (select idsoal,file_upload as uplod,period from jawab_ski_pegawai where nik='$nik' and period='$periode' group by idsoal)ski on ski.idsoal=s.idsoal left join (select idsoal,file_upload as uplod2,period from jawab_ski_kewajiban where period='$periode')ski2 on ski2.idsoal=s.idsoal WHERE sk.nik = '$nik' and sk.periode='$periode' order by s.idtipe asc");

?>
<input type='hidden' id='idnilai' name='idnilai' value=""/>
<table class="table">
<thead>
<tr>
<th>Tipe</th>
<th>No</th>
<th>Soal</th>
<th>Terupload</th>
</tr>
</thead>
<tbody>
<tr>
<?php
$a=1;
$b=1;
while($r=$q->fetch_array()){
	$data=($t=$r['tipe'])?$a++:1;
	$file='';
	if($r['uplod']!=''){
		$file="<a class='btn btn-success' onClick=\"lihatDetail('".base64_encode($r['idsoal'])."','".base64_encode($nik)."','".base64_encode($r['period'])."','$r[idtipe]')\">PDF</a>";
	}
	if($r['uplod2']!=''){
		$file="<a class='btn btn-success' onClick=\"lihatDetail('".base64_encode($r['idsoal'])."','".base64_encode($nik)."','".base64_encode($r['period2'])."','$r[idtipe]')\">PDF</a>";
	}
	$x='';
	$x.='<span class="fa fa-chevron-circle-down" style="cursor:pointer;" data-toggle="collapse" data-target="#demo'.$b.'"></span>';
	$x.= '<div id="demo'.$b.'" class="collapse"><ol type="A">';
	$xx= $db->query("SELECT idjawab,jawaban,bobot FROM jawaban_ski2 where idsoal='$r[idsoal]' order by bobot desc");
	while($rx=$xx->fetch_array()){
		//$x.="<li>$rx[jawaban]</li>";
		$x.="<li><input onClick=\"cek($r[idsoal],'$r[idsoal]_$rx[idjawab]_$rx[bobot]','des".$r['idsoal']."_".$b."')\" id='jwb[]' name='".$r['idsoal']."' class='".$r['idsoal']."_".$rx['idjawab']."_".$rx['bobot']."' value='$r[idsoal].$rx[idjawab].$rx[bobot]' class=\"form-check-input\" type=\"checkbox\">$rx[jawaban]</li>";
	}
	$x .="</ol><div class='form-group'><label>Penjelasan Ketercapaian:</label><textarea id='jelas_".$r['idsoal']."' name='jelas_".$r['idsoal']."' class='form-control' readonly></textarea></div></div>";

	print "<td>$r[tipe]</td><td>$data</td><td id='soale$r[idsoal]'>$r[soal] $x</td><td>$file</td></tr>";

	$t=$r['tipe'];
	$b++;
}
?>
</tbody>
</table>
<script>
</script>