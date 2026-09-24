@extends('layouts.app')

@section('title', 'KPI Karyawan - PAK Laravel')

@section('page-title', 'KPI Karyawan Tahun ' . $periode)
@section('page-subtitle', 'Isi dan pantau capaian KPI individu Anda per kuartal.')
@section('page-actions')
    <a href="{{ route('dashboard') }}" class="btn-secondary btn-sm">Kembali ke Dashboard</a>
@endsection

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-md p-5">
    <div class="flex items-center gap-4">
        @if($user->foto)
        <img src="{{ asset('storage/fotoProfil/'.$user->foto) }}" alt="Foto profil {{ $user->nama }}" class="w-14 h-14 rounded-full object-cover shrink-0">
        @else
        <div class="employee-avatar-fallback shrink-0">{{ strtoupper(substr($user->nama, 0, 1)) }}</div>
        @endif
        <div class="min-w-0">
            <div class="flex items-baseline gap-2 flex-wrap">
                <h2 class="text-lg font-bold text-slate-900 truncate">{{ $user->nama }}</h2>
                <span class="text-sm text-slate-400">{{ $user->nik }}</span>
            </div>
            <p class="text-sm text-slate-500">{{ $user->jabatan ?? 'Belum diatur' }}, {{ $user->departemen ?? 'Belum diatur' }}</p>
        </div>
    </div>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-md mt-6">
    <div class="px-5 pt-5">
        <div class="flex items-center gap-2.5">
            <span class="font-semibold text-slate-900">Detail KPI</span>
            <span class="badge-success" id="badgeStatusKeseluruhan"></span>
        </div>
        <p class="text-sm text-slate-500 mt-1">Pastikan setiap KPI di bawah ini sesuai dengan target yang ditetapkan unit kerja Anda</p>
    </div>
    <div class="p-5" x-data="{ tab: 'kinerja' }">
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
                <div class="flex flex-wrap gap-x-6 gap-y-1 text-sm mb-3">
                    <span>Total Bobot : <strong class="text-slate-900 tabular-nums" id="totalBobot">0%</strong></span>
                    <span>Total Pencapaian : <strong class="text-slate-900 tabular-nums" id="totalPencapaian">0%</strong></span>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <div id="kontrolKpi" class="!mb-0 flex-1 min-w-0"></div>
                    <button type="button" class="btn-primary btn-sm shrink-0" onclick="bukaIsiKpi(null);">+ Tambah KPI Baru</button>
                </div>
                <div id="bodyKpi"></div>
                <div id="navKpi"></div>
            </div>
            <div x-show="tab === 'wajib'">
                <p class="text-sm text-slate-500 mb-4">KPI Wajib berlaku untuk seluruh karyawan. Setiap indikator menentukan apakah pencapaiannya berdampak pada reward (penghargaan), punishment (sanksi), atau keduanya.</p>
                <div id="bodyKpiWajib"></div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Lihat Detail -->
<div class="modal" id="modalDetail" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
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
<div class="modal" id="modalIsiKpi" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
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
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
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
                            <li class="px-2 py-1.5" @click.stop><input type="text" x-model="cari" data-pak-dropdown-cari placeholder="Cari nama..." class="form-input !py-1 !text-sm" @keydown.stop></li>
                            <template x-for="opt in opsiTersaring" :key="opt.value">
                                <li class="dropdown-option" :class="{ active: opt.value === value }" @click="pilih(opt.value)" x-text="opt.text"></li>
                            </template>
                        </ul>
                    </div>
                    <div>
                        <label class="form-label">Bobot (%)</label>
                        <input class="form-input" id="f_bobot" name="bobot" type="number" min="0" max="100" step="0.01" placeholder="Contoh: 25" required>
                    </div>
                </div>
                <div class="relative" x-data="pakDropdown('f_frekuensi')" @click.outside="open = false">
                    <label class="form-label">Frekuensi Penilaian</label>
                    <select class="sr-only" id="f_frekuensi" name="frekuensi" required>
                        <option value="Quarterly">Quarterly — Dinilai tiap kuartal (Q1-Q4)</option>
                        <option value="Yearly">Yearly — Dinilai 1x setahun (Q4 saja)</option>
                        <option value="Semesteran">Semesteran — Dinilai 2x setahun</option>
                        <option value="Monthly">Monthly — Dinilai tiap bulan</option>
                    </select>
                    <button type="button" class="form-select flex items-center justify-between" @click="toggle()">
                        <span x-text="label"></span>
                    </button>
                    <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                        <template x-for="opt in options" :key="opt.value">
                            <li class="dropdown-option" :class="{ active: opt.value === value }" @click="pilih(opt.value)" x-text="opt.text"></li>
                        </template>
                    </ul>
                    <p class="text-xs text-slate-400 mt-1">Mengubah ini bisa mengubah kuartal mana yang ditampilkan di progress bar.</p>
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
                        <li class="px-2 py-1.5" @click.stop><input type="text" x-model="cari" data-pak-dropdown-cari placeholder="Cari nama..." class="form-input !py-1 !text-sm" @keydown.stop></li>
                        <template x-for="opt in opsiTersaring" :key="opt.value">
                            <li class="dropdown-option" :class="{ active: opt.value === value }" @click="pilih(opt.value)" x-text="opt.text"></li>
                        </template>
                    </ul>
                </div>
                <div>
                    <label class="form-label">Formula Penilaian</label>
                    <textarea class="form-input" id="f_formula_penilaian" name="formula_penilaian" rows="2" placeholder="Cara menghitung capaian, mis. Rata-rata skor survei per kuartal"></textarea>
                </div>
                <div>
                    <label class="form-label">Kriteria Penilaian per Skor</label>
                    <p class="text-xs text-slate-500 mb-2">Rentang capaian untuk tiap skor 4-1, mis. "&ge;100%", "80-89%", "16 hari". Ditampilkan sbg acuan saat atasan menilai.</p>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        <div>
                            <label class="text-xs text-slate-500">Skor 4</label>
                            <input class="form-input" id="f_kriteria_skor_4" name="kriteria_skor_4" type="text" placeholder="mis. ≥100%">
                        </div>
                        <div>
                            <label class="text-xs text-slate-500">Skor 3</label>
                            <input class="form-input" id="f_kriteria_skor_3" name="kriteria_skor_3" type="text" placeholder="mis. 80-99%">
                        </div>
                        <div>
                            <label class="text-xs text-slate-500">Skor 2</label>
                            <input class="form-input" id="f_kriteria_skor_2" name="kriteria_skor_2" type="text" placeholder="mis. 60-79%">
                        </div>
                        <div>
                            <label class="text-xs text-slate-500">Skor 1</label>
                            <input class="form-input" id="f_kriteria_skor_1" name="kriteria_skor_1" type="text" placeholder="mis. <60%">
                        </div>
                    </div>
                </div>
            </div>
        </form>
        <div id="pesanIsiKpi" class="mt-4"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-success" onclick="simpanKpi(this);">Simpan</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Upload Capaian Kuartal -->
<div class="modal" id="modalUploadCapaian" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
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
            <div id="wadahPilihanBulan" class="hidden">
                <label class="form-label">Bulan (boleh pilih lebih dari 1, mis. submit beberapa bulan sekaligus)</label>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2" id="pilihanBulan"></div>
            </div>
            <div>
                <label class="form-label">Persentase Capaian</label>
                <p class="text-xs text-slate-500 mb-2">Masukkan angka progres pekerjaan Anda sejauh ini (0–100, boleh 2 angka di belakang koma).</p>
                <input class="form-input" id="persentase_capaian_input" type="number" min="0" max="100" step="0.01" placeholder="Misal: 76.03" oninput="isiPersentaseCapaian(this.value);">
                <input type="hidden" id="persentase_capaian" name="persentase_capaian" required>
                <input type="hidden" id="klaim_skor" name="klaim_skor" required>
            </div>
            <div>
                <label class="form-label">Dokumen Pendukung</label>
                <input class="form-input" id="dokumen_pendukung" type="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.xls,.xlsx" multiple onchange="tambahFileTerpilih(this.files); this.value='';">
                <small class="text-slate-500 text-xs">Format PDF/DOC/JPG/PNG/XLS, maksimum 5MB per file, maksimum 10 file. Bisa upload beberapa kali, file akan terkumpul di bawah.</small>
                <div id="daftarFileTerpilih" class="mt-2 space-y-1"></div>
            </div>
            <div>
                <label class="form-label">Penjelasan Evidence (opsional)</label>
                <textarea class="form-input" id="catatan_karyawan" name="catatan_karyawan" rows="2" placeholder="Jelaskan pekerjaan/hasil yang ditunjukkan oleh dokumen evidence di atas"></textarea>
                <p class="text-xs text-amber-600 mt-1.5 hidden" id="pengingatCapaianRendah">Capaian di bawah target — jelaskan kendalanya di sini supaya atasan paham konteksnya sebelum menilai.</p>
            </div>
        </form>
        <div class="w-full h-4 rounded-full bg-slate-200 overflow-hidden mt-3">
            <div class="progress-bar h-full bg-teal-600 transition-all" style="width:0%;"></div>
        </div>
        <div id="pesanUploadCapaian" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-success" onclick="uploadCapaian(this);">Kirim ke Atasan</button>
      </div>
    </div>
  </div>
</div>
<!-- Modal Konfirmasi Hapus -->
<div class="modal" id="modalHapus" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Konfirmasi Hapus</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-6 text-center">
        <!-- Ikon Peringatan Merah -->
        <div class="mx-auto flex items-center justify-center h-14 w-14 rounded-full bg-rose-100 mb-4">
            <svg class="h-7 w-7 text-rose-600" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
        </div>
        <p class="text-sm text-slate-500 mb-2">Apakah Anda yakin ingin menghapus KPI ini?</p>
        <p class="text-lg text-slate-900 font-bold mb-1" id="namaKpiYangAkanDihapus"></p>
        <p class="text-xs text-rose-500 mb-4">Data dan evidence yang dihapus tidak dapat dikembalikan.</p>
        
        <!-- Input Tersembunyi untuk menyimpan ID yang akan dihapus -->
        <input type="hidden" id="idKpiYangAkanDihapus">
        
        <!-- Tempat memunculkan pesan loading/error -->
        <div id="pesanHapusKpi"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4 !flex !justify-end gap-2">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-secondary !bg-rose-600 !text-white hover:!bg-rose-700 !border-0" id="btnProsesHapus" onclick="prosesHapusKpi(this);">Ya, Hapus KPI</button>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')

<style>
    /* Mengatur tombol di dalam grid aksi KPI agar rapi */
    [id^="aksi-kpi-"] > * {
        position: relative !important;
        display: flex !important;
        justify-content: center !important; /* Memaksa teks rata tengah */
        align-items: center !important;
        width: 100% !important; /* Memenuhi ruang grid */
        padding-left: 2rem !important; /* Memberi jarak agar teks tidak menabrak ikon */
        padding-right: 0.5rem !important;
    }
    
    /* Memaku ikon (svg atau i) agar diam di ujung kiri */
    [id^="aksi-kpi-"] > * > svg,
    [id^="aksi-kpi-"] > * > i {
        position: absolute !important;
        left: 0.75rem !important; /* Jarak ikon dari sisi kiri tombol */
    }
</style>
<script>
const PERIODE_AKTIF = {{ $periode }};
const CSRF_TOKEN = '{{ csrf_token() }}';
const ROUTE = {
    data: "{{ route('kpi.data') }}",
    store: "{{ route('kpi.store') }}",
    capaian: "{{ route('kpi.capaian.store') }}",
    showBase: "{{ url('/kpi-individu') }}",
    hapus: "{{ url('/kpi-individu/hapus') }}"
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
 * Rumus achievement/kontribusi DIISI angka aktual -- supaya user paham dari mana angka
 * itu muncul, bukan cuma template rumus generik. SINKRONKAN dengan
 * app/Services/KpiScoreCalculator.php (hitungAchievement/hitungKontribusi) kalau formula berubah.
 *
 * formulaPenilaian (kolom "Formulasi"/"Kriteria Penilaian" asli dari definisi KPI, mis. hasil
 * import Excel HR) ditampilkan DULUAN kalau ada -- itu rumus SPESIFIK milik KPI ini (mis. rumus
 * ROIC/WACC, threshold skor 4-1), beda dari rumus Achievement/Kontribusi di bawahnya yang
 * generik utk semua KPI (cuma dari rata-rata capaian kuartal).
 */
function renderRumusPerhitungan(idUnik, capaian, kuartalWajib, bobot, achievement, kontribusi, formulaPenilaian){
    var quarters = (kuartalWajib && kuartalWajib.length === 1) ? kuartalWajib : ['Q1','Q2','Q3','Q4'];
    var html = '<div class="hidden mt-2 pt-2 border-t border-slate-100 text-xs text-slate-600 space-y-2" id="rumus-'+idUnik+'">';

    if(formulaPenilaian){
        html += '<div><strong class="text-slate-700">Formula &amp; Kriteria Penilaian KPI ini</strong><br>' +
            '<span class="whitespace-pre-line">'+escapeHtml(formulaPenilaian)+'</span></div>';
    }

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
        var jumlah = terisi.reduce(function(sum, q){ return sum + parseFloat(capaian[q]); }, 0);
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

function renderBadgeTipeKpi(tipe){
    return '<span class="badge-secondary">'+(tipe || 'Belum diatur').toUpperCase()+'</span>';
}

const PETA_STATUS_APPROVAL = {
    menunggu_atasan: ['badge-warning', 'Menunggu Approval'],
    menunggu_atasan_2: ['badge-warning', 'Menunggu Approval'],
    menunggu_admin: ['badge-info', 'Menunggu Admin'],
    aktif: ['badge-success', 'Disetujui'],
    ditolak: ['badge-danger', 'Ditolak'],
    draft: ['badge-secondary', 'Draft'],
};

function renderBadgeStatusApproval(status){
    var b = PETA_STATUS_APPROVAL[status] || ['badge-secondary', status || '-'];
    return '<span class="'+b[0]+'">'+b[1]+'</span>';
}

/* Warna tepi kiri kartu KPI, mengikuti bahasa status yang sama dgn badge -- supaya
   status yang butuh tindakan (ditolak/menunggu) langsung terlihat tanpa baca teks. */
function warnaTepiKartu(status){
    if(status === 'ditolak') return 'border-l-rose-400';
    if(status === 'menunggu_atasan' || status === 'menunggu_atasan_2') return 'border-l-amber-400';
    if(status === 'menunggu_admin') return 'border-l-sky-400';
    return 'border-l-transparent';
}

/* Badge ringkasan status keseluruhan di header card -- dipilih dari status terburuk
   yang muncul di antara semua KPI (ditolak > menunggu > disetujui), supaya karyawan
   langsung tahu ada yang butuh tindakan tanpa scroll ke tiap kartu. */
function renderBadgeKeseluruhan(semuaKpi){
    var badge = document.getElementById('badgeStatusKeseluruhan');
    if(!badge) return;
    if(semuaKpi.length === 0){ badge.outerHTML = ''; return; }
    var prioritas = ['ditolak', 'menunggu_atasan', 'menunggu_atasan_2', 'menunggu_admin', 'draft', 'aktif'];
    var terburuk = prioritas.find(function(s){ return semuaKpi.some(function(k){ return k.status_approval === s; }); }) || 'aktif';
    var b = PETA_STATUS_APPROVAL[terburuk] || ['badge-secondary', terburuk];
    badge.className = b[0];
    badge.textContent = b[1];
}

/* Baris label/value gaya definition-list, dipakai modal Detail KPI (bukan <table>,
   biar konsisten dgn kartu/modal lain di app yg tidak pakai border tabel). */
function baris(label, valueHtml){
    return '<div class="flex flex-col sm:flex-row sm:items-baseline gap-0.5 sm:gap-3 py-2.5 border-b border-slate-100 last:border-0">' +
        '<div class="w-full sm:w-40 shrink-0 text-xs font-semibold text-slate-500 uppercase tracking-wide">'+label+'</div>' +
        '<div class="min-w-0 flex-1 text-sm text-slate-800">'+valueHtml+'</div>' +
    '</div>';
}

function seksiDetail(judul, isiHtml){
    return '<div class="mb-5 last:mb-0">' +
        '<div class="text-xs font-bold text-teal-700 uppercase tracking-wide mb-1.5">'+judul+'</div>' +
        '<div class="border border-slate-200 rounded-lg px-4">'+isiHtml+'</div>' +
    '</div>';
}

/* Ringkasan status penilaian capaian (rantai atasan->atasan->admin) di kartu KPI --
   ambil kuartal yang lagi "berjalan" (bukan belum_dinilai/disetujui) supaya karyawan
   langsung lihat progres terbaru tanpa buka detail dulu. */
/** Label kuartal utk ditampilkan -- "Q1-3" (kunci internal kuartal-bulan, KPI Monthly) jadi "Q1 (Mar)". */
function labelKunciPenilaian(kunci){
    var parts = kunci.split('-');
    if(parts.length === 1) return parts[0];
    return parts[0]+' ('+NAMA_BULAN[parseInt(parts[1], 10)]+')';
}

function renderStatusPenilaianRingkas(penilaian){
    if(!penilaian) return '';
    // Kunci objek `penilaian` bisa "Q1" (KPI biasa) ATAU "Q1-3" kuartal-bulan (KPI Monthly,
    // lihat kunciPenilaian() di backend) -- HARUS iterasi semua kunci yang ada, bukan
    // asumsikan cuma "Q1".."Q4", supaya status KPI Monthly tidak selalu kosong.
    var kunciSemua = Object.keys(penilaian);
    var kunciAktif = kunciSemua.find(function(kunci){
        var p = penilaian[kunci];
        return p && p.status_penilaian && p.status_penilaian !== 'belum_dinilai' && p.status_penilaian !== 'disetujui';
    });
    if(!kunciAktif){
        // Tidak ada yang sedang berjalan -- tampilkan kunci disetujui terakhir kalau ada.
        var disetujui = kunciSemua.slice().sort().reverse().find(function(kunci){ return penilaian[kunci] && penilaian[kunci].status_penilaian === 'disetujui'; });
        if(!disetujui) return '';
        var p2 = penilaian[disetujui];
        return '<div class="text-xs text-emerald-600 mt-1">'+labelKunciPenilaian(disetujui)+': '+escapeHtml(p2.status_penilaian_label)+'</div>';
    }
    var p = penilaian[kunciAktif];
    var warna = p.status_penilaian === 'dikembalikan' ? 'text-rose-600' : 'text-sky-600';
    return '<div class="text-xs '+warna+' mt-1">'+labelKunciPenilaian(kunciAktif)+': '+escapeHtml(p.status_penilaian_label)+'</div>';
}

function renderBadgeRewardPunishment(rp){
    var kelas = {'Reward':'badge-success','Punishment':'badge-danger','Reward & Punishment':'badge-warning'}[rp] || 'badge-secondary';
    return '<span class="'+kelas+' whitespace-nowrap">'+(rp || 'Belum diatur').toUpperCase()+'</span>';
}

/**
 * KPI Wajib TIDAK punya kolom reward/punishment tersendiri di skema -- disimpan sbg anotasi
 * "[Reward]"/"[Punishment]"/"[Reward/Punishment]" di akhir teks definisi (lihat
 * ImportKpiIndividuExcel.php). Regex sama persis dgn yg dipakai admin di
 * LaporanKpiIndividuController::kpiWajib(), supaya label yg tampil ke karyawan konsisten dgn
 * yg dilihat admin.
 */
function ekstrakRewardPunishment(definisi){
    var m = (definisi || '').match(/\[(Reward\/Punishment|Reward|Punishment)\]/);
    return m ? m[1].replace('/', ' & ') : null;
}

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

/** Pesan popup saat tombol Input Capaian diklik sebelum KPI-nya `aktif`. */
function pesanBelumBisaUploadEvidence(statusApproval){
    var peta = {
        menunggu_atasan: 'Target KPI ini masih dalam proses persetujuan, belum bisa diisi evidence-nya. Coba lagi setelah disetujui, ya. Kalau menurutmu ini kelamaan atau ada kendala, hubungi admin.',
        menunggu_atasan_2: 'Target KPI ini masih dalam proses persetujuan, belum bisa diisi evidence-nya. Coba lagi setelah disetujui, ya. Kalau menurutmu ini kelamaan atau ada kendala, hubungi admin.',
        menunggu_admin: 'Target KPI ini masih dalam proses persetujuan, belum bisa diisi evidence-nya. Coba lagi setelah disetujui, ya. Kalau menurutmu ini kelamaan atau ada kendala, hubungi admin.',
        ditolak: 'Target KPI ini ditolak dan perlu direvisi dulu sebelum bisa diisi evidence. Cek catatan penolakan di bagian Lihat Detail, lalu edit & ajukan ulang. Ada pertanyaan? Hubungi admin.',
        draft: 'KPI ini masih draft, belum diajukan ke atasan. Selesaikan pengajuannya dulu sebelum bisa diisi evidence.',
    };
    return peta[statusApproval] || 'KPI ini belum bisa diisi evidence saat ini. Hubungi admin kalau menurutmu ini keliru.';
}

function renderKartu(k, nomor){
    var kartu = document.createElement('div');
    kartu.className = 'border border-slate-200 rounded-lg p-4 mb-3 border-l-4 '+warnaTepiKartu(k.status_approval)+' hover:border-slate-300 transition';
    kartu.setAttribute('data-kpi-id', k.id);

    var statusInfo = '';
    if(k.status_approval === 'ditolak' && k.catatan_penolakan){
        statusInfo += '<div class="text-xs text-rose-600 mt-1">Catatan: '+escapeHtml(k.catatan_penolakan)+'</div>';
    }
    statusInfo += renderStatusPenilaianRingkas(k.penilaian);

    kartu.innerHTML =
        '<div class="flex flex-col sm:flex-row items-start justify-between gap-4">' +
            '<div class="min-w-0 flex-1">' +
                '<div class="flex flex-wrap items-center gap-2">' +
                    (nomor ? '<span class="text-slate-900 font-bold">'+nomor+'.</span>' : '') +
                    '<strong class="text-slate-900">'+escapeHtml(k.nama)+'</strong>' +
                    renderBadgeTipeKpi(k.tipe_kpi) +
                    renderBadgeStatusApproval(k.status_approval) +
                '</div>' +
                (k.sub ? '<div class="text-sm text-muted mt-0.5">Sub : '+escapeHtml(k.sub)+'</div>' : '') +
                '<div class="text-sm text-muted mt-0.5">Target : '+escapeHtml(k.target || 'Belum diatur')+' &middot; Bobot : '+(parseFloat(k.bobot) > 0 ? parseFloat(k.bobot).toFixed(0)+'%' : 'Belum ditentukan')+'</div>' +
                statusInfo +
            '</div>' +
            '<div class="grid grid-cols-2 gap-2 shrink-0 sm:mt-0 mt-3" id="aksi-kpi-'+k.id+'"></div>' +
        '</div>' +
        '<div class="mt-3">'+renderAvgLabel(k.achievement) + renderProgressBar(k.capaian, k.kuartal_wajib)+'</div>' +
        '<div class="mt-2 text-xs text-teal-700 cursor-pointer inline-flex items-center gap-1" onclick="toggleRumus(\'kartu-'+k.id+'\');">' +
            '<span class="text-slate-400 transition-transform inline-block" id="panah-rumus-kartu-'+k.id+'">&#9656;</span> Lihat rumus lengkap' +
        '</div>' +
        renderRumusPerhitungan('kartu-'+k.id, k.capaian, k.kuartal_wajib, k.bobot, k.achievement, k.kontribusi, k.formula_penilaian);

    var aksi = kartu.querySelector('#aksi-kpi-'+k.id);
    var kpiAktif = k.status_approval === 'aktif';
    var tombolHapus = pakTombolIkon('trash', 'Hapus KPI', function(){ hapusKpi(k.id, k.nama); }, 'Hapus');
    var tombolUpload = kpiAktif
        ? pakTombolIkon('upload', 'Input Capaian', function(){ bukaUploadCapaian(k.id, k.frekuensi); }, 'Upload Evidence')
        : pakTombolIkon('upload', 'Belum Bisa Upload Evidence', function(){ pakInfo('Belum Bisa Upload Evidence', pesanBelumBisaUploadEvidence(k.status_approval)); }, 'Upload Evidence');
    if(!kpiAktif){
        tombolUpload.classList.add('!opacity-40', 'cursor-not-allowed');
    }
    aksi.append(
        pakTombolIkon('lihat', 'Lihat Detail', function(){ lihatDetail(k.id); }, 'Lihat'),
        pakTombolIkon('edit', 'Edit KPI (akan dinilai ulang)', function(){ bukaIsiKpi(k); }, 'Edit'),
        pakTombolIkon('hapus', 'Hapus KPI ini', function(){ hapusKpi(k.id, k.nama); }, 'Hapus'),
        tombolUpload
    );

    return kartu;
}

/**
 * KPI Wajib adalah indikator tetap yang sama utk semua karyawan (bukan diisi/diedit/diupload
 * bukti sendiri spt KPI biasa, tidak punya target/bobot/capaian kuartal individual) -- kartu
 * terpisah dari renderKartu() supaya cuma menampilkan info yang benar-benar relevan: nama,
 * tipe, badge Reward/Punishment, definisi. Badge status approval juga tidak ditampilkan --
 * KPI Wajib tidak melalui alur approval spt KPI biasa, jadi "Disetujui" tidak informatif di sini.
 */
function renderKartuWajib(k){
    var kartu = document.createElement('div');
    kartu.className = 'border border-slate-200 rounded-lg p-4 mb-3 flex items-start gap-4';
    kartu.setAttribute('data-kpi-id', k.id);

    var rp = ekstrakRewardPunishment(k.definisi);
    var kelasIkon = rp === 'Punishment' ? 'bg-rose-50 text-rose-600' : (rp === 'Reward' ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600');

    kartu.innerHTML =
        '<span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg '+kelasIkon+'">'+pakIcon(LucideIcons.ShieldCheck, 20)+'</span>' +
        '<div class="min-w-0 flex-1">' +
            '<div class="flex flex-wrap items-center gap-2">' +
                '<strong class="text-slate-900">'+escapeHtml(k.nama)+'</strong>' +
                renderBadgeTipeKpi(k.tipe_kpi) +
                renderBadgeRewardPunishment(rp) +
            '</div>' +
            (k.definisi ? '<p class="text-sm text-muted mt-1">'+escapeHtml(k.definisi.replace(/\s*\[[^\]]*\]/g, ''))+'</p>' : '') +
        '</div>';

    return kartu;
}

const tabelKpi = pakTabel({
    body: 'bodyKpi',
    kontrol: 'kontrolKpi',
    navigasi: 'navKpi',
    kosongBaris: function(pesan){ return '<p class="text-center text-muted py-6">'+pesan+'</p>'; },
    kosong: 'Belum ada data KPI',
    baris: function(item, i){ return renderKartu(item, i + 1); },
});

/* Tab "Target Wajib" -- kartu yang sama dengan Target Kinerja, difilter sub='KPI Wajib'
   dari data yang sama (bukan sumber terpisah), supaya selalu konsisten satu sama lain. */
function renderKpiWajib(semuaKpi){
    var body = document.getElementById('bodyKpiWajib');
    body.innerHTML = '';
    var wajib = semuaKpi.filter(function(k){ return k.sub === 'KPI Wajib'; });
    if(wajib.length === 0){
        body.innerHTML = '<p class="text-center text-muted py-6">Belum ada data KPI Wajib</p>';
        return;
    }
    wajib.forEach(function(k){ body.appendChild(renderKartuWajib(k)); });
}

function loadKpiIndividu(){
    fetch(ROUTE.data + '?periode=' + PERIODE_AKTIF, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.pesan === 'berhasil'){
                tabelKpi.set(res.data.filter(function(k){ return k.sub !== 'KPI Wajib'; }));
                renderKpiWajib(res.data);
                renderBadgeKeseluruhan(res.data);
                // Total tetap dari respons server (seluruh data), BUKAN dihitung dari
                // baris yang tampil -- ini total capaian setahun, bukan subtotal halaman.
                document.getElementById('totalBobot').textContent = parseFloat(res.total_bobot).toFixed(2)+'%';
                document.getElementById('totalPencapaian').textContent = parseFloat(res.total_pencapaian).toFixed(2)+'%';
            }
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

            var ringkasan = baris('Status Approval', renderBadgeStatusApproval(res.status_approval));
            if(res.status_approval === 'ditolak' && res.catatan_penolakan){
                ringkasan += baris('Catatan Penolakan', '<span class="text-rose-600">'+escapeHtml(res.catatan_penolakan)+'</span>');
            }

            var infoDasar =
                baris('Nama', escapeHtml(k.nama)) +
                baris('Sub', escapeHtml(k.sub||'Belum diatur')) +
                baris('Tipe KPI', renderBadgeTipeKpi(k.tipe_kpi)) +
                baris('Target', escapeHtml(k.target||'Belum diatur')) +
                baris('Bobot', parseFloat(k.bobot) > 0 ? parseFloat(k.bobot).toFixed(2)+'%' : 'Belum ditentukan') +
                baris('Polaritas', k.polaritas) +
                baris('Tipe Cascade', k.tipe_cascade) +
                baris('Tipe Target Bulanan', k.tipe_target_bulanan) +
                baris('Frekuensi', k.frekuensi);

            var formula =
                baris('Definisi', escapeHtml(k.definisi||'Belum diisi')) +
                baris('Tujuan KPI', escapeHtml(k.tujuan_kpi||'Belum diisi')) +
                baris('Tipe Validitas', k.tipe_validitas) +
                baris('Formula Penilaian', escapeHtml(k.formula_penilaian||'Belum diisi'));

            // Kunci "Q1".."Q4" (KPI biasa) ATAU "Q1-3" kuartal-bulan (KPI Monthly) -- iterasi
            // semua kunci yang ADA di respons, jangan asumsikan cuma 4 kuartal (bug lama:
            // status KPI Monthly tidak pernah tampil krn loop cuma cek 'Q1'..'Q4' polos).
            var kunciTerurut = Object.keys(res.penilaian || {}).sort();

            var statusKuartalHtml = '';
            kunciTerurut.forEach(function(kunci){
                var p = res.penilaian[kunci];
                if(!p || !p.status_penilaian || p.status_penilaian === 'belum_dinilai') return;
                var bisaEdit = ['menunggu_atasan_1', 'dikembalikan'].indexOf(p.status_penilaian) !== -1;
                statusKuartalHtml += '<div class="mb-1 flex items-center justify-between gap-2">';
                statusKuartalHtml += '<span><strong>'+labelKunciPenilaian(kunci)+':</strong> '+escapeHtml(p.status_penilaian_label);
                if(p.catatan_pengembalian){ statusKuartalHtml += ' — <span class="text-rose-600">'+escapeHtml(p.catatan_pengembalian)+'</span>'; }
                statusKuartalHtml += '</span>';
                if(bisaEdit){
                    statusKuartalHtml += '<button type="button" class="text-teal-700 hover:underline text-xs shrink-0" onclick="bukaUploadCapaian('+k.id+', \''+k.frekuensi+'\', \''+kunci.split('-')[0]+'\', '+(p.bulan||'null')+');">Edit</button>';
                }
                statusKuartalHtml += '</div>';
            });
            if(!statusKuartalHtml){ statusKuartalHtml = '<span class="text-slate-400">Belum ada penilaian berjalan</span>'; }

            var dokumenHtml = '';
            kunciTerurut.forEach(function(kunci){
                var files = res.dokumen[kunci] && res.dokumen[kunci].files ? res.dokumen[kunci].files : [];
                files.forEach(function(nama, i){
                    dokumenHtml += '<a href="/storage/fileKpiIndividu/'+nama+'" target="_blank" class="block text-teal-700 hover:underline">'+labelKunciPenilaian(kunci)+' — file '+(i+1)+'</a>';
                });
            });
            if(!dokumenHtml){ dokumenHtml = '<span class="text-slate-400">Belum ada dokumen diunggah</span>'; }

            var pemicuRumus =
                '<div class="text-xs text-teal-700 cursor-pointer inline-flex items-center gap-1" onclick="toggleRumus(\'detail-'+k.id+'\');">' +
                    '<span class="text-slate-400 transition-transform inline-block" id="panah-rumus-detail-'+k.id+'">&#9656;</span> Lihat rumus lengkap' +
                '</div>' +
                renderRumusPerhitungan('detail-'+k.id, res.capaian, res.kuartal_wajib, k.bobot, res.achievement, res.kontribusi, k.formula_penilaian);

            var progress =
                baris('Progress Q1-Q4', renderAvgLabel(res.achievement)+renderProgressBar(res.capaian, res.kuartal_wajib)+pemicuRumus) +
                baris('Kontribusi ke Total', parseFloat(res.kontribusi).toFixed(2)+'%') +
                baris('Status Penilaian per Kuartal', statusKuartalHtml) +
                baris('Dokumen Pendukung', dokumenHtml);

            var html =
                seksiDetail('Ringkasan Status', ringkasan) +
                seksiDetail('Informasi Dasar', infoDasar) +
                seksiDetail('Formula Penilaian', formula) +
                seksiDetail('Progress & Dokumen', progress);

            document.getElementById('isiModalDetail').innerHTML = html;
        });
}

function bukaIsiKpi(k){
    document.getElementById('pesanIsiKpi').innerHTML = '';
    document.getElementById('formIsiKpi').reset();
    pakDropdownSync('f_tipe_kpi');
    pakDropdownSync('f_tipe_validitas');
    pakDropdownSync('f_frekuensi');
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
                    document.getElementById('f_frekuensi').value = res.kpi.frekuensi || 'Quarterly';
                    pakDropdownSync('f_frekuensi');
                    document.getElementById('f_formula_penilaian').value = res.kpi.formula_penilaian || '';
                    document.getElementById('f_kriteria_skor_4').value = res.kpi.kriteria_skor_4 || '';
                    document.getElementById('f_kriteria_skor_3').value = res.kpi.kriteria_skor_3 || '';
                    document.getElementById('f_kriteria_skor_2').value = res.kpi.kriteria_skor_2 || '';
                    document.getElementById('f_kriteria_skor_1').value = res.kpi.kriteria_skor_1 || '';
                }
            });
    }else{
        document.getElementById('kpi_id').value = '';
        document.getElementById('f_frekuensi').value = 'Quarterly';
        pakDropdownSync('f_frekuensi');
    }
    pakModalOpen('modalIsiKpi');
}

function simpanKpi(btnEl){
    kosongkanPesan('pesanIsiKpi');
    var body = new URLSearchParams();
    body.append('id', document.getElementById('kpi_id').value);
    body.append('nama', document.getElementById('f_nama').value);
    body.append('definisi', document.getElementById('f_definisi').value);
    body.append('tujuan_kpi', document.getElementById('f_tujuan_kpi').value);
    body.append('tipe_kpi', document.getElementById('f_tipe_kpi').value);
    body.append('bobot', document.getElementById('f_bobot').value);
    body.append('tipe_validitas', document.getElementById('f_tipe_validitas').value);
    body.append('frekuensi', document.getElementById('f_frekuensi').value);
    body.append('formula_penilaian', document.getElementById('f_formula_penilaian').value);
    body.append('kriteria_skor_4', document.getElementById('f_kriteria_skor_4').value);
    body.append('kriteria_skor_3', document.getElementById('f_kriteria_skor_3').value);
    body.append('kriteria_skor_2', document.getElementById('f_kriteria_skor_2').value);
    body.append('kriteria_skor_1', document.getElementById('f_kriteria_skor_1').value);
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
        },
        undefined,
        btnEl
    );
}

// Fungsi 1: Memicu modal tampil saat tombol ikon Hapus diklik
function hapusKpi(id, namaKpi) {
    // Isi data ke dalam elemen di dalam modal
    document.getElementById('idKpiYangAkanDihapus').value = id;
    document.getElementById('namaKpiYangAkanDihapus').textContent = namaKpi;
    document.getElementById('pesanHapusKpi').innerHTML = ''; 
    
    // Reset teks tombol hapus (berjaga-jaga setelah loading)
    var btn = document.getElementById('btnProsesHapus');
    btn.disabled = false;
    btn.innerHTML = 'Ya, Hapus KPI';

    // Buka modal custom Anda
    pakModalOpen('modalHapus');
}

// Fungsi 2: Proses fetch ke server saat tombol "Ya, Hapus KPI" ditekan di dalam modal
function prosesHapusKpi(btnEl) {
    var id = document.getElementById('idKpiYangAkanDihapus').value;

    btnEl.disabled = true;
    btnEl.innerHTML = '<span class="animate-pulse">Menghapus...</span>';
    document.getElementById('pesanHapusKpi').innerHTML = '';

    fetch(ROUTE.showBase + '/' + id, {
        method: 'DELETE', // Langsung gunakan method DELETE
        headers: { 
            'X-CSRF-TOKEN': CSRF_TOKEN, 
            'Accept': 'application/json',
            'Content-Type': 'application/json' // Tambahkan ini
        }
    })
    .then(async (r) => {
        // Tangkap jika terjadi 404 atau 500 dari server
        if (!r.ok) {
            throw new Error('Error ' + r.status);
        }
        return r.json();
    })
    .then(res => {
        if (res.pesan === 'berhasil') {
            document.getElementById('pesanHapusKpi').innerHTML = '<div class="text-emerald-600 text-sm font-semibold p-2 bg-emerald-50 rounded">KPI berhasil dihapus!</div>';
            setTimeout(function() {
                pakModalClose('modalHapus');
                loadKpiIndividu(); 
            }, 1000);
        } else {
            btnEl.disabled = false;
            btnEl.innerHTML = 'Ya, Hapus KPI';
            document.getElementById('pesanHapusKpi').innerHTML = '<div class="text-rose-600 text-sm p-2 bg-rose-50 rounded">Gagal menghapus: ' + (res.error || 'Terjadi kesalahan.') + '</div>';
        }
    })
    .catch(err => {
        btnEl.disabled = false;
        btnEl.innerHTML = 'Ya, Hapus KPI';
        document.getElementById('pesanHapusKpi').innerHTML = '<div class="text-rose-600 text-sm p-2 bg-rose-50 rounded">Data tidak ditemukan atau Server Error. Coba refresh halaman.</div>';
    });
}

// klaim_skor tetap wajib integer 1-4 di backend (dipakai atasan utk banding klaim vs skor final),
// jadi diturunkan otomatis dari angka persentase yang diketik karyawan.
function bucketDariPersentase(persen){
    if(persen <= 25) return 1;
    if(persen <= 50) return 2;
    if(persen <= 75) return 3;
    return 4;
}

function isiPersentaseCapaian(nilai){
    var persen = parseFloat(nilai);
    var pengingat = document.getElementById('pengingatCapaianRendah');
    if(isNaN(persen) || persen < 0 || persen > 100){
        document.getElementById('persentase_capaian').value = '';
        document.getElementById('klaim_skor').value = '';
        pengingat.classList.add('hidden');
        return;
    }
    document.getElementById('persentase_capaian').value = persen;
    document.getElementById('klaim_skor').value = bucketDariPersentase(persen);
    // Ambang sama dgn warna merah progress bar (lihat warnaSegmenJs) -- konsisten satu definisi
    // "capaian rendah" di seluruh halaman, bukan angka baru yang cuma dipakai di sini.
    pengingat.classList.toggle('hidden', persen >= 40);
}

// Keranjang file evidence -- diisi tiap kali user buka dialog "Choose Files" (bisa berkali-kali,
// satu file per klik atau beberapa sekaligus via Ctrl+klik), TIDAK saling mengganti spt <input type=file>
// polos. Reset ke [] cuma saat modal upload dibuka ulang (lihat bukaUploadCapaian()).
var fileTerpilih = [];

function tambahFileTerpilih(fileList){
    Array.from(fileList).forEach(function(f){ fileTerpilih.push(f); });
    renderDaftarFileTerpilih();
}

function hapusFileTerpilih(idx){
    fileTerpilih.splice(idx, 1);
    renderDaftarFileTerpilih();
}

function renderDaftarFileTerpilih(){
    var wadah = document.getElementById('daftarFileTerpilih');
    if(fileTerpilih.length === 0){
        wadah.innerHTML = '';
        return;
    }
    var lebih = fileTerpilih.length > 10;
    wadah.innerHTML =
        (lebih ? '<div class="text-rose-600 text-xs mb-1">Maksimum 10 file, ada '+fileTerpilih.length+'. Hapus beberapa dulu.</div>' : '') +
        fileTerpilih.map(function(f, idx){
            return '<div class="flex items-center justify-between gap-2 text-xs bg-slate-50 border border-slate-200 rounded-md px-2 py-1.5">' +
                '<span class="truncate">'+escapeHtml(f.name)+'</span>' +
                '<button type="button" class="text-slate-400 hover:text-rose-600 shrink-0 leading-none text-base" title="Hapus file ini" onclick="hapusFileTerpilih('+idx+');">&times;</button>' +
                '</div>';
        }).join('');
}

const BULAN_PER_KUARTAL = { Q1: [1,2,3], Q2: [4,5,6], Q3: [7,8,9], Q4: [10,11,12] };
const NAMA_BULAN = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

function renderPilihanBulan(){
    var kuartal = document.getElementById('upload_kuartal').value;
    var wadah = document.getElementById('pilihanBulan');
    wadah.innerHTML = '';
    BULAN_PER_KUARTAL[kuartal].forEach(function(b){
        var label = document.createElement('label');
        label.className = 'flex items-center gap-1.5 text-sm border border-slate-200 rounded-md px-2 py-1.5 cursor-pointer';
        label.innerHTML = '<input type="checkbox" value="'+b+'" class="chk-bulan"> '+NAMA_BULAN[b];
        wadah.appendChild(label);
    });
}

/**
 * kuartalEdit/bulanEdit diisi hanya saat dibuka dari tombol "Edit" riwayat (lihatDetail())
 * -- pre-fill form dgn capaian yang sudah ada supaya karyawan lihat isian lamanya, bukan
 * form kosong. Backend tetap updateOrCreate by (kpi, kuartal, tahun, bulan) spt biasa,
 * jadi submit ulang di sini otomatis MENGGANTI baris yang sama, bukan bikin baris baru.
 */
function bukaUploadCapaian(kpiId, frekuensi, kuartalEdit, bulanEdit){
    document.getElementById('formUploadCapaian').reset();
    pakDropdownSync('upload_kuartal');
    document.getElementById('pesanUploadCapaian').innerHTML = '';
    fileTerpilih = [];
    document.getElementById('daftarFileTerpilih').innerHTML = '';
    document.querySelector('#modalUploadCapaian .progress-bar').style.width = '0%';
    document.getElementById('upload_kpi_id').value = kpiId;
    document.getElementById('upload_kpi_id').dataset.frekuensi = frekuensi || '';
    document.getElementById('klaim_skor').value = '';
    document.getElementById('persentase_capaian').value = '';
    document.getElementById('persentase_capaian_input').value = '';
    document.getElementById('catatan_karyawan').value = '';
    document.getElementById('pengingatCapaianRendah').classList.add('hidden');

    if(kuartalEdit){
        document.getElementById('upload_kuartal').value = kuartalEdit;
    }
    pakDropdownSync('upload_kuartal');

    var wadahBulan = document.getElementById('wadahPilihanBulan');
    if(frekuensi === 'Monthly'){
        wadahBulan.classList.remove('hidden');
        renderPilihanBulan();
        if(bulanEdit){
            var chk = document.querySelector('.chk-bulan[value="'+bulanEdit+'"]');
            if(chk) chk.checked = true;
        }
    } else {
        wadahBulan.classList.add('hidden');
    }

    if(kuartalEdit){
        muatCapaianUntukEdit(kpiId, kuartalEdit, bulanEdit);
    }

    pakModalOpen('modalUploadCapaian');
}

/** Isi ulang persentase & catatan dari capaian yang sudah tersimpan, saat form dibuka via "Edit". */
function muatCapaianUntukEdit(kpiId, kuartal, bulan){
    fetch(ROUTE.showBase + '/' + kpiId + '?periode=' + PERIODE_AKTIF, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.pesan !== 'berhasil') return;
            var kunci = bulan ? (kuartal+'-'+bulan) : kuartal;
            var p = res.penilaian && res.penilaian[kunci];
            if(!p) return;
            if(p.persentase_capaian !== null && p.persentase_capaian !== undefined){
                document.getElementById('persentase_capaian_input').value = p.persentase_capaian;
                isiPersentaseCapaian(p.persentase_capaian);
            }
            if(p.catatan_karyawan){
                document.getElementById('catatan_karyawan').value = p.catatan_karyawan;
            }
        });
}

/** Kirim 1 request upload ke server -- dipanggil sekali (non-Monthly) atau berkali-kali berurutan per bulan yang dicentang (Monthly). */
function kirimSatuCapaian(bulan){
    return new Promise(function(resolve, reject){
        var formData = new FormData();
        formData.append('kpi_individu_id', document.getElementById('upload_kpi_id').value);
        formData.append('kuartal', document.getElementById('upload_kuartal').value);
        if(bulan){ formData.append('bulan', bulan); }
        formData.append('tahun', PERIODE_AKTIF);
        formData.append('persentase_capaian', document.getElementById('persentase_capaian').value);
        formData.append('klaim_skor', document.getElementById('klaim_skor').value);
        formData.append('catatan_karyawan', document.getElementById('catatan_karyawan').value);
        fileTerpilih.forEach(function(file){
            formData.append('dokumen_pendukung[]', file);
        });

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
            if(errMsg){ reject(errMsg); return; }
            resolve();
        };
        xhr.onerror = function(){ reject('Tidak dapat terhubung ke server, silakan coba lagi.'); };
        xhr.send(formData);
    });
}

function uploadCapaian(btnEl){
    kosongkanPesan('pesanUploadCapaian');
    if(!document.getElementById('klaim_skor').value){
        tampilkanError('pesanUploadCapaian', 'Isi Persentase Capaian dulu, ya.');
        return;
    }
    if(fileTerpilih.length === 0){
        tampilkanError('pesanUploadCapaian', 'Upload minimal 1 dokumen pendukung dulu, ya.');
        return;
    }
    if(fileTerpilih.length > 10){
        tampilkanError('pesanUploadCapaian', 'Maksimum 10 file dokumen pendukung.');
        return;
    }

    var isMonthly = document.getElementById('upload_kpi_id').dataset.frekuensi === 'Monthly';
    var bulanTerpilih = isMonthly
        ? Array.from(document.querySelectorAll('.chk-bulan:checked')).map(function(c){ return c.value; })
        : [null];

    if(isMonthly && bulanTerpilih.length === 0){
        tampilkanError('pesanUploadCapaian', 'Pilih minimal 1 bulan.');
        return;
    }

    if(btnEl) btnEl.disabled = true;

    // Kirim berurutan (bukan paralel) -- lebih sederhana untuk lapor progress & error per bulan.
    bulanTerpilih.reduce(function(rantai, bulan){
        return rantai.then(function(){ return kirimSatuCapaian(bulan); });
    }, Promise.resolve())
        .then(function(){
            tampilkanSukses('pesanUploadCapaian', 'Capaian berhasil disimpan.');
            loadKpiIndividu();
            setTimeout(function(){ pakModalClose('modalUploadCapaian'); }, 800);
        })
        .catch(function(errMsg){
            tampilkanError('pesanUploadCapaian', errMsg);
            loadKpiIndividu();
        })
        .finally(function(){
            if(btnEl) btnEl.disabled = false;
        });
}

document.addEventListener('DOMContentLoaded', function(){
    loadKpiIndividu();
    document.getElementById('upload_kuartal').addEventListener('change', function(){
        if(document.getElementById('upload_kpi_id').dataset.frekuensi === 'Monthly'){
            renderPilihanBulan();
        }
    });
});
</script>
@endsection