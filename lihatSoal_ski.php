<h4>Soal SKI :</h4>
<?php
include_once("dbcon.php");
$nik = isset($_GET['nik']) ? $_GET['nik'] : '';
$tipe = isset($_GET['tipe'])?$_GET['tipe']:'';
$periode = isset($_GET['periode'])?$_GET['periode']:'';
if($tipe!='' && $nik!='' && $periode!=''){
	switch ($tipe) {
		case 'soal':
			$q = $db->query("SELECT s.*,t.tipe FROM standarpeg_ski2 sk left join soal_ski2 s on s.idsoal=sk.idsoal left join tipe_ski t on t.idtipe = s.idtipe WHERE sk.nik = '$nik' AND sk.periode='$periode' group by s.idsoal order by s.idtipe asc");
			?>
			<table class="table table-striped">
				<thead>
					<tr align="center">
						<th width='70px'>No</th>
						<th width='120px'>Tipe</th>
						<th width="300px">Soal</th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<?php
						$a = 1;
						$b = 1;
						while ($r = $q->fetch_array()) {
							$data = ($t = $r['tipe']) ? $a++ : 1;
							$x = '';
							$x .= '<span class="fa fa-chevron-circle-down" style="cursor:pointer;" data-toggle="collapse" data-target="#demo' . $b . '"></span>';
							$x .= '<div id="demo' . $b . '" class="collapse"><ol type="A">';
							$xx = $db->query("SELECT jawaban FROM jawaban_ski2 where idsoal='$r[idsoal]'");
							while ($rx = $xx->fetch_array()) {
								$x .= "<li>$rx[jawaban]</li>";
							}
							$x .= "</ol></div>";
							print "<td>$data</td><td>$r[tipe]</td><td>$r[soal] $x</td></tr>";
							$t = $r['tipe'];
							$b++;
						}
						?>
				</tbody>
			</table><?php
		break;
		case 'uplod':
			$q = $db->query("SELECT s.*,t.tipe,ski.uplod,ski.fileke FROM standarpeg_ski2 sk left join soal_ski2 s on s.idsoal=sk.idsoal left join tipe_ski t on t.idtipe = s.idtipe left join (select idsoal,fileke, file_upload as uplod from jawab_ski_pegawai where nik='$nik' and period='$periode')ski on ski.idsoal=s.idsoal WHERE sk.nik = '$nik' and sk.periode='$periode' order by s.idtipe,s.idsoal,ski.fileke asc");
			?>
			<table class="table table-striped">
				<thead>
					<tr align="center">
						<th width='125px'>Tipe</th>
						<th>Soal</th>
						<th width='75px'>File ke-</th>
						<th>Terupload</th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<?php
						$b = 1;
						while ($r = $q->fetch_array()) {
							$file = '';
							if ($r['uplod'] != '') {
								$file = "<a class='btn btn-success' href='fileSki/$r[uplod]' download>PDF</a>";
							}
							$x = '';
							$x .= '<span class="fa fa-chevron-circle-down" style="cursor:pointer;" data-toggle="collapse" data-target="#demo' . $b . '"></span>';
							$x .= '<div id="demo' . $b . '" class="collapse"><ol type="A">';
							$xx = $db->query("SELECT jawaban FROM jawaban_ski2 where idsoal='$r[idsoal]'");
							while ($rx = $xx->fetch_array()) {
								$x .= "<li>$rx[jawaban]</li>";
							}
							$x .= "</ol></div>";
							print "<td>$r[tipe]</td><td>$r[soal] $x</td><td>$r[fileke]</td><td>$file</td></tr>";
							$t = $r['tipe'];
							$b++;
						}
						?>
				</tbody>
			</table><?php
		break;
	}
}
?>