@extends('layouts.app')

@section('title', 'KPI Karyawan - PAK Laravel')

@section('page-title', 'KPI Karyawan Tahun ' . $periode)
@section('page-subtitle', 'Isi dan pantau capaian KPI individu Anda per triwulan.')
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
        <p class="text-sm font-semibold text-slate-900 mt-2" id="ringkasanApproval"></p>
        <p class="text-sm text-slate-500 mt-1">Pastikan setiap KPI di bawah ini sesuai dengan target yang ditetapkan unit kerja Anda</p>
    </div>
    <div class="p-5" x-data="{ tab: 'kinerja' }">
        <ul class="flex flex-wrap gap-2 mb-4" role="tablist">
            <li class="nav-item">
                <a href="#" @click.prevent="tab = 'kinerja'"
                   :class="tab === 'kinerja' ? 'bg-teal-600 text-white border-teal-600 shadow-md' : 'bg-teal-50 text-teal-800 border-teal-200 hover:bg-teal-100'"
                   class="inline-block px-6 py-2.5 text-base font-semibold border-2 rounded-lg cursor-pointer transition">Target Kinerja</a>
            </li>
            <li class="nav-item">
                <a href="#" @click.prevent="tab = 'wajib'"
                   :class="tab === 'wajib' ? 'bg-teal-600 text-white border-teal-600 shadow-md' : 'bg-teal-50 text-teal-800 border-teal-200 hover:bg-teal-100'"
                   class="inline-block px-6 py-2.5 text-base font-semibold border-2 rounded-lg cursor-pointer transition">Target Wajib</a>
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
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <button type="button" class="btn-secondary btn-sm shrink-0" id="tombolBukaImpor" onclick="bukaImporExcel();"><span id="ikonImporExcel" aria-hidden="true"></span><span>Impor dari Excel</span></button>
                        <button type="button" class="btn-primary btn-sm shrink-0" onclick="bukaIsiKpi(null);">+ Tambah KPI Baru</button>
                    </div>
                </div>
                <div id="pesanImporHalaman" class="mb-3 hidden"></div>
                <div id="bodyKpi"></div>
                <div id="navKpi"></div>
                <div id="pesanKirim" class="mt-3"></div>
                <div id="panelKirim"></div>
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
        <div id="pesanIsiKpiCatatan" class="mb-3"></div>
        <form id="formIsiKpi">
            @include('kpi._form-kpi')
        </form>
        <div id="pesanIsiKpi" class="mt-4"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-success" id="tombolSimpanKpi" onclick="simpanKpi(this);">Simpan</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Impor KPI dari Excel -->
<div class="modal" id="modalImporExcel" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog modal-lg">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Impor KPI dari Excel</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5 space-y-4" style="max-height:calc(100vh - 220px);overflow-y:auto;">
        <p class="text-sm text-slate-600">Unggah file formulir KPI Individu Anda (.xlsx). Sistem hanya membaca sheet dengan NIK Anda.</p>
        <div>
            <label class="form-label" for="fileImporExcel">File Formulir KPI (.xlsx)</label>
            <div class="flex flex-col sm:flex-row gap-2">
                <input class="form-input flex-1 min-w-0" id="fileImporExcel" type="file" accept=".xlsx" onchange="resetPratinjauImpor();">
                <button type="button" class="btn-primary shrink-0" id="tombolPeriksaImpor" onclick="periksaFileImpor(this);">Periksa File</button>
            </div>
            <small class="text-slate-500 text-xs">Format .xlsx, maksimum 2 MB.</small>
        </div>
        <div id="pesanImporExcel"></div>
        <div id="hasilPratinjauImpor" class="hidden space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 rounded-lg bg-slate-50 border border-slate-200 p-3 text-sm">
                <div>
                    <div class="text-xs text-slate-500">Periode</div>
                    <div class="font-semibold text-slate-900 tabular-nums" id="imporPeriode">-</div>
                </div>
                <div>
                    <div class="text-xs text-slate-500">Jumlah KPI</div>
                    <div class="font-semibold text-slate-900 tabular-nums" id="imporJumlahKpi">-</div>
                </div>
                <div>
                    <div class="text-xs text-slate-500">Total Bobot</div>
                    <div class="font-semibold text-slate-900 tabular-nums" id="imporTotalBobot">-</div>
                </div>
            </div>
            <div id="imporWarningBox" class="hidden rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"></div>
            <div class="overflow-x-auto rounded-lg border border-slate-200 max-h-72 overflow-y-auto">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th class="w-12">No</th>
                            <th>Nama KPI</th>
                            <th>Sub</th>
                            <th class="text-right">Bobot</th>
                            <th>Frekuensi</th>
                        </tr>
                    </thead>
                    <tbody id="bodyPratinjauImpor"></tbody>
                </table>
            </div>
        </div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-success hidden" id="tombolAjukanImpor" onclick="ajukanImporExcel(this);">Ajukan ke Atasan</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Upload Capaian Triwulan -->
<div class="modal" id="modalUploadCapaian" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Upload Capaian Triwulan</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <form id="formUploadCapaian" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" id="upload_kpi_id" name="kpi_individu_id" value="">
            <div id="catatanRevisi" class="text-sm text-rose-600"></div>
            <div class="relative" x-data="pakDropdown('upload_kuartal')" @click.outside="open = false">
                <label class="form-label">Triwulan</label>
                <select class="sr-only" id="upload_kuartal" name="kuartal">
                    <option value="Q1">TW 1</option>
                    <option value="Q2">TW 2</option>
                    <option value="Q3">TW 3</option>
                    <option value="Q4">{{ \App\Models\Setting::hanyaQ4() ? 'Tahunan' : 'TW 4' }}</option>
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
            <p id="hintSetahun" class="hidden text-xs text-slate-500 -mt-2">Isi target dan realisasi setahun penuh (Januari&ndash;Desember).</p>
            <div id="wadahPilihanBulan" class="hidden">
                <label class="form-label">Bulan (boleh pilih lebih dari 1, mis. submit beberapa bulan sekaligus)</label>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2" id="pilihanBulan"></div>
            </div>
            <div id="blokRealisasiCapaian" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label class="form-label" id="labelTargetInput" for="target_angka_input">Target triwulan ini</label>
                        <div class="flex items-center gap-2">
                            <input class="form-input flex-1 min-w-0" id="target_angka_input" type="text" inputmode="decimal" autocomplete="off" placeholder="Misal: 4" oninput="rapikanAngka(this); hitungPreviewRealisasi();">
                            <span class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm text-slate-600 shrink-0" data-satuan-suffix>%</span>
                        </div>
                        <p class="text-xs text-slate-500 mt-1" id="hintTargetAsli"></p>
                    </div>
                    <div>
                        <label class="form-label">Satuan</label>
                        <div class="relative" id="wadahSatuan" x-data="pakDropdown('satuan_pilihan')" @click.outside="open = false">
                            <select class="sr-only" id="satuan_pilihan" onchange="pilihSatuan();"></select>
                            <button type="button" class="form-select flex items-center justify-between" @click="toggle()">
                                <span x-text="label || 'Pilih satuan'"></span>
                            </button>
                            <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                                <template x-for="opt in options" :key="opt.value">
                                    <li class="dropdown-option" :class="{ active: opt.value === value }" @click="pilih(opt.value)" x-text="opt.text"></li>
                                </template>
                            </ul>
                        </div>
                        <p id="hintSatuan" class="hidden text-xs text-slate-500 mt-1">Mengikuti satuan triwulan sebelumnya.</p>
                        <input class="form-input mt-2 hidden" id="satuan_realisasi_input" type="text" maxlength="30" aria-label="Satuan lainnya" placeholder="Ketik satuan" oninput="perbaruiSatuanModal();">
                    </div>
                </div>
                <div>
                    <label class="form-label" id="labelRealisasiInput" for="realisasi_input">Realisasi triwulan ini</label>
                    <div class="flex items-center gap-2">
                        <input class="form-input flex-1 min-w-0" id="realisasi_input" type="text" inputmode="decimal" autocomplete="off" placeholder="Misal: 2" oninput="rapikanAngka(this); hitungPreviewRealisasi();">
                        <span class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm text-slate-600 shrink-0" data-satuan-suffix>%</span>
                    </div>
                </div>
                <div class="rounded-lg bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-sm text-slate-700" id="hasilCapaianOtomatis">
                    Isi target dan realisasi untuk melihat capaian otomatis.
                </div>
            </div>
            <div id="blokPersentaseManual" class="hidden">
                <label class="form-label">Persentase Capaian</label>
                <p class="text-xs text-slate-500 mb-2">Masukkan angka progres pekerjaan Anda sejauh ini (0–100, boleh 2 angka di belakang koma).</p>
                <input class="form-input" id="persentase_capaian_input" type="number" min="0" max="100" step="0.01" placeholder="Misal: 76.03" oninput="isiPersentaseCapaian(this.value);">
            </div>
            <input type="hidden" id="persentase_capaian" name="persentase_capaian">
            <input type="hidden" id="klaim_skor" name="klaim_skor">
            <div>
                <label class="form-label" id="labelDokumen" for="dokumen_pendukung">Dokumen Pendukung</label>
                <p class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-800 mb-2">Silakan unggah bukti atas kinerja Anda. Apabila bukti berupa rekapitulasi, mohon dibubuhi tanda tangan atasan Anda.</p>
                <input class="form-input" id="dokumen_pendukung" type="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.xls,.xlsx" multiple onchange="tambahFileTerpilih(this.files); this.value='';">
                <small class="text-slate-500 text-xs">Format PDF/DOC/JPG/PNG/XLS, maksimum 5MB per file, maksimum 10 file. Bisa upload beberapa kali, file akan terkumpul di bawah.</small>
                <div id="daftarFileTerpilih" class="mt-2 space-y-1"></div>
                <div id="fileLama" class="mt-2 text-sm space-y-1"></div>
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
        <button type="button" class="btn-success" onclick="uploadCapaian(this);">Simpan</button>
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
    impor: "{{ route('kpi.impor') }}",
    capaian: "{{ route('kpi.capaian.store') }}",
    kirim: "{{ route('kpi.capaian.kirim') }}",
    showBase: "{{ url('/kpi-individu') }}"
};

function warnaSegmenJs(persen){
    // SINKRONKAN dengan KpiScoreCalculator::warnaSegmen() jika threshold berubah.
    if(persen === null || persen === undefined) return '#cbd5e1';
    if(persen < 40) return '#dc3545';
    if(persen < 80) return '#ffc107';
    return '#28a745';
}

function renderProgressBar(capaian, kuartalWajib, frekuensi){
    // Yearly (cuma Q4 wajib): Q1-Q3 memang tidak berlaku, bukan "belum dinilai" --
    // jadi cukup 1 kolom, tidak usah tampilkan 3 kolom abu-abu yang menyesatkan.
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

function adaPersentase(v){
    return v !== null && v !== undefined && v !== '' && !isNaN(parseFloat(v));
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
 * Rumus achievement/kontribusi DIISI angka aktual -- supaya user paham dari mana angka
 * itu muncul, bukan cuma template rumus generik. SINKRONKAN dengan
 * app/Services/KpiScoreCalculator.php (hitungAchievement/hitungKontribusi) kalau formula berubah.
 *
 * formulaPenilaian (kolom "Formulasi"/"Kriteria Penilaian" asli dari definisi KPI, mis. hasil
 * import Excel HR) ditampilkan DULUAN kalau ada -- itu rumus SPESIFIK milik KPI ini (mis. rumus
 * ROIC/WACC, threshold skor 4-1), beda dari rumus Achievement/Kontribusi di bawahnya yang
 * generik utk semua KPI (cuma dari rata-rata capaian kuartal).
 */
function renderRumusPerhitungan(idUnik, capaian, kuartalWajib, bobot, achievement, kontribusi, formulaPenilaian, gabungan, polaritas, penilaian, frekuensi){
    var quarters = (kuartalWajib && kuartalWajib.length === 1) ? kuartalWajib : ['Q1','Q2','Q3','Q4'];
    var html = '<div class="hidden mt-2 pt-2 border-t border-slate-100 text-xs text-slate-600 space-y-2" id="rumus-'+idUnik+'">';

    if(formulaPenilaian){
        html += '<div><strong class="text-slate-700">Formula &amp; Kriteria Penilaian KPI ini</strong><br>' +
            '<span class="whitespace-pre-line">'+escapeHtml(formulaPenilaian)+'</span></div>';
    }

    var rincian = quarters.map(function(q){
        var v = capaian[q];
        var label = pakNamaKuartal(q, frekuensi);
        if(adaPersentase(v)) return label+': '+parseFloat(v).toFixed(2)+'%';
        var p = penilaian && penilaian[q];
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

function renderBadgeTipeKpi(tipe){
    var t = (tipe || '').toLowerCase();
    var kelas = t.indexOf('cascade') >= 0 ? 'badge-sub-cascade'
        : t.indexOf('strategis') >= 0 ? 'badge-sub-strategis'
        : t.indexOf('operasional') >= 0 ? 'badge-sub-operasional'
        : t.indexOf('wajib') >= 0 ? 'badge-sub-wajib' : 'badge-secondary';
    return '<span class="'+kelas+'">'+escapeHtml((tipe || 'Belum diatur').toUpperCase())+'</span>';
}

const PETA_STATUS_APPROVAL = {
    menunggu_atasan: ['badge-warning', 'Menunggu Persetujuan'],
    menunggu_atasan_2: ['badge-warning', 'Menunggu Persetujuan'],
    menunggu_admin: ['badge-info', 'Menunggu Admin'],
    aktif: ['badge-success', 'Disetujui'],
    ditolak: ['badge-danger', 'Ditolak'],
    revisi: ['badge-warning', 'Perlu Revisi'],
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
    if(status === 'revisi') return 'border-l-amber-400';
    if(status === 'menunggu_atasan' || status === 'menunggu_atasan_2') return 'border-l-amber-400';
    if(status === 'menunggu_admin') return 'border-l-sky-400';
    return 'border-l-transparent';
}

/* Badge ringkasan status keseluruhan di header card -- dipilih dari status terburuk
   yang muncul di antara semua KPI (ditolak > menunggu > disetujui), supaya karyawan
   langsung tahu ada yang butuh tindakan tanpa scroll ke tiap kartu. */
function renderRingkasanApproval(semuaKpi){
    // dihitung per KPI utama (tanpa KPI Wajib); status kelompok = status sub yang paling belum beres
    var kpiUtama = semuaKpi.filter(function(k){ return k.sub !== 'KPI Wajib'; });
    var urutan = ['ditolak', 'revisi', 'menunggu_atasan', 'menunggu_atasan_2', 'menunggu_admin', 'draft', 'aktif'];
    var status = pakKelompokSubKpi(kpiUtama).map(function(g){
        return urutan.find(function(s){ return g.anak.some(function(k){ return k.status_approval === s; }); });
    });
    var jml = function(){ var s = Array.prototype.slice.call(arguments); return status.filter(function(x){ return s.indexOf(x) !== -1; }).length; };
    var rincian = [
        [jml('aktif'), 'disetujui final'], [jml('menunggu_atasan_2', 'menunggu_admin'), 'menunggu tahap berikutnya'],
        [jml('menunggu_atasan'), 'menunggu Atasan 1'], [jml('revisi'), 'perlu revisi'], [jml('ditolak'), 'ditolak'],
    ].filter(function(r){ return r[0] > 0; }).map(function(r){ return r[0] + ' ' + r[1]; });
    document.getElementById('ringkasanApproval').textContent = kpiUtama.length === 0 ? '' :
        'Sudah di-approve ' + jml('aktif', 'menunggu_atasan_2', 'menunggu_admin') + ' dari ' + status.length + ' KPI (' + rincian.join(', ') + ')';
}

function renderBadgeKeseluruhan(semuaKpi){
    var badge = document.getElementById('badgeStatusKeseluruhan');
    if(!badge) return;
    if(semuaKpi.length === 0){ badge.outerHTML = ''; return; }
    var prioritas = ['ditolak', 'revisi', 'menunggu_atasan', 'menunggu_atasan_2', 'menunggu_admin', 'draft', 'aktif'];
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
/** Label kuartal utk ditampilkan -- "Q1-3" (kunci internal kuartal-bulan, KPI Monthly) jadi "TW 1 (Mar)". */
function labelKunciPenilaian(kunci, frekuensi){
    var parts = kunci.split('-');
    var nama = pakNamaKuartal(parts[0], frekuensi);
    if(parts.length === 1) return nama;
    return nama+' ('+NAMA_BULAN[parseInt(parts[1], 10)]+')';
}

function renderStatusPenilaianRingkas(penilaian, frekuensi){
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
        return '<div class="text-xs text-emerald-600 mt-1">'+labelKunciPenilaian(disetujui, frekuensi)+': '+escapeHtml(p2.status_penilaian_label)+'</div>';
    }
    var p = penilaian[kunciAktif];
    var warna = p.status_penilaian === 'dikembalikan' ? 'text-rose-600' : (p.status_penilaian === 'draft' ? 'text-amber-600' : 'text-sky-600');
    return '<div class="text-xs '+warna+' mt-1">'+labelKunciPenilaian(kunciAktif, frekuensi)+': '+escapeHtml(p.status_penilaian_label)+'</div>';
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
        revisi: 'Target KPI ini diminta direvisi atasan. Cek catatannya di bagian Lihat Detail, lalu edit & ajukan ulang.',
        draft: 'KPI ini masih draft, belum diajukan ke atasan. Selesaikan pengajuannya dulu sebelum bisa diisi evidence.',
    };
    return peta[statusApproval] || 'KPI ini belum bisa diisi evidence saat ini. Hubungi admin kalau menurutmu ini keliru.';
}

function renderKartu(k, nomor, anak){
    var kartu = document.createElement('div');
    kartu.className = 'border border-slate-200 rounded-lg '+(anak ? 'p-3 mt-3' : 'p-4 mb-3')+' border-l-4 '+warnaTepiKartu(k.status_approval)+' hover:border-slate-300 transition';
    kartu.setAttribute('data-kpi-id', k.id);

    var statusInfo = '';
    if(['ditolak', 'revisi'].indexOf(k.status_approval) !== -1 && k.catatan_penolakan){
        statusInfo += '<div class="text-xs text-rose-600 mt-1">Catatan: '+escapeHtml(k.catatan_penolakan)+'</div>';
    }
    statusInfo += renderStatusPenilaianRingkas(k.penilaian, k.frekuensi);

    kartu.innerHTML =
        // Tombol selalu di kanan atas: nama panjang turun ke bawah di kolom kiri, tombol tidak ikut turun.
        '<div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">' +
            '<div class="min-w-0 flex-1">' +
                '<div class="flex items-start gap-2">' +
                    (nomor ? '<span class="text-slate-900 font-bold">'+nomor+'.</span>' : '') +
                    // Badge dibungkus satu grup: kalau judul panjang, seluruh badge turun bersama ke baris bawah.
                    '<div class="flex flex-wrap items-center gap-x-3 gap-y-1.5 min-w-0">' +
                        '<strong class="text-slate-900 min-w-0 break-words">'+escapeHtml(k.nama)+'</strong>' +
                        '<span class="inline-flex flex-wrap items-center gap-2">' +
                            renderBadgeTipeKpi(k.sub) +
                            renderBadgeStatusApproval(k.status_approval) +
                        '</span>' +
                    '</div>' +
                '</div>' +
                '<div class="text-sm text-muted mt-0.5">Target : '+escapeHtml(k.target || 'Belum diatur')+' &middot; Bobot : '+(parseFloat(k.bobot) > 0 ? parseFloat(k.bobot).toFixed(0)+'%' : 'Belum ditentukan')+'</div>' +
                statusInfo +
            '</div>' +
            '<div class="flex gap-2 shrink-0" id="aksi-kpi-'+k.id+'"></div>' +
        '</div>' +
        '<div class="mt-3">' + renderProgressBar(k.capaian, k.kuartal_wajib, k.frekuensi)+'</div>' +
        pakTotalAkumulasi(k) +
        '<div class="mt-2 text-xs text-teal-700 cursor-pointer inline-flex items-center gap-1" onclick="toggleRumus(\'kartu-'+k.id+'\');">' +
            '<span class="text-slate-400 transition-transform inline-block" id="panah-rumus-kartu-'+k.id+'">&#9656;</span> Lihat rumus lengkap' +
        '</div>' +
        renderRumusPerhitungan('kartu-'+k.id, k.capaian, k.kuartal_wajib, k.bobot, k.achievement, k.kontribusi, k.formula_penilaian, k.gabungan, k.polaritas, k.penilaian, k.frekuensi);

    var aksi = kartu.querySelector('#aksi-kpi-'+k.id);
    var kpiAktif = k.status_approval === 'aktif';
    // semua kuartalnya sudah dikirim -> tinggal Lihat (muncul lagi kalau dikembalikan atasan)
    var semuaKuartalTerkirim = k.kuartal_terkirim.length === k.kuartal_wajib.length;

    aksi.append(pakTombolIkon('lihat', 'Lihat Detail', function(){ lihatDetail(k.id); }, 'Lihat'));
    var kunciRevisi = Object.keys(k.penilaian || {}).sort().filter(function(kunci){ return k.penilaian[kunci].status_penilaian === 'dikembalikan'; })[0];
    var tombolRevisi = null;
    if(k.status_approval === 'revisi'){
        tombolRevisi = pakTombolIkon('revisi', 'Revisi usulan KPI', function(){ bukaIsiKpi(k); }, 'Revisi');
    } else if(kpiAktif && kunciRevisi){
        tombolRevisi = pakTombolIkon('revisi', 'Revisi evidence', function(){ bukaUploadCapaian(k.id, k.frekuensi, kunciRevisi.split('-')[0], k.penilaian[kunciRevisi].bulan); }, 'Revisi');
    }
    if(tombolRevisi){ aksi.append(tombolRevisi); }
    // KPI yang sudah disepakati (aktif) tidak bisa diedit karyawan; perubahan lewat admin.
    if(!kpiAktif && !tombolRevisi){
        aksi.append(pakTombolIkon('edit', 'Edit KPI (akan dinilai ulang)', function(){ bukaIsiKpi(k); }, 'Edit'));
    }
    if(!semuaKuartalTerkirim && !tombolRevisi){
        var tombolUpload = kpiAktif
            ? pakTombolIkon('upload', 'Input Capaian', function(){ bukaUploadCapaian(k.id, k.frekuensi); }, 'Upload Evidence')
            : pakTombolIkon('upload', 'Belum Bisa Upload Evidence', function(){ pakInfo('Belum Bisa Upload Evidence', pesanBelumBisaUploadEvidence(k.status_approval)); }, 'Upload Evidence');
        if(!kpiAktif){
            tombolUpload.classList.add('!opacity-40', 'cursor-not-allowed');
        }
        aksi.append(tombolUpload);
    }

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
            '<div class="flex flex-wrap items-center gap-x-3 gap-y-1.5">' +
                '<strong class="text-slate-900">'+escapeHtml(k.nama)+'</strong>' +
                '<span class="inline-flex flex-wrap items-center gap-2">' +
                    renderBadgeTipeKpi(k.sub) +
                    renderBadgeRewardPunishment(rp) +
                '</span>' +
            '</div>' +
            (k.definisi ? '<p class="text-sm text-muted mt-1">'+escapeHtml(k.definisi.replace(/\s*\[[^\]]*\]/g, ''))+'</p>' : '') +
        '</div>';

    return kartu;
}

function renderKelompok(g, nomor){
    if(!g.huruf) return renderKartu(g.anak[0], nomor);

    var kartu;
    if(g.kepala && parseFloat(g.kepala.bobot) > 0){
        kartu = renderKartu(g.kepala, nomor); // judulnya punya bobot sendiri: tetap bisa dilihat & diisi
    } else {
        kartu = document.createElement('div');
        kartu.className = 'border border-slate-200 rounded-lg p-4 mb-3';
        kartu.innerHTML =
            '<div class="flex items-start gap-2"><span class="text-slate-900 font-bold">'+nomor+'.</span>' +
                '<div class="flex flex-wrap items-center gap-x-3 gap-y-1.5 min-w-0">' +
                    '<strong class="text-slate-900 min-w-0 break-words">'+escapeHtml(g.induk || 'Sub KPI')+'</strong>' +
                    renderBadgeTipeKpi(g.sub) +
                '</div></div>';
    }
    var daftar = kartu.appendChild(document.createElement('div'));
    daftar.className = 'sm:pl-8';
    g.anak.forEach(function(k){ daftar.appendChild(renderKartu(k, null, true)); });
    return kartu;
}

const tabelKpi = pakTabel({
    body: 'bodyKpi',
    kontrol: 'kontrolKpi',
    navigasi: 'navKpi',
    kosongBaris: function(pesan){ return '<p class="text-center text-muted py-6">'+pesan+'</p>'; },
    kosong: 'Anda belum memiliki KPI.',
    baris: function(g, i){ return renderKelompok(g, i + 1); },
});

/* Tab "Target Wajib" -- kartu yang sama dengan Target Kinerja, difilter sub='KPI Wajib'
   dari data yang sama (bukan sumber terpisah), supaya selalu konsisten satu sama lain. */
function renderKpiWajib(semuaKpi){
    var body = document.getElementById('bodyKpiWajib');
    body.innerHTML = '';
    var wajib = semuaKpi.filter(function(k){ return k.sub === 'KPI Wajib'; });
    if(wajib.length === 0){
        body.innerHTML = '<p class="text-center text-muted py-6">Anda belum memiliki KPI Wajib.</p>';
        return;
    }
    wajib.forEach(function(k){ body.appendChild(renderKartuWajib(k)); });
}

var kpiPerId = {};

function loadKpiIndividu(){
    return fetch(ROUTE.data + '?periode=' + PERIODE_AKTIF + '&t=' + Date.now(), { headers: { 'Accept': 'application/json', 'Cache-Control': 'no-cache' } })
        .then(r => r.json())
        .then(res => {
            if(res.pesan === 'berhasil'){
                kpiPerId = {};
                res.data.forEach(function(k){ kpiPerId[k.id] = k; });
                tabelKpi.set(pakKelompokSubKpi(res.data.filter(function(k){ return k.sub !== 'KPI Wajib'; })));
                renderKpiWajib(res.data);
                renderBadgeKeseluruhan(res.data);
                renderRingkasanApproval(res.data);
                renderPanelKirim(res.kirim);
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
    fetch(ROUTE.showBase + '/' + id + '?periode=' + PERIODE_AKTIF + '&t=' + Date.now(), { headers: { 'Accept': 'application/json', 'Cache-Control': 'no-cache' } })
        .then(r => r.json())
        .then(res => {
            if(res.pesan !== 'berhasil'){
                document.getElementById('isiModalDetail').innerHTML = '<p class="text-danger">Data tidak ditemukan.</p>';
                return;
            }
            var k = res.kpi;

            var ringkasan = baris('Status Approval', renderBadgeStatusApproval(res.status_approval));
            if(['ditolak', 'revisi'].indexOf(res.status_approval) !== -1 && res.catatan_penolakan){
                ringkasan += baris('Catatan Atasan', '<span class="text-rose-600">'+escapeHtml(res.catatan_penolakan)+'</span>');
            }

            var infoDasar =
                baris('Nama', escapeHtml(k.nama)) +
                baris('Sub', escapeHtml(k.sub||'Belum diatur')) +
                baris('Tipe KPI', renderBadgeTipeKpi(k.tipe_kpi)) +
                baris('Target', escapeHtml(k.target||'Belum diatur')) +
                baris('Bobot', parseFloat(k.bobot) > 0 ? parseFloat(k.bobot).toFixed(2)+'%' : 'Belum ditentukan') +
                baris('Polaritas', k.polaritas) +
                baris('Satuan', escapeHtml(k.satuan||'Belum diisi')) +
                baris('Data Konsolidasi', escapeHtml(k.data_konsolidasi||'Belum diisi')) +
                baris('Data Producer', escapeHtml(k.data_producer||'Belum diisi')) +
                baris('Tipe Cascade', k.tipe_cascade) +
                baris('Tipe Target Bulanan', k.tipe_target_bulanan) +
                baris('Frekuensi', k.frekuensi);

            var formula =
                baris('Definisi', escapeHtml(k.definisi||'Belum diisi')) +
                baris('Tujuan KPI', escapeHtml(k.tujuan_kpi||'Belum diisi')) +
                baris('Tipe Validitas', k.tipe_validitas) +
                baris('Formulasi', escapeHtml(k.formula_penilaian||'Belum diisi')) +
                baris('Kriteria Penilaian', escapeHtml(k.kriteria_penilaian||'Belum diisi'));

            // Kunci "Q1".."Q4" (KPI biasa) ATAU "Q1-3" kuartal-bulan (KPI Monthly) -- iterasi
            // semua kunci yang ADA di respons, jangan asumsikan cuma 4 kuartal (bug lama:
            // status KPI Monthly tidak pernah tampil krn loop cuma cek 'Q1'..'Q4' polos).
            var kunciTerurut = Object.keys(res.penilaian || {}).sort();
            var statusKuartalHtml = '';
            kunciTerurut.forEach(function(kunci){
                var p = res.penilaian[kunci];
                if(!p || !p.status_penilaian || p.status_penilaian === 'belum_dinilai') return;
                var bisaEdit = ['draft', 'dikembalikan'].indexOf(p.status_penilaian) !== -1;
                statusKuartalHtml += '<div class="mb-1 flex items-center justify-between gap-2">';
                statusKuartalHtml += '<span><strong>'+labelKunciPenilaian(kunci, k.frekuensi)+':</strong> '+escapeHtml(p.status_penilaian_label);
                if(p.catatan_pengembalian){ statusKuartalHtml += ' — <span class="text-rose-600">'+escapeHtml(p.catatan_pengembalian)+'</span>'; }
                statusKuartalHtml += '</span>';
                if(bisaEdit){
                    statusKuartalHtml += '<button type="button" class="text-teal-700 hover:underline text-xs shrink-0" onclick="bukaUploadCapaian('+k.id+', \''+k.frekuensi+'\', \''+kunci.split('-')[0]+'\', '+(p.bulan||'null')+');">Edit</button>';
                }
                if(p.status_penilaian === 'draft' && !p.catatan_pengembalian){
                    statusKuartalHtml += '<button type="button" class="text-rose-600 hover:underline text-xs shrink-0" onclick="hapusDraftCapaian('+p.id+', '+k.id+');">Hapus</button>';
                }
                statusKuartalHtml += '</div>';
            });
            if(!statusKuartalHtml){ statusKuartalHtml = '<span class="text-slate-400">Belum ada capaian yang sedang dinilai.</span>'; }

            var dokumenHtml = '';
            kunciTerurut.forEach(function(kunci){
                var files = res.dokumen[kunci] && res.dokumen[kunci].files ? res.dokumen[kunci].files : [];
                if(files.length){ dokumenHtml += '<div class="mb-2"><div class="text-xs text-slate-500 mb-1">'+labelKunciPenilaian(kunci, k.frekuensi)+'</div>'+pakTombolEvidence(files)+'</div>'; }
            });
            if(!dokumenHtml){ dokumenHtml = '<span class="text-slate-400">Belum ada dokumen yang Anda unggah.</span>'; }

            var pemicuRumus =
                '<div class="text-xs text-teal-700 cursor-pointer inline-flex items-center gap-1" onclick="toggleRumus(\'detail-'+k.id+'\');">' +
                    '<span class="text-slate-400 transition-transform inline-block" id="panah-rumus-detail-'+k.id+'">&#9656;</span> Lihat rumus lengkap' +
                '</div>' +
                renderRumusPerhitungan('detail-'+k.id, res.capaian, res.kuartal_wajib, k.bobot, res.achievement, res.kontribusi, k.formula_penilaian, res.gabungan, k.polaritas, res.penilaian, k.frekuensi);

            var progress =
                baris('Progress Q1-Q4', renderProgressBar(res.capaian, res.kuartal_wajib, k.frekuensi)+pemicuRumus) +
                baris('Kontribusi ke Total', parseFloat(res.kontribusi).toFixed(2)+'%') +
                baris('Status Penilaian per Triwulan', statusKuartalHtml) +
                baris('Dokumen Pendukung', dokumenHtml);

            var html =
                seksiDetail('Ringkasan Status', ringkasan) +
                seksiDetail('Informasi Dasar', infoDasar) +
                seksiDetail('Formula Penilaian', formula) +
                seksiDetail('Progress & Dokumen', progress);

            document.getElementById('isiModalDetail').innerHTML = html;
        });
}

/** Isi semua field form dari data KPI berdasarkan atribut name; dropdown ikut disinkronkan. */
function isiFormKpi(k){
    var form = document.getElementById('formIsiKpi');
    form.reset();
    Array.prototype.forEach.call(form.elements, function(el){
        if(!el.name){ return; }
        el.value = k && k[el.name] != null ? k[el.name] : '';
        if(el.tagName === 'SELECT'){
            // nilai lama yang sudah tidak ada di pilihan (Monthly/SISTEM) dibiarkan kosong, jangan diganti diam-diam
            if(el.selectedIndex < 0 && !(k && k[el.name])){ el.selectedIndex = 0; }
            pakDropdownSync(el.id);
        }
    });
}

function bukaIsiKpi(k){
    document.getElementById('pesanIsiKpi').innerHTML = '';
    var revisi = !!k && k.status_approval === 'revisi';
    document.getElementById('judulModalIsiKpi').textContent = revisi ? 'Revisi KPI' : (k ? 'Edit KPI' : 'Tambah KPI Baru');
    document.getElementById('tombolSimpanKpi').textContent = revisi ? 'Kirim Revisi' : 'Simpan';
    if(revisi && k.catatan_penolakan){ tampilkanError('pesanIsiKpiCatatan', 'Catatan atasan: ' + k.catatan_penolakan); }
    else { document.getElementById('pesanIsiKpiCatatan').innerHTML = ''; }
    siapkanSubKpi(!!k);
    isiFormKpi(null);
    if(k){
        // detail lengkap diambil terpisah -- data daftar tidak membawa semua kolom
        fetch(ROUTE.showBase + '/' + k.id + '?periode=' + PERIODE_AKTIF + '&t=' + Date.now(), { headers: { 'Accept': 'application/json', 'Cache-Control': 'no-cache' } })
            .then(r => r.json())
            .then(res => {
                if(res.pesan === 'berhasil'){ isiFormKpi(res.kpi); }
            });
    }
    pakModalOpen('modalIsiKpi');
}

function simpanKpi(btnEl){
    kosongkanPesan('pesanIsiKpi');
    var body = new URLSearchParams(new FormData(document.getElementById('formIsiKpi')));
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

const OPSI_SATUAN_DEFAULT = ['Dokumen', 'Laporan', 'Kali', 'Kejadian', 'LHA', 'Poin', 'Hari', 'Jam', 'Bulan', 'Rupiah', 'Orang', 'Unit', 'Ton'];
const URUTAN_KUARTAL = ['Q1', 'Q2', 'Q3', 'Q4'];

function formatAngka(n){
    var x = parseFloat(n);
    return isNaN(x) ? '0' : x.toLocaleString('id-ID', { maximumFractionDigits: 2 });
}

// Input target/realisasi: satuan Rupiah diberi titik ribuan otomatis (koma = desimal).
function satuanRupiah(){
    return /rupiah|\brp\b/i.test(document.getElementById('satuan_realisasi_input').value);
}

function titikRibuan(teks){
    var bagian = String(teks).replace(/[^\d,]/g, '').split(',');
    var bulat = bagian[0].replace(/^0+(?=\d)/, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    return bagian.length > 1 ? bulat + ',' + bagian[1].slice(0, 2) : bulat;
}

function rapikanAngka(input){
    input.dataset.rupiah = satuanRupiah() ? '1' : '';
    if(input.dataset.rupiah){ input.value = titikRibuan(input.value); }
}

/** Isi input sebagai angka murni ("1250000.5"); '' kalau kosong. */
function nilaiAngka(id){
    var input = document.getElementById(id);
    var v = input.value.trim();
    if(input.dataset.rupiah){ v = v.replace(/\./g, ''); }
    return v.replace(',', '.');
}

function setAngka(id, nilai){
    var input = document.getElementById(id);
    var kosong = nilai === '' || nilai === null || nilai === undefined || isNaN(Number(nilai));
    var teks = kosong ? '' : String(Math.round(Number(nilai) * 100) / 100);
    input.dataset.rupiah = satuanRupiah() ? '1' : '';
    input.value = input.dataset.rupiah ? titikRibuan(teks.replace('.', ',')) : teks;
}

function adalahRataJs(kpi){
    return !!kpi && String(kpi.data_konsolidasi || '').toLowerCase().indexOf('rata') !== -1;
}

function nolAdalahTujuanJs(polaritas, targetTeks){
    return String(polaritas || '').toLowerCase() === 'minimize'
        || /^(nihil|nol|zero)\b/i.test(String(targetTeks || '').trim());
}

/** Satuan Kejadian/Hari = makin kecil makin baik (dihitung Minimize). SINKRONKAN dengan KpiIndividu::polaritasHitung(). */
function polaritasUntukHitungJs(polaritas, satuan){
    return /^(kejadian|hari)$/i.test(String(satuan || '').trim()) ? 'Minimize' : polaritas;
}

/** SINKRONKAN dengan KpiIndividu::hitungPersentaseRealisasi() di PHP. */
function hitungPersentaseRealisasiJs(target, realisasi, polaritas, targetTeks){
    var persen;
    if(target === 0){
        if(nolAdalahTujuanJs(polaritas, targetTeks)){
            return realisasi === 0 ? 100 : 0;
        }
        return realisasi > 0 ? 100 : null;
    } else if(String(polaritas || '').toLowerCase() === 'minimize'){
        persen = realisasi <= target ? 100 : (target / realisasi * 100);
    } else {
        persen = (realisasi / target) * 100;
    }
    return Math.round(Math.max(0, Math.min(999.99, persen)) * 100) / 100;
}

const SATUAN_LAINNYA = '__lainnya';

/** Isi pilihan satuan; satuan di luar daftar ditambahkan supaya tetap bisa dipilih. */
function isiPilihanSatuan(saran){
    var daftar = OPSI_SATUAN_DEFAULT.slice();
    if(saran && daftar.indexOf(saran) === -1){ daftar.unshift(saran); }
    var select = document.getElementById('satuan_pilihan');
    select.innerHTML = '';
    if(!saran){ select.add(new Option('Pilih satuan', '')); }
    daftar.forEach(function(s){ select.add(new Option(s, s)); });
    select.add(new Option('Lainnya (ketik sendiri)', SATUAN_LAINNYA));
    select.value = saran;
    pakDropdownSync('satuan_pilihan');
    var input = document.getElementById('satuan_realisasi_input');
    input.value = saran;
    input.classList.add('hidden');
}

function pilihSatuan(){
    var pilihan = document.getElementById('satuan_pilihan').value;
    var input = document.getElementById('satuan_realisasi_input');
    var lainnya = pilihan === SATUAN_LAINNYA;
    input.value = lainnya ? '' : pilihan;
    input.classList.toggle('hidden', !lainnya);
    if(lainnya){ input.focus(); }
    perbaruiSatuanModal();
}

function perbaruiSatuanModal(){
    var satuan = document.getElementById('satuan_realisasi_input').value.trim();
    document.querySelectorAll('[data-satuan-suffix]').forEach(function(el){
        el.textContent = satuan || '-';
    });
    ['target_angka_input', 'realisasi_input'].forEach(function(id){ setAngka(id, nilaiAngka(id)); }); // format ikut satuan
    hitungPreviewRealisasi();
}

function hitungPreviewRealisasi(){
    var kpiId = document.getElementById('upload_kpi_id').value;
    var info = kpiPerId[kpiId];
    var targetRaw = nilaiAngka('target_angka_input');
    var realisasiRaw = nilaiAngka('realisasi_input');
    var satuan = document.getElementById('satuan_realisasi_input').value.trim();
    var kuartal = document.getElementById('upload_kuartal').value;
    var kotak = document.getElementById('hasilCapaianOtomatis');
    var pengingat = document.getElementById('pengingatCapaianRendah');

    var target = parseFloat(targetRaw);
    var realisasi = parseFloat(realisasiRaw);
    if(targetRaw === '' || realisasiRaw === '' || isNaN(target) || target < 0 || isNaN(realisasi) || realisasi < 0){
        kotak.innerHTML = '<span class="text-slate-500">Isi target dan realisasi untuk melihat capaian otomatis.</span>';
        document.getElementById('persentase_capaian').value = '';
        document.getElementById('klaim_skor').value = '';
        pengingat.classList.add('hidden');
        return;
    }

    var targetTeks = info && info.target;
    var polaritas = polaritasUntukHitungJs(info && info.polaritas, document.getElementById('satuan_realisasi_input').value);
    var persenKuartal = hitungPersentaseRealisasiJs(target, realisasi, polaritas, targetTeks);
    var satuanTeks = satuan ? ' ' + escapeHtml(satuan) : '';

    var namaKuartal = pakNamaKuartal(kuartal, info && info.frekuensi);
    var baris1 = persenKuartal === null
        ? '<div>Capaian ' + escapeHtml(namaKuartal) + ': <strong class="text-slate-700">tidak ada target</strong></div>'
        : '<div>Capaian ' + escapeHtml(namaKuartal) + ': <strong class="text-slate-900">' + formatAngka(persenKuartal) + '%</strong> (' + formatAngka(realisasi) + ' dari ' + formatAngka(target) + satuanTeks + ')</div>';

    var baris2 = '';
    if(!adalahRataJs(info) && info && info.penilaian){
        var adaKuartalLain = false;
        var totalTarget = target;
        var totalRealisasi = realisasi;
        URUTAN_KUARTAL.forEach(function(q){
            if(q === kuartal) return;
            var p = info.penilaian[q];
            if(p && p.realisasi !== null && p.realisasi !== undefined){
                adaKuartalLain = true;
                totalTarget += parseFloat(p.target_angka || 0);
                totalRealisasi += parseFloat(p.realisasi);
            }
        });
        if(adaKuartalLain){
            var persenGabungan = hitungPersentaseRealisasiJs(totalTarget, totalRealisasi, polaritas, targetTeks);
            baris2 = persenGabungan === null
                ? '<div>Gabungan semua kuartal: <strong class="text-slate-700">tidak ada target</strong></div>'
                : '<div>Gabungan semua kuartal: <strong class="text-slate-900">' + formatAngka(persenGabungan) + '%</strong> (' + formatAngka(totalRealisasi) + ' dari ' + formatAngka(totalTarget) + satuanTeks + ')</div>';
        }
    }

    kotak.innerHTML = baris1 + baris2;

    if(persenKuartal === null){
        document.getElementById('persentase_capaian').value = '';
        document.getElementById('klaim_skor').value = '';
        pengingat.classList.add('hidden');
    } else {
        document.getElementById('persentase_capaian').value = persenKuartal;
        document.getElementById('klaim_skor').value = bucketDariPersentase(persenKuartal);
        pengingat.classList.toggle('hidden', persenKuartal >= 40);
    }
}

// Keranjang file evidence -- diisi tiap kali user buka dialog "Choose Files" (bisa berkali-kali,
// satu file per klik atau beberapa sekaligus via Ctrl+klik), TIDAK saling mengganti spt <input type=file>
// polos. Reset ke [] cuma saat modal upload dibuka ulang (lihat bukaUploadCapaian()).
var fileTerpilih = [];

// Dokumen yang sudah tersimpan: bisa ditandai hapus (baru benar-benar dihapus saat Simpan).
var fileLama = [], fileDihapus = new Set();

function setFileLama(files){
    fileLama = files || [];
    fileDihapus = new Set();
    renderFileLama();
}

function toggleHapusFileLama(i){
    if(!fileDihapus.delete(i)){ fileDihapus.add(i); }
    renderFileLama();
}

function renderFileLama(){
    document.getElementById('labelDokumen').textContent = fileLama.length ? 'Tambah Dokumen' : 'Dokumen Pendukung';
    document.getElementById('fileLama').innerHTML = !fileLama.length ? '' :
        '<div class="text-xs font-medium text-slate-500 mb-1">Dokumen tersimpan</div>' +
        fileLama.map(function(nama, i){
            var dihapus = fileDihapus.has(i);
            var ext = (String(nama).split('.').pop() || 'FILE').slice(0, 5).toUpperCase();
            return '<div class="flex items-center justify-between gap-3 rounded-lg border px-3 py-2 text-sm '+(dihapus ? 'bg-rose-50 border-rose-200' : 'bg-white border-slate-200')+'">' +
                '<div class="flex min-w-0 items-center gap-2">' +
                    '<span class="shrink-0 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600">'+escapeHtml(ext)+'</span>' +
                    '<div class="min-w-0"><span class="'+(dihapus ? 'text-slate-400' : 'text-slate-700')+'">Dokumen '+(i+1)+'</span> ' +
                    '<a href="/storage/fileKpiIndividu/'+encodeURIComponent(nama)+'" target="_blank" rel="noopener" class="text-xs text-teal-700 hover:underline">Lihat</a>' +
                    (dihapus ? '<div class="text-xs text-rose-600">Akan dihapus saat disimpan</div>' : '') + '</div>' +
                '</div>' +
                '<button type="button" class="shrink-0 text-xs font-medium '+(dihapus ? 'text-slate-600' : 'text-rose-600')+' hover:underline" aria-label="'+(dihapus ? 'Batal hapus file ini' : 'Hapus file ini')+'" onclick="toggleHapusFileLama('+i+');">'+(dihapus ? 'Batal' : 'Hapus')+'</button>' +
            '</div>';
        }).join('');
}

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

/** Muat target/realisasi tersimpan untuk kuartal yang sedang dipilih, atau kosong jika belum ada. */
function isiIsianKuartalModal(){
    var kpiId = document.getElementById('upload_kpi_id').value;
    var info = kpiPerId[kpiId];
    if(!info) return;
    var kuartal = document.getElementById('upload_kuartal').value;
    var p = info.penilaian && info.penilaian[kuartal];
    var adaTersimpan = p && ((p.realisasi !== null && p.realisasi !== undefined) || (p.target_angka !== null && p.target_angka !== undefined));

    if(adaTersimpan){
        setAngka('target_angka_input', p.target_angka);
        setAngka('realisasi_input', p.realisasi);
    } else {
        setAngka('target_angka_input', ''); // diisi karyawan: pecahan target setahun
        setAngka('realisasi_input', '');
    }
    document.getElementById('catatan_karyawan').value = (p && p.catatan_karyawan) ? p.catatan_karyawan : '';
    document.getElementById('catatanRevisi').textContent = (p && p.catatan_pengembalian) ? ('Catatan atasan: ' + p.catatan_pengembalian) : '';
    setFileLama(p && p.dokumen ? p.dokumen : []);
    hitungPreviewRealisasi();
}

// Kunci satuan jika triwulan lain sudah punya realisasi (kecuali satuan warisan %).
function dikunciKuartalLain(info, kuartal){
    var satuan = info && info.satuan_realisasi ? String(info.satuan_realisasi).trim() : '';
    if(!satuan || satuan.indexOf('%') !== -1) return false;
    var penilaian = (info && info.penilaian) || {};
    return Object.keys(penilaian).some(function(kunci){
        var p = penilaian[kunci];
        return kunci.split('-')[0] !== kuartal && p && p.realisasi !== null && p.realisasi !== undefined;
    });
}

function perbaruiKunciSatuan(info){
    var kuartal = document.getElementById('upload_kuartal').value;
    var kunciBaru = dikunciKuartalLain(info, kuartal);
    var terkunci = !!(info && info.satuan_terkunci) || kunciBaru;
    if(kunciBaru){
        isiPilihanSatuan(String(info.satuan_realisasi).trim());
        perbaruiSatuanModal();
    }
    document.getElementById('wadahSatuan').classList.toggle('pointer-events-none', terkunci);
    document.querySelector('#wadahSatuan button').disabled = terkunci;
    document.querySelector('#wadahSatuan button').classList.toggle('bg-slate-100', terkunci);
    document.getElementById('hintSatuan').classList.toggle('hidden', !kunciBaru);
}

/**
 * kuartalEdit/bulanEdit diisi hanya saat dibuka dari tombol "Edit" riwayat (lihatDetail())
 * -- pre-fill form dgn capaian yang sudah ada supaya karyawan lihat isian lamanya, bukan
 * form kosong. Backend tetap updateOrCreate by (kpi, kuartal, tahun, bulan) spt biasa,
 * jadi submit ulang di sini otomatis MENGGANTI baris yang sama, bukan bikin baris baru.
 */
function bukaUploadCapaian(kpiId, frekuensi, kuartalEdit, bulanEdit){
    document.getElementById('formUploadCapaian').reset();

    // hanya kuartal yang belum dikirim yang bisa dipilih
    var info = kpiPerId[kpiId];
    var select = document.getElementById('upload_kuartal');
    select.innerHTML = '';
    document.getElementById('hintSetahun').classList.toggle('hidden', info.kuartal_wajib.length !== 1);
    var rentang = info.kuartal_wajib.length === 1 ? 'setahun' : 'triwulan ini';
    document.getElementById('labelTargetInput').textContent = 'Target ' + rentang;
    document.getElementById('labelRealisasiInput').textContent = 'Realisasi ' + rentang;
    info.kuartal_wajib.forEach(function(q){
        if(info.kuartal_terkirim.indexOf(q) === -1){ select.add(new Option(pakNamaKuartal(q, frekuensi), q)); }
    });
    if(kuartalEdit){ select.value = kuartalEdit; }
    pakDropdownSync('upload_kuartal');

    document.getElementById('pesanUploadCapaian').innerHTML = '';
    fileTerpilih = [];
    document.getElementById('daftarFileTerpilih').innerHTML = '';
    document.getElementById('catatanRevisi').innerHTML = '';
    setFileLama([]);
    document.querySelector('#modalUploadCapaian .progress-bar').style.width = '0%';
    document.getElementById('upload_kpi_id').value = kpiId;
    document.getElementById('upload_kpi_id').dataset.frekuensi = frekuensi || '';
    document.getElementById('klaim_skor').value = '';
    document.getElementById('persentase_capaian').value = '';
    document.getElementById('persentase_capaian_input').value = '';
    document.getElementById('realisasi_input').value = '';
    document.getElementById('realisasi_input').dataset.rupiah = '';
    document.getElementById('catatan_karyawan').value = '';
    document.getElementById('pengingatCapaianRendah').classList.add('hidden');

    var isMonthly = frekuensi === 'Monthly';
    var wadahBulan = document.getElementById('wadahPilihanBulan');
    var blokManual = document.getElementById('blokPersentaseManual');
    var blokRealisasi = document.getElementById('blokRealisasiCapaian');

    if(isMonthly){
        wadahBulan.classList.remove('hidden');
        blokManual.classList.remove('hidden');
        blokRealisasi.classList.add('hidden');
        document.getElementById('hintSatuan').classList.add('hidden');
        renderPilihanBulan();
        if(bulanEdit){
            var chk = document.querySelector('.chk-bulan[value="'+bulanEdit+'"]');
            if(chk) chk.checked = true;
        }
        if(kuartalEdit){
            muatCapaianUntukEdit(kpiId, kuartalEdit, bulanEdit);
        }
    } else {
        wadahBulan.classList.add('hidden');
        blokManual.classList.add('hidden');
        blokRealisasi.classList.remove('hidden');

        // satuan % tidak dipakai lagi; hanya tetap tampil kalau sudah terkunci oleh kuartal yang terkirim
        var saranSatuan = info.satuan_saran || '';
        isiPilihanSatuan(saranSatuan === '%' && !info.satuan_terkunci ? '' : saranSatuan);
        perbaruiKunciSatuan(info);

        document.getElementById('hintTargetAsli').textContent = 'Target setahun di KPI: ' + (info.target || 'Belum diatur');
        perbaruiSatuanModal();
        isiIsianKuartalModal();

        if(kuartalEdit){
            muatCapaianUntukEdit(kpiId, kuartalEdit, bulanEdit);
        }
    }

    pakModalOpen('modalUploadCapaian');
}

/** Isi ulang realisasi/persentase & catatan dari capaian yang sudah tersimpan, saat form dibuka via "Edit". */
function muatCapaianUntukEdit(kpiId, kuartal, bulan){
    fetch(ROUTE.showBase + '/' + kpiId + '?periode=' + PERIODE_AKTIF, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.pesan !== 'berhasil') return;
            if(kpiPerId[kpiId]){
                kpiPerId[kpiId].penilaian = res.penilaian || {};
            }
            var isMonthly = document.getElementById('upload_kpi_id').dataset.frekuensi === 'Monthly';
            if(!isMonthly){
                perbaruiKunciSatuan(kpiPerId[kpiId]);
                isiIsianKuartalModal();
                return;
            }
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
            if(p.catatan_pengembalian){
                document.getElementById('catatanRevisi').textContent = 'Catatan atasan: ' + p.catatan_pengembalian;
            }
            setFileLama(res.dokumen[kunci] && res.dokumen[kunci].files ? res.dokumen[kunci].files : []);
        });
}

/** Kirim 1 request upload ke server -- dipanggil sekali (non-Monthly) atau berkali-kali berurutan per bulan yang dicentang (Monthly). */
function kirimSatuCapaian(bulan){
    return new Promise(function(resolve, reject){
        var isMonthly = document.getElementById('upload_kpi_id').dataset.frekuensi === 'Monthly';
        var formData = new FormData();
        formData.append('kpi_individu_id', document.getElementById('upload_kpi_id').value);
        formData.append('kuartal', document.getElementById('upload_kuartal').value);
        if(bulan){ formData.append('bulan', bulan); }
        formData.append('tahun', PERIODE_AKTIF);
        if(isMonthly){
            formData.append('persentase_capaian', document.getElementById('persentase_capaian').value);
            formData.append('klaim_skor', document.getElementById('klaim_skor').value);
        } else {
            formData.append('target_angka', nilaiAngka('target_angka_input'));
            formData.append('satuan_realisasi', document.getElementById('satuan_realisasi_input').value.trim());
            formData.append('realisasi', nilaiAngka('realisasi_input'));
        }
        formData.append('catatan_karyawan', document.getElementById('catatan_karyawan').value);
        fileTerpilih.forEach(function(file){
            formData.append('dokumen_pendukung[]', file);
        });
        fileDihapus.forEach(function(i){ formData.append('hapus_dokumen[]', fileLama[i]); });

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
    var isMonthly = document.getElementById('upload_kpi_id').dataset.frekuensi === 'Monthly';
    if(isMonthly){
        if(!document.getElementById('klaim_skor').value){
            tampilkanError('pesanUploadCapaian', 'Isi Persentase Capaian dulu, ya.');
            return;
        }
    } else {
        var targetVal = nilaiAngka('target_angka_input');
        var satuanVal = document.getElementById('satuan_realisasi_input').value.trim();
        var realisasiVal = nilaiAngka('realisasi_input');
        if(targetVal === '' || isNaN(parseFloat(targetVal)) || parseFloat(targetVal) < 0){
            tampilkanError('pesanUploadCapaian', 'Isi Target dulu, ya.');
            return;
        }
        if(!satuanVal){
            tampilkanError('pesanUploadCapaian', 'Isi Satuan dulu, ya.');
            return;
        }
        if(realisasiVal === '' || isNaN(parseFloat(realisasiVal)) || parseFloat(realisasiVal) < 0){
            tampilkanError('pesanUploadCapaian', 'Isi Realisasi dulu, ya.');
            return;
        }
    }
    var jumlahDokumen = fileLama.length - fileDihapus.size + fileTerpilih.length;
    if(jumlahDokumen < 1){
        tampilkanError('pesanUploadCapaian', 'Upload minimal 1 dokumen pendukung dulu, ya.');
        return;
    }
    if(jumlahDokumen > 10){
        tampilkanError('pesanUploadCapaian', 'Maksimum 10 file dokumen pendukung.');
        return;
    }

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
            tampilkanSukses('pesanUploadCapaian', 'Evidence tersimpan sebagai draft, belum dikirim ke atasan.');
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

function renderPanelKirim(kirim){
    document.getElementById('panelKirim').innerHTML = Object.keys(kirim || {}).map(function(q){
        var s = kirim[q];
        var siap = s.kurang.length === 0;
        return '<div class="flex flex-wrap items-center justify-between gap-3 border border-amber-200 bg-amber-50 rounded-lg p-3 mt-3 text-sm">' +
            '<div class="min-w-0"><strong>'+q+'</strong>: '+s.ids.length+' evidence tersimpan, belum dikirim ('+s.jumlah_lengkap+' dari '+s.jumlah_wajib+' KPI sudah ada evidence).' +
            (siap ? '' : '<div class="text-xs text-slate-600 mt-1">Masih perlu evidence: '+s.kurang.map(escapeHtml).join(', ')+'</div>') + '</div>' +
            (siap ? '<button type="button" class="btn-success btn-sm shrink-0" onclick="konfirmasiKirim(\''+q+'\', '+s.ids.length+');">Kirim ke Atasan</button>' : '') +
        '</div>';
    }).join('');
}

function konfirmasiKirim(kuartal, jumlah){
    pakKonfirmasi(
        'Anda akan mengirim '+jumlah+' evidence KPI untuk '+pakNamaKuartal(kuartal)+'. Setelah dikirim, evidence bersifat final: tidak dapat diubah, diganti, maupun dihapus, kecuali dikembalikan oleh atasan untuk diperbaiki. Pastikan seluruh isian dan dokumen sudah benar.',
        function(){
            kosongkanPesan('pesanKirim');
            tanganiResponse(
                fetch(ROUTE.kirim, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                    body: new URLSearchParams({ kuartal: kuartal, tahun: PERIODE_AKTIF })
                }),
                'pesanKirim',
                function(){
                    tampilkanSukses('pesanKirim', 'Evidence '+pakNamaKuartal(kuartal)+' berhasil dikirim ke atasan.');
                    loadKpiIndividu().then(function(){ document.getElementById('pesanKirim').scrollIntoView({ behavior: 'smooth', block: 'nearest' }); });
                },
                loadKpiIndividu
            );
        },
        { judul: 'Kirim Evidence '+pakNamaKuartal(kuartal)+' ke Atasan?', labelSetuju: 'Ya, Kirim', gaya: 'btn-success' }
    );
}

function hapusDraftCapaian(id, kpiId){
    pakKonfirmasi('Hapus evidence draft ini beserta dokumennya?', function(){
        fetch(ROUTE.capaian + '/' + id, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' } })
            .then(function(r){ if(!r.ok) return extractErrorMessage(r).then(function(m){ pakInfo('Gagal Menghapus', m); }); })
            .finally(function(){ lihatDetail(kpiId); loadKpiIndividu(); });
    });
}

function bukaImporExcel(){
    document.getElementById('fileImporExcel').value = '';
    resetPratinjauImpor();
    pakModalOpen('modalImporExcel');
}

function resetPratinjauImpor(){
    kosongkanPesan('pesanImporExcel');
    document.getElementById('hasilPratinjauImpor').classList.add('hidden');
    document.getElementById('tombolAjukanImpor').classList.add('hidden');
    document.getElementById('imporWarningBox').classList.add('hidden');
    document.getElementById('imporWarningBox').innerHTML = '';
    document.getElementById('bodyPratinjauImpor').innerHTML = '';
}

function periksaFileImpor(btnEl){
    kosongkanPesan('pesanImporExcel');
    var input = document.getElementById('fileImporExcel');
    if(!input.files || !input.files[0]){
        tampilkanError('pesanImporExcel', 'Pilih file Excel (.xlsx) terlebih dahulu.');
        return;
    }

    document.getElementById('hasilPratinjauImpor').classList.add('hidden');
    document.getElementById('tombolAjukanImpor').classList.add('hidden');

    var formData = new FormData();
    formData.append('file', input.files[0]);
    formData.append('konfirmasi', '0');

    tanganiResponse(
        fetch(ROUTE.impor, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: formData
        }),
        'pesanImporExcel',
        function(res){
            document.getElementById('imporPeriode').textContent = res.periode;
            document.getElementById('imporJumlahKpi').textContent = res.jumlah_kpi + ' KPI';
            document.getElementById('imporTotalBobot').textContent = formatAngka(res.total_bobot) + '%';

            var warningBox = document.getElementById('imporWarningBox');
            if(res.warning && res.warning.length > 0){
                warningBox.innerHTML = '<div class="font-semibold mb-1">Perhatian:</div><ul class="list-disc pl-5 space-y-0.5 mb-0">' +
                    res.warning.map(function(w){ return '<li>' + escapeHtml(w) + '</li>'; }).join('') + '</ul>';
                warningBox.classList.remove('hidden');
            } else {
                warningBox.innerHTML = '';
                warningBox.classList.add('hidden');
            }

            var tbody = document.getElementById('bodyPratinjauImpor');
            tbody.innerHTML = (res.daftar || []).map(function(item){
                var bobotTeks = item.sub === 'KPI Wajib' ? '-' : (formatAngka(item.bobot) + '%');
                return '<tr>' +
                    '<td class="whitespace-nowrap tabular-nums">' + escapeHtml(item.no_urut) + '</td>' +
                    '<td>' + escapeHtml(item.nama) + '</td>' +
                    '<td class="whitespace-nowrap">' + renderBadgeTipeKpi(item.sub) + '</td>' +
                    '<td class="text-right whitespace-nowrap tabular-nums">' + bobotTeks + '</td>' +
                    '<td class="whitespace-nowrap">' + escapeHtml(item.frekuensi) + '</td>' +
                '</tr>';
            }).join('');

            document.getElementById('hasilPratinjauImpor').classList.remove('hidden');
            document.getElementById('tombolAjukanImpor').classList.remove('hidden');
        },
        undefined,
        btnEl
    );
}

function ajukanImporExcel(btnEl){
    kosongkanPesan('pesanImporExcel');
    var input = document.getElementById('fileImporExcel');
    if(!input.files || !input.files[0]){
        tampilkanError('pesanImporExcel', 'Pilih file Excel (.xlsx) terlebih dahulu.');
        return;
    }

    var formData = new FormData();
    formData.append('file', input.files[0]);
    formData.append('konfirmasi', '1');

    tanganiResponse(
        fetch(ROUTE.impor, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: formData
        }),
        'pesanImporExcel',
        function(res){
            pakModalClose('modalImporExcel');
            var wadahPesan = document.getElementById('pesanImporHalaman');
            wadahPesan.classList.remove('hidden');
            tampilkanSukses('pesanImporHalaman', 'Berhasil mengimpor ' + res.jumlah_kpi + ' KPI dan diajukan ke atasan.');
            loadKpiIndividu().then(function(){
                wadahPesan.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            });
        },
        undefined,
        btnEl
    );
}

document.addEventListener('DOMContentLoaded', function(){
    var ikonImpor = document.getElementById('ikonImporExcel');
    if(ikonImpor && window.pakIcon && window.LucideIcons){
        ikonImpor.innerHTML = pakIcon(LucideIcons.Upload, 15);
    }
    loadKpiIndividu();
    document.getElementById('upload_kuartal').addEventListener('change', function(){
        if(document.getElementById('upload_kpi_id').dataset.frekuensi === 'Monthly'){
            renderPilihanBulan();
        } else {
            perbaruiKunciSatuan(kpiPerId[document.getElementById('upload_kpi_id').value]);
            isiIsianKuartalModal();
        }
    });
});
</script>
@endsection
