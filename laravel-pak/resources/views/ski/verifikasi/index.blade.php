@extends('layouts.app')

@section('title', 'Verifikasi Penilaian SKI - PAK Laravel')

@section('content')
<div class="card shadow-sm mb-3">
    <div class="card-header"><h5 class="mb-0">Verifikasi Penilaian SKI</h5></div>
    <div class="card-body">
        <div class="row g-2 mb-3 align-items-end">
            <div class="col-auto">
                <label class="form-label">Periode</label>
                <input class="form-control" id="cariPeriode" type="number" value="{{ now()->year }}">
            </div>
            <div class="col-auto">
                <label class="form-label">Kuartal</label>
                <select class="form-select" id="cariQuarter">
                    <option value="Q1">Q1</option>
                    <option value="Q2">Q2</option>
                    <option value="Q3">Q3</option>
                    <option value="Q4">Q4</option>
                </select>
            </div>
            <div class="col-auto">
                <button type="button" class="btn btn-primary" onclick="loadKaryawan();">Cari</button>
            </div>
        </div>
        <div id="pesanDaftar" class="mb-3"></div>
        <div class="table-responsive">
        <table class="table table-hover" style="width:100%">
            <thead><tr><th>NIK</th><th>Nama</th><th>Penilai</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody id="bodyKaryawan"></tbody>
        </table>
        </div>
    </div>
</div>

<div class="card shadow-sm" id="panelSoal" style="display:none;">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Detail Penilaian</h5>
        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="tutupPanel();">Tutup</button>
    </div>
    <div class="card-body">
        <div id="pesanSoal" class="mb-3"></div>
        <div id="infoVerifikasi" class="mb-2 small text-muted"></div>
        <ul class="nav nav-tabs" id="navTipe"></ul>
        <div class="tab-content mt-3" id="tabContentTipe"></div>
        <hr>
        <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" id="ceklisTerverifikasi">
            <label class="form-check-label" for="ceklisTerverifikasi">Terverifikasi</label>
        </div>
        <button type="button" class="btn btn-success" onclick="simpanVerifikasi();">Simpan Verifikasi</button>
        <span class="text-muted small ms-2">Anda dapat mengoreksi jawaban penilai sebelum menyimpan verifikasi.</span>
    </div>
</div>
@endsection

@section('scripts')
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const ROUTE = {
    data: "{{ route('ski.verifikasi.data') }}",
    soalBase: "{{ url('/ski/verifikasi') }}",
};
let idpenilaianAktif = null;

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

function slugTipe(tipe){
    return tipe.toLowerCase().replace(/[^a-z0-9]+/g, '-');
}

function renderStatus(t){
    if(t.verifikasi === 'y'){
        return '<span class="badge bg-success">Terverifikasi</span>';
    }
    if(t.tersimpan === 'y'){
        return '<span class="badge bg-warning text-dark">Siap Diverifikasi</span>';
    }
    if(t.idpenilaian){
        return '<span class="badge bg-info text-dark">Penilai Masih Proses</span>';
    }
    return '<span class="badge bg-secondary">Penilai Belum Mulai</span>';
}

function loadKaryawan(){
    kosongkanPesan('pesanDaftar');
    tutupPanel();
    var periode = document.getElementById('cariPeriode').value;
    var quarter = document.getElementById('cariQuarter').value;
    fetch(ROUTE.data + '?periode=' + periode + '&quarter=' + quarter, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            var body = document.getElementById('bodyKaryawan');
            body.innerHTML = '';
            if(res.pesan !== 'berhasil' || res.data.length === 0){
                body.innerHTML = '<tr><td colspan="5" class="text-center text-muted">Tidak ada karyawan yang perlu Anda verifikasi</td></tr>';
                return;
            }
            res.data.forEach(function(t){
                var tr = document.createElement('tr');
                tr.innerHTML =
                    '<td>'+t.nik+'</td>' +
                    '<td>'+escapeHtml(t.nama)+'</td>' +
                    '<td>'+escapeHtml(t.nama_penilai)+'</td>' +
                    '<td>'+renderStatus(t)+'</td>' +
                    '<td></td>';
                var aksi = tr.querySelector('td:last-child');
                if(t.idpenilaian && t.tersimpan === 'y'){
                    var btn = document.createElement('button');
                    btn.className = 'btn btn-sm btn-primary';
                    btn.textContent = t.verifikasi === 'y' ? 'Lihat Detail' : 'Verifikasi';
                    btn.onclick = function(){ bukaPanel(t.idpenilaian); };
                    aksi.appendChild(btn);
                }else{
                    var info = document.createElement('span');
                    info.className = 'text-muted small'; info.textContent = 'Belum bisa diverifikasi';
                    aksi.appendChild(info);
                }
                body.appendChild(tr);
            });
        });
}

function tutupPanel(){
    idpenilaianAktif = null;
    document.getElementById('panelSoal').style.display = 'none';
}

function bukaPanel(idpenilaian){
    idpenilaianAktif = idpenilaian;
    document.getElementById('panelSoal').style.display = '';
    kosongkanPesan('pesanSoal');
    loadSoal();
}

function loadSoal(){
    fetch(ROUTE.soalBase + '/' + idpenilaianAktif + '/soal', { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.pesan !== 'berhasil'){
                tampilkanError('pesanSoal', res.error || 'Gagal memuat data.');
                return;
            }

            var info = document.getElementById('infoVerifikasi');
            if(res.verifikasi === 'y'){
                info.innerHTML = '<b>Terverifikasi</b> oleh '+escapeHtml(res.verifikator)+' pada '+escapeHtml(res.tgl_verifikasi);
            }else{
                info.innerHTML = 'Belum diverifikasi.';
            }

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
                            (res.verifikasi === 'y' ? 'disabled' : '') +
                            ' onchange="simpanKoreksi('+soal.soal_ski_id+','+o.id+')">' +
                            '<label class="form-check-label" for="opsi_'+o.id+'">'+escapeHtml(o.jawaban)+' (bobot '+o.bobot+')</label>' +
                            '</div>';
                    });
                    if(soal.penjelasan){
                        html += '<p class="text-muted small mt-2 mb-0">Penjelasan: '+escapeHtml(soal.penjelasan)+'</p>';
                    }
                    soalDiv.innerHTML = html;
                    pane.appendChild(soalDiv);
                });

                content.appendChild(pane);
            });

            var ceklis = document.getElementById('ceklisTerverifikasi');
            ceklis.checked = res.verifikasi === 'y';
            ceklis.disabled = res.verifikasi === 'y';
        });
}

function simpanKoreksi(soalId, jawabanId){
    kosongkanPesan('pesanSoal');
    var body = new URLSearchParams();
    body.append('soal_ski_id', soalId);
    body.append('jawaban_ski_id', jawabanId);

    tanganiResponse(
        fetch(ROUTE.soalBase + '/' + idpenilaianAktif + '/koreksi', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanSoal',
        function(res){
            tampilkanSukses('pesanSoal', 'Koreksi tersimpan.');
        }
    );
}

function simpanVerifikasi(){
    kosongkanPesan('pesanSoal');
    var body = new URLSearchParams();
    body.append('terverifikasi', document.getElementById('ceklisTerverifikasi').checked ? '1' : '0');

    tanganiResponse(
        fetch(ROUTE.soalBase + '/' + idpenilaianAktif + '/verifikasi', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanSoal',
        function(res){
            tampilkanSukses('pesanSoal', 'Verifikasi berhasil disimpan.');
            setTimeout(function(){ loadSoal(); loadKaryawan(); }, 800);
        }
    );
}

document.addEventListener('DOMContentLoaded', loadKaryawan);
</script>
@endsection
