@extends('layouts.app')

@section('title', 'Laporan KPI Individu - PAK Laravel')

@section('page-title', 'Laporan KPI Individu')
@section('page-subtitle', 'Rekap capaian KPI Individu seluruh karyawan. Klik baris untuk lihat rincian & kelola KPI.')
@section('page-actions')
    <a href="{{ route('laporan.kpi.status-pengisian') }}" class="btn-outline-primary btn-sm">Status Pengisian KPI</a>
    <a href="{{ route('dashboard') }}" class="btn-secondary btn-sm">Kembali ke Dashboard</a>
@endsection

@section('content')
<div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-6">
    <div class="bg-white border border-slate-200 rounded-lg p-4">
        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Total Karyawan</p>
        <p class="text-2xl font-bold text-slate-900 mt-1" id="ringkasanTotalKaryawan">0</p>
    </div>
    <div class="bg-white border border-slate-200 rounded-lg p-4">
        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Rata-rata Pencapaian</p>
        <p class="text-2xl font-bold text-slate-900 mt-1" id="ringkasanRataPencapaian">0%</p>
    </div>
    <div class="bg-white border border-slate-200 rounded-lg p-4">
        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Menunggu Persetujuan Target KPI</p>
        <p class="text-2xl font-bold text-amber-600 mt-1" id="ringkasanPendingTargetKpi">0</p>
    </div>
    <div class="bg-white border border-slate-200 rounded-lg p-4">
        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Menunggu Persetujuan Capaian</p>
        <p class="text-2xl font-bold text-amber-600 mt-1" id="ringkasanPendingCapaian">0</p>
    </div>
</div>

<div class="card mb-6" x-data="{ tabPersetujuan: 'target' }">
    <div class="card-header !p-0">
        <ul class="flex gap-1 px-5 pt-2" role="tablist">
            <li class="nav-item">
                <a href="#" @click.prevent="tabPersetujuan = 'target'"
                   :class="tabPersetujuan === 'target' ? 'border-teal-600 text-teal-600' : 'border-transparent text-slate-500 hover:text-slate-700'"
                   class="inline-block px-4 py-2.5 text-sm font-semibold border-b-2 cursor-pointer">Persetujuan Target KPI <span class="badge-warning ml-1" id="badgeJumlahPending">0</span></a>
            </li>
            <li class="nav-item">
                <a href="#" @click.prevent="tabPersetujuan = 'capaian'"
                   :class="tabPersetujuan === 'capaian' ? 'border-teal-600 text-teal-600' : 'border-transparent text-slate-500 hover:text-slate-700'"
                   class="inline-block px-4 py-2.5 text-sm font-semibold border-b-2 cursor-pointer">Persetujuan Capaian <span class="badge-warning ml-1" id="badgeJumlahPendingCapaian">0</span></a>
            </li>
            <li class="nav-item">
                <a href="#" @click.prevent="tabPersetujuan = 'wajib'; loadKpiWajib();"
                   :class="tabPersetujuan === 'wajib' ? 'border-teal-600 text-teal-600' : 'border-transparent text-slate-500 hover:text-slate-700'"
                   class="inline-block px-4 py-2.5 text-sm font-semibold border-b-2 cursor-pointer">KPI Wajib</a>
            </li>
            <li class="nav-item">
                <a href="#" @click.prevent="tabPersetujuan = 'pr'; loadPunishmentReward();"
                   :class="tabPersetujuan === 'pr' ? 'border-teal-600 text-teal-600' : 'border-transparent text-slate-500 hover:text-slate-700'"
                   class="inline-block px-4 py-2.5 text-sm font-semibold border-b-2 cursor-pointer">Punishment/Reward</a>
            </li>
        </ul>
    </div>
    <div class="card-body">
        <div x-show="tabPersetujuan === 'target'">
            <div id="pesanApproval" class="mb-3"></div>
            <div id="kontrolApproval"></div>
            <div id="isiApproval"><p class="text-muted">Memuat...</p></div>
            <div id="navApproval"></div>
        </div>
        <div x-show="tabPersetujuan === 'capaian'" x-cloak>
            <div id="pesanApprovalCapaian" class="mb-3"></div>
            <div id="kontrolApprovalCapaian"></div>
            <div id="isiApprovalCapaian"><p class="text-muted">Memuat...</p></div>
            <div id="navApprovalCapaian"></div>
        </div>
        <div x-show="tabPersetujuan === 'wajib'" x-cloak>
            <div id="kontrolKpiWajib"></div>
            <div id="bodyKpiWajib" class="space-y-2"></div>
            <div id="navKpiWajib"></div>
        </div>
        <div x-show="tabPersetujuan === 'pr'" x-cloak>
            <p class="text-sm text-slate-500 mb-4">Kurangi atau tambah pencapaian KPI akhir karyawan (poin persen), berlaku ke satu karyawan atau semua karyawan pada periode yang dipilih di atas.</p>
            <div id="pesanPr" class="mb-4"></div>
            <form id="formPr" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end mb-4">
                <div>
                    <label class="form-label">NIK Karyawan <span class="font-normal text-slate-500">(opsional)</span></label>
                    <input class="form-input" id="pr_nik" type="text" placeholder="Kosongkan = semua karyawan">
                </div>
                <div class="relative" x-data="pakDropdown('pr_tipe')" @click.outside="open = false">
                    <label class="form-label">Tipe</label>
                    <select class="sr-only" id="pr_tipe">
                        <option value="punishment">Punishment (kurangi)</option>
                        <option value="reward">Reward (tambah)</option>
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
                    <label class="form-label">Persen</label>
                    <input class="form-input" id="pr_persen" type="number" min="1" max="100" value="10" required>
                </div>
                <div class="sm:col-span-2 lg:col-span-2">
                    <label class="form-label">Alasan <span class="font-normal text-slate-500">(opsional)</span></label>
                    <input class="form-input" id="pr_alasan" type="text" placeholder="Mis. Tidak submit laporan bulanan tepat waktu">
                </div>
                <div>
                    <button type="button" class="btn-primary w-full" onclick="simpanPr();">Terapkan</button>
                </div>
            </form>
            <p class="text-xs text-slate-500 mb-4">Menerapkan ke karyawan/periode yang sudah punya punishment atau reward akan MENIMPA yang lama (bukan menumpuk).</p>
            <div id="kontrolPr"></div>
            <div class="overflow-x-auto">
            <table class="table-modern">
                <thead><tr><th>NIK</th><th>Nama</th><th>Departemen</th><th>Pencapaian KPI</th><th>Status</th><th class="w-20">Aksi</th></tr></thead>
                <tbody id="bodyPr"></tbody>
            </table>
            </div>
            <div id="navPr"></div>
        </div>
    </div>
</div>

<div class="card mb-6">
    <div class="card-body">
        <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-4 mb-5 pb-5 border-b border-slate-100">
            <div class="flex flex-wrap items-end gap-3">
                <div class="relative" x-data="pakDropdown('cariPeriode')" @click.outside="open = false">
                    <label class="form-label">Periode</label>
                    <select class="sr-only" id="cariPeriode">
                        @foreach($opsiPeriode as $p)
                            <option value="{{ $p }}" @selected($p === $periodeAktif)>{{ $p }}</option>
                        @endforeach
                    </select>
                    <button type="button" class="form-select w-28 flex items-center justify-between" @click="toggle()">
                        <span x-text="label"></span>
                    </button>
                    <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                        <template x-for="opt in options" :key="opt.value">
                            <li class="dropdown-option" :class="{ active: opt.value === value }" @click="pilih(opt.value)" x-text="opt.text"></li>
                        </template>
                    </ul>
                </div>
                <div class="relative" x-data="pakDropdown('cariDepartemen', 'Semua Departemen')" @click.outside="open = false">
                    <label class="form-label">Departemen</label>
                    <select class="sr-only" id="cariDepartemen">
                        <option value="">Semua Departemen</option>
                        @foreach($opsiDepartemen as $dep)
                            <option value="{{ $dep }}">{{ in_array($dep, $departemenContoh, true) ? "{$dep} [Contoh]" : $dep }}</option>
                        @endforeach
                    </select>
                    <button type="button" class="form-select w-56 flex items-center justify-between" @click="toggle()">
                        <span :class="{ 'form-select-placeholder': !label }" x-text="label || placeholder"></span>
                    </button>
                    <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                        <template x-for="opt in options" :key="opt.value">
                            <li class="dropdown-option" :class="{ active: opt.value === value }" @click="pilih(opt.value)" x-text="opt.text"></li>
                        </template>
                    </ul>
                </div>
                <div class="relative" x-data="pakDropdown('cariRentang', 'Semua Rentang')" @click.outside="open = false">
                    <label class="form-label">Rentang Pencapaian</label>
                    <select class="sr-only" id="cariRentang">
                        <option value="">Semua Rentang</option>
                        <option value="rendah">Merah (&lt; 40%)</option>
                        <option value="sedang">Kuning (40–79%)</option>
                        <option value="tinggi">Hijau (&ge; 80%)</option>
                    </select>
                    <button type="button" class="form-select w-44 flex items-center justify-between" @click="toggle()">
                        <span :class="{ 'form-select-placeholder': !label }" x-text="label || placeholder"></span>
                    </button>
                    <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                        <template x-for="opt in options" :key="opt.value">
                            <li class="dropdown-option" :class="{ active: opt.value === value }" @click="pilih(opt.value)" x-text="opt.text"></li>
                        </template>
                    </ul>
                </div>
                <button type="button" class="btn-primary" onclick="loadRekap();">Cari</button>
            </div>
            <div class="flex gap-2">
                <a id="linkExportPdf" href="#" class="btn-outline-danger" target="_blank">Export PDF</a>
                <a id="linkExportExcel" href="#" class="btn-outline-success">Export Excel</a>
            </div>
        </div>
        <div id="kontrolRekap"></div>
        <div class="overflow-x-auto">
        <table class="table-modern">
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

<!-- Modal Rincian KPI per-karyawan -->
<div class="modal" id="modalDetail" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog modal-lg">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900" id="judulDetail">Rincian KPI</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5" style="max-height:calc(100vh - 260px);overflow-y:auto;">
        <div id="pesanDetail" class="mb-3"></div>
        <div id="isiDetail"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-primary btn-sm" onclick="bukaIsiKpi(null);">+ Tambah KPI</button>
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
        <div>
          <p class="text-xs text-slate-400 mb-0.5">Rincian KPI &rsaquo; <span id="judulModalIsiKpiKonteks"></span></p>
          <h5 class="modal-title !font-semibold !text-slate-900 !mb-0" id="judulModalIsiKpi">Tambah KPI Baru</h5>
        </div>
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

<!-- Modal Tolak KPI (approval admin, per-orang -- semua KPI karyawan ini sekaligus) -->
<div class="modal" id="modalTolakApproval" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Tolak Usulan KPI</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <input type="hidden" id="tolak_nik" value="">
        <p class="text-sm text-slate-600" id="tolak_ringkasan"></p>
        <label class="form-label mt-3">Catatan Penolakan</label>
        <textarea class="form-input" id="tolak_catatan" rows="3" placeholder="Jelaskan alasan penolakan supaya karyawan bisa revisi" required></textarea>
        <div id="pesanTolak" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-danger" onclick="konfirmasiTolakApproval(this);">Tolak KPI</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Approve KPI (approval admin, per-orang -- catatan opsional, beda dr tolak yg wajib) -->
<div class="modal" id="modalApproveKpi" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Approve Usulan KPI</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <input type="hidden" id="approve_admin_nik" value="">
        <p class="text-sm text-slate-600" id="approve_admin_ringkasan"></p>
        <label class="form-label mt-3">Catatan (opsional)</label>
        <textarea class="form-input" id="approve_admin_catatan" rows="3" placeholder="Catatan tambahan, kalau ada"></textarea>
        <div id="pesanApproveAdmin" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4 !flex-col !items-stretch !gap-3">
        <p class="text-sm text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2.5">Pastikan Anda sudah membaca rincian KPI karyawan ini sebelum menyetujui — sistem tidak mengunci tombol ini secara otomatis.</p>
        <div class="flex justify-end gap-2">
          <button type="button" class="btn-secondary" @click="open = false">Batal</button>
          <button type="button" class="btn-success" onclick="konfirmasiApproveAdmin(this);">Approve</button>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Modal Kembalikan capaian (gate akhir admin) -->
<div class="modal" id="modalKembalikanCapaian" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Kembalikan Capaian</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <input type="hidden" id="kembalikan_capaian_admin_id" value="">
        <label class="form-label">Catatan</label>
        <textarea class="form-input" id="kembalikan_capaian_admin_catatan" rows="3" placeholder="Jelaskan alasan pengembalian" required></textarea>
        <div id="pesanKembalikanCapaian" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-danger" onclick="konfirmasiKembalikanCapaian(this);">Kembalikan</button>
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
    data: "{{ route('laporan.kpi.data') }}",
    detail: "{{ route('laporan.kpi.detail') }}",
    kpiWajib: "{{ route('laporan.kpi.kpi-wajib') }}",
    prData: "{{ route('master-data.punishment-reward.data') }}",
    prStore: "{{ route('master-data.punishment-reward.store') }}",
    prDestroy: "{{ route('master-data.punishment-reward.destroy') }}",
    kpiStoreBase: "{{ url('/master-data/kpi-individu') }}",
    approvalPending: "{{ route('kpi-approval.pending') }}",
    approvalBase: "{{ url('/kpi-approval') }}",
    approvalCapaianPending: "{{ route('penilaian-capaian-approval.pending') }}",
    approvalCapaianBase: "{{ url('/penilaian-capaian-approval') }}",
    riwayatTargetKpiBase: "{{ url('/kpi-riwayat/target-kpi') }}",
    riwayatCapaianBase: "{{ url('/kpi-riwayat/capaian') }}",
    exportPdf: "{{ route('laporan.kpi.export.pdf') }}",
    exportExcel: "{{ route('laporan.kpi.export.excel') }}",
};

function updateLinkExport(){
    var periode = document.getElementById('cariPeriode').value;
    var departemen = document.getElementById('cariDepartemen').value;
    var qs = '?periode=' + periode + '&departemen=' + encodeURIComponent(departemen);
    document.getElementById('linkExportPdf').href = ROUTE.exportPdf + qs;
    document.getElementById('linkExportExcel').href = ROUTE.exportExcel + qs;
}

// NIK karyawan yang panel detailnya sedang terbuka -- di-set oleh bukaDetail().
let nikAktif = null;

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

/* ---------------- Approval KPI (gate akhir admin) ---------------- */

// Cache data terakhir (grouped per karyawan) -- dipakai bukaTolakApproval utk ambil nama
// karyawan & jumlah KPI tanpa fetch ulang, krn modal cuma butuh nik.
var approvalData = [];

const tabelApproval = pakTabel({
    body: 'isiApproval',
    kontrol: 'kontrolApproval',
    navigasi: 'navApproval',
    kosong: 'Tidak ada usulan KPI yang menunggu approval Anda.',
    kosongBaris: function(pesan){ return '<p class="text-muted">'+pesan+'</p>'; },
    baris: function(k){
        var kartu = document.createElement('div');
        kartu.className = 'border border-slate-200 rounded-lg p-4 mb-3';
        var detailHtml = k.kpi_list.map(function(kpi){
            return '<div class="pb-2 border-b border-slate-100 last:border-0 last:pb-0">' +
                '<strong class="text-slate-800">'+escapeHtml(kpi.nama)+'</strong>' +
                '<div class="text-xs text-muted mt-0.5">Target : '+escapeHtml(kpi.target||'Belum diatur')+' &middot; Bobot : '+(parseFloat(kpi.bobot) > 0 ? parseFloat(kpi.bobot).toFixed(0)+'%' : 'Belum ditentukan')+'</div>' +
                (kpi.definisi ? '<div class="text-xs text-muted mt-0.5">Definisi : '+escapeHtml(kpi.definisi)+'</div>' : '') +
                (kpi.tujuan_kpi ? '<div class="text-xs text-muted mt-0.5">Tujuan KPI : '+escapeHtml(kpi.tujuan_kpi)+'</div>' : '') +
                (kpi.formula_penilaian ? '<div class="text-xs text-muted mt-0.5">Formula Penilaian : '+escapeHtml(kpi.formula_penilaian)+'</div>' : '') +
                '<div class="text-xs text-slate-600 mt-1">Skor Atasan 1 : <strong>'+(kpi.skor_atasan ?? '-')+' / 4</strong> &middot; Skor Atasan 2 : <strong>'+(kpi.skor_atasan_2 ?? '-')+' / 4</strong></div>' +
                (kpi.catatan_atasan_2 ? '<div class="text-xs text-teal-700 mt-0.5 bg-teal-50 rounded px-2 py-1">Catatan Atasan 2 : '+escapeHtml(kpi.catatan_atasan_2)+'</div>' : '') +
                '<div class="text-xs text-teal-700 mt-0.5 cursor-pointer hover:underline" onclick="event.stopPropagation(); bukaRiwayat(\'target-kpi\', '+kpi.id+');">Lihat riwayat keputusan</div>' +
                '</div>';
        }).join('');
        kartu.innerHTML =
            '<div class="flex items-start justify-between gap-3">' +
                '<div class="min-w-0 flex-1 cursor-pointer" onclick="toggleDetailApproval(\''+k.karyawan_nik+'\');">' +
                    '<div class="flex items-center gap-1.5">' +
                        '<span class="text-slate-400 transition-transform inline-block" id="panah-approval-'+k.karyawan_nik+'">&#9656;</span>' +
                        '<strong class="text-slate-900">'+escapeHtml(k.karyawan_nama)+'</strong>' +
                    '</div>' +
                    '<div class="text-sm text-muted mt-0.5 pl-5">'+escapeHtml(k.karyawan_nik)+' &middot; '+k.jumlah_kpi+' KPI menunggu approval</div>' +
                '</div>' +
                '<div class="flex gap-2 shrink-0">' +
                    '<button type="button" class="btn-success btn-sm" onclick="bukaApproveAdmin(\''+k.karyawan_nik+'\');">Approve</button>' +
                    '<button type="button" class="btn-danger btn-sm" onclick="bukaTolakApproval(\''+k.karyawan_nik+'\');">Tolak</button>' +
                '</div>' +
            '</div>' +
            '<div class="hidden mt-3 pl-5 pt-3 border-t border-slate-100 text-sm space-y-2" id="detail-approval-'+k.karyawan_nik+'">' +
                detailHtml +
            '</div>';
        return kartu;
    },
});

function loadApproval(){
    var periode = document.getElementById('cariPeriode').value;
    expandedApproval.clear();
    fetch(ROUTE.approvalPending + '?periode=' + periode, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            var data = res.pesan === 'berhasil' ? res.data : [];
            approvalData = data;
            document.getElementById('badgeJumlahPending').textContent = data.length;
            document.getElementById('ringkasanPendingTargetKpi').textContent = data.length;
            tabelApproval.set(data);
        });
}

// Nik/id yang detailnya sudah dibuka -- guard anti rubber-stamp, admin wajib lihat rincian
// KPI/capaian dulu sebelum bisa approve massal per-orang. Direset otomatis tiap loadApproval()/
// loadApprovalCapaian() (data baru = harus dibuka lagi). Ini guard UI-only (anti-kecerobohan),
// bukan proteksi keamanan -- endpoint approve sendiri tetap bisa dipanggil langsung dari luar UI.
var expandedApproval = new Set();
var expandedCapaian = new Set();

function toggleDetailApproval(nik){
    var detail = document.getElementById('detail-approval-'+nik);
    var panah = document.getElementById('panah-approval-'+nik);
    if(!detail) return;
    var terbuka = !detail.classList.contains('hidden');
    detail.classList.toggle('hidden', terbuka);
    panah.style.transform = terbuka ? '' : 'rotate(90deg)';
    expandedApproval.add(nik);
}

function toggleDetailCapaian(id){
    var detail = document.getElementById('detail-capaian-'+id);
    var panah = document.getElementById('panah-capaian-'+id);
    if(!detail) return;
    var terbuka = !detail.classList.contains('hidden');
    detail.classList.toggle('hidden', terbuka);
    if(panah){ panah.style.transform = terbuka ? '' : 'rotate(90deg)'; }
    expandedCapaian.add(id);
}

function bukaApproveAdmin(nik){
    kosongkanPesan('pesanApproval');
    if(!expandedApproval.has(nik)){
        tampilkanError('pesanApproval', 'Buka rincian KPI karyawan ini dulu sebelum approve.');
        return;
    }
    var k = approvalData.find(function(item){ return item.karyawan_nik === nik; });
    document.getElementById('approve_admin_nik').value = nik;
    document.getElementById('approve_admin_ringkasan').textContent = k
        ? 'Setujui '+k.jumlah_kpi+' usulan KPI milik '+k.karyawan_nama+'? Semua akan aktif sekaligus.'
        : 'Setujui semua usulan KPI karyawan ini?';
    document.getElementById('approve_admin_catatan').value = '';
    document.getElementById('pesanApproveAdmin').innerHTML = '';
    pakModalOpen('modalApproveKpi');
}

function konfirmasiApproveAdmin(btnEl){
    kosongkanPesan('pesanApproveAdmin');
    var nik = document.getElementById('approve_admin_nik').value;
    var periode = document.getElementById('cariPeriode').value;
    var body = new URLSearchParams();
    body.append('catatan_approve', document.getElementById('approve_admin_catatan').value);

    tanganiResponse(
        fetch(ROUTE.approvalBase + '/' + encodeURIComponent(nik) + '/approve?periode=' + periode, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanApproveAdmin',
        function(res){
            pakModalClose('modalApproveKpi');
            loadApproval();
            loadRekap();
        },
        undefined,
        btnEl
    );
}

function bukaTolakApproval(nik){
    var k = approvalData.find(function(item){ return item.karyawan_nik === nik; });
    document.getElementById('tolak_nik').value = nik;
    document.getElementById('tolak_ringkasan').textContent = k
        ? 'Tolak '+k.jumlah_kpi+' usulan KPI milik '+k.karyawan_nama+'? Semua akan ditolak & balik ke karyawan sekaligus.'
        : 'Tolak semua usulan KPI karyawan ini?';
    document.getElementById('tolak_catatan').value = '';
    document.getElementById('pesanTolak').innerHTML = '';
    pakModalOpen('modalTolakApproval');
}

function konfirmasiTolakApproval(btnEl){
    kosongkanPesan('pesanTolak');
    var nik = document.getElementById('tolak_nik').value;
    var periode = document.getElementById('cariPeriode').value;
    var body = new URLSearchParams();
    body.append('catatan_penolakan', document.getElementById('tolak_catatan').value);

    tanganiResponse(
        fetch(ROUTE.approvalBase + '/' + encodeURIComponent(nik) + '/reject?periode=' + periode, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanTolak',
        function(res){
            pakModalClose('modalTolakApproval');
            loadApproval();
            loadRekap();
        },
        undefined,
        btnEl
    );
}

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
                html += '<div class="text-sm"><strong class="'+(KELAS_AKSI_RIWAYAT[r.aksi]||'')+'">'+(LABEL_AKSI_RIWAYAT[r.aksi]||r.aksi)+'</strong> oleh '+(LABEL_TINGKAT_RIWAYAT[r.tingkat]||r.tingkat)+' ('+escapeHtml(r.oleh)+')</div>';
                html += '<div class="text-xs text-muted mt-0.5">'+r.tanggal+'</div>';
                if(r.catatan){ html += '<div class="text-sm text-slate-600 mt-1">'+escapeHtml(r.catatan)+'</div>'; }
                html += '</div>';
            });
            html += '</div>';
            document.getElementById('isiRiwayat').innerHTML = html;
        });
}

/* ---------------- Approval Capaian (gate akhir admin, rantai penilaian capaian) ---------------- */

const tabelApprovalCapaian = pakTabel({
    body: 'isiApprovalCapaian',
    kontrol: 'kontrolApprovalCapaian',
    navigasi: 'navApprovalCapaian',
    kosong: 'Tidak ada penilaian capaian yang menunggu approval Anda.',
    kosongBaris: function(pesan){ return '<p class="text-muted">'+pesan+'</p>'; },
    baris: function(c){
        var kartu = document.createElement('div');
        kartu.className = 'border border-slate-200 rounded-lg p-4 mb-3';
        var dokumenHtml = '';
        if(c.dokumen && c.dokumen.length > 0){
            dokumenHtml = '<div class="text-sm flex flex-wrap gap-x-3 gap-y-1">' +
                c.dokumen.map(function(nama, i){
                    return '<a href="/storage/fileKpiIndividu/'+nama+'" target="_blank" class="text-teal-700 hover:underline">Bukti '+(i+1)+'</a>';
                }).join('') +
                '</div>';
        }
        var selisih = kelasSelisihKlaim(c.klaim_skor, c.skor_final);
        var klaimHtml = 'Klaim karyawan: <strong>'+parseFloat(c.persentase_capaian).toFixed(2)+'%</strong> ('+labelBucketProgres(c.klaim_skor)+') &middot; Skor final dari Atasan 1: <strong>'+(c.skor_final ?? '-')+' / 4</strong>';
        var klaimBaris = selisih.signifikan
            ? '<div class="text-sm mt-1 pl-5 bg-amber-50 border-l-2 border-amber-400 rounded px-2 py-1">&#9888; Selisih besar dgn klaim karyawan — '+klaimHtml+'</div>'
            : '<div class="text-sm text-slate-600 mt-1 pl-5">'+klaimHtml+'</div>';
        kartu.innerHTML =
            '<div class="flex items-start justify-between gap-3">' +
                '<div class="min-w-0 flex-1 cursor-pointer" onclick="toggleDetailCapaian('+c.id+');">' +
                    '<div class="flex items-center gap-1.5">' +
                        '<span class="text-slate-400 transition-transform inline-block" id="panah-capaian-'+c.id+'">&#9656;</span>' +
                        '<strong class="text-slate-900">'+escapeHtml(c.kpi_nama)+'</strong> — '+c.kuartal +
                    '</div>' +
                    '<div class="text-sm text-muted mt-0.5 pl-5">'+escapeHtml(c.karyawan_nama)+' ('+escapeHtml(c.karyawan_nik)+')</div>' +
                    klaimBaris +
                    '<div class="pl-5 mt-1">'+renderProgressBar(c.capaian, c.kuartal_wajib)+renderAvgLabel(c.achievement)+'</div>' +
                '</div>' +
                '<div class="flex gap-2 shrink-0">' +
                    '<button type="button" class="btn-success btn-sm" onclick="approveCapaianAdmin('+c.id+', this);">Approve</button>' +
                    '<button type="button" class="btn-danger btn-sm" onclick="bukaKembalikanCapaian('+c.id+');">Kembalikan</button>' +
                '</div>' +
            '</div>' +
            '<div class="hidden mt-3 pl-5 pt-3 border-t border-slate-100 text-sm space-y-2" id="detail-capaian-'+c.id+'">' +
                (c.catatan_karyawan ? '<div class="text-sm text-muted">Penjelasan evidence karyawan: '+escapeHtml(c.catatan_karyawan)+'</div>' : '') +
                (c.catatan_atasan_2 ? '<div class="text-sm text-teal-700 bg-teal-50 rounded px-2 py-1">Catatan Atasan 2: '+escapeHtml(c.catatan_atasan_2)+'</div>' : '') +
                dokumenHtml +
                '<div class="text-xs text-teal-700 cursor-pointer hover:underline" onclick="bukaRiwayat(\'capaian\', '+c.id+');">Lihat riwayat keputusan</div>' +
            '</div>';
        return kartu;
    },
});

function loadApprovalCapaian(){
    var periode = document.getElementById('cariPeriode').value;
    expandedCapaian.clear();
    fetch(ROUTE.approvalCapaianPending + '?periode=' + periode, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            var data = res.pesan === 'berhasil' ? res.data : [];
            document.getElementById('badgeJumlahPendingCapaian').textContent = data.length;
            document.getElementById('ringkasanPendingCapaian').textContent = data.length;
            tabelApprovalCapaian.set(data);
        });
}

function approveCapaianAdmin(id, btnEl){
    kosongkanPesan('pesanApprovalCapaian');
    if(!expandedCapaian.has(id)){
        tampilkanError('pesanApprovalCapaian', 'Buka rincian capaian ini dulu sebelum approve.');
        return;
    }
    tanganiResponse(
        fetch(ROUTE.approvalCapaianBase + '/' + id + '/approve', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' }
        }),
        'pesanApprovalCapaian',
        function(res){ loadApprovalCapaian(); },
        undefined,
        btnEl
    );
}

function bukaKembalikanCapaian(id){
    document.getElementById('kembalikan_capaian_admin_id').value = id;
    document.getElementById('kembalikan_capaian_admin_catatan').value = '';
    document.getElementById('pesanKembalikanCapaian').innerHTML = '';
    pakModalOpen('modalKembalikanCapaian');
}

function konfirmasiKembalikanCapaian(btnEl){
    kosongkanPesan('pesanKembalikanCapaian');
    var id = document.getElementById('kembalikan_capaian_admin_id').value;
    var body = new URLSearchParams();
    body.append('catatan_pengembalian', document.getElementById('kembalikan_capaian_admin_catatan').value);

    tanganiResponse(
        fetch(ROUTE.approvalCapaianBase + '/' + id + '/kembalikan', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanKembalikanCapaian',
        function(res){
            pakModalClose('modalKembalikanCapaian');
            loadApprovalCapaian();
        },
        undefined,
        btnEl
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
        // Total Pencapaian dibatasi maks Total Bobot -- warna dihitung dari rasio thd bobot,
        // bukan thd 100% mutlak, spy adil utk karyawan dgn total bobot KPI < 100%.
        var rasio = rasioPencapaian(r);
        tr.innerHTML =
            '<td>'+escapeHtml(r.nik)+'</td>' +
            '<td><span class="text-teal-700 font-bold cursor-pointer hover:underline" onclick="bukaDetail(\''+r.nik+'\')">'+escapeHtml(r.nama)+'</span></td>' +
            '<td>'+escapeHtml(r.jabatan)+'</td>' +
            '<td>'+escapeHtml(r.departemen)+'</td>' +
            '<td>'+parseFloat(r.total_bobot).toFixed(2)+'%</td>' +
            '<td style="color:'+warnaSegmenJs(rasio)+';font-weight:600;">'+parseFloat(r.total_pencapaian).toFixed(2)+'%</td>';
        return tr;
    },
});

/* Rasio pencapaian/bobot, sama persis logic warna di tabelRekap.baris -- dipakai jg utk filter rentang. */
function rasioPencapaian(r){
    return parseFloat(r.total_bobot) > 0 ? (parseFloat(r.total_pencapaian) / parseFloat(r.total_bobot)) * 100 : null;
}

/* Filter rentang pencapaian (merah/kuning/hijau) -- client-side krn data per-periode sudah
   lengkap sekali fetch (puluhan-ratusan baris, bukan ribuan), tidak perlu query param baru. */
function terapkanFilterRentang(data){
    var rentang = document.getElementById('cariRentang').value;
    if(!rentang) return data;

    return data.filter(function(r){
        var rasio = rasioPencapaian(r);
        if(rasio === null) return false;
        if(rentang === 'rendah') return rasio < 40;
        if(rentang === 'sedang') return rasio >= 40 && rasio < 80;
        if(rentang === 'tinggi') return rasio >= 80;
        return true;
    });
}

function loadRekap(){
    tutupPanel();
    updateLinkExport();
    fetch(ROUTE.data + filterSekarang(), { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            var data = res.pesan === 'berhasil' ? res.data : [];
            data = terapkanFilterRentang(data);
            tabelRekap.set(data);

            document.getElementById('ringkasanTotalKaryawan').textContent = data.length;
            var rata = data.length > 0
                ? data.reduce(function(sum, r){ return sum + parseFloat(r.total_pencapaian); }, 0) / data.length
                : 0;
            document.getElementById('ringkasanRataPencapaian').textContent = rata.toFixed(2)+'%';
        });
}

/* Tab "KPI Wajib" -- dikelompokkan per karyawan (bukan 1 baris per KPI) supaya tidak
   ratusan baris rata kiri; tiap karyawan 1 baris ringkas, expand/collapse utk lihat daftar
   KPI Wajib miliknya. Data mentah tetap diambil flat dari ROUTE.kpiWajib (parsing tag
   [Reward]/[Punishment] tetap di controller), pengelompokan dilakukan di sini saat render. */
var kpiWajibDimuat = false;
var kpiWajibTerbuka = {};

const tabelKpiWajib = pakTabel({
    body: 'bodyKpiWajib',
    kontrol: 'kontrolKpiWajib',
    navigasi: 'navKpiWajib',
    kolom: 1,
    kosong: 'Belum ada data KPI Wajib pada periode ini',
    kosongBaris: function(pesan){
        return '<p class="text-center text-muted py-10">' + pesan + '</p>';
    },
    baris: function(karyawan){
        var terbuka = !!kpiWajibTerbuka[karyawan.karyawan_nik];
        var div = document.createElement('div');
        div.className = 'border border-slate-200 rounded-lg overflow-hidden';

        var header = document.createElement('button');
        header.type = 'button';
        header.className = 'w-full flex items-center justify-between gap-3 px-4 py-3 bg-slate-50 hover:bg-slate-100 text-left';
        header.innerHTML =
            '<span class="font-semibold text-slate-800">'+escapeHtml(karyawan.karyawan_nama)+' <span class="font-normal text-slate-500">('+escapeHtml(karyawan.karyawan_nik)+')</span></span>' +
            '<span class="flex items-center gap-2 text-sm text-slate-500 shrink-0">' +
                '<span class="badge-secondary">'+karyawan.items.length+' KPI Wajib</span>' +
                '<span class="text-slate-400 transition-transform" style="'+(terbuka ? 'transform:rotate(90deg)' : '')+'">'+pakIcon(window.LucideIcons.ChevronRight, 16)+'</span>' +
            '</span>';
        header.onclick = function(){
            kpiWajibTerbuka[karyawan.karyawan_nik] = !kpiWajibTerbuka[karyawan.karyawan_nik];
            tabelKpiWajib.render();
        };

        var isi = document.createElement('div');
        if(terbuka){
            var tabel = document.createElement('table');
            tabel.className = 'table-modern';
            tabel.innerHTML =
                '<thead><tr><th>KPI Wajib</th><th>Reward/Punishment</th><th>Data Konsolidasi</th></tr></thead>' +
                '<tbody>' + karyawan.items.map(function(item){
                    return '<tr>' +
                        '<td>'+escapeHtml(item.kpi_wajib)+'</td>' +
                        '<td>'+escapeHtml(item.reward_punishment)+'</td>' +
                        '<td>'+escapeHtml(item.data_konsolidasi)+'</td>' +
                    '</tr>';
                }).join('') + '</tbody>';
            var wadahTabel = document.createElement('div');
            wadahTabel.className = 'overflow-x-auto';
            wadahTabel.appendChild(tabel);
            isi.appendChild(wadahTabel);
        }

        div.append(header, isi);
        return div;
    },
});

function kelompokkanKpiWajib(data){
    var byNik = {};
    var urutan = [];
    data.forEach(function(item){
        if(!byNik[item.karyawan_nik]){
            byNik[item.karyawan_nik] = { karyawan_nik: item.karyawan_nik, karyawan_nama: item.karyawan_nama, items: [] };
            urutan.push(item.karyawan_nik);
        }
        byNik[item.karyawan_nik].items.push(item);
    });
    return urutan.map(function(nik){ return byNik[nik]; });
}

function loadKpiWajib(){
    if(kpiWajibDimuat) return;
    kpiWajibDimuat = true;

    var periode = document.getElementById('cariPeriode').value;
    fetch(ROUTE.kpiWajib + '?periode=' + periode, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            tabelKpiWajib.set(res.pesan === 'berhasil' ? kelompokkanKpiWajib(res.data) : []);
        });
}

/* Tab "Punishment/Reward" -- kurangi/tambah pencapaian KPI akhir (poin persen), per
   karyawan atau semua karyawan pada periode yang dipilih di atas (cariPeriode, dipakai
   bersama tab lain di halaman ini). */
function statusBadgePr(r){
    if(!r.tipe) return '<span class="badge-secondary">Normal</span>';
    if(r.tipe === 'punishment') return '<span class="badge-danger">Punishment -' + r.persen + '%' + (r.berlaku_semua ? ' (semua)' : '') + '</span>';
    return '<span class="badge-success">Reward +' + r.persen + '%' + (r.berlaku_semua ? ' (semua)' : '') + '</span>';
}

const tabelPr = pakTabel({
    body: 'bodyPr',
    kontrol: 'kontrolPr',
    navigasi: 'navPr',
    kolom: 6,
    kosong: 'Belum ada data KPI pada periode ini',
    baris: function(r){
        var tr = document.createElement('tr');
        var persen = r.total_bobot > 0 ? (r.total_pencapaian / r.total_bobot * 100).toFixed(1) : '0.0';
        tr.innerHTML =
            '<td>'+escapeHtml(r.nik)+'</td>' +
            '<td>'+escapeHtml(r.nama)+'</td>' +
            '<td>'+escapeHtml(r.departemen)+'</td>' +
            '<td class="tabular-nums">'+persen+'%</td>' +
            '<td>'+statusBadgePr(r)+'</td>' +
            '<td></td>';
        var aksi = tr.querySelector('td:last-child');
        if(r.tipe && !r.berlaku_semua){
            aksi.append(pakTombolIkon('hapus', 'Hapus Punishment/Reward', function(){ hapusPr(r.nik); }));
        }
        return tr;
    },
});

function loadPunishmentReward(){
    var periode = document.getElementById('cariPeriode').value;
    fetch(ROUTE.prData + '?periode=' + periode, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => { tabelPr.set(res.pesan === 'berhasil' ? res.data : []); });
}

function simpanPr(){
    kosongkanPesan('pesanPr');
    var nik = document.getElementById('pr_nik').value.trim();

    pakKonfirmasi(
        nik
            ? 'Terapkan ' + document.getElementById('pr_tipe').value + ' ' + document.getElementById('pr_persen').value + '% ke karyawan NIK ' + nik + '?'
            : 'Terapkan ke SEMUA karyawan pada periode ini?',
        function(){
            var body = new URLSearchParams();
            body.append('periode', document.getElementById('cariPeriode').value);
            body.append('nik', nik);
            body.append('tipe', document.getElementById('pr_tipe').value);
            body.append('persen', document.getElementById('pr_persen').value);
            body.append('alasan', document.getElementById('pr_alasan').value);

            tanganiResponse(
                fetch(ROUTE.prStore, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                    body: body
                }),
                'pesanPr',
                function(res){
                    tampilkanSukses('pesanPr', 'Berhasil diterapkan.');
                    document.getElementById('pr_nik').value = '';
                    document.getElementById('pr_alasan').value = '';
                    loadPunishmentReward();
                }
            );
        },
        { judul: 'Konfirmasi Terapkan', labelSetuju: 'Ya, Terapkan', gaya: 'btn-primary' }
    );
}

function hapusPr(nik){
    pakKonfirmasi('Hapus punishment/reward untuk karyawan ini?', function(){
        var body = new URLSearchParams();
        body.append('_method', 'DELETE');
        body.append('periode', document.getElementById('cariPeriode').value);
        body.append('nik', nik);

        tanganiResponse(
            fetch(ROUTE.prDestroy, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                body: body
            }),
            'pesanPr',
            function(res){ loadPunishmentReward(); }
        );
    });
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
        labelHtml += '<span>'+labelKuartal[q]+(kosong ? '' : '<br>'+v+'%')+'</span>';
    });
    segHtml += '</div>';
    labelHtml += '</div>';
    return segHtml + labelHtml;
}

function renderKeteranganKuartal(k){
    if(k.frekuensi === 'Yearly'){ return ''; }
    if(k.jml_kuartal_terisi === undefined || k.jml_kuartal_terisi >= 4){ return ''; }
    return '<div class="text-xs text-slate-500 mt-1">Rata-rata dihitung dari '+k.jml_kuartal_terisi+' dari 4 kuartal yang sudah diisi</div>';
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

/* Ringkasan badge status penilaian per kuartal -- skip kuartal yang belum_dinilai
   (belum ada capaian sama sekali) supaya tidak berisik dengan badge abu-abu kosong. */
function renderBadgePenilaianKuartal(penilaian, kuartalWajib){
    if(!penilaian) return '';
    var quarters = (kuartalWajib && kuartalWajib.length === 1) ? kuartalWajib : ['Q1','Q2','Q3','Q4'];
    var html = '';
    quarters.forEach(function(q){
        var p = penilaian[q];
        if(!p || p.status_penilaian === 'belum_dinilai') return;
        html += '<span class="inline-flex items-center gap-1 text-xs">'+q+' '+badgeStatusPenilaian(p.status_penilaian)+'</span>';
    });
    return html ? '<div class="flex flex-wrap gap-2 mt-2">'+html+'</div>' : '';
}

function renderAvgLabel(achievement){
    if(achievement === null || achievement === undefined){
        return '<div class="kpi-avg-label text-muted">Belum ada capaian diupload</div>';
    }
    return '<div class="kpi-avg-label">Rata-rata: '+parseFloat(achievement).toFixed(2)+'%</div>';
}

/**
 * Rumus achievement/kontribusi DIISI angka aktual -- supaya admin paham dari mana angka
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

/** Rumus Total Pencapaian level karyawan (jumlah kontribusi semua KPI, dibatasi maks total bobot). */
function renderRumusTotal(idUnik, items, totalBobot, totalPencapaian){
    var kontribusiTerisi = items.filter(function(k){ return k.kontribusi !== null && k.kontribusi !== undefined; });
    var html = '<div class="hidden mt-2 pt-2 border-t border-slate-100 text-xs text-slate-600 space-y-1" id="rumus-'+idUnik+'">';
    html += '<div><strong class="text-slate-700">Total Pencapaian</strong> = jumlah Kontribusi semua KPI, dibatasi maksimum Total Bobot<br>';
    html += '= ('+kontribusiTerisi.map(function(k){ return parseFloat(k.kontribusi).toFixed(2)+'%'; }).join(' + ')+')<br>';
    html += '= <strong>'+parseFloat(totalPencapaian).toFixed(2)+'%</strong> (Total Bobot: '+parseFloat(totalBobot).toFixed(2)+'%)</div>';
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

function tutupPanel(){
    pakModalClose('modalDetail');
    nikAktif = null;
}

function bukaDetail(nik){
    nikAktif = nik;
    document.getElementById('judulDetail').textContent = 'Rincian KPI — ' + nik;
    kosongkanPesan('pesanDetail');
    pakModalOpen('modalDetail');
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
            renderIsiDetail(res.items, res.total_bobot, res.total_pencapaian);
        });
}

function renderIsiDetail(items, totalBobot, totalPencapaian){
    if(items.length === 0){
        document.getElementById('isiDetail').innerHTML = '<p class="text-muted">Belum ada KPI untuk karyawan ini.</p>';
        return;
    }
    var html = '';
    html += '<div class="border border-teal-200 bg-teal-50 rounded-lg p-4 mb-3">';
    html += '<div class="flex items-center justify-between gap-3">';
    html += '<div class="text-sm text-slate-700">Total Pencapaian: <strong>'+parseFloat(totalPencapaian).toFixed(2)+'%</strong> dari Total Bobot <strong>'+parseFloat(totalBobot).toFixed(2)+'%</strong></div>';
    html += '</div>';
    html += '<div class="mt-1 text-xs text-teal-700 cursor-pointer inline-flex items-center gap-1" onclick="toggleRumus(\'total\');">';
    html += '<span class="text-slate-400 transition-transform inline-block" id="panah-rumus-total">&#9656;</span> Lihat rumus lengkap';
    html += '</div>';
    html += renderRumusTotal('total', items, totalBobot, totalPencapaian);
    html += '</div>';

    items.forEach(function(k){
        html += '<div class="border border-slate-200 rounded-lg p-4 mb-3">';
        html += '<div class="flex items-start justify-between gap-3">';
        html += '<div><strong class="text-slate-900">'+escapeHtml(k.nama)+'</strong>';
        if(k.sub){ html += '<div class="text-sm text-muted mt-0.5">Sub : '+escapeHtml(k.sub)+'</div>'; }
        html += '<div class="text-sm text-muted mt-0.5">Target : '+escapeHtml(k.target||'Belum diatur')+' &middot; Bobot : '+(parseFloat(k.bobot) > 0 ? parseFloat(k.bobot).toFixed(0)+'%' : 'Belum ditentukan')+'</div>';
        html += '</div>';
        html += '<div class="flex gap-1 shrink-0" id="aksi-kpi-'+k.id+'"></div>';
        html += '</div>';
        html += '<div class="mt-3">'+renderAvgLabel(k.achievement)+renderKeteranganKuartal(k)+renderProgressBar(k.capaian, k.kuartal_wajib)+renderBadgePenilaianKuartal(k.penilaian, k.kuartal_wajib)+'</div>';
        html += '<div class="mt-2 text-xs text-teal-700 cursor-pointer inline-flex items-center gap-1" onclick="toggleRumus(\'kpi-'+k.id+'\');">';
        html += '<span class="text-slate-400 transition-transform inline-block" id="panah-rumus-kpi-'+k.id+'">&#9656;</span> Lihat rumus lengkap';
        html += '</div>';
        html += renderRumusPerhitungan('kpi-'+k.id, k.capaian, k.kuartal_wajib, k.bobot, k.achievement, k.kontribusi);
        html += '</div>';
    });
    document.getElementById('isiDetail').innerHTML = html;

    items.forEach(function(k){
        var aksi = document.getElementById('aksi-kpi-'+k.id);
        aksi.append(
            pakTombolIkon('edit', 'Edit', function(){ bukaIsiKpi(k); }, 'Edit'),
            pakTombolIkon('hapus', 'Hapus', function(){ hapusKpi(k.id); }, 'Hapus')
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
    document.getElementById('judulModalIsiKpiKonteks').textContent = k ? k.nama : 'KPI baru';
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
    loadApprovalCapaian();
});
</script>
@endsection
