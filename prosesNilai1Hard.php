<div class='row'>
    <div class='col-md-4'>
        <div class='form-group'>
            <label>Periode</label>
            <select id='periode' class='form-control'>
                <option value=''>Pilih Periode</option>
                <option value='2022'>2022</option>
                <option value='2023'>2023</option>
                <option value='2024'>2024</option>
                <option value='2025'>2025</option>
                <option value='2026'>2026</option>
            </select>
        </div>
    </div>
    <div class='col-md-4'>
        <div class='form-group'>
            <label>&nbsp;</label><br/>
            <span class='btn btn-success' onClick='proses();'>Proses</span>
            </select>
        </div>
    </div>
</div>
<div id='data'></div>
<script>
    function proses(){
        var a= $("#periode").val();
        $.ajax({
            data:"periode="+a,
            url:"prosesNilaiHard.php",
            cache:false,
            type:'POST',
            beforeSend:function(){
                $("#data").html("<div class='col-md-12'>Proses penilaian Hard Competency..</div>");
            },
            success:function(data){
				console.log(data);
                $("#data").html(data);
            }
        });
    }
</script>