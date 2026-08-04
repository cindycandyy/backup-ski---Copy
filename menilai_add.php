<?php
session_start();
$year = isset($_SESSION['tahun'])?$_SESSION['tahun']:'';
include_once("dbcon.php");

$pesan='';
if($_POST['simpan']){
	$penilai = isset($_POST['penilai'])?strtoupper(trim(explode('-', $_POST['penilai'])[0])):'';
	$period = isset($_POST['period'])?strtoupper($_POST['period']):'';
    $menilai = [];
    for ($i = 1; $i <= 10; $i++) {
        $menilai[$i] = isset($_POST["menilai$i"]) ? strtoupper($_POST["menilai$i"]):'';
    }
    
    // if (!$menilai[1] || !$menilai[2] || !$menilai[3] || !$menilai[4] || !$menilai[5]) {
    //     $pesan = "Pesan : Penilai 1-5 wajib dipilih!";
    // }
    $all_values = array_filter($menilai); // buang yang kosong
    $unique = array_unique($all_values);
    if (count($all_values) != count($unique)) {
        $pesan = "Pesan : Terdapat duplikasi penilai. Mohon periksa kembali!";
    }
    if (in_array($penilai, $all_values)) {
        $pesan = "Pesan : Penilai tidak boleh menilai dirinya sendiri!";
    }
    $cek = $db->query("SELECT * FROM menilai2 WHERE penilai = '$penilai' 
        AND periode = '$period' LIMIT 1");
    if ($cek && $cek->num_rows > 0) {
        $pesan = "Pesan : Data pegawai ini sudah ada pada periode ini!";
    }

    $MAX_RATE = 10;
    foreach ($all_values as $nik_penilai) {
        if ($nik_penilai == '') continue;

        $nik_penilai = $db->real_escape_string($nik_penilai);
        $period_safe = $db->real_escape_string($period);
        $qRate = $db->query("
            SELECT COUNT(*) AS total FROM (
                SELECT menilai1 AS nik FROM menilai2 WHERE periode='$period_safe'
                UNION ALL SELECT menilai2 FROM menilai2 WHERE periode='$period_safe'
                UNION ALL SELECT menilai3 FROM menilai2 WHERE periode='$period_safe'
                UNION ALL SELECT menilai4 FROM menilai2 WHERE periode='$period_safe'
                UNION ALL SELECT menilai5 FROM menilai2 WHERE periode='$period_safe'
                UNION ALL SELECT menilai6 FROM menilai2 WHERE periode='$period_safe'
                UNION ALL SELECT menilai7 FROM menilai2 WHERE periode='$period_safe'
                UNION ALL SELECT menilai8 FROM menilai2 WHERE periode='$period_safe'
                UNION ALL SELECT menilai9 FROM menilai2 WHERE periode='$period_safe'
                UNION ALL SELECT menilai10 FROM menilai2 WHERE periode='$period_safe'
            ) x
            WHERE nik = '$nik_penilai'
        ");
        if ($qRate) {
            $rRate = $qRate->fetch_assoc();
            if ((int)$rRate['total'] >= $MAX_RATE) {
                $pesan = "Pesan : Penilai dengan NIK <b>$nik_penilai</b> sudah mencapai batas maksimal $MAX_RATE kali sebagai penilai!";
                break;
            }
        }
    }

    if ($pesan === '') {
        $sql = "INSERT INTO menilai2 SET penilai='$penilai',menilai1='{$menilai[1]}',
            menilai2='{$menilai[2]}',menilai3='{$menilai[3]}',menilai4='{$menilai[4]}',
            menilai5='{$menilai[5]}',menilai6='{$menilai[6]}',menilai7='{$menilai[7]}',
            menilai8='{$menilai[8]}',menilai9='{$menilai[9]}',menilai10='{$menilai[10]}',
            periode='$period'";
        $q = $db->query($sql);
        if ($q) {
            print '<script language="javascript" type="text/javascript">
                alert("Berhasil disimpan.");</script>';
            print "<meta http-equiv='refresh' content='0; url=index.php?p=menilai_add'>";
        } else {
            $pesan = "Pesan : Gagal disimpan. Error: " . $db->error;
        }
    }
}
?>
<div class='card'><div class='card-header'>TAMBAH PENILAI PEGAWAI</div>
<div class='card-body'>
<?php print $pesan;?>
<form method='POST' action='#'>

<div class='form-group'><label>Periode</label>
<input id='period' name='period' placeholder='Periode' class='form-control' type='text' value='<?php print $year;?>' readonly />
</div>
<div class='form-group'><label>NIK Penilai*</label>
<input id='penilai' name='penilai' placeholder='NIK Pegawai yang dinilai' class='form-control' type='text' onkeyup="getOpsiPenilai()" required />
</div>
<div class='form-group'>
    <button type="button" class="btn btn-info" onclick="generatePenilai()">Generate Penilai</button>
</div>

<div class='form-group'><label>Menilai ke-1*</label>
    <select id='menilai1' name='menilai1' class='form-control' required>
    </select>
</div>

<div class='form-group'><label>Menilai ke-2</label>
    <select id='menilai2' name='menilai2' class='form-control'>
    </select>
</div>

<div class='form-group'><label>Menilai ke-3</label>
    <select id='menilai3' name='menilai3' class='form-control'>
    </select>
</div>

<div class='form-group'><label>Menilai ke-4</label>
    <select id='menilai4' name='menilai4' class='form-control'>
    </select>
</div>

<div class='form-group'><label>Menilai ke-5</label>
    <select id='menilai5' name='menilai5' class='form-control'>
    </select>
</div>

<div class='form-group'><label>Menilai ke-6</label>
    <select id='menilai6' name='menilai6' class='form-control'>
    </select>
</div>

<div class='form-group'><label>Menilai ke-7</label>
    <select id='menilai7' name='menilai7' class='form-control'>
    </select>
</div>

<div class='form-group'><label>Menilai ke-8</label>
    <select id='menilai8' name='menilai8' class='form-control'>
    </select>
</div>

<div class='form-group'>
<input type='submit' id='simpan' name='simpan' class='btn btn-success' value='Simpan'/>
<span class='btn btn-warning' onClick="location.href='index.php?p=menilai'">Kembali</span>
</div>

</form></div>
</div>
<div id="customToast" 
style="position:fixed; top:20px; right:20px; z-index:9999; display:none; min-width:250px;">
</div>

<script>
function generatePenilai() {
    let nik = $("#penilai").val().trim();

    if(nik === '') {
        showToast("Masukkan NIK terlebih dahulu!", "warning");
        return;
    }
    $.ajax({
        url: "generate_penilai.php",
        type: "POST",
        dataType: "json",
        data: { nik: nik },
        success: function(res){
            if(res.status === "ok"){
                $("#penilai").val(nik + " - " + res.nama);

                for(let i=1; i<=res.data.length; i++){
                    let nik_m = res.data[i-1].nik;
                    let nama_m = res.data[i-1].nama;

                    let select = $("#menilai"+i);
                    select.find("option[value='"+nik_m+"']").remove();
                    select.append("<option value='"+nik_m+"' selected>"+nik_m+" - "+nama_m+"</option>");
                }
                showToast("Penilai berhasil digenerate.", "success");
            } else {
                showToast(res.msg, "warning");
            }
        },
        error: function(xhr){
            alert("AJAX Error: " + xhr.responseText);
        }
    });
}
function getOpsiPenilai() {
    var nik=$("#penilai").val().trim();
    if (!nik) {
        for (let i = 1; i <= 8; i++) {
            $("#menilai" + i).empty().append("<option value=''>-----Pilih Penilai-----</option>");
        }
        return;
    }
    $.ajax({
        url: "getOpsiPenilai.php",
        type: "POST",
        dataType: "json",
        data: { nik: nik },
        success: function(res){
            if(!res || res.status !== "ok"){
                showToast("Gagal mengambil data.", "danger");
                return;
            }
            for(let i=1; i<=8; i++){
                $("#menilai"+i).empty().append("<option value=''>-----Pilih Penilai-----</option>");
            }
            
            function appendOption(selectId, item) {
                $("#"+selectId).append("<option value='"+item.nik+"'>"+item.nik+" - "+item.nama+"</option>");
            }
            function mergeUnique(...arrays) {
                const map = new Map();
                arrays.forEach(arr => {
                    (arr || []).forEach(obj => {
                        if (!map.has(obj.nik)) map.set(obj.nik, obj);
                    });
                });
                return Array.from(map.values());
            }

            const prioritas1 = mergeUnique(res.bagian, res.departemen, res.direktorat, res.perusahaan);
            for (let idx = 0; idx < prioritas1.length && idx < 1000; idx++) {
                const item = prioritas1[idx];
                for (let i = 1; i <= 5; i++) {
                    appendOption("menilai"+i, item);
                }
            }
            const prioritas2 = mergeUnique(res.direktorat, res.perusahaan);
            for (let idx = 0; idx < prioritas2.length && idx < 1000; idx++) {
                const item = prioritas2[idx];
                for (let i = 6; i <= 8; i++) {
                    appendOption("menilai"+i, item);
                }
            }
        },
        error: function(xhr, status, err) {
            alert("Terjadi kesalahan: " + err);
        }
    });
}
function showToast(message, type){
    let bg = {success: "bg-success",danger: "bg-danger",warning: "bg-warning",info: "bg-info"};
    let toast = `
        <div class="alert ${bg[type]} text-white shadow">
            ${message}
        </div>`;
    $("#customToast").html(toast).fadeIn();
    setTimeout(function(){
        $("#customToast").fadeOut();
    },3000);
}
</script>