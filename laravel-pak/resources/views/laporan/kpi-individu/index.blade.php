@extends('layouts.app')

@section('title', 'Laporan KPI Individu - PAK Laravel')

@section('page-title', 'Laporan KPI Individu')
@section('page-subtitle', 'Rekap capaian KPI Individu seluruh karyawan. Klik baris untuk lihat rincian & kelola KPI.')
@section('page-actions')
    <a href="{{ route('dashboard') }}" class="btn-secondary btn-sm">Kembali ke Dashboard</a>
@endsection

@section('content')
<div class="card mb-6" id="cardApproval">
    <div class="card-header flex items-center justify-between">
        <span>Menunggu Approval Admin</span>
        <span class="badge-warning" id="badgeJumlahPending">0</span>
    </div>
    <div class="card-body">
        <div id="pesanApproval" class="mb-3"></div>
        <div id="isiApproval"><p class="text-muted">Memuat...</p></div>
    </div>
</div>

<div class="card mb-6">
    <div class="card-body">
        <div class="flex flex-wrap items-end gap-3 mb-5">
            <div>
                <label class="form-label">Periode</label>
                <input class="form-input w-32" id="cariPeriode" type="number" value="{{ $periodeAktif }}">
            </div>
            <div class="relative" x-data="pakDropdown('cariDepartemen', 'Semua Departemen')" @click.outside="open = false">
                <label class="form-label">Departemen</label>
                <select class="sr-only" id="cariDepartemen">
                    <option value="">Semua Departemen</option>
                    @foreach($opsiDepartemen as $dep)
                        <option value="{{ $dep }}">{{ $dep }}</option>
                    @endforeach
                </select>
                <button type="button" class="form-select w-64 flex items-center justify-between" @click="toggle()">
                    <span :class="{ 'form-select-placeholder': !label }" x-text="label || placeholder"></span>
                </button>
                <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                    <template x-for="opt in options" :key="opt.value">
                        <li class="dropdown-option" :class="{ active: opt.value === value }" @click="pilih(opt.value)" x-text="opt.text"></li>
                    </template>
                </ul>
            </div>
            <div>
                <button type="button" class="btn-primary" onclick="loadRekap();">Cari</button>
            </div>
        </div>
        <div id="kontrolRekap"></div>
        <div class="overflow-x-auto">
        <table class="table-modern" style="width:100%">
            <thead><tr><th>NIK</th><th>Nama</th><th>Jabatan</th><th>Departemen</th><th>Total Bobot</th><th>Total Pencapaian</th></tr></thead>
            <tbody id="bodyRekap"></tbody>
        </table>
        </div>
        <div id="navRekap"></div>
        <p class="text-xs text-slate-500 mt-3">
            Klik baris karyawan untuk lihat rincian per-KPI & kelola (tambah/edit/hapus). Total Pencapaian dibatasi maksimal Total Bobot.
        </p>
    </div>
</div>

<div class="card" id="panelDetail" style="display:none;">
    <div class="card-header flex items-center justify-between">
        <span id="judulDetail">Rincian KPI</span>
        <div class="flex gap-2">
            <button type="button" class="btn-primary btn-sm" onclick="bukaIsiKpi(null);">+ Tambah KPI</button>
            <button type="button" class="btn-secondary btn-sm" onclick="tutupPanel();">Tutup</button>
        </div>
    </div>
    <div class="card-body">
        <div id="pesanDetail" class="mb-3"></div>
        <div id="isiDetail"></div>
    </div>
</div>

<!-- Modal Tambah/Edit KPI -->
<div class="modal" id="modalIsiKpi" x-data="{ open: false }" x-show="open" x-transition.opacity>
  <div class="modal-dialog modal-lg">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900" id="judulModalIsiKpi">Tambah KPI Baru</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <form id="formIsiKpi">
            <input type="hidden" id="kpi_id" name="id" value="">

            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-3">Informasi Dasar</div>
            <div class="space-y-4">
                <div>
                    <label class="form-label">Nama KPI</label>
                    <input class="form-input" id="f_nama" name="nama" type="text" placeholder="Contoh: Peningkatan Kualitas Layanan Unit Kerja" required>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div class="relative" x-data="pakDropdown('f_tipe_kpi', '-- Pilih Tipe KPI --')" @click.outside="open = false">
                        <label class="form-label">Tipe KPI</label>
                        <select class="sr-only" id="f_tipe_kpi" name="tipe_kpi" required>
                            <option value="">-- Pilih Tipe KPI --</option>
                            <option value="Teknis Unit Kerja">Teknis Unit Kerja</option>
                            <option value="Teknis Individu">Teknis Individu</option>
                            <option value="Kepemimpinan">Kepemimpinan</option>
                        </select>
                        <button type="button" class="form-select flex items-center justify-between" @click="toggle()">
                            <span :class="{ 'form-select-placeholder': !label }" x-text="label || placeholder"></span>
                        </button>
                        <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                            <template x-for="opt in options.filter(o => o.value !== '')" :key="opt.value">
                                <li class="dropdown-option" :class="{ active: opt.value === value }" @click="pilih(opt.value)" x-text="opt.text"></li>
                            </template>
                        </ul>
                    </div>
                    <div>
                        <label class="form-label">Bobot (%)</label>
                        <input class="form-input" id="f_bobot" name="bobot" type="number" min="0" max="100" step="0.01" placeholder="Contoh: 25" required>
                    </div>
                </div>
            </div>

            <hr class="my-5 border-slate-200">

            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-3">Detail &amp; Formula Penilaian</div>
            <div class="space-y-4">
                <div>
                    <label class="form-label">Definisi</label>
                    <textarea class="form-input" id="f_definisi" name="definisi" rows="2" placeholder="Jelaskan secara singkat apa yang diukur oleh KPI ini"></textarea>
                </div>
                <div>
                    <label class="form-label">Tujuan KPI</label>
                    <textarea class="form-input" id="f_tujuan_kpi" name="tujuan_kpi" rows="2" placeholder="Hasil apa yang ingin dicapai dengan KPI ini"></textarea>
                </div>
                <div class="relative" x-data="pakDropdown('f_tipe_validitas', '-- Pilih Tipe Validitas --')" @click.outside="open = false">
                    <label class="form-label">Tipe Validitas</label>
                    <select class="sr-only" id="f_tipe_validitas" name="tipe_validitas" required>
                        <option value="">-- Pilih Tipe Validitas --</option>
                        <option value="ACTIVITY">ACTIVITY — dinilai dari aktivitas yang dilakukan</option>
                        <option value="DOKUMEN">DOKUMEN — dinilai dari dokumen bukti pendukung</option>
                        <option value="SISTEM">SISTEM — dinilai otomatis dari data sistem</option>
                    </select>
                    <button type="button" class="form-select flex items-center justify-between" @click="toggle()">
                        <span :class="{ 'form-select-placeholder': !label }" x-text="label || placeholder"></span>
                    </button>
                    <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                        <template x-for="opt in options.filter(o => o.value !== '')" :key="opt.value">
                            <li class="dropdown-option" :class="{ active: opt.value === value }" @click="pilih(opt.value)" x-text="opt.text"></li>
                        </template>
                    </ul>
                </div>
                <div>
                    <label class="form-label">Formula Penilaian</label>
                    <textarea class="form-input" id="f_formula_penilaian" name="formula_penilaian" rows="2" placeholder="Cara menghitung capaian, mis. Rata-rata skor survei per kuartal"></textarea>
                </div>
            </div>
        </form>
        <div id="pesanIsiKpi" class="mt-4"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-success" onclick="simpanKpi();">Simpan</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Tolak KPI (approval admin) -->
<div class="modal" id="modalTolakApproval" x-data="{ open: false }" x-show="open" x-transition.opacity>
  <div class="modal-dialog">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Tolak Usulan KPI</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <input type="hidden" id="tolak_kpi_id" value="">
        <label class="form-label">Catatan Penolakan</label>
        <textarea class="form-input" id="tolak_catatan" rows="3" placeholder="Jelaskan alasan penolakan supaya karyawan bisa revisi" required></textarea>
        <div id="pesanTolak" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-danger" onclick="konfirmasiTolakApproval();">Tolak KPI</button>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const ROUTE = {
    data: "{{ route('laporan.kpi.data') }}",
    detail: "{{ route('laporan.kpi.detail') }}",
    kpiStoreBase: "{{ url('/master-data/kpi-individu') }}",
    approvalPending: "{{ route('kpi-approval.pending') }}",
    approvalBase: "{{ url('/kpi-approval') }}",
};

// NIK karyawan yang panel detailnya sedang terbuka -- di-set oleh bukaDetail().
let nikAktif = null;

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

/* ---------------- Approval KPI (gate akhir admin) ---------------- */

function loadApproval(){
    var periode = document.getElementById('cariPeriode').value;
    fetch(ROUTE.approvalPending + '?periode=' + periode, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            var data = res.pesan === 'berhasil' ? res.data : [];
            document.getElementById('badgeJumlahPending').textContent = data.length;

            if(data.length === 0){
                document.getElementById('isiApproval').innerHTML = '<p class="text-muted">Tidak ada usulan KPI yang menunggu approval Anda.</p>';
                return;
            }

            var html = '';
            data.forEach(function(k){
                html += '<div class="border border-slate-200 rounded-lg p-4 mb-3">';
                html += '<div class="flex items-start justify-between gap-3">';
                html += '<div>';
                html += '<strong class="text-slate-900">'+escapeHtml(k.nama)+'</strong>';
                html += '<div class="text-sm text-muted mt-0.5">'+escapeHtml(k.karyawan_nama)+' ('+escapeHtml(k.karyawan_nik)+')</div>';
                html += '<div class="text-sm text-muted mt-0.5">Target : '+escapeHtml(k.target||'Belum diatur')+' &middot; Bobot : '+parseFloat(k.bobot).toFixed(0)+'%</div>';
                html += '<div class="text-sm text-muted mt-0.5">Skor Atasan : <strong>'+(k.skor_atasan ?? '-')+'</strong> / 4</div>';
                html += '</div>';
                html += '<div class="flex gap-2 shrink-0">';
                html += '<button type="button" class="btn-success btn-sm" onclick="approveKpi('+k.id+');">Approve</button>';
                html += '<button type="button" class="btn-danger btn-sm" onclick="bukaTolakApproval('+k.id+');">Tolak</button>';
                html += '</div>';
                html += '</div></div>';
            });
            document.getElementById('isiApproval').innerHTML = html;
        });
}

function approveKpi(id){
    kosongkanPesan('pesanApproval');
    tanganiResponse(
        fetch(ROUTE.approvalBase + '/' + id + '/approve', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' }
        }),
        'pesanApproval',
        function(res){ loadApproval(); loadRekap(); }
    );
}

function bukaTolakApproval(id){
    document.getElementById('tolak_kpi_id').value = id;
    document.getElementById('tolak_catatan').value = '';
    document.getElementById('pesanTolak').innerHTML = '';
    pakModalOpen('modalTolakApproval');
}

function konfirmasiTolakApproval(){
    kosongkanPesan('pesanTolak');
    var id = document.getElementById('tolak_kpi_id').value;
    var body = new URLSearchParams();
    body.append('catatan_penolakan', document.getElementById('tolak_catatan').value);

    tanganiResponse(
        fetch(ROUTE.approvalBase + '/' + id + '/reject', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanTolak',
        function(res){
            pakModalClose('modalTolakApproval');
            loadApproval();
            loadRekap();
        }
    );
}

function filterSekarang(){
    return '?periode=' + document.getElementById('cariPeriode').value +
           '&departemen=' + encodeURIComponent(document.getElementById('cariDepartemen').value);
}

/* ---------------- Tabel rekap ---------------- */

const tabelRekap = pakTabel({
    body: 'bodyRekap',
    kontrol: 'kontrolRekap',
    navigasi: 'navRekap',
    kolom: 6,
    kosong: 'Belum ada data KPI pada periode ini',
    baris: function(r){
        var tr = document.createElement('tr');
        tr.innerHTML =
            '<td>'+escapeHtml(r.nik)+'</td>' +
            '<td><span class="text-teal-700 font-bold cursor-pointer hover:underline" onclick="bukaDetail(\''+r.nik+'\')">'+escapeHtml(r.nama)+'</span></td>' +
            '<td>'+escapeHtml(r.jabatan)+'</td>' +
            '<td>'+escapeHtml(r.departemen)+'</td>' +
            '<td>'+parseFloat(r.total_bobot).toFixed(2)+'%</td>' +
            '<td>'+parseFloat(r.total_pencapaian).toFixed(2)+'%</td>';
        return tr;
    },
});

function loadRekap(){
    tutupPanel();
    fetch(ROUTE.data + filterSekarang(), { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => { tabelRekap.set(res.pesan === 'berhasil' ? res.data : []); });
}

/* ---------------- Panel detail: progress bar + CRUD ---------------- */

function warnaSegmenJs(persen){
    // SINKRONKAN dengan KpiScoreCalculator::warnaSegmen() jika threshold berubah.
    if(persen === null || persen === undefined) return '#cbd5e1';
    if(persen < 40) return '#dc3545';
    if(persen < 80) return '#ffc107';
    return '#28a745';
}

function renderProgressBar(capaian, kuartalWajib){
    // Yearly (cuma Q4 wajib): Q1-Q3 memang tidak berlaku, bukan "belum dinilai" --
    // jadi cukup 1 kolom, tidak usah tampilkan 3 kolom abu-abu yang menyesatkan.
    var quarters = (kuartalWajib && kuartalWajib.length === 1) ? kuartalWajib : ['Q1','Q2','Q3','Q4'];
    var labelKuartal = { Q1: 'Q1', Q2: 'Q2', Q3: 'Q3', Q4: quarters.length === 1 ? 'Penilaian Tahunan' : 'Q4' };
    var segHtml = '<div class="kpi-progress-4seg">';
    var labelHtml = '<div class="kpi-quarter-labels">';
    quarters.forEach(function(q){
        var v = capaian[q];
        var kosong = (v === null || v === undefined);
        var warna = warnaSegmenJs(v);
        var title = q + ': ' + (kosong ? 'belum ada data' : v + '%');
        var fillClass = kosong ? 'seg-fill belum-dinilai' : 'seg-fill';
        var fillStyle = kosong ? '' : 'style="width:'+v+'%;background:'+warna+';"';
        segHtml += '<div class="seg" data-q="'+q+'" title="'+title+'"><div class="'+fillClass+'" '+fillStyle+'></div></div>';
        labelHtml += '<span>'+labelKuartal[q]+'<br>'+(kosong ? 'Belum Dinilai' : v+'%')+'</span>';
    });
    segHtml += '</div>';
    labelHtml += '</div>';
    return segHtml + labelHtml;
}

function renderKeteranganKuartal(k){
    if(k.frekuensi === 'Yearly'){ return ''; }
    if(k.jml_kuartal_terisi === undefined || k.jml_kuartal_terisi >= 4){ return ''; }
    return '<div class="text-xs text-slate-500 mt-1">berdasarkan '+k.jml_kuartal_terisi+' dari 4 kuartal</div>';
}

function renderAvgLabel(achievement){
    if(achievement === null || achievement === undefined){
        return '<div class="kpi-avg-label text-muted">Belum ada capaian diupload</div>';
    }
    return '<div class="kpi-avg-label">Rata-rata: '+parseFloat(achievement).toFixed(2)+'%</div>';
}

function tutupPanel(){
    document.getElementById('panelDetail').style.display = 'none';
    nikAktif = null;
}

function bukaDetail(nik){
    nikAktif = nik;
    document.getElementById('panelDetail').style.display = '';
    document.getElementById('judulDetail').textContent = 'Rincian KPI — ' + nik;
    kosongkanPesan('pesanDetail');
    document.getElementById('isiDetail').innerHTML = 'Memuat...';

    var periode = document.getElementById('cariPeriode').value;
    fetch(ROUTE.detail + '?nik=' + encodeURIComponent(nik) + '&periode=' + periode, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.pesan !== 'berhasil'){
                document.getElementById('isiDetail').innerHTML = '<p class="text-danger">Data tidak ditemukan.</p>';
                return;
            }
            document.getElementById('judulDetail').textContent = 'Rincian KPI — ' + res.pegawai.nama + ' (' + res.pegawai.nik + ')';
            renderIsiDetail(res.items);
        });
}

function renderIsiDetail(items){
    if(items.length === 0){
        document.getElementById('isiDetail').innerHTML = '<p class="text-muted">Belum ada KPI untuk karyawan ini.</p>';
        return;
    }
    var html = '';
    items.forEach(function(k){
        html += '<div class="border border-slate-200 rounded-lg p-4 mb-3">';
        html += '<div class="flex items-start justify-between gap-3">';
        html += '<div><strong class="text-slate-900">'+escapeHtml(k.nama)+'</strong>';
        if(k.sub){ html += '<div class="text-sm text-muted mt-0.5">Sub : '+escapeHtml(k.sub)+'</div>'; }
        html += '<div class="text-sm text-muted mt-0.5">Target : '+escapeHtml(k.target||'Belum diatur')+' &middot; Bobot : '+parseFloat(k.bobot).toFixed(0)+'%</div>';
        html += '</div>';
        html += '<div class="flex gap-1 shrink-0" id="aksi-kpi-'+k.id+'"></div>';
        html += '</div>';
        html += '<div class="mt-3">'+renderAvgLabel(k.achievement)+renderKeteranganKuartal(k)+renderProgressBar(k.capaian, k.kuartal_wajib)+'</div>';
        html += '</div>';
    });
    document.getElementById('isiDetail').innerHTML = html;

    items.forEach(function(k){
        var aksi = document.getElementById('aksi-kpi-'+k.id);
        aksi.append(
            pakTombolIkon('edit', 'Edit', function(){ bukaIsiKpi(k); }),
            pakTombolIkon('hapus', 'Hapus', function(){ hapusKpi(k.id); })
        );
    });
}

function bukaIsiKpi(k){
    if(!nikAktif){ return; }
    document.getElementById('pesanIsiKpi').innerHTML = '';
    document.getElementById('formIsiKpi').reset();
    pakDropdownSync('f_tipe_kpi');
    pakDropdownSync('f_tipe_validitas');
    document.getElementById('judulModalIsiKpi').textContent = k ? 'Edit KPI' : 'Tambah KPI Baru';
    if(k){
        document.getElementById('kpi_id').value = k.id;
        document.getElementById('f_nama').value = k.nama;
        document.getElementById('f_tipe_kpi').value = k.tipe_kpi;
        pakDropdownSync('f_tipe_kpi');
        document.getElementById('f_bobot').value = k.bobot;
        document.getElementById('f_tipe_validitas').value = k.tipe_validitas || '';
        pakDropdownSync('f_tipe_validitas');
        document.getElementById('f_formula_penilaian').value = k.formula_penilaian || '';
        document.getElementById('f_definisi').value = k.definisi || '';
        document.getElementById('f_tujuan_kpi').value = k.tujuan_kpi || '';
    }else{
        document.getElementById('kpi_id').value = '';
    }
    pakModalOpen('modalIsiKpi');
}

function simpanKpi(){
    if(!nikAktif){ return; }
    kosongkanPesan('pesanIsiKpi');
    var body = new URLSearchParams();
    body.append('id', document.getElementById('kpi_id').value);
    body.append('nama', document.getElementById('f_nama').value);
    body.append('definisi', document.getElementById('f_definisi').value);
    body.append('tujuan_kpi', document.getElementById('f_tujuan_kpi').value);
    body.append('tipe_kpi', document.getElementById('f_tipe_kpi').value);
    body.append('bobot', document.getElementById('f_bobot').value);
    body.append('tipe_validitas', document.getElementById('f_tipe_validitas').value);
    body.append('formula_penilaian', document.getElementById('f_formula_penilaian').value);
    body.append('periode', document.getElementById('cariPeriode').value);

    tanganiResponse(
        fetch(ROUTE.kpiStoreBase + '/' + encodeURIComponent(nikAktif), {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanIsiKpi',
        function(res){
            tampilkanSukses('pesanIsiKpi', 'Data berhasil disimpan.');
            setTimeout(function(){
                pakModalClose('modalIsiKpi');
                bukaDetail(nikAktif);
                loadRekap();
            }, 800);
        }
    );
}

function hapusKpi(id){
    if(!nikAktif){ return; }
    pakKonfirmasi('Yakin ingin menghapus KPI ini?', function(){
        kosongkanPesan('pesanDetail');
        tanganiResponse(
            fetch(ROUTE.kpiStoreBase + '/' + encodeURIComponent(nikAktif) + '/' + id, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' }
            }),
            'pesanDetail',
            function(res){ bukaDetail(nikAktif); loadRekap(); },
            function(status){ if(status === 404){ bukaDetail(nikAktif); loadRekap(); } }
        );
    });
}

document.addEventListener('DOMContentLoaded', function(){
    loadRekap();
    loadApproval();
});
</script>
@endsection
