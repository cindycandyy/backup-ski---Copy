@extends('layouts.app')

@section('title', 'Master Soal KPI SoftComp - PAK Laravel')

@section('page-title', 'Soal KPI SoftComp')
@section('page-actions')
    <a href="{{ route('dashboard') }}" class="btn-secondary btn-sm">Kembali ke Dashboard</a>
@endsection

@section('content')
<div class="card">
    <div class="card-header flex items-center justify-between">
        <span>Daftar Soal</span>
        <button type="button" class="btn-success btn-sm" onclick="bukaTambahSoal();">+ Tambah Soal</button>
    </div>
    <div class="card-body">
        <div id="pesanHalaman" class="mb-3"></div>
        <div id="kontrolSoal"></div>
        <div class="overflow-x-auto">
        <table class="table-modern" style="width:100%">
            <thead><tr><th>No</th><th>Periode</th><th>Soal</th><th>Tipe</th><th>NIK</th><th>Jml Jawaban</th><th>Aksi</th></tr></thead>
            <tbody id="bodySoal"></tbody>
        </table>
        </div>
        <div id="navSoal"></div>
    </div>
</div>

<!-- Modal Tambah/Edit Soal -->
<div class="modal" id="modalSoal" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog modal-lg">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Soal KPI SoftComp</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <form id="formSoal" class="space-y-4">
            <input type="hidden" id="soal_id" value="">
            <div class="relative" x-data="pakDropdown('f_tipe_ski_id')" @click.outside="open = false">
                <label class="form-label">Tipe Soal</label>
                <select class="sr-only" id="f_tipe_ski_id" required>
                    @foreach($tipeList as $tipe)
                        <option value="{{ $tipe->id }}">{{ $tipe->tipe }}</option>
                    @endforeach
                </select>
                <button type="button" class="form-select flex items-center justify-between" @click="toggle()">
                    <span x-text="label"></span>
                </button>
                <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                    <template x-for="opt in options" :key="opt.value">
                        <li class="dropdown-option" :class="{ active: opt.value === value }" @click="pilih(opt.value)" x-text="opt.text"></li>
                    </template>
                </ul>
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

            {{-- Pilihan jawaban digabung di sini (dulu modal Detail read-only terpisah):
                 satu soal beserta opsi jawabannya adalah satu objek yang sama. --}}
            <div class="pt-4 border-t border-slate-200">
                <h6 class="font-semibold text-slate-900 mb-1">Pilihan Jawaban</h6>
                <p class="text-xs text-slate-500 mb-3">Empat pilihan skala yang dibaca penilai, dari nilai tertinggi ke terendah.</p>
                <div class="space-y-3">
                    @foreach([4 => 'Bobot 4 (tertinggi)', 3 => 'Bobot 3', 2 => 'Bobot 2', 1 => 'Bobot 1 (terendah)'] as $bobot => $labelBobot)
                    <div>
                        <label class="form-label">{{ $labelBobot }}</label>
                        <input class="form-input" id="f_jawab_{{ $bobot }}" type="text" required>
                    </div>
                    @endforeach
                </div>
            </div>
        </form>
        <div id="pesanSoal" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-success" onclick="simpanSoal();">Simpan</button>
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

function badgeJawaban(jumlah){
    return jumlah === 4
        ? '<span class="badge-success">Lengkap</span>'
        : '<span class="badge-warning">' + jumlah + '/4</span>';
}

const tabelSoal = pakTabel({
    body: 'bodySoal',
    kontrol: 'kontrolSoal',
    navigasi: 'navSoal',
    kolom: 7,
    kosong: 'Belum ada soal',
    baris: function(s, i){
        var tr = document.createElement('tr');
        tr.innerHTML =
            '<td>'+(i+1)+'</td>' +
            '<td>'+s.periode+'</td>' +
            '<td>'+escapeHtml(s.soal)+'</td>' +
            '<td>'+escapeHtml(s.tipe)+'</td>' +
            '<td>'+(s.nik || '-')+'</td>' +
            '<td>'+badgeJawaban(s.jumlah_jawaban)+'</td>' +
            '<td></td>';
        var aksi = tr.querySelector('td:last-child');
        aksi.className = 'flex gap-1';
        aksi.append(
            pakTombolIkon('edit', 'Edit', function(){ bukaEditSoal(s); }),
            pakTombolIkon('hapus', 'Hapus', function(){ hapusSoal(s.id); })
        );
        return tr;
    },
});

function loadSoal(){
    fetch(ROUTE.data, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            tabelSoal.set(res.pesan === 'berhasil' ? res.data : []);
        });
}

function kosongkanJawaban(){
    [1,2,3,4].forEach(function(b){ document.getElementById('f_jawab_' + b).value = ''; });
}

function bukaTambahSoal(){
    document.getElementById('formSoal').reset();
    document.getElementById('soal_id').value = '';
    document.getElementById('pesanSoal').innerHTML = '';
    kosongkanJawaban();
    pakDropdownSync('f_tipe_ski_id');
    pakModalOpen('modalSoal');
}

function bukaEditSoal(s){
    document.getElementById('formSoal').reset();
    document.getElementById('soal_id').value = s.id;
    document.getElementById('pesanSoal').innerHTML = '';
    document.getElementById('f_soal').value = s.soal;
    document.getElementById('f_periode').value = s.periode;
    document.getElementById('f_nik').value = s.nik || '';
    document.getElementById('f_tipe_ski_id').value = s.tipe_ski_id;
    pakDropdownSync('f_tipe_ski_id');

    // Pilihan jawaban tidak ikut di payload daftar soal, jadi diambil terpisah
    kosongkanJawaban();
    fetch(ROUTE.showBase + '/' + s.id, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.pesan !== 'berhasil') return;
            (res.soal.jawaban || []).forEach(function(j){
                var el = document.getElementById('f_jawab_' + j.bobot);
                if(el) el.value = j.jawaban;
            });
        });

    pakModalOpen('modalSoal');
}

/**
 * Simpan soal DAN pilihan jawabannya sekaligus (dulu jawaban diedit di modal Detail
 * terpisah). Dua langkah berurutan: simpan soal dulu, baru jawabannya -- kalau langkah
 * pertama gagal, langkah kedua tidak dijalankan karena tanganiResponse hanya memanggil
 * callback sukses saat 2xx.
 */
function simpanSoal(){
    kosongkanPesan('pesanSoal');

    var jawaban = [1,2,3,4].map(function(b){
        return document.getElementById('f_jawab_' + b).value.trim();
    });
    if(jawaban.some(function(t){ return t === ''; })){
        tampilkanError('pesanSoal', 'Semua 4 pilihan jawaban wajib diisi.');
        return;
    }

    var id = document.getElementById('soal_id').value;
    var body = new URLSearchParams();
    body.append('tipe_ski_id', document.getElementById('f_tipe_ski_id').value);
    body.append('soal', document.getElementById('f_soal').value);
    body.append('periode', document.getElementById('f_periode').value);
    body.append('nik', document.getElementById('f_nik').value);

    var url = ROUTE.store;
    if(id){ body.append('_method', 'PUT'); url = ROUTE.showBase + '/' + id; }

    tanganiResponse(
        fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanSoal',
        function(res){ simpanJawabanSkala(id || res.id); }
    );
}

function hapusSoal(id){
    pakKonfirmasi('Yakin ingin menghapus soal ini?', function(){
        kosongkanPesan('pesanHalaman');
        tanganiResponse(
            fetch(ROUTE.showBase + '/' + id, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' }
            }),
            'pesanHalaman',
            function(res){ loadSoal(); },
            function(status){ if(status === 404) loadSoal(); }
        );
    });
}

function simpanJawabanSkala(soalId){
    var body = new URLSearchParams();
    [1,2,3,4].forEach(function(b){
        body.append('jawab[' + b + ']', document.getElementById('f_jawab_' + b).value);
    });

    tanganiResponse(
        fetch(ROUTE.showBase + '/' + soalId + '/jawaban', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanSoal',
        function(res){
            pakModalClose('modalSoal');
            loadSoal();
        }
    );
}

document.addEventListener('DOMContentLoaded', loadSoal);
</script>
@endsection
