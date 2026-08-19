@extends('layouts.app')

@section('title', 'Isi Penilaian Soft Competency - PAK Laravel')

@section('content')
<div class="card">
    <div class="card-header flex items-center justify-between">
        <span>Isi Penilaian Soft Competency (KKJ)</span>
        <a href="{{ route('soft-comp.penilaian.index') }}" class="btn-secondary btn-sm">Kembali ke Daftar Tugas</a>
    </div>
    <div class="card-body">
        <div id="pesanHalaman" class="mb-3"></div>
        <ul class="flex gap-1 border-b border-slate-200" id="navTipe" role="tablist"></ul>
        <div class="tab-content mt-4" id="tabContentTipe"></div>
        <hr class="my-5 border-slate-200">
        <button type="button" class="btn-success" onclick="submitFinal();">Simpan Penilaian (Final)</button>
        <span class="text-muted text-sm ml-2">Semua soal wajib dijawab sebelum bisa disimpan final.</span>
    </div>
</div>
@endsection

@section('scripts')
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const IDPENILAIAN = {{ $penilaian->idpenilaian }};
const ROUTE = {
    soal: "{{ route('soft-comp.penilaian.soal', $penilaian->idpenilaian) }}",
    jawabanStore: "{{ route('soft-comp.penilaian.jawaban.store', $penilaian->idpenilaian) }}",
    submit: "{{ route('soft-comp.penilaian.submit', $penilaian->idpenilaian) }}",
    index: "{{ route('soft-comp.penilaian.index') }}",
};

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

function slugTipe(tipe){
    return tipe.toLowerCase().replace(/[^a-z0-9]+/g, '-');
}

function aktifkanTabPenilaian(slug, linkEl){
    document.querySelectorAll('#navTipe .nav-tab-link').forEach(function(el){ el.classList.remove('active'); });
    document.querySelectorAll('#tabContentTipe .tab-pane-js').forEach(function(el){ el.classList.remove('active'); });
    linkEl.classList.add('active');
    document.getElementById('tab-'+slug).classList.add('active');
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
                var link = document.createElement('a');
                link.className = 'nav-tab-link' + (i===0 ? ' active' : '');
                link.textContent = tipe;
                link.href = '#';
                link.onclick = function(e){ e.preventDefault(); aktifkanTabPenilaian(slug, this); };
                navItem.appendChild(link);
                nav.appendChild(navItem);

                var pane = document.createElement('div');
                pane.className = 'tab-pane-js' + (i===0 ? ' active' : '');
                pane.id = 'tab-'+slug;

                res.data[tipe].forEach(function(soal){
                    var soalDiv = document.createElement('div');
                    soalDiv.className = 'mb-4 p-4 border border-slate-200 rounded-lg space-y-2.5';
                    var html = '<p class="font-semibold text-slate-900 mb-1">'+escapeHtml(soal.kompetensi)+'</p>';
                    if(soal.deskripsi){
                        html += '<p class="text-sm text-slate-500 mb-2">'+escapeHtml(soal.deskripsi)+'</p>';
                    }
                    soal.opsi.forEach(function(o){
                        var checked = (soal.jawaban_terpilih && soal.jawaban_terpilih === o.id) ? 'checked' : '';
                        html += '<div class="flex items-center gap-2.5">' +
                            '<input class="h-4 w-4 accent-teal-600" type="radio" name="soal_'+soal.soal_soft_comp_id+'" ' +
                            'id="opsi_'+o.id+'" value="'+o.id+'" '+checked+' ' +
                            (res.tersimpan === 'y' ? 'disabled' : '') +
                            ' onchange="simpanJawaban('+soal.soal_soft_comp_id+','+o.id+')">' +
                            '<label class="text-sm text-slate-700" for="opsi_'+o.id+'">'+escapeHtml(o.jawaban)+' (bobot '+o.bobot+')</label>' +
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
    body.append('soal_soft_comp_id', soalId);
    body.append('jawaban_soft_comp_id', jawabanId);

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
    pakKonfirmasi(
        'Yakin ingin menyimpan penilaian ini secara final? Setelah disimpan, jawaban tidak bisa diubah lagi.',
        function(){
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
        },
        { judul: 'Simpan Final', labelSetuju: 'Ya, Simpan Final', gaya: 'btn-success' }
    );
}

document.addEventListener('DOMContentLoaded', loadSoal);
</script>
@endsection
