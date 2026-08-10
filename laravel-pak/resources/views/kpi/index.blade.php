@extends('layouts.app')

@section('title', 'KPI SoftComp Karyawan - PAK Laravel')

@section('page-title', 'KPI SoftComp Karyawan Tahun ' . $periode)
@section('page-actions')
    <a href="{{ route('dashboard') }}" class="btn-secondary btn-sm">Kembali ke Dashboard</a>
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <div class="flex items-center gap-6 flex-wrap">
            @if($user->foto)
            <img src="{{ asset('storage/fotoProfil/'.$user->foto) }}" alt="Foto profil {{ $user->nama }}" class="w-16 h-16 rounded-full object-cover shrink-0">
            @else
            <div class="employee-avatar-fallback shrink-0">{{ strtoupper(substr($user->nama, 0, 1)) }}</div>
            @endif
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-10 gap-y-1 text-sm flex-1 min-w-[280px]">
                <div class="flex justify-between sm:justify-start sm:gap-3 py-1 border-b border-slate-100 sm:border-0">
                    <span class="font-semibold text-slate-600">NIK</span>
                    <span>{{ $user->nik }}</span>
                </div>
                <div class="flex justify-between sm:justify-start sm:gap-3 py-1 border-b border-slate-100 sm:border-0">
                    <span class="font-semibold text-slate-600">Nama</span>
                    <span>{{ $user->nama }}</span>
                </div>
                <div class="flex justify-between sm:justify-start sm:gap-3 py-1 border-b border-slate-100 sm:border-0">
                    <span class="font-semibold text-slate-600">Jabatan</span>
                    <span>{{ $user->jabatan ?? 'Belum diatur' }}</span>
                </div>
                <div class="flex justify-between sm:justify-start sm:gap-3 py-1">
                    <span class="font-semibold text-slate-600">Departemen</span>
                    <span>{{ $user->departemen ?? 'Belum diatur' }}</span>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card mt-6">
    <div class="card-header">
        <div class="flex items-center gap-2.5">
            <span>Detail KPI</span>
            <span class="badge-success">APPROVED</span>
        </div>
        <p class="text-sm font-normal text-slate-500 mt-1">Pastikan setiap KPI di bawah ini sesuai dengan target yang ditetapkan unit kerja Anda</p>
    </div>
    <div class="card-body" x-data="{ tab: 'kinerja' }">
        <ul class="flex gap-1 border-b border-slate-200 mb-4" role="tablist">
            <li class="nav-item">
                <a href="#" @click.prevent="tab = 'kinerja'"
                   :class="tab === 'kinerja' ? 'border-teal-600 text-teal-600' : 'border-transparent text-slate-500 hover:text-slate-700'"
                   class="inline-block px-4 py-2.5 text-sm font-semibold border-b-2 cursor-pointer">Target Kinerja</a>
            </li>
            <li class="nav-item">
                <a href="#" @click.prevent="tab = 'wajib'"
                   :class="tab === 'wajib' ? 'border-teal-600 text-teal-600' : 'border-transparent text-slate-500 hover:text-slate-700'"
                   class="inline-block px-4 py-2.5 text-sm font-semibold border-b-2 cursor-pointer">Target Wajib</a>
            </li>
        </ul>
        <div>
            <div x-show="tab === 'kinerja'">
                <div class="flex justify-end mb-3">
                    <button type="button" class="btn-primary btn-sm" onclick="bukaIsiKpi(null);">+ Tambah KPI Baru</button>
                </div>
                <div id="kontrolKpi"></div>
                <div class="overflow-x-auto">
                <table id="tableKpi" class="table-modern table-kpi-lega" style="width:100%">
                    <thead>
                        <tr>
                            <th>Aksi</th>
                            <th>KPI</th>
                            <th>Status</th>
                            <th>Pencapaian</th>
                            <th>Target</th>
                            <th>Polaritas</th>
                            <th>Tipe</th>
                            <th>Frekuensi</th>
                        </tr>
                    </thead>
                    <tbody id="bodyKpi"></tbody>
                    <tfoot>
                        <tr class="font-bold bg-slate-50">
                            <th class="px-4 py-3 text-left" colspan="2">Total Bobot : <span id="totalBobot">0%</span></th>
                            <th></th>
                            <th class="px-4 py-3 text-left" colspan="2">Total Pencapaian : <span id="totalPencapaian">0%</span></th>
                            <th></th>
                            <th></th>
                            <th></th>
                        </tr>
                    </tfoot>
                </table>
                </div>
                <div id="navKpi"></div>
            </div>
            <div x-show="tab === 'wajib'">
                <p class="text-sm text-slate-500 mb-4">Indikator berikut berlaku untuk seluruh karyawan. Setiap indikator menentukan apakah pencapaiannya berdampak pada reward (penghargaan), punishment (sanksi), atau keduanya.</p>
                <div class="border border-slate-200 rounded-lg overflow-hidden">
                    <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs font-semibold text-slate-600 uppercase tracking-wide">
                        <span>Indikator Batas Kinerja</span>
                        <span>Status</span>
                    </div>
                    <div id="bodyBoundary" class="divide-y divide-slate-100"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Lihat Detail -->
<div class="modal" id="modalDetail" x-data="{ open: false }" x-show="open" x-transition.opacity>
  <div class="modal-dialog modal-lg">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Detail KPI</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5" id="isiModalDetail" style="max-height:calc(100vh - 220px);overflow-y:auto;">Memuat...</div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Tutup</button>
      </div>
    </div>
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

<!-- Modal Upload Capaian Kuartal -->
<div class="modal" id="modalUploadCapaian" x-data="{ open: false }" x-show="open" x-transition.opacity>
  <div class="modal-dialog">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Upload Capaian Kuartal</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <form id="formUploadCapaian" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" id="upload_kpi_id" name="kpi_individu_id" value="">
            <div class="relative" x-data="pakDropdown('upload_kuartal')" @click.outside="open = false">
                <label class="form-label">Kuartal</label>
                <select class="sr-only" id="upload_kuartal" name="kuartal">
                    <option value="Q1">Q1</option>
                    <option value="Q2">Q2</option>
                    <option value="Q3">Q3</option>
                    <option value="Q4">Q4</option>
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
                <label class="form-label">Persentase Capaian (%)</label>
                <input class="form-input" id="persentase_capaian" name="persentase_capaian" type="number" min="0" max="100" step="0.01" required>
            </div>
            <div>
                <label class="form-label">Dokumen Pendukung (opsional)</label>
                <input class="form-input" id="dokumen_pendukung" name="dokumen_pendukung" type="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.xls,.xlsx">
                <small class="text-slate-500 text-xs">Format PDF/DOC/JPG/PNG/XLS, maksimum 5MB.</small>
            </div>
        </form>
        <div class="w-full h-4 rounded-full bg-slate-200 overflow-hidden mt-3">
            <div class="progress-bar h-full bg-teal-600 transition-all" style="width:0%;"></div>
        </div>
        <div id="pesanUploadCapaian" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-success" onclick="uploadCapaian();">Simpan</button>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
const PERIODE_AKTIF = {{ $periode }};
const CSRF_TOKEN = '{{ csrf_token() }}';
const ROUTE = {
    data: "{{ route('kpi.data') }}",
    store: "{{ route('kpi.store') }}",
    boundary: "{{ route('kpi.boundary') }}",
    capaian: "{{ route('kpi.capaian.store') }}",
    showBase: "{{ url('/kpi-individu') }}"
};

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

function renderAvgLabel(achievement){
    if(achievement === null || achievement === undefined){
        return '<div class="kpi-avg-label text-muted">Belum ada capaian diupload</div>';
    }
    return '<div class="kpi-avg-label">Rata-rata: '+parseFloat(achievement).toFixed(2)+'%</div>';
}

function renderBadgeTipeKpi(tipe){
    return '<span class="badge-secondary">'+(tipe || 'Belum diatur').toUpperCase()+'</span>';
}

function renderBadgeStatusApproval(status){
    var peta = {
        menunggu_atasan: ['badge-warning', 'Menunggu Atasan'],
        menunggu_admin: ['badge-info', 'Menunggu Admin'],
        aktif: ['badge-success', 'Aktif'],
        ditolak: ['badge-danger', 'Ditolak'],
        draft: ['badge-secondary', 'Draft'],
    };
    var b = peta[status] || ['badge-secondary', status || '-'];
    return '<span class="'+b[0]+'">'+b[1]+'</span>';
}

function renderBadgeRewardPunishment(rp){
    var kelas = {'Reward':'badge-success','Punishment':'badge-danger','Reward & Punishment':'badge-warning'}[rp] || 'badge-secondary';
    return '<span class="'+kelas+' whitespace-nowrap">'+(rp || 'Belum diatur').toUpperCase()+'</span>';
}

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

function renderBaris(k){
    var tr = document.createElement('tr');
    tr.setAttribute('data-kpi-id', k.id);
    var statusCell = renderBadgeStatusApproval(k.status_approval);
    if(k.status_approval === 'ditolak' && k.catatan_penolakan){
        statusCell += '<div class="text-xs text-rose-600 mt-1" title="'+escapeHtml(k.catatan_penolakan)+'">'+escapeHtml(k.catatan_penolakan)+'</div>';
    }
    if(k.skor_atasan){
        statusCell += '<div class="text-xs text-muted mt-1">Skor Atasan: '+k.skor_atasan+'/4</div>';
    }
    tr.innerHTML =
        '<td></td>' +
        '<td><strong class="text-slate-900">'+escapeHtml(k.nama)+'</strong>' +
            (k.sub ? '<div class="text-sm text-muted mt-0.5">Sub : '+escapeHtml(k.sub)+'</div>' : '') +
            '<div class="mt-2">'+renderBadgeTipeKpi(k.tipe_kpi)+'</div>' +
        '</td>' +
        '<td>'+statusCell+'</td>' +
        '<td>'+renderAvgLabel(k.achievement) + renderProgressBar(k.capaian, k.kuartal_wajib)+'</td>' +
        '<td><div class="font-semibold text-slate-900">'+parseFloat(k.target||0).toFixed(0)+' %</div><div class="text-sm text-muted mt-0.5">Bobot : '+parseFloat(k.bobot).toFixed(0)+'%</div></td>' +
        '<td>'+escapeHtml(k.polaritas || 'Belum diatur')+'</td>' +
        '<td><div>Tipe Cascade :<br><strong class="text-slate-900">'+escapeHtml(k.tipe_cascade || 'Belum diatur')+'</strong></div>' +
            '<div class="mt-2">Tipe Target Bulanan :<br><strong class="text-slate-900">'+escapeHtml(k.tipe_target_bulanan || 'Belum diatur')+'</strong></div>' +
        '</td>' +
        '<td>'+escapeHtml(k.frekuensi || 'Belum diatur')+'</td>';

    var aksi = tr.querySelector('td:first-child');
    aksi.className = 'flex flex-wrap gap-2';
    var btnDetail = document.createElement('button');
    btnDetail.type = 'button'; btnDetail.className = 'btn-primary btn-sm min-w-[110px]'; btnDetail.innerHTML = pakIcon(LucideIcons.Eye) + ' Lihat Detail';
    btnDetail.title = 'Lihat rincian lengkap KPI ini (baca saja)';
    btnDetail.onclick = function(){ lihatDetail(k.id); };
    var btnIsi = document.createElement('button');
    btnIsi.type = 'button'; btnIsi.className = 'btn-primary btn-sm min-w-[110px]'; btnIsi.innerHTML = pakIcon(LucideIcons.Pencil) + ' Edit KPI';
    btnIsi.title = 'Ubah definisi, bobot, atau formula KPI ini (submit ulang ke atasan)';
    btnIsi.onclick = function(){ bukaIsiKpi(k); };
    var btnUpload = document.createElement('button');
    btnUpload.type = 'button'; btnUpload.className = 'btn-teal-soft btn-sm min-w-[110px]'; btnUpload.innerHTML = pakIcon(LucideIcons.Upload) + ' Input Capaian';
    btnUpload.title = 'Masukkan persentase capaian per kuartal untuk KPI ini';
    btnUpload.onclick = function(){ bukaUploadCapaian(k.id); };
    aksi.append(btnDetail, btnIsi, btnUpload);

    return tr;
}

const tabelKpi = pakTabel({
    body: 'bodyKpi',
    kontrol: 'kontrolKpi',
    navigasi: 'navKpi',
    kolom: 8,
    kosong: 'Belum ada data KPI',
    baris: function(item){ return renderBaris(item); },
});

function loadKpiIndividu(){
    fetch(ROUTE.data + '?periode=' + PERIODE_AKTIF, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.pesan === 'berhasil'){
                tabelKpi.set(res.data);
                // Total tetap dari respons server (seluruh data), BUKAN dihitung dari
                // baris yang tampil -- ini total capaian setahun, bukan subtotal halaman.
                document.getElementById('totalBobot').textContent = parseFloat(res.total_bobot).toFixed(2)+'%';
                document.getElementById('totalPencapaian').textContent = parseFloat(res.total_pencapaian).toFixed(2)+'%';
            }
        });
}

function loadBoundaryIndicator(){
    fetch(ROUTE.boundary + '?periode=' + PERIODE_AKTIF, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            var body = document.getElementById('bodyBoundary');
            body.innerHTML = '';
            if(res.pesan !== 'berhasil' || res.data.length === 0){
                body.innerHTML = '<div class="px-4 py-6 text-center text-muted">Belum ada data</div>';
                return;
            }
            res.data.forEach(function(r, i){
                var row = document.createElement('div');
                row.className = 'px-4 py-4 flex items-start justify-between gap-4';
                var keterangan = r.status ? (r.status + (r.keterangan ? ' &mdash; ' + escapeHtml(r.keterangan) : '')) : (r.keterangan || '');
                row.innerHTML =
                    '<div>' +
                        '<div class="font-semibold text-slate-900">'+(i+1)+'. '+escapeHtml(r.nama)+'</div>' +
                        (keterangan ? '<div class="text-sm text-muted mt-0.5">'+keterangan+'</div>' : '') +
                    '</div>' +
                    '<div class="shrink-0">'+renderBadgeRewardPunishment(r.reward_punishment)+'</div>';
                body.appendChild(row);
            });
        });
}

function lihatDetail(id){
    document.getElementById('isiModalDetail').innerHTML = 'Memuat...';
    pakModalOpen('modalDetail');
    fetch(ROUTE.showBase + '/' + id + '?periode=' + PERIODE_AKTIF, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.pesan !== 'berhasil'){
                document.getElementById('isiModalDetail').innerHTML = '<p class="text-danger">Data tidak ditemukan.</p>';
                return;
            }
            var k = res.kpi;
            var html = '<table class="table table-bordered">';
            html += '<tr><th style="width:220px;">Status Approval</th><td>'+renderBadgeStatusApproval(res.status_approval)+'</td></tr>';
            if(res.skor_atasan){
                html += '<tr><th>Skor Atasan</th><td>'+res.skor_atasan+' / 4</td></tr>';
            }
            if(res.status_approval === 'ditolak' && res.catatan_penolakan){
                html += '<tr><th>Catatan Penolakan</th><td class="text-danger">'+escapeHtml(res.catatan_penolakan)+'</td></tr>';
            }
            html += '<tr><th>Nama</th><td>'+escapeHtml(k.nama)+'</td></tr>';
            html += '<tr><th>Sub</th><td>'+escapeHtml(k.sub||'Belum diatur')+'</td></tr>';
            html += '<tr><th>Tipe KPI</th><td>'+renderBadgeTipeKpi(k.tipe_kpi)+'</td></tr>';
            html += '<tr><th>Target</th><td>'+escapeHtml(k.target||'Belum diatur')+'</td></tr>';
            html += '<tr><th>Bobot</th><td>'+parseFloat(k.bobot).toFixed(2)+'%</td></tr>';
            html += '<tr><th>Polaritas</th><td>'+k.polaritas+'</td></tr>';
            html += '<tr><th>Tipe Cascade</th><td>'+k.tipe_cascade+'</td></tr>';
            html += '<tr><th>Tipe Target Bulanan</th><td>'+k.tipe_target_bulanan+'</td></tr>';
            html += '<tr><th>Frekuensi</th><td>'+k.frekuensi+'</td></tr>';
            html += '<tr><th>Definisi</th><td>'+escapeHtml(k.definisi||'Belum diisi')+'</td></tr>';
            html += '<tr><th>Tujuan KPI</th><td>'+escapeHtml(k.tujuan_kpi||'Belum diisi')+'</td></tr>';
            html += '<tr><th>Tipe Validitas</th><td>'+k.tipe_validitas+'</td></tr>';
            html += '<tr><th>Formula Penilaian</th><td>'+escapeHtml(k.formula_penilaian||'Belum diisi')+'</td></tr>';
            html += '<tr><th>Progress Q1-Q4</th><td>'+renderAvgLabel(res.achievement)+renderProgressBar(res.capaian, res.kuartal_wajib)+'</td></tr>';
            html += '<tr><th>Kontribusi ke Total</th><td>'+parseFloat(res.kontribusi).toFixed(2)+'%</td></tr>';
            html += '<tr><th>Dokumen Pendukung</th><td>';
            var adaDok = false;
            ['Q1','Q2','Q3','Q4'].forEach(function(q){
                if(res.dokumen[q] && res.dokumen[q].file){
                    adaDok = true;
                    html += '<a href="/storage/fileKpiIndividu/'+res.dokumen[q].file+'" target="_blank">'+q+': '+res.dokumen[q].file+'</a><br>';
                }
            });
            if(!adaDok){ html += 'Belum ada dokumen diunggah'; }
            html += '</td></tr></table>';
            document.getElementById('isiModalDetail').innerHTML = html;
        });
}

function bukaIsiKpi(k){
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
        fetch(ROUTE.showBase + '/' + k.id + '?periode=' + PERIODE_AKTIF, { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(res => {
                if(res.pesan === 'berhasil'){
                    document.getElementById('f_definisi').value = res.kpi.definisi || '';
                    document.getElementById('f_tujuan_kpi').value = res.kpi.tujuan_kpi || '';
                    document.getElementById('f_tipe_validitas').value = res.kpi.tipe_validitas || '';
                    pakDropdownSync('f_tipe_validitas');
                    document.getElementById('f_formula_penilaian').value = res.kpi.formula_penilaian || '';
                }
            });
    }else{
        document.getElementById('kpi_id').value = '';
    }
    pakModalOpen('modalIsiKpi');
}

function simpanKpi(){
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
    body.append('periode', PERIODE_AKTIF);

    tanganiResponse(
        fetch(ROUTE.store, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanIsiKpi',
        function(res){
            tampilkanSukses('pesanIsiKpi', 'Data berhasil disimpan.');
            setTimeout(function(){
                pakModalClose('modalIsiKpi');
                loadKpiIndividu();
            }, 800);
        }
    );
}

function bukaUploadCapaian(kpiId){
    document.getElementById('formUploadCapaian').reset();
    pakDropdownSync('upload_kuartal');
    document.getElementById('pesanUploadCapaian').innerHTML = '';
    document.querySelector('#modalUploadCapaian .progress-bar').style.width = '0%';
    document.getElementById('upload_kpi_id').value = kpiId;
    pakModalOpen('modalUploadCapaian');
}

function uploadCapaian(){
    kosongkanPesan('pesanUploadCapaian');
    var formData = new FormData();
    formData.append('kpi_individu_id', document.getElementById('upload_kpi_id').value);
    formData.append('kuartal', document.getElementById('upload_kuartal').value);
    formData.append('tahun', PERIODE_AKTIF);
    formData.append('persentase_capaian', document.getElementById('persentase_capaian').value);
    var fileInput = document.getElementById('dokumen_pendukung');
    if(fileInput.files.length > 0){
        formData.append('dokumen_pendukung', fileInput.files[0]);
    }

    var xhr = new XMLHttpRequest();
    xhr.open('POST', ROUTE.capaian);
    xhr.setRequestHeader('X-CSRF-TOKEN', CSRF_TOKEN);
    xhr.setRequestHeader('Accept', 'application/json');
    xhr.upload.addEventListener('progress', function(evt){
        if(evt.lengthComputable){
            var pct = (evt.loaded / evt.total) * 100;
            document.querySelector('#modalUploadCapaian .progress-bar').style.width = pct + '%';
        }
    });
    xhr.onload = function(){
        var errMsg = extractErrorMessageXhr(xhr);
        if(errMsg){
            tampilkanError('pesanUploadCapaian', errMsg);
            return;
        }

        var res = JSON.parse(xhr.responseText);
        tampilkanSukses('pesanUploadCapaian', 'Capaian berhasil disimpan.');

        var row = document.querySelector('tr[data-kpi-id="'+res.kpi_id+'"]');
        if(row){
            row.children[2].innerHTML = renderAvgLabel(res.achievement) + renderProgressBar(res.capaian, res.kuartal_wajib);
        }
        document.getElementById('totalPencapaian').textContent = parseFloat(res.total_pencapaian).toFixed(2)+'%';

        setTimeout(function(){
            pakModalClose('modalUploadCapaian');
        }, 800);
    };
    xhr.onerror = function(){
        tampilkanError('pesanUploadCapaian', 'Tidak dapat terhubung ke server, silakan coba lagi.');
    };
    xhr.send(formData);
}

document.addEventListener('DOMContentLoaded', function(){
    loadKpiIndividu();
    loadBoundaryIndicator();
});
</script>
@endsection
