@extends('layouts.app')

@section('title', 'Isi Penilaian SKI - PAK Laravel')

@section('content')
<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Isi Penilaian SKI</h5>
        <a href="{{ route('ski.penilaian.index') }}" class="btn btn-outline-secondary btn-sm">Kembali ke Daftar Tugas</a>
    </div>
    <div class="card-body">
        <div id="pesanHalaman" class="mb-3"></div>
        <ul class="nav nav-tabs" id="navTipe"></ul>
        <div class="tab-content mt-3" id="tabContentTipe"></div>
        <hr>
        <button type="button" class="btn btn-success" onclick="submitFinal();">Simpan Penilaian (Final)</button>
        <span class="text-muted small ms-2">Semua soal wajib dijawab sebelum bisa disimpan final.</span>
    </div>
</div>
@endsection

@section('scripts')
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const IDPENILAIAN = {{ $penilaian->idpenilaian }};
const ROUTE = {
    soal: "{{ route('ski.penilaian.soal', $penilaian->idpenilaian) }}",
    jawabanStore: "{{ route('ski.penilaian.jawaban.store', $penilaian->idpenilaian) }}",
    submit: "{{ route('ski.penilaian.submit', $penilaian->idpenilaian) }}",
    index: "{{ route('ski.penilaian.index') }}",
};

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

function slugTipe(tipe){
    return tipe.toLowerCase().replace(/[^a-z0-9]+/g, '-');
}

function loadSoal(){
    fetch(ROUTE.soal, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.pesan !== 'berhasil') return;

            var nav = document.getElementById('navTipe');
            var content = document.getElementById('tabContentTipe');
            nav.innerHTML = '';
            content.innerHTML = '';

            var tipeList = Object.keys(res.data);
            tipeList.forEach(function(tipe, i){
                var slug = slugTipe(tipe);
                var navItem = document.createElement('li');
                navItem.className = 'nav-item';
                navItem.innerHTML = '<a class="nav-link'+(i===0 ? ' active' : '')+'" data-bs-toggle="tab" href="#tab-'+slug+'">'+escapeHtml(tipe)+'</a>';
                nav.appendChild(navItem);

                var pane = document.createElement('div');
                pane.className = 'tab-pane fade'+(i===0 ? ' show active' : '');
                pane.id = 'tab-'+slug;

                res.data[tipe].forEach(function(soal){
                    var soalDiv = document.createElement('div');
                    soalDiv.className = 'mb-3 p-3 border rounded';
                    var html = '<p class="fw-bold">'+escapeHtml(soal.soal)+'</p>';
                    soal.opsi.forEach(function(o){
                        var checked = (soal.jawaban_terpilih && soal.jawaban_terpilih === o.id) ? 'checked' : '';
                        html += '<div class="form-check">' +
                            '<input class="form-check-input" type="radio" name="soal_'+soal.soal_ski_id+'" ' +
                            'id="opsi_'+o.id+'" value="'+o.id+'" '+checked+' ' +
                            (res.tersimpan === 'y' ? 'disabled' : '') +
                            ' onchange="simpanJawaban('+soal.soal_ski_id+','+o.id+')">' +
                            '<label class="form-check-label" for="opsi_'+o.id+'">'+escapeHtml(o.jawaban)+' (bobot '+o.bobot+')</label>' +
                            '</div>';
                    });
                    soalDiv.innerHTML = html;
                    pane.appendChild(soalDiv);
                });

                content.appendChild(pane);
            });

            if(res.tersimpan === 'y'){
                tampilkanSukses('pesanHalaman', 'Penilaian ini sudah final dan tidak dapat diedit lagi.');
            }
        });
}

function simpanJawaban(soalId, jawabanId){
    kosongkanPesan('pesanHalaman');
    var body = new URLSearchParams();
    body.append('soal_ski_id', soalId);
    body.append('jawaban_ski_id', jawabanId);

    tanganiResponse(
        fetch(ROUTE.jawabanStore, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanHalaman',
        function(res){
            tampilkanSukses('pesanHalaman', 'Jawaban tersimpan.');
        }
    );
}

function submitFinal(){
    kosongkanPesan('pesanHalaman');
    if(!confirm('Yakin ingin menyimpan penilaian ini secara final? Setelah disimpan, jawaban tidak bisa diubah lagi.')) return;

    tanganiResponse(
        fetch(ROUTE.submit, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: new URLSearchParams()
        }),
        'pesanHalaman',
        function(res){
            tampilkanSukses('pesanHalaman', 'Penilaian berhasil disimpan final.');
            setTimeout(function(){ window.location.href = ROUTE.index; }, 1000);
        }
    );
}

document.addEventListener('DOMContentLoaded', loadSoal);
</script>
@endsection
