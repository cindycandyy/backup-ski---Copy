@extends('layouts.app')

@section('title', 'Persetujuan Kinerja - PAK Laravel')

@section('page-title', 'Persetujuan Kinerja')
@section('page-subtitle', 'Pilih rekan kerja untuk menyetujui target KPI atau menilai capaiannya.')
@section('page-actions')
    <a href="{{ route('dashboard') }}" class="btn-secondary btn-sm">Kembali ke Dashboard</a>
@endsection

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-md p-5">
    <div x-data="{ tab: 'karyawan' }">
        <div class="flex flex-wrap items-end gap-3 mb-5">
            <div>
                <label class="form-label">Periode</label>
                <input class="form-input w-32" id="cariPeriode" type="number" value="{{ $periodeAktif }}" onchange="muatSemua();">
            </div>
        </div>

        <ul class="flex flex-wrap items-stretch gap-1 border-b border-slate-200 mb-4" role="tablist">
            <li class="nav-item">
                <a href="#" @click.prevent="tab = 'karyawan'"
                   :class="tab === 'karyawan' ? 'border-teal-600 text-teal-600' : 'border-transparent text-slate-500 hover:text-slate-700'"
                   class="flex items-center h-full px-4 py-2.5 text-sm font-semibold border-b-2 cursor-pointer whitespace-nowrap">Daftar Rekan</a>
            </li>
            <li class="nav-item" id="tabPersetujuanTargetKpi" style="display:none;">
                <a href="#" @click.prevent="tab = 'persetujuanTargetKpi'"
                   :class="tab === 'persetujuanTargetKpi' ? 'border-teal-600 text-teal-600' : 'border-transparent text-slate-500 hover:text-slate-700'"
                   class="flex items-center h-full gap-1.5 px-4 py-2.5 text-sm font-semibold border-b-2 cursor-pointer whitespace-nowrap">
                    Persetujuan Target KPI
                    <span class="badge-warning" id="badgeJumlahPersetujuanTargetKpi">0</span>
                </a>
            </li>
            <li class="nav-item" id="tabPersetujuanTim" style="display:none;">
                <a href="#" @click.prevent="tab = 'persetujuan'"
                   :class="tab === 'persetujuan' ? 'border-teal-600 text-teal-600' : 'border-transparent text-slate-500 hover:text-slate-700'"
                   class="flex items-center h-full gap-1.5 px-4 py-2.5 text-sm font-semibold border-b-2 cursor-pointer whitespace-nowrap">
                    Persetujuan Capaian
                    <span class="badge-warning" id="badgeJumlahPersetujuan">0</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="#" @click.prevent="tab = 'rekap'"
                   :class="tab === 'rekap' ? 'border-teal-600 text-teal-600' : 'border-transparent text-slate-500 hover:text-slate-700'"
                   class="flex items-center h-full px-4 py-2.5 text-sm font-semibold border-b-2 cursor-pointer whitespace-nowrap">Progress Rekan</a>
            </li>
            <li class="nav-item">
                <a href="#" @click.prevent="tab = 'riwayat'"
                   :class="tab === 'riwayat' ? 'border-teal-600 text-teal-600' : 'border-transparent text-slate-500 hover:text-slate-700'"
                   class="flex items-center h-full px-4 py-2.5 text-sm font-semibold border-b-2 cursor-pointer whitespace-nowrap">Riwayat</a>
            </li>
        </ul>

        <!-- Tab: Daftar Rekan -- pilih karyawan dulu -->
        <div x-show="tab === 'karyawan'">
            <div id="pesanKaryawan" class="mb-3"></div>
            <div id="kontrolKaryawan"></div>
            <div id="isiKaryawan"><p class="text-muted">Memuat...</p></div>
            <div id="navKaryawan"></div>
        </div>

        <!-- Tab: Menunggu Persetujuan Saya (peran C -- approve hasil kerja reviewer lain) -->
        <div x-show="tab === 'persetujuan'" x-cloak>
            <p class="text-sm text-slate-500 mb-3">Penilaian capaian yang sudah dinilai reviewer pertama, menunggu persetujuan Anda sebagai reviewer berikutnya.</p>
            <div id="pesanPersetujuan" class="mb-3"></div>
            <div id="kontrolPersetujuan"></div>
            <div id="isiPersetujuan"><p class="text-muted">Memuat...</p></div>
            <div id="navPersetujuan"></div>
        </div>

        <!-- Tab: Menunggu Persetujuan Target KPI Saya (peran C -- gate ke-2 approval target KPI) -->
        <div x-show="tab === 'persetujuanTargetKpi'" x-cloak>
            <p class="text-sm text-slate-500 mb-3">Usulan target KPI yang sudah disetujui reviewer pertama, menunggu persetujuan Anda sebagai reviewer berikutnya.</p>
            <div id="pesanPersetujuanTargetKpi" class="mb-3"></div>
            <div id="kontrolPersetujuanTargetKpi"></div>
            <div id="isiPersetujuanTargetKpi"><p class="text-muted">Memuat...</p></div>
            <div id="navPersetujuanTargetKpi"></div>
        </div>

        <div x-show="tab === 'rekap'" x-cloak>
            <div id="kontrolRekap"></div>
            <div class="overflow-x-auto">
            <table class="table-modern">
                <thead><tr><th>NIK</th><th>Nama</th><th>Jabatan</th><th>Departemen</th><th>Total Bobot</th><th>Total Pencapaian</th></tr></thead>
                <tbody id="bodyRekap"></tbody>
            </table>
            </div>
            <div id="navRekap"></div>
        </div>

        <div x-show="tab === 'riwayat'" x-cloak>
            <div id="kontrolRiwayat"></div>
            <div class="overflow-x-auto">
            <table class="table-modern">
                <thead><tr><th>Karyawan</th><th>KPI</th><th>Status</th><th>Catatan</th></tr></thead>
                <tbody id="bodyRiwayat"></tbody>
            </table>
            </div>
            <div id="navRiwayat"></div>
        </div>
    </div>
</div>

<!-- Panel: KPI karyawan terpilih -- tampil sesuai tombol yg diklik dari kartu (Approve atau Menilai), tanpa tab. Tutup panel & klik tombol lain dr kartu utk ganti konteks. -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-md mt-6" id="panelKaryawan" style="display:none;">
    <div class="flex items-center justify-between px-5 py-4 border-b border-slate-200">
        <div>
            <span class="font-semibold text-slate-900" id="judulPanelKaryawan">Detail Karyawan</span>
            <span class="text-sm text-muted ml-2" id="labelKonteksPanel"></span>
        </div>
        <button type="button" class="btn-secondary btn-sm" onclick="tutupPanelKaryawan();">Tutup</button>
    </div>
    <div class="p-5">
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

<!-- Modal Approve target KPI (input skor 1-4) -->
<div class="modal" id="modalApprove" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Approve Usulan KPI</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <input type="hidden" id="approve_kpi_id" value="">
        <p class="text-sm text-slate-600">Setujui usulan target KPI ini? Karyawan akan lanjut ke tahap persetujuan berikutnya.</p>
        <div id="pesanApprove" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-success" onclick="konfirmasiApprove(this);">Approve</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Reject target KPI (skor + catatan) -->
<div class="modal" id="modalReject" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Tolak Usulan KPI</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <input type="hidden" id="reject_kpi_id" value="">
        <label class="form-label">Catatan Penolakan</label>
        <textarea class="form-input" id="reject_catatan" rows="3" placeholder="Jelaskan alasan penolakan supaya karyawan bisa revisi" required></textarea>
        <div id="pesanReject" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-danger" onclick="konfirmasiReject(this);">Tolak</button>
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

<!-- Modal Nilai Capaian (acc dgn skor final sendiri) -->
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
        <label class="form-label">Skor Final (boleh beda dari klaim karyawan)</label>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2" id="pilihanSkorFinal">
            <button type="button" class="btn-secondary btn-sm !flex-col !h-auto !py-2.5 text-center leading-tight" data-skor="4" onclick="pilihSkorFinal(4);">4<span class="block text-xs font-normal mt-0.5">Sangat Baik</span></button>
            <button type="button" class="btn-secondary btn-sm !flex-col !h-auto !py-2.5 text-center leading-tight" data-skor="3" onclick="pilihSkorFinal(3);">3<span class="block text-xs font-normal mt-0.5">Baik</span></button>
            <button type="button" class="btn-secondary btn-sm !flex-col !h-auto !py-2.5 text-center leading-tight" data-skor="2" onclick="pilihSkorFinal(2);">2<span class="block text-xs font-normal mt-0.5">Cukup</span></button>
            <button type="button" class="btn-secondary btn-sm !flex-col !h-auto !py-2.5 text-center leading-tight" data-skor="1" onclick="pilihSkorFinal(1);">1<span class="block text-xs font-normal mt-0.5">Kurang</span></button>
        </div>
        <input type="hidden" id="skor_final">
        <div id="pesanNilai" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-success" onclick="konfirmasiNilai(this);">Acc</button>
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
    rekap: "{{ route('atasan.kpi.rekap') }}",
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
        menunggu_atasan: ['badge-warning', 'Menunggu Reviewer 1'],
        menunggu_atasan_2: ['badge-info', 'Menunggu Reviewer 2'],
        menunggu_admin: ['badge-info', 'Menunggu Admin'],
        aktif: ['badge-success', 'Disetujui'],
        ditolak: ['badge-danger', 'Ditolak'],
        draft: ['badge-secondary', 'Draft'],
    };
    var b = peta[status] || ['badge-secondary', status];
    return '<span class="'+b[0]+'">'+b[1]+'</span>';
}

function badgeStatusPenilaian(status){
    var peta = {
        belum_dinilai: ['badge-secondary', 'Belum Dinilai'],
        menunggu_atasan_1: ['badge-warning', 'Menunggu Reviewer 1'],
        dikembalikan: ['badge-danger', 'Dikembalikan'],
        menunggu_atasan_2: ['badge-info', 'Menunggu Reviewer 2'],
        menunggu_admin: ['badge-info', 'Menunggu Admin'],
        disetujui: ['badge-success', 'Disetujui'],
    };
    var b = peta[status] || ['badge-secondary', status || '-'];
    return '<span class="'+b[0]+'">'+b[1]+'</span>';
}

/* Karyawan sekarang pilih rentang (tombol 1-4), bukan angka bebas -- persentase_capaian
   tersimpan sbg titik tengah rentang (angka utk perhitungan achievement), tapi yang
   ditampilkan ke atasan cukup rentangnya, bukan angka titik-tengah mentah yg membingungkan. */
function labelBucketProgres(klaimSkor){
    var peta = { 1: '0–25%', 2: '26–50%', 3: '51–75%', 4: '76–100%' };
    return peta[klaimSkor] || '-';
}

/* Selisih >= 2 antara klaim karyawan & skor final atasan dianggap signifikan (mis. klaim
   4 tapi dinilai 2) -- sinyal buat C/Admin supaya tidak rubber-stamp tanpa notice. */
function kelasSelisihKlaim(klaimSkor, skorFinal){
    if(skorFinal === null || skorFinal === undefined || !klaimSkor){
        return { signifikan: false };
    }
    var selisih = Math.abs(klaimSkor - skorFinal);
    return { signifikan: selisih >= 2 };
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

function renderProgressBar(capaian, kuartalWajib){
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
        labelHtml += '<span>'+labelKuartal[q]+(kosong ? '' : '<br>'+v+'%')+'</span>';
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

/**
 * Rumus achievement/kontribusi DIISI angka aktual -- supaya atasan paham dari mana angka
 * itu muncul, bukan cuma template rumus generik. SINKRONKAN dengan
 * app/Services/KpiScoreCalculator.php (hitungAchievement/hitungKontribusi) kalau formula berubah.
 */
function renderRumusPerhitungan(idUnik, capaian, kuartalWajib, bobot, achievement, kontribusi){
    var quarters = (kuartalWajib && kuartalWajib.length === 1) ? kuartalWajib : ['Q1','Q2','Q3','Q4'];
    var html = '<div class="hidden mt-2 pt-2 border-t border-slate-100 text-xs text-slate-600 space-y-2" id="rumus-'+idUnik+'">';

    var rincian = quarters.map(function(q){
        var v = capaian[q];
        return v === null || v === undefined ? q+': belum diisi' : q+': '+parseFloat(v).toFixed(2)+'%';
    }).join(', ');
    var terisi = quarters.filter(function(q){ return capaian[q] !== null && capaian[q] !== undefined; });

    html += '<div><strong class="text-slate-700">Achievement</strong> = rata-rata kuartal yang sudah diisi<br>';
    html += rincian+'<br>';
    if(terisi.length === 0){
        html += 'Belum ada kuartal terisi -- achievement belum bisa dihitung.</div>';
    } else {
        html += '= ('+terisi.map(function(q){ return parseFloat(capaian[q]).toFixed(2)+'%'; }).join(' + ')+') / '+terisi.length+' kuartal terisi<br>';
        html += '= <strong>'+parseFloat(achievement).toFixed(2)+'%</strong></div>';

        html += '<div><strong class="text-slate-700">Kontribusi ke Total</strong> = (Achievement / 100) &times; Bobot<br>';
        html += '= ('+parseFloat(achievement).toFixed(2)+' / 100) &times; '+parseFloat(bobot).toFixed(0)+'%<br>';
        html += '= <strong>'+parseFloat(kontribusi).toFixed(2)+'%</strong></div>';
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

var LABEL_TINGKAT_RIWAYAT = { atasan_1: 'Reviewer 1', atasan_2: 'Reviewer 2', admin: 'Admin' };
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
                html += '<div class="text-sm"><strong class="'+(KELAS_AKSI_RIWAYAT[r.aksi]||'')+'">'+(LABEL_AKSI_RIWAYAT[r.aksi]||r.aksi)+'</strong> oleh '+(LABEL_TINGKAT_RIWAYAT[r.tingkat]||r.tingkat)+' ('+escapeHtml(r.oleh)+')</div>';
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
    kosong: 'Belum ada rekan kerja yang di-assign ke Anda.',
    kosongBaris: function(pesan){ return '<p class="text-muted">'+pesan+'</p>'; },
    baris: function(k){
        var kartu = document.createElement('div');
        var adaPending = k.jumlah_pending_approve > 0 || k.jumlah_pending_nilai > 0;
        kartu.className = 'border border-slate-200 rounded-lg p-4 mb-3 border-l-4 ' + (adaPending ? 'border-l-amber-400' : 'border-l-transparent') + ' flex items-center justify-between gap-3';
        var tombolApprove = k.jumlah_pending_approve > 0
            ? '<button type="button" class="btn-primary btn-sm w-28 flex items-center justify-center gap-1.5" onclick="bukaPanelKaryawan(\''+k.nik+'\', \''+escapeHtml(k.nama)+'\', \'approve\');">Approve <span class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1 rounded-full bg-white/25 text-xs font-semibold">'+k.jumlah_pending_approve+'</span></button>'
            : '<button type="button" class="btn-secondary btn-sm w-28" disabled title="Tidak ada usulan KPI yang menunggu approval">Approve</button>';
        var tombolNilai = k.jumlah_pending_nilai > 0
            ? '<button type="button" class="btn-teal-soft btn-sm w-28 flex items-center justify-center gap-1.5" onclick="bukaPanelKaryawan(\''+k.nik+'\', \''+escapeHtml(k.nama)+'\', \'nilai\');">Menilai <span class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1 rounded-full bg-teal-700/15 text-xs font-semibold">'+k.jumlah_pending_nilai+'</span></button>'
            : '<button type="button" class="btn-secondary btn-sm w-28" disabled title="Tidak ada capaian yang menunggu penilaian">Menilai</button>';
        kartu.innerHTML =
            '<div>' +
                '<strong class="text-slate-900">'+escapeHtml(k.nama)+'</strong>' +
                '<div class="text-sm text-muted mt-0.5">'+escapeHtml(k.nik)+' &middot; '+escapeHtml(k.jabatan||'-')+' &middot; '+escapeHtml(k.departemen||'-')+'</div>' +
            '</div>' +
            '<div class="flex gap-2 shrink-0">'+tombolApprove+tombolNilai+'</div>';
        return kartu;
    },
});

function loadKaryawan(){
    fetch(ROUTE.penilaianKaryawanList + '?periode=' + periodeAktif(), { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            tabelKaryawan.set(res.pesan === 'berhasil' ? res.data : []);
        });
}

function bukaPanelKaryawan(nik, nama, subtabAwal){
    nikAktif = nik;
    document.getElementById('panelKaryawan').style.display = '';
    document.getElementById('judulPanelKaryawan').textContent = nama + ' (' + nik + ')';

    var isApprove = subtabAwal === 'approve';
    document.getElementById('labelKonteksPanel').innerHTML = '&middot; ' + (isApprove ? 'Approve Target KPI' : 'Menilai Capaian');
    document.getElementById('panelApprove').style.display = isApprove ? '' : 'none';
    document.getElementById('panelNilai').style.display = isApprove ? 'none' : '';

    if(isApprove){ loadApprovePanel(); } else { loadNilaiPanel(); }
    document.getElementById('panelKaryawan').scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function tutupPanelKaryawan(){
    document.getElementById('panelKaryawan').style.display = 'none';
    nikAktif = null;
}

/* ---------------- Panel Karyawan / Approve Target KPI ---------------- */

function loadApprovePanel(){
    if(!nikAktif) return;
    fetch(ROUTE.approvePending + '?periode=' + periodeAktif() + '&karyawan=' + encodeURIComponent(nikAktif), { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            var data = res.pesan === 'berhasil' ? res.data : [];
            if(data.length === 0){
                document.getElementById('isiApprovePanel').innerHTML = '<p class="text-muted">Tidak ada usulan KPI yang menunggu approval untuk karyawan ini.</p>';
                return;
            }
            var html = '';
            data.forEach(function(k){
                html += '<div class="border border-slate-200 rounded-lg p-4 mb-3">';
                html += '<div class="flex items-start justify-between gap-3">';
                html += '<div>';
                html += '<strong class="text-slate-900">'+escapeHtml(k.nama)+'</strong>';
                html += '<div class="text-sm text-muted mt-0.5">Target : '+escapeHtml(k.target||'Belum diatur')+' &middot; Bobot : '+(parseFloat(k.bobot) > 0 ? parseFloat(k.bobot).toFixed(0)+'%' : 'Belum ditentukan')+'</div>';
                if(k.definisi){ html += '<div class="text-sm text-muted mt-0.5">Definisi : '+escapeHtml(k.definisi)+'</div>'; }
                html += '</div>';
                html += '<div class="flex gap-2 shrink-0">';
                html += '<button type="button" class="btn-success btn-sm" onclick="bukaApprove('+k.id+');">Approve</button>';
                html += '<button type="button" class="btn-danger btn-sm" onclick="bukaReject('+k.id+');">Tolak</button>';
                html += '</div>';
                html += '</div></div>';
            });
            document.getElementById('isiApprovePanel').innerHTML = html;
        });
}

function bukaApprove(id){
    document.getElementById('approve_kpi_id').value = id;
    document.getElementById('pesanApprove').innerHTML = '';
    pakModalOpen('modalApprove');
}

function konfirmasiApprove(btnEl){
    kosongkanPesan('pesanApprove');
    var id = document.getElementById('approve_kpi_id').value;

    tanganiResponse(
        fetch(ROUTE.approveBase + '/' + id + '/approve', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' }
        }),
        'pesanApprove',
        function(res){
            pakModalClose('modalApprove');
            loadApprovePanel();
            loadRiwayat();
        },
        undefined,
        btnEl
    );
}

function bukaReject(id){
    document.getElementById('reject_kpi_id').value = id;
    document.getElementById('reject_catatan').value = '';
    document.getElementById('pesanReject').innerHTML = '';
    pakModalOpen('modalReject');
}

function konfirmasiReject(btnEl){
    kosongkanPesan('pesanReject');
    var id = document.getElementById('reject_kpi_id').value;
    var body = new URLSearchParams();
    body.append('catatan_penolakan', document.getElementById('reject_catatan').value);

    tanganiResponse(
        fetch(ROUTE.approveBase + '/' + id + '/reject', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanReject',
        function(res){
            pakModalClose('modalReject');
            loadApprovePanel();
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
            var html = '';
            res.data.forEach(function(kpi){
                // capaian[q] di sini object {persentase_capaian, ...} -- progress bar & rumus butuh angka mentah per kuartal.
                var capaianAngka = {};
                ['Q1','Q2','Q3','Q4'].forEach(function(q){
                    var cq = kpi.capaian[q];
                    capaianAngka[q] = cq && cq.persentase_capaian !== undefined ? cq.persentase_capaian : null;
                });
                html += '<div class="border border-slate-200 rounded-lg p-4 mb-3">';
                html += '<strong class="text-slate-900">'+escapeHtml(kpi.nama)+'</strong>';
                html += '<div class="text-sm text-muted mt-0.5">Target : '+escapeHtml(kpi.target||'Belum diatur')+' &middot; Bobot : '+(parseFloat(kpi.bobot) > 0 ? parseFloat(kpi.bobot).toFixed(0)+'%' : 'Belum ditentukan')+'</div>';
                html += renderProgressBar(capaianAngka, kpi.kuartal_wajib);
                html += renderAvgLabel(kpi.achievement);
                html += '<div class="mt-1 text-xs text-teal-700 cursor-pointer inline-flex items-center gap-1" onclick="toggleRumus(\'nilai-'+kpi.id+'\');">';
                html += '<span class="text-slate-400 transition-transform inline-block" id="panah-rumus-nilai-'+kpi.id+'">&#9656;</span> Lihat rumus lengkap';
                html += '</div>';
                html += renderRumusPerhitungan('nilai-'+kpi.id, capaianAngka, kpi.kuartal_wajib, kpi.bobot, kpi.achievement, kpi.kontribusi);
                kpi.kuartal_wajib.forEach(function(q){
                    var c = kpi.capaian[q];
                    html += '<div class="mt-3 pt-3 border-t border-slate-100">';
                    html += '<div class="flex items-center justify-between gap-2">';
                    html += '<span class="text-sm font-semibold text-slate-700">'+q+'</span>';
                    html += (c ? badgeStatusPenilaian(c.status_penilaian) : '<span class="badge-secondary">Belum Diisi</span>');
                    html += '</div>';
                    if(!c || c.persentase_capaian === null || c.persentase_capaian === undefined){
                        html += '<p class="text-sm text-muted mt-1">Karyawan belum submit capaian kuartal ini.</p>';
                    } else {
                        html += '<div class="text-sm text-slate-600 mt-1">Persentase capaian (klaim karyawan): <strong>'+parseFloat(c.persentase_capaian).toFixed(2)+'%</strong> ('+labelBucketProgres(c.klaim_skor)+')</div>';
                        if(c.catatan_karyawan){ html += '<div class="text-sm text-muted mt-1">Catatan karyawan: '+escapeHtml(c.catatan_karyawan)+'</div>'; }
                        if(c.dokumen && c.dokumen.length > 0){
                            html += '<div class="text-sm mt-1 flex flex-wrap gap-x-3 gap-y-1">';
                            c.dokumen.forEach(function(nama, i){
                                html += '<a href="/storage/fileKpiIndividu/'+nama+'" target="_blank" class="text-teal-700 hover:underline">Bukti '+(i+1)+'</a>';
                            });
                            html += '</div>';
                        } else {
                            html += '<div class="text-sm text-muted mt-1">Tidak ada dokumen bukti diunggah.</div>';
                        }
                        if(c.skor_final){ html += '<div class="text-sm text-slate-600 mt-1">Skor final: <strong>'+c.skor_final+' / 4</strong></div>'; }
                        if(c.catatan_pengembalian){ html += '<div class="text-sm text-rose-600 mt-1">Catatan pengembalian: '+escapeHtml(c.catatan_pengembalian)+'</div>'; }
                        if(c.status_penilaian === 'menunggu_atasan_1'){
                            html += '<div class="flex gap-2 mt-2">';
                            html += '<button type="button" class="btn-success btn-sm" data-kriteria=\''+escapeHtml(JSON.stringify({4: kpi.kriteria_skor_4, 3: kpi.kriteria_skor_3, 2: kpi.kriteria_skor_2, 1: kpi.kriteria_skor_1}))+'\' onclick="bukaNilai('+c.id+', \''+escapeHtml(kpi.nama)+'\', \''+q+'\', '+c.persentase_capaian+', this);">Acc</button>';
                            html += '<button type="button" class="btn-danger btn-sm" onclick="bukaKembalikan('+c.id+', \'nilai\');">Kembalikan</button>';
                            html += '</div>';
                        }
                    }
                    html += '</div>';
                });
                html += '</div>';
            });
            document.getElementById('isiNilaiPanel').innerHTML = html;
        });
}

const KELAS_TOMBOL_SKOR = '!flex-col !h-auto !py-2.5 text-center leading-tight';

function pilihSkorFinal(skor){
    document.getElementById('skor_final').value = skor;
    document.querySelectorAll('#pilihanSkorFinal button').forEach(function(btn){
        var aktif = parseInt(btn.dataset.skor, 10) === skor;
        btn.className = (aktif ? 'btn-primary btn-sm ' : 'btn-secondary btn-sm ') + KELAS_TOMBOL_SKOR;
    });
}

function bukaNilai(capaianId, namaKpi, kuartal, persentaseCapaian, btnEl){
    document.getElementById('nilai_capaian_id').value = capaianId;
    document.getElementById('pesanNilai').innerHTML = '';
    document.getElementById('skor_final').value = '';
    document.querySelectorAll('#pilihanSkorFinal button').forEach(function(btn){ btn.className = 'btn-secondary btn-sm ' + KELAS_TOMBOL_SKOR; });

    var ringkasan = '<div>'+escapeHtml(namaKpi)+', '+kuartal+'</div>';
    ringkasan += '<div class="mt-1">Terealisasi: <strong class="text-slate-900">'+parseFloat(persentaseCapaian).toFixed(2)+'%</strong></div>';

    var kriteria = JSON.parse(btnEl.dataset.kriteria || '{}');
    if(kriteria[4] || kriteria[3] || kriteria[2] || kriteria[1]){
        ringkasan += '<table class="mt-2 text-xs w-full border border-slate-200 rounded overflow-hidden">';
        [4,3,2,1].forEach(function(skor){
            ringkasan += '<tr class="border-t border-slate-200 first:border-t-0">' +
                '<td class="px-2 py-1 font-semibold bg-slate-50">Skor '+skor+'</td>' +
                '<td class="px-2 py-1">'+(kriteria[skor] ? escapeHtml(kriteria[skor]) : '-')+'</td>' +
                '</tr>';
        });
        ringkasan += '</table>';
    }
    document.getElementById('ringkasanNilai').innerHTML = ringkasan;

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
            loadNilaiPanel();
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
            if(tipe === 'nilai'){ loadNilaiPanel(); } else { loadPersetujuan(); }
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

const tabelPersetujuan = pakTabel({
    body: 'isiPersetujuan',
    kontrol: 'kontrolPersetujuan',
    navigasi: 'navPersetujuan',
    kosong: 'Tidak ada penilaian yang menunggu persetujuan Anda.',
    kosongBaris: function(pesan){ return '<p class="text-muted">'+pesan+'</p>'; },
    baris: function(c){
        var kartu = document.createElement('div');
        kartu.className = 'border border-slate-200 rounded-lg p-4 mb-3';
        var selisih = kelasSelisihKlaim(c.klaim_skor, c.skor_final);
        var klaimHtml = 'Klaim karyawan: <strong>'+labelBucketProgres(c.klaim_skor)+'</strong> &middot; Skor final dari Reviewer 1: <strong>'+(c.skor_final ?? '-')+' / 4</strong>';
        var klaimBaris = selisih.signifikan
            ? '<div class="text-sm mt-1 pl-5 bg-amber-50 border-l-2 border-amber-400 rounded px-2 py-1">&#9888; Selisih besar dengan klaim karyawan: '+klaimHtml+'</div>'
            : '<div class="text-sm text-slate-600 mt-1 pl-5">'+klaimHtml+'</div>';
        var dokumenHtml = '';
        if(c.dokumen && c.dokumen.length > 0){
            dokumenHtml = '<div class="text-sm flex flex-wrap gap-x-3 gap-y-1">' +
                c.dokumen.map(function(nama, i){
                    return '<a href="/storage/fileKpiIndividu/'+nama+'" target="_blank" class="text-teal-700 hover:underline">Bukti '+(i+1)+'</a>';
                }).join('') +
                '</div>';
        }
        kartu.innerHTML =
            '<div class="flex items-start justify-between gap-3">' +
                '<div class="min-w-0 flex-1 cursor-pointer" onclick="toggleDetailCapaian('+c.id+');">' +
                    '<div class="flex items-center gap-1.5">' +
                        '<span class="text-slate-400 transition-transform inline-block" id="panah-capaian-'+c.id+'">&#9656;</span>' +
                        '<strong class="text-slate-900">'+escapeHtml(c.kpi_nama)+'</strong>, '+c.kuartal +
                    '</div>' +
                    '<div class="text-sm text-muted mt-0.5 pl-5">'+escapeHtml(c.karyawan_nama)+' ('+escapeHtml(c.karyawan_nik)+')</div>' +
                    klaimBaris +
                    '<div class="pl-5 mt-1">'+renderProgressBar(c.capaian, c.kuartal_wajib)+renderAvgLabel(c.achievement)+'</div>' +
                '</div>' +
                '<div class="flex gap-2 shrink-0">' +
                    '<button type="button" class="btn-success btn-sm" onclick="bukaApproveCapaian('+c.id+');">Approve</button>' +
                    '<button type="button" class="btn-danger btn-sm" onclick="bukaKembalikan('+c.id+', \'persetujuan\');">Kembalikan</button>' +
                '</div>' +
            '</div>' +
            '<div class="hidden mt-3 pl-5 pt-3 border-t border-slate-100 text-sm space-y-2" id="detail-capaian-'+c.id+'">' +
                (c.catatan_karyawan ? '<div class="text-sm text-muted">Penjelasan evidence karyawan: '+escapeHtml(c.catatan_karyawan)+'</div>' : '') +
                dokumenHtml +
                '<div class="text-xs text-teal-700 cursor-pointer hover:underline" onclick="bukaRiwayat(\'capaian\', '+c.id+');">Lihat riwayat keputusan</div>' +
            '</div>';
        return kartu;
    },
});

function loadPersetujuan(){
    fetch(ROUTE.persetujuanPending + '?periode=' + periodeAktif(), { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            var data = res.pesan === 'berhasil' ? res.data : [];
            persetujuanData = data;
            document.getElementById('badgeJumlahPersetujuan').textContent = data.length;
            document.getElementById('tabPersetujuanTim').style.display = data.length > 0 ? '' : 'none';
            tabelPersetujuan.set(data);
        });
}

function bukaApproveCapaian(id){
    var c = persetujuanData.find(function(item){ return item.id === id; });
    document.getElementById('approveCapaian_id').value = id;
    document.getElementById('approveCapaian_ringkasan').textContent = c
        ? 'Setujui penilaian "'+c.kpi_nama+'" ('+c.kuartal+') milik '+c.karyawan_nama+'? Akan lanjut ke persetujuan admin.'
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
        var detailHtml = k.kpi_list.map(function(kpi){
            return '<div class="pb-2 border-b border-slate-100 last:border-0 last:pb-0">' +
                '<strong class="text-slate-800">'+escapeHtml(kpi.nama)+'</strong>' +
                '<div class="text-xs text-muted mt-0.5">Target : '+escapeHtml(kpi.target||'Belum diatur')+' &middot; Bobot : '+(parseFloat(kpi.bobot) > 0 ? parseFloat(kpi.bobot).toFixed(0)+'%' : 'Belum ditentukan')+'</div>' +
                (kpi.definisi ? '<div class="text-xs text-muted mt-0.5">Definisi : '+escapeHtml(kpi.definisi)+'</div>' : '') +
                '<div class="text-xs text-slate-600 mt-0.5">Skor dari Reviewer 1 : <strong>'+(kpi.skor_atasan ?? '-')+' / 4</strong></div>' +
                '<div class="text-xs text-teal-700 mt-0.5 cursor-pointer hover:underline" onclick="event.stopPropagation(); bukaRiwayat(\'target-kpi\', '+kpi.id+');">Lihat riwayat keputusan</div>' +
            '</div>';
        }).join('');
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
                    '<button type="button" class="btn-success btn-sm" onclick="bukaApprove2(\''+k.karyawan_nik+'\');">Approve</button>' +
                    '<button type="button" class="btn-danger btn-sm" onclick="bukaReject2(\''+k.karyawan_nik+'\');">Tolak</button>' +
                '</div>' +
            '</div>' +
            '<div class="hidden mt-3 pl-5 pt-3 border-t border-slate-100 text-sm space-y-2" id="detail-persetujuan-target-'+k.karyawan_nik+'">' +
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
            document.getElementById('badgeJumlahPersetujuanTargetKpi').textContent = data.length;
            document.getElementById('tabPersetujuanTargetKpi').style.display = data.length > 0 ? '' : 'none';
            tabelPersetujuanTargetKpi.set(data);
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

/* ---------------- Tab: Progress Tim (read-only) ---------------- */

const tabelRekap = pakTabel({
    body: 'bodyRekap',
    kontrol: 'kontrolRekap',
    navigasi: 'navRekap',
    kolom: 6,
    kosong: 'Belum ada data KPI rekan kerja pada periode ini',
    baris: function(r){
        var tr = document.createElement('tr');
        // Total Pencapaian dibatasi maks Total Bobot -- warna dihitung dari rasio thd bobot.
        var rasio = parseFloat(r.total_bobot) > 0 ? (parseFloat(r.total_pencapaian) / parseFloat(r.total_bobot)) * 100 : null;
        tr.innerHTML =
            '<td>'+escapeHtml(r.nik)+'</td>' +
            '<td>'+escapeHtml(r.nama)+'</td>' +
            '<td>'+escapeHtml(r.jabatan)+'</td>' +
            '<td>'+escapeHtml(r.departemen)+'</td>' +
            '<td>'+parseFloat(r.total_bobot).toFixed(2)+'%</td>' +
            '<td style="color:'+warnaSegmenJs(rasio)+';font-weight:600;">'+parseFloat(r.total_pencapaian).toFixed(2)+'%</td>';
        return tr;
    },
});

function loadRekap(){
    fetch(ROUTE.rekap + '?periode=' + periodeAktif(), { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            tabelRekap.set(res.pesan === 'berhasil' ? res.data : []);
        });
}

/* ---------------- Tab: Riwayat ---------------- */

const tabelRiwayat = pakTabel({
    body: 'bodyRiwayat',
    kontrol: 'kontrolRiwayat',
    navigasi: 'navRiwayat',
    kolom: 4,
    kosong: 'Belum ada riwayat',
    baris: function(k){
        var tr = document.createElement('tr');
        tr.innerHTML =
            '<td>'+escapeHtml(k.karyawan_nama)+' ('+escapeHtml(k.karyawan_nik)+')</td>' +
            '<td>'+escapeHtml(k.nama)+'</td>' +
            '<td>'+badgeStatus(k.status_approval)+'</td>' +
            '<td>'+escapeHtml(k.catatan_penolakan || '-')+'</td>';
        return tr;
    },
});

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
                '<option value="menunggu_atasan_2">Menunggu Reviewer 2</option>' +
                '<option value="menunggu_admin">Menunggu Admin</option>' +
                '<option value="aktif">Disetujui</option>' +
                '<option value="ditolak">Ditolak</option>' +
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

    tabelRiwayat.set(hasil);
}

function loadRiwayat(){
    fetch(ROUTE.riwayat + '?periode=' + periodeAktif(), { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            dataRiwayatSemua = res.pesan === 'berhasil' ? res.data : [];
            tabelRiwayat.set(dataRiwayatSemua);
            sisipkanFilterRiwayat();
            isiOpsiKaryawanRiwayat(dataRiwayatSemua);
            terapkanFilterRiwayat();
        });
}

function muatSemua(){
    loadKaryawan();
    loadPersetujuan();
    loadPersetujuanTargetKpi();
    loadRekap();
    loadRiwayat();
    tutupPanelKaryawan();
}

document.addEventListener('DOMContentLoaded', muatSemua);
</script>
@endsection
