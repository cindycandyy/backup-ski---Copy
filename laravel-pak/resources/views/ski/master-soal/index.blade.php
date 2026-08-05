@extends('layouts.app')

@section('title', 'Master Soal SKI - PAK Laravel')

@section('content')
<div class="card">
    <div class="card-header flex items-center justify-between">
        <span>Soal SKI</span>
        <button type="button" class="btn-success btn-sm" onclick="bukaTambahSoal();">+ Tambah Soal</button>
    </div>
    <div class="card-body">
        <div id="pesanHalaman" class="mb-3"></div>
        <div class="overflow-x-auto">
        <table class="table-modern" style="width:100%">
            <thead><tr><th>No</th><th>Periode</th><th>Soal</th><th>Tipe</th><th>NIK</th><th>Jml Jawaban</th><th>Aksi</th></tr></thead>
            <tbody id="bodySoal"></tbody>
        </table>
        </div>
    </div>
</div>

<!-- Modal Tambah/Edit Soal -->
<div class="modal" id="modalSoal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Soal SKI</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body !p-5">
        <form id="formSoal" class="space-y-4">
            <input type="hidden" id="soal_id" value="">
            <div>
                <label class="form-label">Tipe Soal</label>
                <select class="form-select" id="f_tipe_ski_id" required>
                    @foreach($tipeList as $tipe)
                        <option value="{{ $tipe->id }}">{{ $tipe->tipe }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label">Soal</label>
                <textarea class="form-input" id="f_soal" rows="3" required></textarea>
            </div>
            <div>
                <label class="form-label">Periode</label>
                <input class="form-input" id="f_periode" type="number" value="{{ now()->year }}" required>
            </div>
            <div>
                <label class="form-label">NIK Pegawai (opsional, kosongkan jika soal umum)</label>
                <input class="form-input" id="f_nik" type="text">
            </div>
        </form>
        <div id="pesanSoal" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn-success" onclick="simpanSoal();">Simpan</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Detail + Jawaban Skala -->
<div class="modal" id="modalDetailSoal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Detail Soal & Jawaban Skala 1-4</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body !p-5" id="isiDetailSoal">Memuat...</div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const ROUTE = {
    data: "{{ route('ski.master-soal.data') }}",
    store: "{{ route('ski.master-soal.store') }}",
    showBase: "{{ url('/ski/master-soal') }}",
};

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

function loadSoal(){
    fetch(ROUTE.data, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            var body = document.getElementById('bodySoal');
            body.innerHTML = '';
            if(res.pesan !== 'berhasil' || res.data.length === 0){
                body.innerHTML = '<tr><td colspan="7" class="text-center text-muted">Belum ada soal</td></tr>';
                return;
            }
            res.data.forEach(function(s, i){
                var tr = document.createElement('tr');
                tr.innerHTML =
                    '<td>'+(i+1)+'</td>' +
                    '<td>'+s.periode+'</td>' +
                    '<td>'+escapeHtml(s.soal)+'</td>' +
                    '<td>'+escapeHtml(s.tipe)+'</td>' +
                    '<td>'+(s.nik || '-')+'</td>' +
                    '<td>'+s.jumlah_jawaban+'</td>' +
                    '<td></td>';
                var aksi = tr.querySelector('td:last-child');
                var btnDetail = document.createElement('button');
                btnDetail.className = 'btn-info btn-sm mr-1 mb-1'; btnDetail.textContent = 'Lihat Detail';
                btnDetail.onclick = function(){ lihatDetail(s.id); };
                var btnHapus = document.createElement('button');
                btnHapus.className = 'btn-danger btn-sm mb-1'; btnHapus.textContent = 'Hapus';
                btnHapus.onclick = function(){ hapusSoal(s.id); };
                aksi.append(btnDetail, btnHapus);
                body.appendChild(tr);
            });
        });
}

function bukaTambahSoal(){
    document.getElementById('formSoal').reset();
    document.getElementById('soal_id').value = '';
    document.getElementById('pesanSoal').innerHTML = '';
    new bootstrap.Modal(document.getElementById('modalSoal')).show();
}

function simpanSoal(){
    kosongkanPesan('pesanSoal');
    var body = new URLSearchParams();
    body.append('tipe_ski_id', document.getElementById('f_tipe_ski_id').value);
    body.append('soal', document.getElementById('f_soal').value);
    body.append('periode', document.getElementById('f_periode').value);
    body.append('nik', document.getElementById('f_nik').value);

    tanganiResponse(
        fetch(ROUTE.store, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanSoal',
        function(res){
            bootstrap.Modal.getInstance(document.getElementById('modalSoal')).hide();
            loadSoal();
        }
    );
}

function hapusSoal(id){
    if(!confirm('Yakin ingin menghapus soal ini?')) return;
    kosongkanPesan('pesanHalaman');
    tanganiResponse(
        fetch(ROUTE.showBase + '/' + id, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' }
        }),
        'pesanHalaman',
        function(res){ loadSoal(); }
    );
}

function lihatDetail(id){
    document.getElementById('isiDetailSoal').innerHTML = 'Memuat...';
    new bootstrap.Modal(document.getElementById('modalDetailSoal')).show();
    fetch(ROUTE.showBase + '/' + id, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            var s = res.soal;
            var html = '<p><strong>Soal:</strong> '+escapeHtml(s.soal)+'</p>';
            html += '<table class="table-bordered w-full mt-2"><thead><tr><th>Bobot</th><th>Jawaban</th></tr></thead><tbody>';
            var jawabanByBobot = {};
            (s.jawaban || []).forEach(function(j){ jawabanByBobot[j.bobot] = j.jawaban; });
            for(var b = 4; b >= 1; b--){
                html += '<tr><td>'+b+'</td><td><input class="form-input" data-bobot="'+b+'" value="'+escapeHtml(jawabanByBobot[b] || '')+'"></td></tr>';
            }
            html += '</tbody></table>';
            html += '<button type="button" class="btn-success btn-sm mt-3" onclick="simpanJawabanSkala('+s.id+')">Simpan Jawaban</button>';
            html += '<div id="pesanJawabanSkala" class="mt-2"></div>';
            document.getElementById('isiDetailSoal').innerHTML = html;
        });
}

function simpanJawabanSkala(soalId){
    kosongkanPesan('pesanJawabanSkala');
    var body = new URLSearchParams();
    document.querySelectorAll('#isiDetailSoal [data-bobot]').forEach(function(input){
        body.append('jawab['+input.dataset.bobot+']', input.value);
    });
    tanganiResponse(
        fetch(ROUTE.showBase + '/' + soalId + '/jawaban', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanJawabanSkala',
        function(res){
            bootstrap.Modal.getInstance(document.getElementById('modalDetailSoal')).hide();
            loadSoal();
        }
    );
}

document.addEventListener('DOMContentLoaded', loadSoal);
</script>
@endsection
