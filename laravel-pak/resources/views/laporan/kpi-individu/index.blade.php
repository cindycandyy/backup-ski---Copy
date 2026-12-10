@extends('layouts.app')

@section('title', 'Laporan KPI Individu - PAK Laravel')

@section('page-title', 'Laporan KPI Individu')
@section('page-subtitle', 'Rekap dan pengelolaan KPI Individu seluruh karyawan.')
@section('page-actions')
    <div class="flex items-center gap-2">
        <label class="text-sm font-medium text-slate-700">Periode</label>
        <div class="relative" x-data="pakDropdown('cariPeriode')" @click.outside="open = false">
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
    </div>
@endsection

@section('content')
<div x-data="{ tab: 'rekap' }">
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-5">
        <div class="bg-white border border-slate-200 rounded-lg p-4">
            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Total Karyawan</p>
            <p class="text-2xl font-bold text-slate-900 mt-1" id="ringkasanTotalKaryawan">0</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-lg p-4">
            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Rata-rata Pencapaian</p>
            <p class="text-2xl font-bold text-slate-900 mt-1" id="ringkasanRataPencapaian">0%</p>
        </div>
        <button type="button" @click="tab = 'target'" class="bg-white border border-slate-200 rounded-lg p-4 text-left cursor-pointer hover:border-teal-400 transition-colors">
            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Menunggu Persetujuan Target KPI</p>
            <p class="text-2xl font-bold text-amber-600 mt-1" id="ringkasanPendingTargetKpi">0</p>
        </button>
        <button type="button" @click="tab = 'capaian'" class="bg-white border border-slate-200 rounded-lg p-4 text-left cursor-pointer hover:border-teal-400 transition-colors">
            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Menunggu Persetujuan Capaian</p>
            <p class="text-2xl font-bold text-amber-600 mt-1" id="ringkasanPendingCapaian">0</p>
        </button>
    </div>

    <div class="flex gap-1 overflow-x-auto border-b border-slate-200 mb-5" role="tablist">
        <a href="#" @click.prevent="tab = 'rekap'"
           :class="tab === 'rekap' ? 'border-teal-600 text-teal-700' : 'border-transparent text-slate-500 hover:text-slate-700'"
           class="inline-flex items-center px-4 py-2.5 text-sm font-semibold border-b-2 whitespace-nowrap cursor-pointer">Rekap Karyawan</a>
        <a href="#" @click.prevent="tab = 'target'"
           :class="tab === 'target' ? 'border-teal-600 text-teal-700' : 'border-transparent text-slate-500 hover:text-slate-700'"
           class="inline-flex items-center px-4 py-2.5 text-sm font-semibold border-b-2 whitespace-nowrap cursor-pointer">Persetujuan Target KPI <span class="badge-warning ml-1" id="badgeJumlahPending">0</span></a>
        <a href="#" @click.prevent="tab = 'capaian'"
           :class="tab === 'capaian' ? 'border-teal-600 text-teal-700' : 'border-transparent text-slate-500 hover:text-slate-700'"
           class="inline-flex items-center px-4 py-2.5 text-sm font-semibold border-b-2 whitespace-nowrap cursor-pointer">Persetujuan Capaian <span class="badge-warning ml-1" id="badgeJumlahPendingCapaian">0</span></a>
        <a href="#" @click.prevent="tab = 'wajib'; loadKpiWajib();"
           :class="tab === 'wajib' ? 'border-teal-600 text-teal-700' : 'border-transparent text-slate-500 hover:text-slate-700'"
           class="inline-flex items-center px-4 py-2.5 text-sm font-semibold border-b-2 whitespace-nowrap cursor-pointer">KPI Wajib</a>
        <a href="#" @click.prevent="tab = 'pr'; loadPunishmentReward();"
           :class="tab === 'pr' ? 'border-teal-600 text-teal-700' : 'border-transparent text-slate-500 hover:text-slate-700'"
           class="inline-flex items-center px-4 py-2.5 text-sm font-semibold border-b-2 whitespace-nowrap cursor-pointer">Punishment/Reward</a>
    </div>

    <div x-show="tab === 'rekap'" class="space-y-5">
        <div class="card">
            <div class="card-header !text-base flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div>Rekap Karyawan</div>
                    <p class="text-sm font-normal text-slate-500 mt-0.5">Klik baris karyawan untuk melihat rincian dan mengelola KPI-nya.</p>
                </div>
                <div class="flex gap-2">
                    <a id="linkExportPdf" href="#" class="btn-outline-danger btn-sm" target="_blank">Export PDF</a>
                    <a id="linkExportExcel" href="#" class="btn-outline-success btn-sm">Export Excel</a>
                </div>
            </div>
            <div class="card-body">
                <div class="flex flex-wrap items-end gap-3 mb-5 pb-5 border-b border-slate-100">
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
                <div id="kontrolRekap"></div>
                <div class="overflow-x-auto">
                    <table class="table-modern">
                        <thead><tr><th>NIK</th><th>Nama</th><th>Jabatan</th><th>Departemen</th><th>Total Bobot</th><th>Total Pencapaian</th><th>Penilaian</th></tr></thead>
                        <tbody id="bodyRekap"></tbody>
                    </table>
                </div>
                <div id="navRekap"></div>
                <p class="text-xs text-slate-500 mt-3">Total Pencapaian dibatasi maksimal Total Bobot.</p>
            </div>
        </div>
    </div>

    <div x-show="tab === 'target'" x-cloak class="space-y-5">
        <div class="card">
            <div class="card-header !text-base">Persetujuan Target KPI</div>
            <div class="card-body">
                <div id="pesanApproval" class="mb-3 empty:hidden"></div>
                <div id="kontrolApproval"></div>
                <div id="isiApproval"><p class="text-muted">Memuat...</p></div>
                <div id="navApproval"></div>
            </div>
        </div>
    </div>

    <div x-show="tab === 'capaian'" x-cloak class="space-y-5">
        <div class="card">
            <div class="card-header !text-base">Persetujuan Capaian</div>
            <div class="card-body">
                <div id="pesanApprovalCapaian" class="mb-3 empty:hidden"></div>
                <div id="kontrolApprovalCapaian"></div>
                <div id="isiApprovalCapaian"><p class="text-muted">Memuat...</p></div>
                <div id="navApprovalCapaian"></div>
            </div>
        </div>
    </div>

    <div x-show="tab === 'wajib'" x-cloak class="space-y-5">
        <div class="card">
            <div class="card-header !text-base">KPI Wajib</div>
            <div class="card-body">
                <div id="kontrolKpiWajib"></div>
                <div id="bodyKpiWajib" class="space-y-2"></div>
                <div id="navKpiWajib"></div>
            </div>
        </div>
    </div>

    <div x-show="tab === 'pr'" x-cloak class="space-y-5">
        <div id="pesanPr" class="empty:hidden"></div>

        <div class="card">
            <div class="card-header !text-base flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div>1. Nilai dari Excel</div>
                    <p class="text-sm font-normal text-slate-500 mt-0.5">Unduh template sesuai periode terpilih, isi kolom indikator dengan Ya/Tidak, lalu periksa pratinjau sebelum menerapkan.</p>
                </div>
                <a id="linkTemplateKpiWajib"
                   href="{{ route('master-data.punishment-reward.template', ['periode' => $periodeAktif]) }}"
                   onclick="this.href = ROUTE.prTemplate + '?periode=' + encodeURIComponent(document.getElementById('cariPeriode').value);"
                   class="btn-secondary btn-sm">Unduh Template</a>
            </div>
            <div class="card-body">
                <div class="flex flex-wrap items-center gap-3">
                    <input type="file" id="pr_file_excel" accept=".xlsx"
                           onchange="bersihkanPratinjauKpiWajib(); kosongkanPesan('pesanPr');"
                           class="form-input !py-1.5 text-sm bg-white flex-1 min-w-[14rem]">
                    <button type="button" class="btn-primary btn-sm" id="btnPratinjauExcel" onclick="pratinjauKpiWajib(this);">Pratinjau</button>
                </div>
                <div id="wadahPratinjauExcel" class="hidden mt-4 pt-4 border-t border-slate-200">
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                        <div id="ringkasanPratinjauExcel" class="flex flex-wrap items-center gap-2 text-xs"></div>
                        <button type="button" class="btn-success btn-sm" id="btnTerapkanExcel" onclick="terapkanKpiWajib(this);" disabled>Terapkan</button>
                    </div>
                    <div id="errorPratinjauExcel" class="hidden mb-3"></div>
                    <div class="overflow-auto max-h-96 border border-slate-200 rounded-lg bg-white">
                        <table class="table-modern">
                            <thead class="sticky top-0 bg-slate-50">
                                <tr><th>NIK</th><th>Nama</th><th>Rincian</th><th>Hasil</th></tr>
                            </thead>
                            <tbody id="bodyPratinjauExcel"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header !text-base">
                <div>2. Atur manual</div>
                <p class="text-sm font-normal text-slate-500 mt-0.5">Untuk satu karyawan atau semua karyawan pada periode terpilih. Nilai baru menimpa yang lama, tidak menumpuk.</p>
            </div>
            <div class="card-body">
                <form id="formPr" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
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
                    <div class="sm:col-span-3">
                        <label class="form-label">Alasan <span class="font-normal text-slate-500">(opsional)</span></label>
                        <input class="form-input" id="pr_alasan" type="text" placeholder="Mis. Tidak submit laporan bulanan tepat waktu">
                    </div>
                    <div class="sm:col-span-3 flex justify-end">
                        <button type="button" class="btn-primary" onclick="simpanPr();">Terapkan</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header !text-base">Daftar Punishment/Reward</div>
            <div class="card-body">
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
            @include('kpi._form-kpi')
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

<!-- Modal revisi 1 KPI (approval admin) -->
<div class="modal" id="modalRevisiKpi" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Minta Revisi KPI</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <input type="hidden" id="revisi_kpi_id" value="">
        <p class="text-sm font-semibold text-slate-900" id="revisi_kpi_nama"></p>
        <p class="text-sm text-slate-600 mt-1">Hanya KPI ini yang dikembalikan ke karyawan. KPI lainnya tetap bisa disetujui.</p>
        <label class="form-label mt-3" for="revisi_kpi_catatan">Apa yang perlu diperbaiki? (wajib)</label>
        <textarea class="form-input" id="revisi_kpi_catatan" rows="3"></textarea>
        <div id="pesanRevisiKpi" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-success" onclick="konfirmasiRevisiKpi(this);">Kirim Revisi</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal lihat isi lengkap KPI -->
<div class="modal" id="modalLihatKpi" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog modal-lg">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Isi Lengkap KPI</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5" id="isiLihatKpi" style="max-height:calc(100vh - 220px);overflow-y:auto;"></div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Tutup</button>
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
    prTemplate: "{{ route('master-data.punishment-reward.template') }}",
    prImport: "{{ route('master-data.punishment-reward.import') }}",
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
    updateLinkTemplatePr();
}

function updateLinkTemplatePr(){
    var link = document.getElementById('linkTemplateKpiWajib');
    if(link){
        link.href = ROUTE.prTemplate + '?periode=' + encodeURIComponent(document.getElementById('cariPeriode').value);
    }
}

// NIK karyawan yang panel detailnya sedang terbuka -- di-set oleh bukaDetail().
let nikAktif = null;

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

function formatAngka(n){
    var x = parseFloat(n);
    return isNaN(x) ? '-' : x.toLocaleString('id-ID', { maximumFractionDigits: 2 });
}

function adaPersentase(v){
    return v !== null && v !== undefined && v !== '' && !isNaN(parseFloat(v));
}

function infoTargetRealisasi(targetAngka, realisasi, satuan){
    if(realisasi === null || realisasi === undefined) return '';
    var s = satuan ? ' ' + escapeHtml(satuan) : '';
    var t = (targetAngka !== null && targetAngka !== undefined) ? formatAngka(targetAngka) + s : '-';
    return 'Target: ' + t + ' &middot; Realisasi: ' + formatAngka(realisasi) + s;
}

/* ---------------- Approval KPI (gate akhir admin) ---------------- */

// Cache data terakhir (grouped per karyawan) -- dipakai bukaTolakApproval utk ambil nama
// karyawan & jumlah KPI tanpa fetch ulang, krn modal cuma butuh nik.
var approvalData = [];

/* Pop up isi lengkap 1 KPI (read-only), dipakai tab Target KPI & Capaian. */
function lihatKpiLengkap(id){
    var isi = document.getElementById('isiLihatKpi');
    isi.innerHTML = '<p class="text-muted">Memuat...</p>';
    pakModalOpen('modalLihatKpi');
    var baris = function(label, nilai){
        return '<div class="flex flex-col sm:flex-row gap-0.5 sm:gap-3 py-2.5 border-b border-slate-100">' +
            '<div class="sm:w-40 shrink-0 text-xs font-semibold text-slate-500 uppercase tracking-wide">'+label+'</div>' +
            '<div class="min-w-0 flex-1 text-sm text-slate-800 whitespace-pre-line">'+nilai+'</div></div>';
    };
    var teks = function(v){ return v === null || v === undefined || v === '' ? '<span class="text-slate-400">Belum diisi</span>' : escapeHtml(String(v)); };

    fetch("{{ url('/laporan/kpi-individu/kpi') }}/" + id, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.pesan !== 'berhasil'){ isi.innerHTML = '<p class="text-muted">Data tidak ditemukan.</p>'; return; }
            var k = res.kpi;
            var sudah = res.capaian.some(function(c){ return c.status === 'disetujui'; });
            var html = baris('Penilaian', sudah ? '<span class="badge-success">Sudah dinilai</span>' : '<span class="badge-warning">Belum dinilai</span>') +
                baris('Karyawan', teks(res.karyawan_nama + ' (' + k.karyawan_id + ')'));
            [['Nama KPI','nama'], ['Tipe KPI','tipe_kpi'], ['Definisi','definisi'], ['Tujuan KPI','tujuan_kpi'], ['Formulasi','formula_penilaian'],
             ['Kriteria Penilaian','kriteria_penilaian'], ['Skor 4','kriteria_skor_4'], ['Skor 3','kriteria_skor_3'], ['Skor 2','kriteria_skor_2'], ['Skor 1','kriteria_skor_1'],
             ['Satuan','satuan'], ['Bobot (%)','bobot'], ['Polaritas','polaritas'], ['Periode Penilaian','frekuensi'], ['Data Konsolidasi','data_konsolidasi'],
             ['Data Producer','data_producer'], ['Target','target'], ['Tipe Validitas','tipe_validitas']].forEach(function(f){
                html += baris(f[0], teks(k[f[1]]));
            });
            res.capaian.forEach(function(c){
                var bukti = pakTombolEvidence(c.dokumen);
                var trInfo = infoTargetRealisasi(c.target_angka, c.realisasi, c.satuan);
                var teksPersen = adaPersentase(c.persentase) ? escapeHtml(String(c.persentase)) + '%' : 'Tidak ada target';
                html += baris('Capaian ' + pakNamaKuartal(c.kuartal, k.frekuensi), teksPersen + (trInfo ? ' (' + trInfo + ')' : '') + ' &middot; ' + (c.status === 'disetujui' ? 'Sudah dinilai' : 'Belum selesai dinilai') +
                    ' &middot; Skor ' + (c.skor_final ?? '-') + ' / 4' + (c.catatan_karyawan ? '<br>' + escapeHtml(c.catatan_karyawan) : '') + (c.catatan_atasan_2 ? '<br>Catatan Atasan 2: ' + escapeHtml(c.catatan_atasan_2) : '') + bukti);
            });
            isi.innerHTML = html;
        });
}

/* ---- Persetujuan: 1 kartu per karyawan, tombol "Buka" menampilkan tabel KPI-nya.
   Ukuran huruf ikut halaman lain; tombol berlabel kata supaya jelas. ---- */
var barisTerbuka = new Set();
var BTN = 'btn-sm';

function barisKaryawan(kunci, nama, nik, jumlah, kepala, isiBaris, tombolBawah){
    var kartu = document.createElement('div');
    kartu.className = 'border border-slate-200 rounded-lg mb-3 overflow-hidden';
    kartu.innerHTML =
        '<div class="flex flex-wrap items-center justify-between gap-3 p-4">' +
            '<div class="min-w-0"><strong class="text-slate-900">'+escapeHtml(nama)+'</strong>' +
                '<div class="text-sm text-muted mt-0.5">'+escapeHtml(nik)+' &middot; '+jumlah+' menunggu</div></div>' +
            '<button type="button" class="btn-primary '+BTN+' w-20" data-buka></button>' +
        '</div>' +
        '<div class="border-t border-slate-200" data-isi>' +
            '<div class="overflow-x-auto"><table class="table-modern w-full"><thead><tr>'+kepala.map(function(h){ return '<th>'+h+'</th>'; }).join('')+'</tr></thead>' +
            '<tbody>'+isiBaris+'</tbody></table></div>' +
            (tombolBawah ? '<div class="flex justify-end gap-3 p-4 border-t border-slate-200">'+tombolBawah+'</div>' : '') +
        '</div>';
    var tombol = kartu.querySelector('[data-buka]'), isi = kartu.querySelector('[data-isi]');
    function atur(buka){
        isi.classList.toggle('hidden', !buka);
        tombol.textContent = buka ? 'Tutup' : 'Buka';
        tombol.setAttribute('aria-expanded', buka ? 'true' : 'false');
    }
    atur(barisTerbuka.has(kunci));
    tombol.addEventListener('click', function(){
        var buka = isi.classList.contains('hidden');
        if(buka){ barisTerbuka.add(kunci); expandedApproval.add(nik); } else { barisTerbuka.delete(kunci); }
        atur(buka);
    });
    return kartu;
}

function bukaRevisiKpi(id){
    var nama = '';
    approvalData.forEach(function(k){ k.kpi_list.forEach(function(kpi){ if(kpi.id === id){ nama = kpi.nama; } }); });
    document.getElementById('revisi_kpi_id').value = id;
    document.getElementById('revisi_kpi_nama').textContent = nama;
    document.getElementById('revisi_kpi_catatan').value = '';
    document.getElementById('pesanRevisiKpi').innerHTML = '';
    pakModalOpen('modalRevisiKpi');
}

function konfirmasiRevisiKpi(btnEl){
    kosongkanPesan('pesanRevisiKpi');
    var body = new URLSearchParams();
    body.append('catatan', document.getElementById('revisi_kpi_catatan').value.trim());

    tanganiResponse(
        fetch(ROUTE.approvalBase + '/kpi/' + document.getElementById('revisi_kpi_id').value + '/revisi', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanRevisiKpi',
        function(){
            pakModalClose('modalRevisiKpi');
            loadApproval();
            loadRekap();
        },
        undefined,
        btnEl
    );
}

const tabelApproval = pakTabel({
    body: 'isiApproval',
    kontrol: 'kontrolApproval',
    navigasi: 'navApproval',
    kosongBaris: function(pesan){ return '<p class="text-muted">'+pesan+'</p>'; },
    kosong: 'Tidak ada usulan KPI yang menunggu persetujuan Anda.',
    baris: function(k){
        var baris = function(kpi, nomor, anak){
            return '<tr>' +
                '<td>'+nomor+'</td>' +
                '<td'+(anak ? ' style="padding-left:2.5rem"' : '')+'><div class="font-semibold text-slate-900 break-words">'+escapeHtml(kpi.nama)+'</div>' +
                    (kpi.catatan_atasan_2 ? '<div class="text-sm text-slate-600 mt-1">Catatan Atasan 2: '+escapeHtml(kpi.catatan_atasan_2)+'</div>' : '') + '</td>' +
                '<td>'+escapeHtml(kpi.target||'-')+'</td>' +
                '<td>'+(parseFloat(kpi.bobot) > 0 ? parseFloat(kpi.bobot).toFixed(0)+'%' : '-')+'</td>' +
                '<td class="whitespace-nowrap text-right">' +
                    '<button type="button" class="btn-secondary '+BTN+' mr-2" onclick="lihatKpiLengkap('+kpi.id+');">Lihat</button>' +
                    '<button type="button" class="btn-secondary '+BTN+'" onclick="bukaRiwayat(\'target-kpi\', '+kpi.id+');">Riwayat</button>' +
                    '<button type="button" class="btn-secondary '+BTN+' ml-2 !border-amber-400 !text-amber-700" onclick="bukaRevisiKpi('+kpi.id+');">Revisi</button>' +
                '</td></tr>';
        };
        var isi = pakKelompokSubKpi(k.kpi_list).map(function(g, i){
            if(!g.huruf) return baris(g.anak[0], i + 1);
            var kepala = g.kepala && parseFloat(g.kepala.bobot) > 0
                ? baris(g.kepala, i + 1)
                : '<tr><td>'+(i+1)+'</td><td colspan="4"><div class="font-semibold text-slate-900 break-words">'+escapeHtml(g.induk || 'Sub KPI')+'</div></td></tr>';
            return kepala + g.anak.map(function(kpi){ return baris(kpi, '', true); }).join('');
        }).join('');
        var bawah = '<button type="button" class="btn-danger '+BTN+'" onclick="bukaTolakApproval(\''+k.karyawan_nik+'\');">Tolak semua</button>' +
            '<button type="button" class="btn-success '+BTN+'" onclick="bukaApproveAdmin(\''+k.karyawan_nik+'\');">Approve '+k.jumlah_kpi+' KPI</button>';
        var tb = barisKaryawan('target-'+k.karyawan_nik, k.karyawan_nama, k.karyawan_nik, k.jumlah_kpi+' KPI', ['No', 'Nama KPI', 'Target', 'Bobot', ''], isi, bawah);
        if(barisTerbuka.has('target-'+k.karyawan_nik)){ expandedApproval.add(k.karyawan_nik); }
        return tb;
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
            document.getElementById('kontrolApproval').classList.toggle('hidden', data.length === 0);
            document.getElementById('navApproval').classList.toggle('hidden', data.length === 0);
        });
}

// Nik/id yang detailnya sudah dibuka -- guard anti rubber-stamp, admin wajib lihat rincian
// KPI/capaian dulu sebelum bisa approve massal per-orang. Direset otomatis tiap loadApproval()/
// loadApprovalCapaian() (data baru = harus dibuka lagi). Ini guard UI-only (anti-kecerobohan),
// bukan proteksi keamanan -- endpoint approve sendiri tetap bisa dipanggil langsung dari luar UI.
var expandedApproval = new Set();
var expandedCapaian = new Set();

function bukaApproveAdmin(nik){
    kosongkanPesan('pesanApproval');
    if(!expandedApproval.has(nik)){
        tampilkanError('pesanApproval', 'Tekan tombol Buka pada karyawan ini dulu sebelum approve.');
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

// Rentang tiap skor (kriteria skor 4..1 milik KPI); skor yang diberi atasan disorot.
function rentangSkorAdmin(c){
    var baris = [4,3,2,1].filter(function(s){ return c['kriteria_skor_'+s]; });
    if(!baris.length){ return ''; }
    return '<div class="mt-1.5 space-y-0.5 text-xs">' + baris.map(function(s){
        var dipilih = c.skor_final === s;
        return '<div class="'+(dipilih ? 'font-semibold text-teal-800' : 'text-slate-500')+'">Skor '+s+(dipilih ? ' (dipilih)' : '')+': '+escapeHtml(c['kriteria_skor_'+s])+'</div>';
    }).join('') + '</div>';
}

const tabelApprovalCapaian = pakTabel({
    body: 'isiApprovalCapaian',
    kontrol: 'kontrolApprovalCapaian',
    navigasi: 'navApprovalCapaian',
    kosongBaris: function(pesan){ return '<p class="text-muted">'+pesan+'</p>'; },
    kosong: 'Tidak ada penilaian KPI yang menunggu persetujuan Anda.',
    baris: function(g){
        var isi = g.item.map(function(c){
            var trInfo = infoTargetRealisasi(c.target_angka, c.realisasi, c.satuan);
            var teksPersen = adaPersentase(c.persentase_capaian) ? parseFloat(c.persentase_capaian).toFixed(0)+'%' : 'Tidak ada target';
            return '<tr>' +
                '<td><div class="font-semibold text-slate-900">'+escapeHtml(c.kpi_nama)+'</div>' +
                    '<div class="mt-2">'+pakTombolEvidence(c.dokumen)+'</div>' + pakTotalAkumulasi(c.akumulasi) + '</td>' +
                '<td>'+pakNamaKuartal(c.kuartal, c.frekuensi)+'</td>' +
                '<td><div>'+teksPersen+'</div>' +
                    (trInfo ? '<div class="text-xs text-slate-500 mt-0.5">'+trInfo+'</div>' : '') + '</td>' +
                '<td><div class="whitespace-nowrap">'+(c.skor_final ?? '-')+' / 4</div>'+rentangSkorAdmin(c)+'</td>' +
                '<td class="text-right"><div class="flex flex-wrap justify-end gap-2">' +
                    '<button type="button" class="btn-secondary '+BTN+'" onclick="expandedCapaian.add('+c.id+'); lihatKpiLengkap('+c.kpi_individu_id+');">Lihat</button>' +
                    '<button type="button" class="btn-secondary '+BTN+'" onclick="bukaRiwayat(\'capaian\', '+c.id+');">Riwayat</button>' +
                    '<button type="button" class="btn-success '+BTN+'" onclick="approveCapaianAdmin('+c.id+', this);">Approve</button>' +
                    '<button type="button" class="btn-danger '+BTN+'" onclick="bukaKembalikanCapaian('+c.id+');">Kembalikan</button>' +
                '</div></td></tr>';
        }).join('');
        return barisKaryawan('capaian-'+g.nik, g.nama, g.nik, g.item.length+' capaian', ['Nama KPI', 'Triwulan', 'Capaian', 'Skor Atasan', ''], isi, '');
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
            tabelApprovalCapaian.set(pakKelompokKaryawan(data));
            document.getElementById('kontrolApprovalCapaian').classList.toggle('hidden', data.length === 0);
            document.getElementById('navApprovalCapaian').classList.toggle('hidden', data.length === 0);
        });
}

function approveCapaianAdmin(id, btnEl){
    kosongkanPesan('pesanApprovalCapaian');
    if(!expandedCapaian.has(id)){
        tampilkanError('pesanApprovalCapaian', 'Tekan tombol Lihat pada capaian ini dulu sebelum approve.');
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
    kolom: 7,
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
            '<td style="color:'+warnaSegmenJs(rasio)+';font-weight:600;">'+parseFloat(r.total_pencapaian).toFixed(2)+'%</td>' +
            '<td class="whitespace-nowrap">' + (r.kpi_total > 0 && r.kpi_dinilai === r.kpi_total ? '<span class="badge-success">Sudah</span>' : '<span class="badge-warning">Belum</span>') +
                '<div class="text-xs text-muted mt-1">'+r.kpi_dinilai+'/'+r.kpi_total+'</div></td>';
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
var kpiWajibPeriode = null;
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
    var periode = document.getElementById('cariPeriode').value;
    if(kpiWajibPeriode === periode) return;
    kpiWajibPeriode = periode;
    kpiWajibTerbuka = {};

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
    updateLinkTemplatePr();
    var periode = document.getElementById('cariPeriode').value;
    fetch(ROUTE.prData + '?periode=' + periode, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => { tabelPr.set(res.pesan === 'berhasil' ? res.data : []); });
}

var jumlahBarisSiapImpor = 0;

function bersihkanPratinjauKpiWajib(){
    jumlahBarisSiapImpor = 0;
    var wadah = document.getElementById('wadahPratinjauExcel');
    if(wadah) wadah.classList.add('hidden');
    var ringkasan = document.getElementById('ringkasanPratinjauExcel');
    if(ringkasan) ringkasan.innerHTML = '';
    var err = document.getElementById('errorPratinjauExcel');
    if(err){ err.className = 'hidden mb-3'; err.innerHTML = ''; }
    var body = document.getElementById('bodyPratinjauExcel');
    if(body) body.innerHTML = '';
    var btn = document.getElementById('btnTerapkanExcel');
    if(btn) btn.disabled = true;
}

function badgeHasilImporKpiWajib(item){
    if(item.tipe === 'reward') return '<span class="badge-success">Reward +' + Number(item.persen) + '%</span>';
    if(item.tipe === 'punishment') return '<span class="badge-danger">Punishment -' + Number(item.persen) + '%</span>';
    return '<span class="badge-secondary">Normal</span>';
}

function ekstrakPesanGagalAman(data, status){
    if(data && data.errors){
        var daftar = Array.isArray(data.errors) ? data.errors : Object.values(data.errors).flat();
        if(daftar.length > 1){
            return '<ul class="mb-0">' + daftar.map(function(p){ return '<li>' + escapeHtml(String(p)) + '</li>'; }).join('') + '</ul>';
        }
        if(daftar.length === 1){
            return escapeHtml(String(daftar[0]));
        }
    }
    if(data && data.error) return escapeHtml(String(data.error));
    if(data && data.message) return escapeHtml(String(data.message));
    return 'Terjadi kesalahan (' + status + ').';
}

function kirimImporKpiWajib(terapkan, btnEl, onSukses, onGagal){
    var input = document.getElementById('pr_file_excel');
    var file = input && input.files ? input.files[0] : null;
    if(!file){
        tampilkanError('pesanPr', 'Pilih file Excel (.xlsx) terlebih dahulu.');
        return;
    }

    var fd = new FormData();
    fd.append('file', file);
    fd.append('periode', document.getElementById('cariPeriode').value);
    fd.append('terapkan', terapkan ? '1' : '0');

    if(btnEl) btnEl.disabled = true;
    fetch(ROUTE.prImport, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
        body: fd
    })
        .then(async function(r){
            var json = null;
            try { json = await r.json(); } catch(e) {}
            if(!r.ok){
                tampilkanError('pesanPr', ekstrakPesanGagalAman(json, r.status));
                if(typeof onGagal === 'function') onGagal(json, r.status);
                return null;
            }
            return json;
        })
        .then(function(res){
            if(!res) return;
            if(btnEl) btnEl.disabled = false;
            onSukses(res);
        })
        .catch(function(){
            tampilkanError('pesanPr', 'Tidak dapat terhubung ke server, silakan coba lagi.');
            if(typeof onGagal === 'function') onGagal(null, 0);
        })
        .finally(function(){
            if(btnEl && btnEl.id !== 'btnTerapkanExcel'){
                btnEl.disabled = false;
            }
        });
}

function renderPratinjauKpiWajib(res){
    var rk = res.ringkasan || {};
    var data = Array.isArray(res.data) ? res.data : [];
    var errors = Array.isArray(res.errors) ? res.errors : [];

    document.getElementById('ringkasanPratinjauExcel').innerHTML =
        '<span class="badge-success">Reward: ' + Number(rk.reward || 0) + '</span>' +
        '<span class="badge-danger">Punishment: ' + Number(rk.punishment || 0) + '</span>' +
        '<span class="badge-secondary">Normal: ' + Number(rk.normal || 0) + '</span>' +
        '<span class="badge-secondary">Dilewati: ' + Number(rk.dilewati || 0) + '</span>';

    var elErr = document.getElementById('errorPratinjauExcel');
    if(errors.length > 0){
        elErr.className = 'alert alert-danger mb-3';
        elErr.innerHTML = '<div class="font-semibold mb-1">Ditemukan ' + errors.length + ' kesalahan:</div>' +
            '<ul class="list-disc pl-5 space-y-0.5 text-xs">' +
            errors.map(function(e){ return '<li>' + escapeHtml(String(e)) + '</li>'; }).join('') +
            '</ul>';
    } else {
        elErr.className = 'hidden mb-3';
        elErr.innerHTML = '';
    }

    var body = document.getElementById('bodyPratinjauExcel');
    if(data.length === 0){
        body.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-4">Tidak ada baris penilaian untuk diterapkan.</td></tr>';
    } else {
        body.innerHTML = data.map(function(item){
            return '<tr>' +
                '<td class="whitespace-nowrap">' + escapeHtml(String(item.nik || '')) + '</td>' +
                '<td>' + escapeHtml(String(item.nama || '')) + '</td>' +
                '<td>' + escapeHtml(String(item.rincian || '-')) + '</td>' +
                '<td class="whitespace-nowrap">' + badgeHasilImporKpiWajib(item) + '</td>' +
            '</tr>';
        }).join('');
    }

    var siapTerapkan = errors.length === 0 && data.length > 0;
    jumlahBarisSiapImpor = siapTerapkan ? data.length : 0;
    document.getElementById('btnTerapkanExcel').disabled = !siapTerapkan;
    document.getElementById('wadahPratinjauExcel').classList.remove('hidden');
}

function pratinjauKpiWajib(btnEl){
    kosongkanPesan('pesanPr');
    kirimImporKpiWajib(false, btnEl, function(res){
        renderPratinjauKpiWajib(res);
    }, function(){
        bersihkanPratinjauKpiWajib();
    });
}

function terapkanKpiWajib(btnEl){
    if(!jumlahBarisSiapImpor) return;
    kosongkanPesan('pesanPr');
    var periode = document.getElementById('cariPeriode').value;

    pakKonfirmasi(
        'Terapkan hasil penilaian KPI Wajib ke ' + jumlahBarisSiapImpor + ' karyawan pada periode ' + periode + '? Data punishment/reward sebelumnya pada karyawan tersebut akan ditimpa.',
        function(){
            kirimImporKpiWajib(true, btnEl, function(){
                tampilkanSukses('pesanPr', 'Penilaian KPI Wajib berhasil diterapkan.');
                document.getElementById('pr_file_excel').value = '';
                bersihkanPratinjauKpiWajib();
                loadPunishmentReward();
                loadRekap();
            }, function(){
                if(btnEl) btnEl.disabled = !jumlahBarisSiapImpor;
            });
        },
        { judul: 'Konfirmasi Terapkan KPI Wajib', labelSetuju: 'Ya, Terapkan', gaya: 'btn-success' }
    );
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

function renderKeteranganKuartal(k){
    if(k.kuartal_wajib.length === 1 || k.gabungan){ return ''; }
    if(k.jml_kuartal_terisi === undefined || k.jml_kuartal_terisi >= 4){ return ''; }
    return '<div class="text-xs text-slate-500 mt-1">Rata-rata dihitung dari '+k.jml_kuartal_terisi+' dari 4 triwulan yang sudah diisi</div>';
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
function renderBadgePenilaianKuartal(penilaian, kuartalWajib, satuan, frekuensi){
    if(!penilaian) return '';
    var quarters = (kuartalWajib && kuartalWajib.length === 1) ? kuartalWajib : ['Q1','Q2','Q3','Q4'];
    var html = '';
    var rincianRealisasi = [];
    quarters.forEach(function(q){
        var p = penilaian[q];
        if(!p) return;
        var label = pakNamaKuartal(q, frekuensi);
        var trInfo = infoTargetRealisasi(p.target_angka, p.realisasi, satuan);
        if(trInfo){
            var ket = !adaPersentase(p.persentase_capaian) ? ' (Tidak ada target)' : '';
            rincianRealisasi.push('<div><strong>'+label+'</strong>: '+trInfo+ket+'</div>');
        }
        if(p.status_penilaian === 'belum_dinilai') return;
        html += '<span class="inline-flex items-center gap-1 text-xs">'+label+' '+badgeStatusPenilaian(p.status_penilaian)+'</span>';
    });
    return (rincianRealisasi.length ? '<div class="text-xs text-slate-500 mt-1.5 space-y-0.5">'+rincianRealisasi.join('')+'</div>' : '') +
        (html ? '<div class="flex flex-wrap gap-2 mt-2">'+html+'</div>' : '');
}

function renderAvgLabel(achievement, gabungan){
    if(!adaPersentase(achievement)){
        return '<div class="kpi-avg-label text-muted">'+(gabungan ? 'Capaian akhir: Tidak ada target' : 'Belum ada capaian yang diunggah.')+'</div>';
    }
    return '<div class="kpi-avg-label">'+(gabungan ? 'Capaian akhir: ' : 'Rata-rata: ')+parseFloat(achievement).toFixed(2)+'%</div>';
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
 * Rumus achievement/kontribusi DIISI angka aktual -- supaya admin paham dari mana angka
 * itu muncul, bukan cuma template rumus generik. SINKRONKAN dengan
 * app/Services/KpiScoreCalculator.php (hitungAchievement/hitungKontribusi) kalau formula berubah.
 */
function renderRumusPerhitungan(idUnik, capaian, kuartalWajib, bobot, achievement, kontribusi, gabungan, polaritas, penilaian, frekuensi){
    var quarters = (kuartalWajib && kuartalWajib.length === 1) ? kuartalWajib : ['Q1','Q2','Q3','Q4'];
    var html = '<div class="hidden mt-2 pt-2 border-t border-slate-100 text-xs text-slate-600 space-y-2" id="rumus-'+idUnik+'">';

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

// loadRekap() menutup panel rincian, jadi rinciannya dibuka lagi sesudahnya.
function muatUlangRincian(){
    var nik = nikAktif;
    loadRekap();
    bukaDetail(nik);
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

    html += pakSubKpiHtml(items, function(k){
        var html = '';
        html += '<div class="border border-slate-200 rounded-lg p-4 mb-3">';
        html += '<div class="flex items-start justify-between gap-3">';
        html += '<div><strong class="text-slate-900">'+escapeHtml(k.nama)+'</strong>';
        if(k.sub){ html += '<div class="text-sm text-muted mt-0.5">Sub : '+escapeHtml(k.sub)+'</div>'; }
        html += '<div class="text-sm text-muted mt-0.5">Target : '+escapeHtml(k.target||'Belum diatur')+' &middot; Bobot : '+(parseFloat(k.bobot) > 0 ? parseFloat(k.bobot).toFixed(0)+'%' : 'Belum ditentukan')+'</div>';
        html += '</div>';
        html += '<div class="flex gap-1 shrink-0" id="aksi-kpi-'+k.id+'"></div>';
        html += '</div>';
        html += '<div class="mt-3">'+renderAvgLabel(k.achievement, k.gabungan)+renderKeteranganKuartal(k)+renderProgressBar(k.capaian, k.kuartal_wajib, k.frekuensi)+pakTotalAkumulasi(k.akumulasi)+renderBadgePenilaianKuartal(k.penilaian, k.kuartal_wajib, k.satuan, k.frekuensi)+'</div>';
        html += '<div class="mt-2 text-xs text-teal-700 cursor-pointer inline-flex items-center gap-1" onclick="toggleRumus(\'kpi-'+k.id+'\');">';
        html += '<span class="text-slate-400 transition-transform inline-block" id="panah-rumus-kpi-'+k.id+'">&#9656;</span> Lihat rumus lengkap';
        html += '</div>';
        html += renderRumusPerhitungan('kpi-'+k.id, k.capaian, k.kuartal_wajib, k.bobot, k.achievement, k.kontribusi, k.gabungan, k.polaritas, k.penilaian, k.frekuensi);
        html += '</div>';
        return html;
    }, function(teks, induk){
        // baris judulnya tetap bisa diedit/dihapus admin
        return '<div class="flex items-start justify-between gap-3 mb-3"><strong class="text-slate-900 min-w-0 break-words">'+escapeHtml(teks)+'</strong>' +
            (induk ? '<div class="flex gap-1 shrink-0" id="aksi-kpi-'+induk.id+'"></div>' : '') + '</div>';
    }, function(isi){ return '<div class="border border-slate-200 rounded-lg p-4 mb-3">'+isi+'</div>'; });
    document.getElementById('isiDetail').innerHTML = html;

    items.forEach(function(k){
        var aksi = document.getElementById('aksi-kpi-'+k.id);
        aksi.append(
            pakTombolIkon('edit', 'Edit', function(){ bukaIsiKpi(k); }, 'Edit'),
            pakTombolIkon('hapus', 'Hapus', function(){ hapusKpi(k.id); }, 'Hapus')
        );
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
    if(!nikAktif){ return; }
    document.getElementById('pesanIsiKpi').innerHTML = '';
    document.getElementById('judulModalIsiKpi').textContent = k ? 'Edit KPI' : 'Tambah KPI Baru';
    document.getElementById('judulModalIsiKpiKonteks').textContent = k ? k.nama : 'KPI baru';
    siapkanSubKpi(!!k);
    isiFormKpi(k || null);
    if(k){ document.getElementById('kpi_id').value = k.id; }
    pakModalOpen('modalIsiKpi');
}

function simpanKpi(){
    if(!nikAktif){ return; }
    kosongkanPesan('pesanIsiKpi');
    var body = new URLSearchParams(new FormData(document.getElementById('formIsiKpi')));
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
                muatUlangRincian();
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
            function(res){ muatUlangRincian(); },
            function(status){ if(status === 404){ muatUlangRincian(); } }
        );
    });
}

document.addEventListener('DOMContentLoaded', function(){
    var selectPeriode = document.getElementById('cariPeriode');
    if(selectPeriode){
        selectPeriode.addEventListener('change', function(){
            updateLinkTemplatePr();
            bersihkanPratinjauKpiWajib();
            loadRekap();
            loadApproval();
            loadApprovalCapaian();
            loadKpiWajib();
            loadPunishmentReward();
        });
    }
    loadRekap();
    loadApproval();
    loadApprovalCapaian();
});
</script>
@endsection
