@extends('layouts.app')

@section('title', ($jenis === 'target' ? 'Approve KPI Karyawan' : 'Menilai KPI Karyawan') . ' - PAK Laravel')

@section('page-title', $jenis === 'target' ? 'Approve KPI Karyawan' : 'Menilai KPI Karyawan')
@section('page-subtitle', $jenis === 'target' ? 'Pilih rekan kerja untuk meninjau dan menyetujui usulan target KPI.' : 'Pilih rekan kerja untuk menilai capaian KPI-nya.')
@section('page-actions')
    <a href="{{ route('dashboard') }}" class="btn-secondary btn-sm">Kembali ke Dashboard</a>
@endsection

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-md p-5">
    <div x-data="{ tab: '{{ $jenis }}' }">
        <div class="flex flex-wrap items-end gap-3 mb-5">
            <div>
                <label class="form-label">Periode</label>
                <input class="form-input w-32" id="cariPeriode" type="number" value="{{ $periodeAktif }}" onchange="muatSemua();">
            </div>
        </div>

        <ul class="flex flex-wrap items-stretch gap-1 border-b border-slate-200 mb-4" role="tablist">
            <li class="nav-item">
                <a href="#" @click.prevent="tab = '{{ $jenis }}'"
                   :class="tab === '{{ $jenis }}' ? 'border-teal-600 text-teal-600' : 'border-transparent text-slate-500 hover:text-slate-700'"
                   class="flex items-center h-full gap-1.5 px-4 py-2.5 text-sm font-semibold border-b-2 cursor-pointer whitespace-nowrap">
                    @if($jenis === 'target')
                    Approve KPI Karyawan <span class="badge-warning" id="badgeJumlahPersetujuanTargetKpi">0</span>
                    @else
                    Menilai KPI Karyawan <span class="badge-warning" id="badgeJumlahPersetujuan">0</span>
                    @endif
                </a>
            </li>
            <li class="nav-item">
                <a href="#" @click.prevent="tab = 'riwayat'"
                   :class="tab === 'riwayat' ? 'border-teal-600 text-teal-600' : 'border-transparent text-slate-500 hover:text-slate-700'"
                   class="flex items-center h-full px-4 py-2.5 text-sm font-semibold border-b-2 cursor-pointer whitespace-nowrap">Riwayat</a>
            </li>
        </ul>

        <!-- Reviewer 1: satu daftar, isinya difilter sesuai tab -->
        <div x-show="tab === 'target' || tab === 'capaian'">
            <h3 class="text-sm font-semibold text-slate-700 mb-2">Perlu Tindakan Anda</h3>
            <div id="pesanKaryawan" class="mb-3"></div>
            <div id="kontrolKaryawan"></div>
            <div id="isiKaryawan"><p class="text-muted">Memuat...</p></div>
            <div id="navKaryawan"></div>
        </div>

        @if($jenis === 'capaian')
        <!-- Reviewer 2: capaian -->
        <div x-show="tab === 'capaian'" x-cloak>
            <div id="tabPersetujuanTim" class="mt-6" style="display:none;">
                <h3 class="text-sm font-semibold text-slate-700 mb-1">Persetujuan Lanjutan</h3>
                <p class="text-sm text-slate-500 mb-3">Sudah dinilai Atasan 1, menunggu persetujuan Anda.</p>
                <div id="pesanPersetujuan" class="mb-3"></div>
                <div id="kontrolPersetujuan"></div>
                <div id="isiPersetujuan"><p class="text-muted">Memuat...</p></div>
                <div id="navPersetujuan"></div>
            </div>
        </div>
        @endif

        @if($jenis === 'target')
        <!-- Reviewer 2: target KPI -->
        <div x-show="tab === 'target'" x-cloak>
            <div id="tabPersetujuanTargetKpi" class="mt-6" style="display:none;">
                <h3 class="text-sm font-semibold text-slate-700 mb-1">Persetujuan Lanjutan</h3>
                <p class="text-sm text-slate-500 mb-3">Sudah disetujui Atasan 1, menunggu persetujuan Anda.</p>
                <div id="pesanPersetujuanTargetKpi" class="mb-3"></div>
                <div id="kontrolPersetujuanTargetKpi"></div>
                <div id="isiPersetujuanTargetKpi"><p class="text-muted">Memuat...</p></div>
                <div id="navPersetujuanTargetKpi"></div>
            </div>
        </div>
        @endif

        <div x-show="tab === 'riwayat'" x-cloak>
            <div id="kontrolRiwayat"></div>
            <div id="bodyRiwayat"></div>
            <div id="navRiwayat"></div>
        </div>
    </div>
</div>

<!-- Panel: KPI karyawan terpilih -- tampil sesuai tombol yg diklik dari kartu (Approve atau Menilai), tanpa tab. Tutup panel & klik tombol lain dr kartu utk ganti konteks. -->
<div class="mt-4 border-t border-slate-200" id="panelKaryawan" style="display:none;">
    <div class="flex items-center justify-between pt-3 pb-2">
        <div>
            <span class="text-xs font-semibold uppercase tracking-wide text-slate-500" id="labelKonteksPanel"></span>
        </div>
    </div>
    <div>
        <div id="panelApprove">
            <div id="pesanApprovePanel" class="mb-3"></div>
            <div id="isiApprovePanel"><p class="text-muted">Memuat...</p></div>
        </div>

        <div id="panelNilai">
            <div id="pesanNilaiPanel" class="mb-3"></div>
            <div id="isiNilaiPanel"><p class="text-muted">Memuat...</p></div>
        </div>
    </div>
</div>

<!-- Pop up review target KPI (reviewer 1): baca isinya dulu, tombol keputusan ada di paling bawah -->
<div class="modal" id="modalReview" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog modal-lg">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Tinjau Usulan KPI</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5" id="badanReview" style="max-height:calc(100vh - 200px);overflow-y:auto;">
        <input type="hidden" id="review_kpi_id" value="">
        <div id="isiReview"></div>
        <div class="mt-6 pt-5 border-t border-slate-200">
            <label class="form-label" for="review_catatan">Catatan <span class="text-slate-400 font-normal">(wajib untuk Revisi dan Tolak)</span></label>
            <textarea class="form-input" id="review_catatan" rows="3" placeholder="Jelaskan apa yang perlu diperbaiki atau alasan ditolak"></textarea>
            <div id="pesanReview" class="mt-3"></div>
            <div class="flex flex-wrap justify-end gap-2 mt-4">
                <button type="button" class="btn-danger" onclick="putuskanReview('tolak', this);">Tolak</button>
                <button type="button" class="btn-secondary !border-amber-400 !text-amber-700" onclick="putuskanReview('revisi', this);">Revisi</button>
                <button type="button" class="btn-success" onclick="putuskanReview('approve', this);">Approve</button>
            </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Modal revisi 1 KPI (reviewer 2) -->
<div class="modal" id="modalRevisi2" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Minta Revisi KPI</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <input type="hidden" id="revisi2_id" value="">
        <p class="text-sm font-semibold text-slate-900" id="revisi2_nama"></p>
        <p class="text-sm text-slate-600 mt-1">Hanya KPI ini yang dikembalikan ke karyawan. KPI lainnya tetap bisa di-approve.</p>
        <label class="form-label mt-3" for="revisi2_catatan">Apa yang perlu diperbaiki? (wajib)</label>
        <textarea class="form-input" id="revisi2_catatan" rows="3"></textarea>
        <div id="pesanRevisi2" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-success" onclick="konfirmasiRevisi2(this);">Kirim Revisi</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Approve target KPI tahap 2 (peran C, per-orang -- semua KPI karyawan ini sekaligus) -->
<div class="modal" id="modalApprove2" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Approve Usulan KPI (Tahap 2)</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <input type="hidden" id="approve2_nik" value="">
        <p class="text-sm text-slate-600" id="approve2_ringkasan"></p>
        <label class="form-label mt-3">Catatan (wajib)</label>
        <textarea class="form-input" id="approve2_catatan" rows="3" placeholder="Tulis catatan singkat, mis. 'Ok, lanjut' atau 'Next'" required></textarea>
        <div id="pesanApprove2" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-success" onclick="konfirmasiApprove2(this);">Approve</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Reject target KPI tahap 2 (peran C, per-orang -- semua KPI karyawan ini sekaligus) -->
<div class="modal" id="modalReject2" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Tolak Usulan KPI (Tahap 2)</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <input type="hidden" id="reject2_nik" value="">
        <p class="text-sm text-slate-600" id="reject2_ringkasan"></p>
        <label class="form-label mt-3">Catatan Penolakan</label>
        <textarea class="form-input" id="reject2_catatan" rows="3" placeholder="Jelaskan alasan penolakan supaya karyawan bisa revisi" required></textarea>
        <div id="pesanReject2" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-danger" onclick="konfirmasiReject2(this);">Tolak</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Approve Persetujuan Capaian (peran C, per-KPI -- catatan wajib) -->
<div class="modal" id="modalApproveCapaian" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Approve Penilaian Capaian</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <input type="hidden" id="approveCapaian_id" value="">
        <p class="text-sm text-slate-600" id="approveCapaian_ringkasan"></p>
        <label class="form-label mt-3">Catatan (wajib)</label>
        <textarea class="form-input" id="approveCapaian_catatan" rows="3" placeholder="Tulis catatan singkat, mis. 'Ok, lanjut' atau 'Next'" required></textarea>
        <div id="pesanApproveCapaian" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-success" onclick="konfirmasiApproveCapaian(this);">Approve</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Nilai Capaian (approve dgn skor final sendiri) -->
<div class="modal" id="modalNilai" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Nilai Capaian</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <input type="hidden" id="nilai_capaian_id" value="">
        <div id="ringkasanNilai" class="text-sm text-slate-600 mb-3"></div>
        <label class="form-label">Skor Final</label>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2" id="pilihanSkorFinal">
            <button type="button" class="btn-secondary btn-sm !flex-col !h-auto !py-2.5 text-center leading-tight" data-skor="4" onclick="pilihSkorFinal(4);">4<span class="block text-xs font-normal mt-0.5" data-label-skor="4">Sangat Baik</span><span class="hidden text-[10px] font-semibold uppercase tracking-wide mt-1" data-rek-skor="4">Rekomendasi</span></button>
            <button type="button" class="btn-secondary btn-sm !flex-col !h-auto !py-2.5 text-center leading-tight" data-skor="3" onclick="pilihSkorFinal(3);">3<span class="block text-xs font-normal mt-0.5" data-label-skor="3">Baik</span><span class="hidden text-[10px] font-semibold uppercase tracking-wide mt-1" data-rek-skor="3">Rekomendasi</span></button>
            <button type="button" class="btn-secondary btn-sm !flex-col !h-auto !py-2.5 text-center leading-tight" data-skor="2" onclick="pilihSkorFinal(2);">2<span class="block text-xs font-normal mt-0.5" data-label-skor="2">Cukup</span><span class="hidden text-[10px] font-semibold uppercase tracking-wide mt-1" data-rek-skor="2">Rekomendasi</span></button>
            <button type="button" class="btn-secondary btn-sm !flex-col !h-auto !py-2.5 text-center leading-tight" data-skor="1" onclick="pilihSkorFinal(1);">1<span class="block text-xs font-normal mt-0.5" data-label-skor="1">Kurang</span><span class="hidden text-[10px] font-semibold uppercase tracking-wide mt-1" data-rek-skor="1">Rekomendasi</span></button>
        </div>
        <input type="hidden" id="skor_final">
        <div id="pesanNilai" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-success" onclick="konfirmasiNilai(this);">Beri Nilai</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Kembalikan capaian (catatan wajib) -->
<div class="modal" id="modalKembalikan" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Kembalikan Capaian</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <input type="hidden" id="kembalikan_capaian_id" value="">
        <input type="hidden" id="kembalikan_tipe" value="nilai">
        <label class="form-label">Catatan</label>
        <textarea class="form-input" id="kembalikan_catatan" rows="3" placeholder="Jelaskan alasan pengembalian" required></textarea>
        <div id="pesanKembalikan" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-danger" onclick="konfirmasiKembalikan(this);">Kembalikan</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Riwayat Keputusan (jejak kronologis approve/reject/kembalikan) -->
<div class="modal" id="modalRiwayat" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Riwayat Keputusan</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <div id="isiRiwayat"><p class="text-muted">Memuat...</p></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Tutup</button>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const ROUTE = {
    riwayat: "{{ route('atasan.kpi.riwayat') }}",
    approveBase: "{{ url('/atasan/kpi') }}",
    approvePending: "{{ route('atasan.kpi.pending') }}",
    penilaianKaryawanList: "{{ route('atasan.penilaian.karyawan') }}",
    penilaianKaryawanBase: "{{ url('/atasan/penilaian/karyawan') }}",
    penilaianBase: "{{ url('/atasan/penilaian') }}",
    persetujuanPending: "{{ route('atasan.penilaian-approval.pending') }}",
    persetujuanBase: "{{ url('/atasan/penilaian-approval') }}",
    persetujuanTargetKpiPending: "{{ route('atasan.kpi-persetujuan.pending') }}",
    persetujuanTargetKpiBase: "{{ url('/atasan/kpi-persetujuan') }}",
    riwayatTargetKpiBase: "{{ url('/kpi-riwayat/target-kpi') }}",
    riwayatCapaianBase: "{{ url('/kpi-riwayat/capaian') }}",
};

// NIK karyawan yang panelnya sedang terbuka.
let nikAktif = null;
const jenisAktif = "{{ $jenis }}";
let dataRekan = [];

function renderRekan(){
    var kolom = jenisAktif === 'target' ? 'jumlah_pending_approve' : 'jumlah_pending_nilai';
    tabelKaryawan.set(dataRekan.filter(function(k){ return k[kolom] > 0; }));
}

// Badge = karyawan unik (reviewer 1 + reviewer 2), sama dengan angka di dashboard.
function perbaruiBadge(){
    var target = jenisAktif === 'target';
    var kolom = target ? 'jumlah_pending_approve' : 'jumlah_pending_nilai';
    var niks = dataRekan.filter(function(k){ return k[kolom] > 0; }).map(function(k){ return String(k.nik); });
    var reviewer2 = (target ? persetujuanTargetKpiData : persetujuanData).map(function(x){ return String(x.karyawan_nik); });
    document.getElementById(target ? 'badgeJumlahPersetujuanTargetKpi' : 'badgeJumlahPersetujuan').textContent = new Set(niks.concat(reviewer2)).size;
}

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

function periodeAktif(){
    return document.getElementById('cariPeriode').value;
}

function badgeStatus(status){
    var peta = {
        menunggu_atasan: ['badge-warning', 'Menunggu Atasan 1'],
        menunggu_atasan_2: ['badge-info', 'Menunggu Atasan 2'],
        menunggu_admin: ['badge-info', 'Menunggu Admin'],
        aktif: ['badge-success', 'Disetujui'],
        ditolak: ['badge-danger', 'Ditolak'],
        revisi: ['badge-warning', 'Perlu Revisi'],
        draft: ['badge-secondary', 'Draft'],
    };
    var b = peta[status] || ['badge-secondary', status];
    return '<span class="'+b[0]+'">'+b[1]+'</span>';
}

function badgeStatusPenilaian(status){
    var peta = {
        belum_dinilai: ['badge-secondary', 'Belum Dinilai'],
        menunggu_atasan_1: ['badge-warning', 'Menunggu Atasan 1'],
        dikembalikan: ['badge-danger', 'Dikembalikan'],
        menunggu_atasan_2: ['badge-info', 'Menunggu Atasan 2'],
        menunggu_admin: ['badge-info', 'Menunggu Admin'],
        disetujui: ['badge-success', 'Disetujui'],
    };
    var b = peta[status] || ['badge-secondary', status || '-'];
    return '<span class="'+b[0]+'">'+b[1]+'</span>';
}

/* Progress bar 4-segmen -- SAMA PERSIS dgn resources/views/kpi/index.blade.php, supaya
   atasan menilai/menyetujui capaian dgn visual yg sama yg dilihat karyawan saat submit. */
function warnaSegmenJs(persen){
    // SINKRONKAN dengan KpiScoreCalculator::warnaSegmen() jika threshold berubah.
    if(persen === null || persen === undefined) return '#cbd5e1';
    if(persen < 40) return '#dc3545';
    if(persen < 80) return '#ffc107';
    return '#28a745';
}

function formatAngka(n){
    var x = parseFloat(n);
    return isNaN(x) ? '-' : x.toLocaleString('id-ID', { maximumFractionDigits: 2 });
}

function adaPersentase(v){
    return v !== null && v !== undefined && v !== '' && !isNaN(parseFloat(v));
}

function capaianTerisi(c){
    return !!c && (adaPersentase(c.persentase_capaian) || (c.realisasi !== null && c.realisasi !== undefined));
}

function infoTargetRealisasi(targetAngka, realisasi, satuan){
    if(realisasi === null || realisasi === undefined) return '';
    var s = satuan ? ' ' + escapeHtml(satuan) : '';
    var t = (targetAngka !== null && targetAngka !== undefined) ? formatAngka(targetAngka) + s : '-';
    return 'Target: ' + t + ' &middot; Realisasi: ' + formatAngka(realisasi) + s;
}

function renderProgressBar(capaian, kuartalWajib, frekuensi){
    var quarters = (kuartalWajib && kuartalWajib.length === 1) ? kuartalWajib : ['Q1','Q2','Q3','Q4'];
    var segHtml = '<div class="kpi-progress-4seg">';
    var labelHtml = '<div class="kpi-quarter-labels">';
    quarters.forEach(function(q){
        var v = capaian[q];
        var kosong = (v === null || v === undefined);
        var warna = warnaSegmenJs(v);
        var label = pakNamaKuartal(q, frekuensi);
        var title = label + ': ' + (kosong ? 'belum ada data' : v + '%');
        var fillClass = kosong ? 'seg-fill belum-dinilai' : 'seg-fill';
        var fillStyle = kosong ? '' : 'style="width:'+Math.min(v, 100)+'%;background:'+warna+';"';
        segHtml += '<div class="seg" data-q="'+q+'" title="'+title+'"><div class="'+fillClass+'" '+fillStyle+'></div></div>';
        labelHtml += '<span>'+label+(kosong ? '' : '<br>'+v+'%')+'</span>';
    });
    segHtml += '</div>';
    labelHtml += '</div>';
    return segHtml + labelHtml;
}

function teksRumusGabungan(gabungan, achievement, polaritas){
    var isMinimize = String(polaritas || '').toLowerCase() === 'minimize';
    var r = formatAngka(gabungan.realisasi);
    var t = formatAngka(gabungan.target);
    if(!adaPersentase(achievement)){
        return '<strong class="text-slate-700">Achievement</strong> = Tidak ada target (total realisasi '+r+' dari total target '+t+')';
    }
    var ach = formatAngka(achievement) + '%';
    if(isMinimize){
        if(parseFloat(gabungan.target) === 0){
            return '<strong class="text-slate-700">Achievement</strong> = sasaran 0 (Minimize), total realisasi = '+r+' = <strong>'+ach+'</strong>';
        }
        if(parseFloat(gabungan.realisasi) <= parseFloat(gabungan.target)){
            return '<strong class="text-slate-700">Achievement</strong> = total realisasi &le; total target = '+r+' &le; '+t+' = <strong>'+ach+'</strong>';
        }
        return '<strong class="text-slate-700">Achievement</strong> = total target / total realisasi = '+t+' / '+r+' = <strong>'+ach+'</strong>';
    }
    if(parseFloat(gabungan.target) === 0){
        return '<strong class="text-slate-700">Achievement</strong> = total realisasi '+r+' dari total target 0 = <strong>'+ach+'</strong>';
    }
    return '<strong class="text-slate-700">Achievement</strong> = total realisasi / total target = '+r+' / '+t+' = <strong>'+ach+'</strong>';
}

/**
 * Rumus achievement/kontribusi DIISI angka aktual -- supaya atasan paham dari mana angka
 * itu muncul, bukan cuma template rumus generik. SINKRONKAN dengan
 * app/Services/KpiScoreCalculator.php (hitungAchievement/hitungKontribusi) kalau formula berubah.
 */
function renderRumusPerhitungan(idUnik, capaian, kuartalWajib, bobot, achievement, kontribusi, gabungan, polaritas, detailCapaian, frekuensi){
    var quarters = (kuartalWajib && kuartalWajib.length === 1) ? kuartalWajib : ['Q1','Q2','Q3','Q4'];
    var html = '<div class="hidden mt-2 pt-2 border-t border-slate-100 text-xs text-slate-600 space-y-2" id="rumus-'+idUnik+'">';

    var rincian = quarters.map(function(q){
        var v = capaian[q];
        var label = pakNamaKuartal(q, frekuensi);
        if(adaPersentase(v)) return label+': '+parseFloat(v).toFixed(2)+'%';
        var p = detailCapaian && detailCapaian[q];
        if(p && p.realisasi !== null && p.realisasi !== undefined) return label+': Tidak ada target';
        return label+': belum diisi';
    }).join(', ');

    if(gabungan){
        html += '<div>'+teksRumusGabungan(gabungan, achievement, polaritas)+'<br>'+rincian+'</div>';
        if(adaPersentase(achievement)){
            html += '<div><strong class="text-slate-700">Kontribusi ke Total</strong> = (Achievement / 100) &times; Bobot<br>';
            html += '= ('+parseFloat(achievement).toFixed(2)+' / 100) &times; '+parseFloat(bobot).toFixed(0)+'%<br>';
            html += '= <strong>'+parseFloat(kontribusi).toFixed(2)+'%</strong></div>';
        }
    } else {
        var terisi = quarters.filter(function(q){ return adaPersentase(capaian[q]); });
        html += '<div><strong class="text-slate-700">Achievement</strong> = rata-rata triwulan yang sudah diisi<br>';
        html += rincian+'<br>';
        if(terisi.length === 0){
            html += 'Belum ada triwulan terisi -- achievement belum bisa dihitung.</div>';
        } else {
            html += '= ('+terisi.map(function(q){ return parseFloat(capaian[q]).toFixed(2)+'%'; }).join(' + ')+') / '+terisi.length+' triwulan terisi<br>';
            html += '= <strong>'+parseFloat(achievement).toFixed(2)+'%</strong></div>';

            html += '<div><strong class="text-slate-700">Kontribusi ke Total</strong> = (Achievement / 100) &times; Bobot<br>';
            html += '= ('+parseFloat(achievement).toFixed(2)+' / 100) &times; '+parseFloat(bobot).toFixed(0)+'%<br>';
            html += '= <strong>'+parseFloat(kontribusi).toFixed(2)+'%</strong></div>';
        }
    }

    html += '</div>';
    return html;
}

function toggleRumus(idUnik){
    var panel = document.getElementById('rumus-'+idUnik);
    var panah = document.getElementById('panah-rumus-'+idUnik);
    if(!panel) return;
    var terbuka = !panel.classList.contains('hidden');
    panel.classList.toggle('hidden', terbuka);
    if(panah){ panah.style.transform = terbuka ? '' : 'rotate(90deg)'; }
}

var LABEL_TINGKAT_RIWAYAT = { atasan_1: 'Atasan 1', atasan_2: 'Atasan 2', admin: 'Admin' };
var LABEL_AKSI_RIWAYAT = { approve: 'Approve', reject: 'Tolak', kembalikan: 'Kembalikan' };
var KELAS_AKSI_RIWAYAT = { approve: 'text-emerald-700', reject: 'text-rose-600', kembalikan: 'text-amber-600' };

/** tipe: 'target-kpi' atau 'capaian' -- dipakai bareng di kedua rantai (Fase 1 & Fase 2). */
function bukaRiwayat(tipe, id){
    document.getElementById('isiRiwayat').innerHTML = '<p class="text-muted">Memuat...</p>';
    pakModalOpen('modalRiwayat');
    var base = tipe === 'capaian' ? ROUTE.riwayatCapaianBase : ROUTE.riwayatTargetKpiBase;
    fetch(base + '/' + id, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            var data = res.pesan === 'berhasil' ? res.data : [];
            if(data.length === 0){
                document.getElementById('isiRiwayat').innerHTML = '<p class="text-muted">Belum ada riwayat keputusan utk item ini.</p>';
                return;
            }
            var html = '<div class="space-y-3">';
            data.forEach(function(r){
                html += '<div class="border-l-2 border-slate-200 pl-3">';
                html += '<div class="text-sm"><strong class="'+(KELAS_AKSI_RIWAYAT[r.aksi]||'')+'">'+(tipe === 'capaian' && r.tingkat === 'atasan_1' && r.aksi === 'approve' ? 'Beri Nilai' : (LABEL_AKSI_RIWAYAT[r.aksi]||r.aksi))+'</strong> oleh '+(LABEL_TINGKAT_RIWAYAT[r.tingkat]||r.tingkat)+' ('+escapeHtml(r.oleh)+')</div>';
                html += '<div class="text-xs text-muted mt-0.5">'+r.tanggal+'</div>';
                if(r.catatan){ html += '<div class="text-sm text-slate-600 mt-1">'+escapeHtml(r.catatan)+'</div>'; }
                html += '</div>';
            });
            html += '</div>';
            document.getElementById('isiRiwayat').innerHTML = html;
        });
}

/* ---------------- Tab: Tim Saya -- daftar karyawan ---------------- */

const tabelKaryawan = pakTabel({
    body: 'isiKaryawan',
    kontrol: 'kontrolKaryawan',
    navigasi: 'navKaryawan',
    kosong: '{{ $jenis === 'target' ? 'Tidak ada usulan KPI yang menunggu persetujuan Anda.' : 'Tidak ada capaian KPI yang menunggu penilaian Anda.' }}',
    kosongBaris: function(pesan){ return '<p class="text-muted">'+pesan+'</p>'; },
    baris: function(k){
        var kartu = document.createElement('div');
        var adaPending = k.jumlah_pending_approve > 0 || k.jumlah_pending_nilai > 0;
        kartu.className = 'border border-slate-200 rounded-lg p-4 mb-3';
        kartu.setAttribute('data-nik', k.nik);
        var tombolApprove = jenisAktif === 'target' && k.jumlah_pending_approve > 0
            ? '<button type="button" class="btn-primary btn-sm w-28 flex items-center justify-center gap-1.5" onclick="bukaPanelKaryawan(\''+k.nik+'\', \''+escapeHtml(k.nama)+'\', \'approve\');">Approve <span class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1 rounded-full bg-white/25 text-xs font-semibold">'+k.jumlah_pending_approve+'</span></button>'
            : '';
        var tombolNilai = jenisAktif === 'capaian' && k.jumlah_pending_nilai > 0
            ? '<button type="button" class="btn-teal-soft btn-sm w-28 flex items-center justify-center gap-1.5" onclick="bukaPanelKaryawan(\''+k.nik+'\', \''+escapeHtml(k.nama)+'\', \'nilai\');">Menilai <span class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1 rounded-full bg-teal-700/15 text-xs font-semibold">'+k.jumlah_pending_nilai+'</span></button>'
            : '';
        kartu.innerHTML =
            '<div class="flex flex-wrap items-center justify-between gap-3">' +
                '<button type="button" class="flex items-center gap-3 text-left min-w-0 flex-1" aria-expanded="false" data-buka>' +
                    '<span class="text-slate-400 transition-transform inline-block" data-panah>&#9656;</span>' +
                    '<span class="min-w-0">' +
                        '<strong class="block text-slate-900">'+escapeHtml(k.nama)+'</strong>' +
                        '<span class="block text-sm text-muted mt-0.5">'+escapeHtml(k.nik)+' &middot; '+escapeHtml(k.jabatan||'-')+' &middot; '+escapeHtml(k.departemen||'-')+'</span>' +
                    '</span>' +
                '</button>' +
                '<div class="flex gap-2 shrink-0">'+tombolApprove+tombolNilai+'</div>' +
            '</div>';
        var buka = kartu.querySelector('[data-buka]');
        buka.disabled = !adaPending;
        buka.addEventListener('click', function(){
            if(nikAktif === k.nik){ tutupPanelKaryawan(); return; }
            bukaPanelKaryawan(k.nik, k.nama, jenisAktif === 'target' ? 'approve' : 'nilai');
        });
        // daftar digambar ulang (setelah keputusan/cari/ganti halaman) -- dropdown yang terbuka ikut dipasang lagi
        if(nikAktif === k.nik){
            kartu.appendChild(panelKaryawan);
            tandaiKartu(kartu, true);
        }
        return kartu;
    },
});

function loadKaryawan(){
    fetch(ROUTE.penilaianKaryawanList + '?periode=' + periodeAktif(), { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            dataRekan = res.pesan === 'berhasil' ? res.data : [];
            renderRekan();
            perbaruiBadge();
        });
}

var panelKaryawan = document.getElementById('panelKaryawan');
var rumahPanel = panelKaryawan.parentNode;

// Kalau kartu pemilik dropdown hilang dari daftar, panelnya dikembalikan (tersembunyi) ke tempat asal.
new MutationObserver(function(){
    if(!panelKaryawan.isConnected){
        panelKaryawan.style.display = 'none';
        rumahPanel.appendChild(panelKaryawan);
        nikAktif = null;
    }
}).observe(document.getElementById('isiKaryawan'), { childList: true, subtree: true });

function tandaiKartu(kartu, terbuka){
    kartu.querySelector('[data-panah]').style.transform = terbuka ? 'rotate(90deg)' : '';
    kartu.querySelector('[data-buka]').setAttribute('aria-expanded', terbuka ? 'true' : 'false');
}

function bukaPanelKaryawan(nik, nama, subtabAwal){
    tutupPanelKaryawan();
    var kartu = document.querySelector('#isiKaryawan [data-nik="'+CSS.escape(nik)+'"]');
    if(!kartu) return;
    nikAktif = nik;
    kartu.appendChild(panelKaryawan);
    tandaiKartu(kartu, true);
    panelKaryawan.style.display = '';

    var isApprove = subtabAwal === 'approve';
    document.getElementById('labelKonteksPanel').textContent = isApprove ? 'Usulan target KPI' : 'Menilai capaian';
    document.getElementById('panelApprove').style.display = isApprove ? '' : 'none';
    document.getElementById('panelNilai').style.display = isApprove ? 'none' : '';
    document.getElementById(isApprove ? 'isiApprovePanel' : 'isiNilaiPanel').innerHTML = '<p class="text-muted">Memuat...</p>';

    if(isApprove){ loadApprovePanel(); } else { loadNilaiPanel(); }
}

function tutupPanelKaryawan(){
    var kartu = panelKaryawan.closest('[data-nik]');
    if(kartu){ tandaiKartu(kartu, false); }
    panelKaryawan.style.display = 'none';
    nikAktif = null;
}

/* ---------------- Panel Karyawan / Approve Target KPI ---------------- */

var usulanTarget = {};

function loadApprovePanel(){
    if(!nikAktif) return;
    fetch(ROUTE.approvePending + '?periode=' + periodeAktif() + '&karyawan=' + encodeURIComponent(nikAktif), { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            var data = res.pesan === 'berhasil' ? res.data : [];
            usulanTarget = {};
            if(data.length === 0){
                document.getElementById('isiApprovePanel').innerHTML = '<p class="text-muted">Tidak ada usulan KPI yang menunggu persetujuan untuk karyawan ini.</p>';
                return;
            }
            var html = '<div class="divide-y divide-slate-100">';
            html += pakSubKpiHtml(data, function(k){
                var html = '';
                usulanTarget[k.id] = k;
                var rincian = [];
                if(parseFloat(k.bobot) > 0){ rincian.push('Bobot ' + parseFloat(k.bobot).toFixed(0) + '%'); }
                if(k.target){ rincian.push('Target ' + escapeHtml(k.target)); }
                html += '<div class="flex flex-wrap items-center justify-between gap-3 py-3 pl-7">';
                html += '<div class="min-w-0 flex-1">';
                html += '<div class="text-sm font-semibold text-slate-900">'+escapeHtml(k.nama)+'</div>';
                html += '<div class="text-sm text-muted mt-0.5">'+rincian.join(' &middot; ')+'</div>';
                html += '</div>';
                html += '<button type="button" class="btn-secondary btn-sm shrink-0" onclick="bukaReview('+k.id+');">Tinjau</button>';
                html += '</div>';
                return html;
            });
            document.getElementById('isiApprovePanel').innerHTML = html + '</div>';
        });
}

function bukaReview(id){
    var k = usulanTarget[id];
    if(!k) return;
    // urutan mengikuti formulir KPI Excel
    var isian = [
        ['Karyawan', k.karyawan_nama + ' (' + k.karyawan_nik + ')'], ['Nama KPI', k.nama], ['Tipe KPI', k.tipe_kpi],
        ['Definisi', k.definisi], ['Tujuan KPI', k.tujuan_kpi], ['Formulasi', k.formula_penilaian],
        ['Kriteria Penilaian', k.kriteria_penilaian],
        ['Skor 4', k.kriteria_skor_4], ['Skor 3', k.kriteria_skor_3], ['Skor 2', k.kriteria_skor_2], ['Skor 1', k.kriteria_skor_1],
        ['Satuan', k.satuan], ['Bobot', parseFloat(k.bobot) + '%'], ['Polaritas', k.polaritas], ['Periode Penilaian', k.frekuensi],
        ['Data Konsolidasi', k.data_konsolidasi], ['Data Producer', k.data_producer], ['Target', k.target],
        ['Tipe Validitas', k.tipe_validitas],
    ];
    document.getElementById('isiReview').innerHTML = isian.map(function(b){
        var nilai = b[1] ? escapeHtml(String(b[1])) : '<span class="text-slate-400">Belum diisi</span>';
        return '<div class="flex flex-col sm:flex-row gap-0.5 sm:gap-3 py-2.5 border-b border-slate-100 last:border-0">' +
            '<div class="sm:w-40 shrink-0 text-xs font-semibold text-slate-500 uppercase tracking-wide">'+b[0]+'</div>' +
            '<div class="min-w-0 flex-1 text-sm text-slate-800 whitespace-pre-line">'+nilai+'</div></div>';
    }).join('');
    document.getElementById('review_kpi_id').value = id;
    document.getElementById('review_catatan').value = '';
    document.getElementById('pesanReview').innerHTML = '';
    pakModalOpen('modalReview');
    // selalu mulai dari atas, spy isinya terbaca dulu sebelum sampai ke tombol keputusan
    requestAnimationFrame(function(){ document.getElementById('badanReview').scrollTop = 0; });
}

function putuskanReview(keputusan, btnEl){
    kosongkanPesan('pesanReview');
    var id = document.getElementById('review_kpi_id').value;
    var catatan = document.getElementById('review_catatan').value.trim();
    var body = new URLSearchParams();
    if(keputusan !== 'approve'){
        if(!catatan){
            tampilkanError('pesanReview', 'Isi catatan dulu untuk ' + (keputusan === 'revisi' ? 'meminta revisi.' : 'menolak.'));
            document.getElementById('badanReview').scrollTop = document.getElementById('badanReview').scrollHeight;
            return;
        }
        body.append('jenis', keputusan);
        body.append('catatan_penolakan', catatan);
    }

    tanganiResponse(
        fetch(ROUTE.approveBase + '/' + id + (keputusan === 'approve' ? '/approve' : '/reject'), {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanReview',
        function(res){
            pakModalClose('modalReview');
            loadApprovePanel();
            loadKaryawan();
            loadRiwayat();
        },
        undefined,
        btnEl
    );
}

/* ---------------- Panel Karyawan / Menilai Capaian ---------------- */

function loadNilaiPanel(){
    if(!nikAktif) return;
    fetch(ROUTE.penilaianKaryawanBase + '/' + encodeURIComponent(nikAktif) + '?periode=' + periodeAktif(), { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.pesan !== 'berhasil'){
                document.getElementById('isiNilaiPanel').innerHTML = '<p class="text-danger">Data tidak ditemukan.</p>';
                return;
            }
            if(res.data.length === 0){
                document.getElementById('isiNilaiPanel').innerHTML = '<p class="text-muted">Belum ada KPI aktif untuk karyawan ini.</p>';
                return;
            }
            var html = pakSubKpiHtml(res.data, function(kpi){
                var html;
                // capaian[q] di sini object {persentase_capaian, ...} -- progress bar & rumus butuh angka mentah per kuartal.
                var capaianAngka = {};
                ['Q1','Q2','Q3','Q4'].forEach(function(q){
                    var cq = kpi.capaian[q];
                    capaianAngka[q] = cq && cq.persentase_capaian !== undefined ? cq.persentase_capaian : null;
                });
                html = '<div class="border border-slate-200 rounded-lg p-4 mb-3">';
                html += '<strong class="text-slate-900 break-words">'+escapeHtml(kpi.nama)+'</strong>';
                html += '<div class="text-sm text-muted mt-0.5">Target : '+escapeHtml(kpi.target||'Belum diatur')+' &middot; Bobot : '+(parseFloat(kpi.bobot) > 0 ? parseFloat(kpi.bobot).toFixed(0)+'%' : 'Belum ditentukan')+'</div>';
                html += renderProgressBar(capaianAngka, kpi.kuartal_wajib, kpi.frekuensi);
                html += pakTotalAkumulasi(kpi.akumulasi);
                html += '<div class="mt-1 text-xs text-teal-700 cursor-pointer inline-flex items-center gap-1" onclick="toggleRumus(\'nilai-'+kpi.id+'\');">';
                html += '<span class="text-slate-400 transition-transform inline-block" id="panah-rumus-nilai-'+kpi.id+'">&#9656;</span> Lihat rumus lengkap';
                html += '</div>';
                html += renderRumusPerhitungan('nilai-'+kpi.id, capaianAngka, kpi.kuartal_wajib, kpi.bobot, kpi.achievement, kpi.kontribusi, kpi.gabungan, kpi.polaritas, kpi.capaian, kpi.frekuensi);
                // Yang tampil hanya kuartal yang perlu dinilai (kalau tidak ada: yang sudah diisi),
                // sisanya dilipat supaya halaman tidak panjang.
                var perluDinilai = kpi.kuartal_wajib.filter(function(q){ return kpi.capaian[q] && kpi.capaian[q].status_penilaian === 'menunggu_atasan_1'; });
                var tampil = perluDinilai.length ? perluDinilai : kpi.kuartal_wajib.filter(function(q){ return capaianTerisi(kpi.capaian[q]); });
                var dilipat = kpi.kuartal_wajib.filter(function(q){ return tampil.indexOf(q) === -1; });
                var awalHtml = html, bagian = {};
                kpi.kuartal_wajib.forEach(function(q){
                    var c = kpi.capaian[q];
                    var namaQ = pakNamaKuartal(q, kpi.frekuensi);
                    html = '<div class="mt-3 pt-3 border-t border-slate-100">';
                    html += '<div class="flex items-center justify-between gap-2">';
                    html += '<span class="text-sm font-semibold text-slate-700">'+namaQ+'</span>';
                    // panel ini milik Atasan 1: yang menunggu dia sendiri disebut "Anda"
                    html += (!c ? '<span class="badge-secondary">Belum Diisi</span>'
                        : c.status_penilaian === 'menunggu_atasan_1' ? '<span class="badge-warning">Menunggu Penilaian Anda</span>'
                        : badgeStatusPenilaian(c.status_penilaian));
                    html += '</div>';
                    if(!capaianTerisi(c)){
                        html += '<p class="text-sm text-muted mt-1">Karyawan belum submit capaian triwulan ini.</p>';
                    } else {
                        var trInfo = infoTargetRealisasi(c.target_angka, c.realisasi, kpi.satuan);
                        var teksPersen = adaPersentase(c.persentase_capaian) ? parseFloat(c.persentase_capaian).toFixed(2)+'%' : 'Tidak ada target';
                        html += '<div class="text-sm text-slate-600 mt-1">Persentase capaian: <strong>'+teksPersen+'</strong>' +
                            (trInfo ? ' <span class="text-slate-500">('+trInfo+')</span>' : '') + '</div>';
                        if(c.catatan_karyawan){ html += '<div class="text-sm text-muted mt-1">Catatan karyawan: '+escapeHtml(c.catatan_karyawan)+'</div>'; }
                        html += '<div class="mt-2">'+pakTombolEvidence(c.dokumen)+'</div>';
                        if(c.skor_final){ html += '<div class="text-sm text-slate-600 mt-1">Skor final: <strong>'+c.skor_final+' / 4</strong></div>'; }
                        if(c.catatan_pengembalian){ html += '<div class="text-sm text-rose-600 mt-1">Catatan pengembalian: '+escapeHtml(c.catatan_pengembalian)+'</div>'; }
                        if(c.status_penilaian === 'menunggu_atasan_1'){
                            var metaNilai = escapeHtml(JSON.stringify({ target_angka: c.target_angka, realisasi: c.realisasi, satuan: kpi.satuan }));
                            var argPersen = adaPersentase(c.persentase_capaian) ? parseFloat(c.persentase_capaian) : 'null';
                            html += '<div class="flex justify-end gap-3 mt-4 pt-3 border-t border-slate-100">';
                            html += '<button type="button" class="btn-danger btn-sm" onclick="bukaKembalikan('+c.id+', \'nilai\');">Kembalikan</button>';
                            html += '<button type="button" class="btn-success btn-sm" data-meta=\''+metaNilai+'\' data-kriteria=\''+escapeHtml(JSON.stringify({4: kpi.kriteria_skor_4, 3: kpi.kriteria_skor_3, 2: kpi.kriteria_skor_2, 1: kpi.kriteria_skor_1}))+'\' onclick="bukaNilai('+c.id+', \''+escapeHtml(kpi.nama)+'\', \''+namaQ+'\', '+argPersen+', this);">Beri Nilai</button>';
                            html += '</div>';
                        }
                    }
                    html += '</div>';
                    bagian[q] = html;
                });
                var gabung = function(daftar){ return daftar.map(function(q){ return bagian[q]; }).join(''); };
                html = awalHtml + gabung(tampil);
                if(dilipat.length){
                    html += '<details class="mt-3 pt-3 border-t border-slate-100"><summary class="text-sm text-teal-700 cursor-pointer">Lihat triwulan lain ('+dilipat.map(function(q){ return pakNamaKuartal(q, kpi.frekuensi); }).join(', ')+')</summary>'+gabung(dilipat)+'</details>';
                }
                html += '</div>';
                return html;
            }, undefined, function(isi){ return '<div class="border border-slate-200 rounded-lg p-4 mb-3">'+isi+'</div>'; });
            document.getElementById('isiNilaiPanel').innerHTML = html;
        });
}

const KELAS_TOMBOL_SKOR = '!flex-col !h-auto !py-2.5 text-center leading-tight';

// Soft recommendation: tombol skor yang rentang persennya cocok dengan capaian karyawan diberi
// warna pucat + tulisan "Rekomendasi". Hanya saran -- atasan tetap bebas memilih skor lain.
const KELAS_TOMBOL_REKOMENDASI = '!bg-teal-50 !border-teal-300 !text-teal-800';
var skorRekomendasi = null;

function gayaTombolSkor(){
    var terpilih = parseInt(document.getElementById('skor_final').value, 10);
    document.querySelectorAll('#pilihanSkorFinal button').forEach(function(btn){
        var skor = parseInt(btn.dataset.skor, 10);
        var kelas = skor === terpilih ? 'btn-primary btn-sm ' : 'btn-secondary btn-sm ';
        if(skor === terpilih){ kelas += ''; }
        else if(skor === skorRekomendasi){ kelas += KELAS_TOMBOL_REKOMENDASI + ' '; }
        btn.className = kelas + KELAS_TOMBOL_SKOR;
        var tanda = btn.querySelector('[data-rek-skor]');
        if(tanda){ tanda.classList.toggle('hidden', skor !== skorRekomendasi); }
    });
}

function pilihSkorFinal(skor){
    document.getElementById('skor_final').value = skor;
    gayaTombolSkor();
}

/**
 * Cari skor yang cocok dengan persentase capaian dari teks kriteria KPI (mis. "90%-100%",
 * "70%-79%", "< 70%", "≥ 80%"). Pakai batas bawah tiap skor: skor tertinggi yang batas bawahnya
 * <= persen. Kriteria tidak berbentuk persen/tidak berurutan -> null (tidak ada rekomendasi).
 */
function hitungSkorRekomendasi(persen, kriteria){
    if(persen === null || persen === undefined || isNaN(persen)){ return null; }
    var batas = {};
    for(var skor = 4; skor >= 2; skor--){
        var teks = String((kriteria && kriteria[skor]) || '');
        var m = teks.match(/(\d+(?:[.,]\d+)?)\s*%/);
        if(!m || /^\s*[<≤]/.test(teks)){ return null; }
        batas[skor] = parseFloat(m[1].replace(',', '.'));
    }
    if(!(batas[4] > batas[3] && batas[3] > batas[2])){ return null; }
    for(var s2 = 4; s2 >= 2; s2--){ if(persen >= batas[s2]){ return s2; } }
    return 1;
}

function bukaNilai(capaianId, namaKpi, kuartal, persentaseCapaian, btnEl){
    document.getElementById('nilai_capaian_id').value = capaianId;
    document.getElementById('pesanNilai').innerHTML = '';
    document.getElementById('skor_final').value = '';

    var meta = JSON.parse((btnEl && btnEl.dataset.meta) || '{}');
    var trInfo = infoTargetRealisasi(meta.target_angka, meta.realisasi, meta.satuan);
    var teksPersen = adaPersentase(persentaseCapaian) ? parseFloat(persentaseCapaian).toFixed(2)+'%' : 'Tidak ada target';
    var ringkasan = '<div>'+escapeHtml(namaKpi)+', '+pakNamaKuartal(kuartal)+'</div>';
    ringkasan += '<div class="mt-1">Terealisasi: <strong class="text-slate-900">'+teksPersen+'</strong></div>';
    if(trInfo){ ringkasan += '<div class="text-xs text-slate-500 mt-0.5">'+trInfo+'</div>'; }
    document.getElementById('ringkasanNilai').innerHTML = ringkasan;

    // Label default (Sangat Baik/Baik/Cukup/Kurang) dipakai kalau KPI belum punya kriteria_skor
    // sendiri -- begitu diisi (lihat form Edit KPI), tombol tampilkan rentang % aslinya.
    var LABEL_DEFAULT = {4: 'Sangat Baik', 3: 'Baik', 2: 'Cukup', 1: 'Kurang'};
    var kriteria = JSON.parse(btnEl.dataset.kriteria || '{}');
    [4,3,2,1].forEach(function(skor){
        var el = document.querySelector('[data-label-skor="'+skor+'"]');
        el.textContent = kriteria[skor] || LABEL_DEFAULT[skor];
    });
    skorRekomendasi = hitungSkorRekomendasi(adaPersentase(persentaseCapaian) ? parseFloat(persentaseCapaian) : null, kriteria);
    gayaTombolSkor();

    pakModalOpen('modalNilai');
}

function konfirmasiNilai(btnEl){
    kosongkanPesan('pesanNilai');
    if(!document.getElementById('skor_final').value){
        tampilkanError('pesanNilai', 'Pilih skor final dulu (1-4).');
        return;
    }
    var id = document.getElementById('nilai_capaian_id').value;
    var body = new URLSearchParams();
    body.append('skor_final', document.getElementById('skor_final').value);

    tanganiResponse(
        fetch(ROUTE.penilaianBase + '/' + id + '/nilai', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanNilai',
        function(res){
            pakModalClose('modalNilai');
            loadNilaiPanel(); loadKaryawan(); loadRiwayat();
        },
        undefined,
        btnEl
    );
}

function bukaKembalikan(id, tipe){
    document.getElementById('kembalikan_capaian_id').value = id;
    document.getElementById('kembalikan_tipe').value = tipe;
    document.getElementById('kembalikan_catatan').value = '';
    document.getElementById('pesanKembalikan').innerHTML = '';
    pakModalOpen('modalKembalikan');
}

function konfirmasiKembalikan(btnEl){
    kosongkanPesan('pesanKembalikan');
    var id = document.getElementById('kembalikan_capaian_id').value;
    var tipe = document.getElementById('kembalikan_tipe').value;
    var url = tipe === 'nilai'
        ? ROUTE.penilaianBase + '/' + id + '/kembalikan'
        : ROUTE.persetujuanBase + '/' + id + '/kembalikan';
    var body = new URLSearchParams();
    body.append('catatan_pengembalian', document.getElementById('kembalikan_catatan').value);

    tanganiResponse(
        fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanKembalikan',
        function(res){
            pakModalClose('modalKembalikan');
            if(tipe === 'nilai'){ loadNilaiPanel(); loadKaryawan(); loadRiwayat(); } else { loadPersetujuan(); }
        },
        undefined,
        btnEl
    );
}

/* ---------------- Tab: Menunggu Persetujuan Saya (peran C) ---------------- */

var persetujuanData = [];

function toggleDetailCapaian(id){
    var detail = document.getElementById('detail-capaian-'+id);
    var panah = document.getElementById('panah-capaian-'+id);
    if(!detail) return;
    var terbuka = !detail.classList.contains('hidden');
    detail.classList.toggle('hidden', terbuka);
    if(panah){ panah.style.transform = terbuka ? '' : 'rotate(90deg)'; }
}

// Rentang tiap skor (kriteria skor 4..1 milik KPI); skor yang diberi Atasan 1 disorot.
function rentangSkorAtasan1(c){
    var baris = [4,3,2,1].filter(function(s){ return c['kriteria_skor_'+s]; });
    if(!baris.length){ return ''; }
    return '<div class="pl-5 mt-2 grid grid-cols-2 sm:grid-cols-4 gap-1.5 text-xs">' + baris.map(function(s){
        var dipilih = c.skor_final === s;
        return '<div class="rounded-md border px-2 py-1 '+(dipilih ? 'border-teal-600 bg-teal-50 text-teal-900 font-semibold' : 'border-slate-200 text-slate-600')+'">' +
            'Skor '+s+(dipilih ? ' (dipilih)' : '')+': '+escapeHtml(c['kriteria_skor_'+s])+'</div>';
    }).join('') + '</div>';
}

const tabelPersetujuan = pakTabel({
    body: 'isiPersetujuan',
    kontrol: 'kontrolPersetujuan',
    navigasi: 'navPersetujuan',
    kosong: 'Tidak ada penilaian KPI yang menunggu persetujuan Anda.',
    kosongBaris: function(pesan){ return '<p class="text-muted">'+pesan+'</p>'; },
    baris: pakKartuKaryawan(function(c){
        var kartu = document.createElement('div');
        kartu.className = 'py-3 pl-7';
        var trInfo = infoTargetRealisasi(c.target_angka, c.realisasi, c.satuan);
        kartu.innerHTML =
            '<div class="flex items-start justify-between gap-3">' +
                '<div class="min-w-0 flex-1 cursor-pointer" onclick="toggleDetailCapaian('+c.id+');">' +
                    '<div class="flex items-center gap-1.5">' +
                        '<span class="text-slate-400 transition-transform inline-block" id="panah-capaian-'+c.id+'">&#9656;</span>' +
                        '<strong class="text-slate-900">'+escapeHtml(c.kpi_nama)+'</strong>, '+pakNamaKuartal(c.kuartal, c.frekuensi) +
                    '</div>' +
                    '<div class="text-sm text-slate-600 mt-1 pl-5">Nilai dari Atasan 1: <strong>'+(c.skor_final ?? '-')+' / 4</strong>' +
                        (capaianTerisi(c) ? ' &middot; Capaian: <strong>'+(adaPersentase(c.persentase_capaian) ? parseFloat(c.persentase_capaian).toFixed(2)+'%' : 'Tidak ada target')+'</strong>' : '') +
                    '</div>' +
                    (trInfo ? '<div class="text-xs text-slate-500 mt-0.5 pl-5">'+trInfo+'</div>' : '') +
                    rentangSkorAtasan1(c) +
                    '<div class="pl-5 mt-1">'+renderProgressBar(c.capaian, c.kuartal_wajib, c.frekuensi)+pakTotalAkumulasi(c.akumulasi)+'</div>' +
                    '<div class="pl-5 mt-2">'+pakTombolEvidence(c.dokumen)+'</div>' +
                '</div>' +
                '<div class="flex gap-2 shrink-0">' +
                    '<button type="button" class="btn-success btn-sm" onclick="bukaApproveCapaian('+c.id+');">Approve</button>' +
                    '<button type="button" class="btn-danger btn-sm" onclick="bukaKembalikan('+c.id+', \'persetujuan\');">Kembalikan</button>' +
                '</div>' +
            '</div>' +
            '<div class="hidden mt-3 pl-5 pt-3 border-t border-slate-100 text-sm space-y-2" id="detail-capaian-'+c.id+'">' +
                (c.catatan_karyawan ? '<div class="text-sm text-muted">Penjelasan evidence karyawan: '+escapeHtml(c.catatan_karyawan)+'</div>' : '') +
                '<div class="text-xs text-teal-700 cursor-pointer hover:underline" onclick="bukaRiwayat(\'capaian\', '+c.id+');">Lihat riwayat keputusan</div>' +
            '</div>';
        return kartu;
    }),
});

function loadPersetujuan(){
    fetch(ROUTE.persetujuanPending + '?periode=' + periodeAktif(), { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            var data = res.pesan === 'berhasil' ? res.data : [];
            persetujuanData = data;
            perbaruiBadge();
            document.getElementById('tabPersetujuanTim').style.display = data.length > 0 ? '' : 'none';
            tabelPersetujuan.set(pakKelompokKaryawan(data));
        });
}

function bukaApproveCapaian(id){
    var c = persetujuanData.find(function(item){ return item.id === id; });
    document.getElementById('approveCapaian_id').value = id;
    document.getElementById('approveCapaian_ringkasan').textContent = c
        ? 'Setujui penilaian "'+c.kpi_nama+'" ('+pakNamaKuartal(c.kuartal, c.frekuensi)+') milik '+c.karyawan_nama+'? Akan lanjut ke persetujuan admin.'
        : 'Setujui penilaian capaian ini? Akan lanjut ke persetujuan admin.';
    document.getElementById('approveCapaian_catatan').value = '';
    document.getElementById('pesanApproveCapaian').innerHTML = '';
    pakModalOpen('modalApproveCapaian');
}

function konfirmasiApproveCapaian(btnEl){
    kosongkanPesan('pesanApproveCapaian');
    var id = document.getElementById('approveCapaian_id').value;
    var body = new URLSearchParams();
    body.append('catatan_atasan_2', document.getElementById('approveCapaian_catatan').value);

    tanganiResponse(
        fetch(ROUTE.persetujuanBase + '/' + id + '/approve', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanApproveCapaian',
        function(res){
            pakModalClose('modalApproveCapaian');
            loadPersetujuan();
        },
        undefined,
        btnEl
    );
}

/* ---------------- Tab: Menunggu Persetujuan Target KPI Saya (peran C, gate ke-2 target KPI) ---------------- */

// Cache data terakhir (grouped per karyawan) -- dipakai bukaApprove2/bukaReject2 utk
// ambil nama karyawan & jumlah KPI tanpa fetch ulang, krn modal cuma butuh nik.
var persetujuanTargetKpiData = [];

const tabelPersetujuanTargetKpi = pakTabel({
    body: 'isiPersetujuanTargetKpi',
    kontrol: 'kontrolPersetujuanTargetKpi',
    navigasi: 'navPersetujuanTargetKpi',
    kosong: 'Tidak ada usulan KPI yang menunggu persetujuan Anda.',
    kosongBaris: function(pesan){ return '<p class="text-muted">'+pesan+'</p>'; },
    baris: function(k){
        var kartu = document.createElement('div');
        kartu.className = 'border border-slate-200 rounded-lg p-4 mb-3';
        var detailHtml = pakSubKpiHtml(k.kpi_list, function(kpi){
            return '<div class="flex flex-wrap items-end justify-between gap-3 pb-3 border-b border-slate-100 last:border-0 last:pb-0">' +
                '<div class="min-w-0 flex-1">' +
                '<strong class="text-slate-800">'+escapeHtml(kpi.nama)+'</strong>' +
                '<div class="text-xs text-muted mt-0.5">Target : '+escapeHtml(kpi.target||'Belum diatur')+' &middot; Bobot : '+(parseFloat(kpi.bobot) > 0 ? parseFloat(kpi.bobot).toFixed(0)+'%' : 'Belum ditentukan')+'</div>' +
                (kpi.definisi ? '<div class="text-xs text-muted mt-0.5">Definisi : '+escapeHtml(kpi.definisi)+'</div>' : '') +
                '<div class="text-xs text-teal-700 mt-0.5 cursor-pointer hover:underline" onclick="event.stopPropagation(); bukaRiwayat(\'target-kpi\', '+kpi.id+');">Lihat riwayat keputusan</div>' +
                '</div>' +
                '<button type="button" class="btn-secondary btn-sm shrink-0 !border-amber-400 !text-amber-700" onclick="bukaRevisi2('+kpi.id+');">Revisi</button>' +
            '</div>';
        });
        kartu.innerHTML =
            '<div class="flex items-start justify-between gap-3">' +
                '<div class="min-w-0 flex-1 cursor-pointer" onclick="toggleDetailPersetujuanTargetKpi(\''+k.karyawan_nik+'\');">' +
                    '<div class="flex items-center gap-1.5">' +
                        '<span class="text-slate-400 transition-transform inline-block" id="panah-persetujuan-target-'+k.karyawan_nik+'">&#9656;</span>' +
                        '<strong class="text-slate-900">'+escapeHtml(k.karyawan_nama)+'</strong>' +
                    '</div>' +
                    '<div class="text-sm text-muted mt-0.5 pl-5">'+escapeHtml(k.karyawan_nik)+' &middot; '+k.jumlah_kpi+' KPI menunggu persetujuan</div>' +
                '</div>' +
                '<div class="flex gap-2 shrink-0">' +
                    '<button type="button" class="btn-success btn-sm" onclick="bukaApprove2(\''+k.karyawan_nik+'\');">Approve '+k.jumlah_kpi+' KPI</button>' +
                    '<button type="button" class="btn-danger btn-sm" onclick="bukaReject2(\''+k.karyawan_nik+'\');">Tolak</button>' +
                '</div>' +
            '</div>' +
            '<div class="hidden mt-4 pl-7 pt-3 border-t border-slate-200 text-sm space-y-3" id="detail-persetujuan-target-'+k.karyawan_nik+'">' +
                detailHtml +
            '</div>';
        return kartu;
    },
});

function loadPersetujuanTargetKpi(){
    fetch(ROUTE.persetujuanTargetKpiPending + '?periode=' + periodeAktif(), { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            var data = res.pesan === 'berhasil' ? res.data : [];
            persetujuanTargetKpiData = data;
            perbaruiBadge();
            document.getElementById('tabPersetujuanTargetKpi').style.display = data.length > 0 ? '' : 'none';
            var terbuka = Array.prototype.map.call(document.querySelectorAll('[id^="detail-persetujuan-target-"]:not(.hidden)'), function(e){ return e.id.replace('detail-persetujuan-target-', ''); });
            tabelPersetujuanTargetKpi.set(data);
            terbuka.forEach(toggleDetailPersetujuanTargetKpi);
        });
}

function toggleDetailPersetujuanTargetKpi(nik){
    var detail = document.getElementById('detail-persetujuan-target-'+nik);
    var panah = document.getElementById('panah-persetujuan-target-'+nik);
    if(!detail) return;
    var terbuka = !detail.classList.contains('hidden');
    detail.classList.toggle('hidden', terbuka);
    panah.style.transform = terbuka ? '' : 'rotate(90deg)';
}

function bukaRevisi2(id){
    var nama = '';
    persetujuanTargetKpiData.forEach(function(k){ k.kpi_list.forEach(function(kpi){ if(kpi.id === id){ nama = kpi.nama; } }); });
    document.getElementById('revisi2_id').value = id;
    document.getElementById('revisi2_nama').textContent = nama;
    document.getElementById('revisi2_catatan').value = '';
    document.getElementById('pesanRevisi2').innerHTML = '';
    pakModalOpen('modalRevisi2');
}

function konfirmasiRevisi2(btnEl){
    kosongkanPesan('pesanRevisi2');
    var body = new URLSearchParams();
    body.append('catatan', document.getElementById('revisi2_catatan').value.trim());

    tanganiResponse(
        fetch(ROUTE.persetujuanTargetKpiBase + '/kpi/' + document.getElementById('revisi2_id').value + '/revisi', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanRevisi2',
        function(){
            pakModalClose('modalRevisi2');
            loadPersetujuanTargetKpi();
        },
        undefined,
        btnEl
    );
}

function bukaApprove2(nik){
    var k = persetujuanTargetKpiData.find(function(item){ return item.karyawan_nik === nik; });
    document.getElementById('approve2_nik').value = nik;
    document.getElementById('approve2_ringkasan').textContent = k
        ? 'Setujui '+k.jumlah_kpi+' usulan KPI milik '+k.karyawan_nama+'? Semua akan lanjut ke persetujuan admin sekaligus.'
        : 'Setujui semua usulan KPI karyawan ini? Usulan akan lanjut ke persetujuan admin.';
    document.getElementById('approve2_catatan').value = '';
    document.getElementById('pesanApprove2').innerHTML = '';
    pakModalOpen('modalApprove2');
}

function konfirmasiApprove2(btnEl){
    kosongkanPesan('pesanApprove2');
    var nik = document.getElementById('approve2_nik').value;
    var body = new URLSearchParams();
    body.append('catatan_atasan_2', document.getElementById('approve2_catatan').value);

    tanganiResponse(
        fetch(ROUTE.persetujuanTargetKpiBase + '/' + encodeURIComponent(nik) + '/approve?periode=' + periodeAktif(), {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanApprove2',
        function(res){
            pakModalClose('modalApprove2');
            loadPersetujuanTargetKpi();
        },
        undefined,
        btnEl
    );
}

function bukaReject2(nik){
    var k = persetujuanTargetKpiData.find(function(item){ return item.karyawan_nik === nik; });
    document.getElementById('reject2_nik').value = nik;
    document.getElementById('reject2_ringkasan').textContent = k
        ? 'Tolak '+k.jumlah_kpi+' usulan KPI milik '+k.karyawan_nama+'? Semua akan ditolak & balik ke karyawan sekaligus.'
        : 'Tolak semua usulan KPI karyawan ini?';
    document.getElementById('reject2_catatan').value = '';
    document.getElementById('pesanReject2').innerHTML = '';
    pakModalOpen('modalReject2');
}

function konfirmasiReject2(btnEl){
    kosongkanPesan('pesanReject2');
    var nik = document.getElementById('reject2_nik').value;
    var body = new URLSearchParams();
    body.append('catatan_penolakan', document.getElementById('reject2_catatan').value);

    tanganiResponse(
        fetch(ROUTE.persetujuanTargetKpiBase + '/' + encodeURIComponent(nik) + '/reject?periode=' + periodeAktif(), {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanReject2',
        function(res){
            pakModalClose('modalReject2');
            loadPersetujuanTargetKpi();
        },
        undefined,
        btnEl
    );
}

/* ---------------- Tab: Riwayat ---------------- */

// Label baris riwayat capaian memakai nama kuartal sesuai frekuensi KPI.
function labelItemRiwayat(k){
    if(!k.kpi_nama) return k.nama;
    return k.kpi_nama + ' (' + pakNamaKuartal(k.kuartal, k.frekuensi) + (k.skor_final ? ', nilai ' + k.skor_final : '') + ')';
}

const tabelRiwayat = pakTabel({
    body: 'bodyRiwayat',
    kontrol: 'kontrolRiwayat',
    navigasi: 'navRiwayat',
    kosong: '{{ $jenis === 'target' ? 'Belum ada riwayat persetujuan.' : 'Belum ada riwayat penilaian.' }}',
    kosongBaris: function(pesan){ return '<p class="text-muted">'+pesan+'</p>'; },
    // satu baris = satu karyawan; <details> bawaan browser jadi dropdown-nya
    baris: function(g){
        var el = document.createElement('details');
        var jml = jenisAktif === 'capaian'
            ? g.kpi.length + ' capaian'
            : pakKelompokSubKpi(g.kpi.slice().sort(function(a, b){ return a.id - b.id; })).length + ' KPI';
        el.className = 'group border border-slate-200 rounded-lg mb-3';
        el.innerHTML =
            '<summary class="flex items-center gap-3 p-4 cursor-pointer list-none">' +
                '<span class="text-slate-400 transition-transform group-open:rotate-90">&#9656;</span>' +
                '<span class="min-w-0 flex-1"><strong class="text-slate-900">'+escapeHtml(g.nama)+'</strong> <span class="text-sm text-muted">'+escapeHtml(g.nik)+'</span></span>' +
                '<span class="text-sm text-muted shrink-0">'+jml+'</span>' +
            '</summary>' +
            '<ol class="list-decimal pl-14 pr-4 pb-3 divide-y divide-slate-100 text-sm text-slate-800">' +
                g.kpi.map(function(k){
                    return '<li class="py-2.5">' +
                        '<div class="flex flex-wrap items-start justify-between gap-2"><span class="min-w-0 flex-1">'+escapeHtml(labelItemRiwayat(k))+'</span>'+(jenisAktif === 'capaian' ? badgeStatusPenilaian : badgeStatus)(k.status_approval)+'</div>' +
                        (k.catatan_penolakan ? '<div class="text-xs text-muted mt-1">Catatan: '+escapeHtml(k.catatan_penolakan)+'</div>' : '') +
                    '</li>';
                }).join('') +
            '</ol>';
        return el;
    },
});

function kelompokkanPerKaryawan(daftar){
    var peta = {};
    daftar.forEach(function(k){
        var g = peta[k.karyawan_nik] || (peta[k.karyawan_nik] = { nik: k.karyawan_nik, nama: k.karyawan_nama, teks: k.karyawan_nama+' '+k.karyawan_nik, kpi: [] });
        g.kpi.push(k);
        g.teks += ' ' + labelItemRiwayat(k); // kotak "Cari" hanya membaca teks di level baris
    });
    return Object.values(peta).sort(function(a, b){ return a.nama.localeCompare(b.nama); });
}

var dataRiwayatSemua = [];

/*
 * Filter disisipkan lewat JS (bukan HTML statis) supaya urutannya pas di ANTARA
 * "Tampilkan N entri" dan "Cari" yang di-render pakTabel -- keduanya 1 unit yang
 * disuntik bersamaan ke #kontrolRiwayat, jadi filter harus menyisip di tengah DOM
 * yang sama, bukan sebelum/sesudah wadahnya, supaya "Cari" (ml-auto) tetap nempel kanan.
 */
function sisipkanFilterRiwayat(){
    var wadah = document.getElementById('kontrolRiwayat');
    if (wadah.dataset.filterSiap) return;

    var labelCari = wadah.querySelector('label:last-child');

    var filterHtml =
        '<label class="flex items-center gap-1.5 text-xs text-slate-600 shrink-0"><span>Karyawan</span>' +
        '<div class="relative" x-data="pakDropdown(\'filterRiwayatKaryawan\', \'Semua\')" @click.outside="open = false">' +
            '<select class="sr-only" id="filterRiwayatKaryawan" onchange="terapkanFilterRiwayat();"><option value="">Semua</option></select>' +
            '<button type="button" class="form-select w-40 !py-1 !text-xs flex items-center justify-between" @click="toggle()"><span :class="{ \'form-select-placeholder\': !label }" x-text="label || placeholder"></span></button>' +
            '<ul class="dropdown-panel" x-show="open" x-transition x-cloak><template x-for="opt in options" :key="opt.value"><li class="dropdown-option" :class="{ active: opt.value === value }" @click="pilih(opt.value)" x-text="opt.text"></li></template></ul>' +
        '</div></label>' +
        '<label class="flex items-center gap-1.5 text-xs text-slate-600 shrink-0"><span>Status</span>' +
        '<div class="relative" x-data="pakDropdown(\'filterRiwayatStatus\', \'Semua\')" @click.outside="open = false">' +
            '<select class="sr-only" id="filterRiwayatStatus" onchange="terapkanFilterRiwayat();">' +
                '<option value="">Semua</option>' +
                '<option value="menunggu_atasan_2">Menunggu Atasan 2</option>' +
                '<option value="menunggu_admin">Menunggu Admin</option>' +
                (jenisAktif === 'capaian'
                    ? '<option value="disetujui">Disetujui</option><option value="dikembalikan">Dikembalikan</option>'
                    : '<option value="aktif">Disetujui</option><option value="ditolak">Ditolak</option><option value="revisi">Perlu Revisi</option>') +
            '</select>' +
            '<button type="button" class="form-select w-36 !py-1 !text-xs flex items-center justify-between" @click="toggle()"><span :class="{ \'form-select-placeholder\': !label }" x-text="label || placeholder"></span></button>' +
            '<ul class="dropdown-panel" x-show="open" x-transition x-cloak><template x-for="opt in options" :key="opt.value"><li class="dropdown-option" :class="{ active: opt.value === value }" @click="pilih(opt.value)" x-text="opt.text"></li></template></ul>' +
        '</div></label>';

    var bungkus = document.createElement('div');
    bungkus.innerHTML = filterHtml;
    while (bungkus.firstChild) {
        wadah.insertBefore(bungkus.firstChild, labelCari);
    }

    window.Alpine.initTree(wadah);
    wadah.dataset.filterSiap = '1';
}

function isiOpsiKaryawanRiwayat(data){
    var select = document.getElementById('filterRiwayatKaryawan');
    var terpilihSebelumnya = select.value;
    var unik = {};
    data.forEach(function(k){ unik[k.karyawan_nik] = k.karyawan_nama; });

    select.innerHTML = '<option value="">Semua</option>';
    Object.keys(unik).sort(function(a, b){ return unik[a].localeCompare(unik[b]); }).forEach(function(nik){
        var opt = document.createElement('option');
        opt.value = nik;
        opt.textContent = unik[nik] + ' (' + nik + ')';
        select.appendChild(opt);
    });
    select.value = terpilihSebelumnya;
    pakDropdownSync('filterRiwayatKaryawan');
}

function terapkanFilterRiwayat(){
    var nik = document.getElementById('filterRiwayatKaryawan').value;
    var status = document.getElementById('filterRiwayatStatus').value;

    var hasil = dataRiwayatSemua.filter(function(k){
        return (!nik || k.karyawan_nik === nik) && (!status || k.status_approval === status);
    });

    tabelRiwayat.set(kelompokkanPerKaryawan(hasil));
}

function loadRiwayat(){
    fetch(ROUTE.riwayat + '?periode=' + periodeAktif() + '&jenis=' + jenisAktif, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            dataRiwayatSemua = res.pesan === 'berhasil' ? res.data : [];
            tabelRiwayat.set(kelompokkanPerKaryawan(dataRiwayatSemua));
            sisipkanFilterRiwayat();
            isiOpsiKaryawanRiwayat(dataRiwayatSemua);
            terapkanFilterRiwayat();
        });
}

function muatSemua(){
    loadKaryawan();
    loadRiwayat();
    if(jenisAktif === 'target'){ loadPersetujuanTargetKpi(); }
    else { loadPersetujuan(); }
    tutupPanelKaryawan();
}

document.addEventListener('DOMContentLoaded', muatSemua);
</script>
@endsection
