<?php

use App\Http\Controllers\Admin\AtasanKaryawanController;
use App\Http\Controllers\Admin\KenalKaryawanController;
use App\Http\Controllers\Admin\KpiApprovalController;
use App\Http\Controllers\Admin\KpiIndividuAdminController;
use App\Http\Controllers\Admin\KpiPunishmentRewardController;
use App\Http\Controllers\Admin\PenilaianCapaianApprovalController;
use App\Http\Controllers\Admin\PermintaanWaktuHardAdminController;
use App\Http\Controllers\Admin\ResetKpiController;
use App\Http\Controllers\AtasanKpiApprovalController;
use App\Http\Controllers\AtasanKpiController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HasilHardCompController;
use App\Http\Controllers\HasilPenilaianSoftCompController;
use App\Http\Controllers\JabatanController;
use App\Http\Controllers\JadwalUjianHardController;
use App\Http\Controllers\JustifikasiSvpController;
use App\Http\Controllers\KpiIndividuController;
use App\Http\Controllers\KpiRiwayatController;
use App\Http\Controllers\LaporanKpiIndividuController;
use App\Http\Controllers\LaporanNilaiPakController;
use App\Http\Controllers\PegawaiController;
use App\Http\Controllers\PenilaianCapaianController;
use App\Http\Controllers\PenilaianSoftCompController;
use App\Http\Controllers\PenilaiSoftCompController;
use App\Http\Controllers\PermintaanWaktuHardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ResetPenilaianController;
use App\Http\Controllers\SesiUjianHardController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SoalHardCompController;
use App\Http\Controllers\SoalSoftCompController;
use App\Http\Controllers\StandarSoftCompController;
use App\Http\Controllers\StatusPenilaianSoftCompController;
use App\Http\Controllers\StatusUjianHardController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    // throttle:5,1 -- cegah brute-force NIK/password, 5 percobaan per menit per IP.
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/notifikasi', [DashboardController::class, 'notifikasi'])->name('notifikasi');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::view('/panduan', 'panduan.index')->name('panduan');

    // Modul KPI Individu -- Fase 1 pilot (role user, sama seperti sistem lama). SKI Karyawan
    // (modul review 360 lama) sudah dihapus, digantikan sepenuhnya oleh KPI Individu ini.
    // throttle:30,1 -- batasi submit/upload berulang (double-klik, script otomatis), longgar
    // krn ini interaksi normal user (bukan API publik), bukan proteksi keamanan ketat.
    // role:user,atasan,admin -- akses 'atasan' cuma menambah kemampuan approve tim, bukan
    // mencabut kemampuan isi KPI sendiri sbg karyawan (kasus Widodo Heru Sulistyo: begitu
    // akses-nya naik ke 'atasan' krn di-assign jadi atasan orang lain, dia malah kena 403
    // di sini kalau daftar role tidak ikut memasukkan 'atasan').
    Route::middleware('role:user,atasan,admin', 'throttle:90,1,kpi-sendiri')->prefix('kpi-individu')->name('kpi.')->group(function () {
        Route::get('/', [KpiIndividuController::class, 'index'])->name('index');
        Route::get('/data', [KpiIndividuController::class, 'data'])->name('data');
        Route::get('/{kpi}', [KpiIndividuController::class, 'show'])->name('show');
        Route::post('/', [KpiIndividuController::class, 'store'])->name('store');
        Route::post('/impor', [KpiIndividuController::class, 'imporExcel'])->name('impor');
        Route::delete('/{kpi}', [KpiIndividuController::class, 'destroy'])->name('destroy');
        Route::post('/capaian', [KpiIndividuController::class, 'uploadCapaian'])->name('capaian.store');
        Route::post('/capaian/kirim', [KpiIndividuController::class, 'kirimCapaian'])->name('capaian.kirim');
        Route::delete('/capaian/{capaianId}', [KpiIndividuController::class, 'hapusDraftCapaian'])->whereNumber('capaianId')->name('capaian.destroy');
    });

    /*
     * Modul Soft Competency (KKJ) -- Fase 4. Penyiapan data (soal/kategori/standar) +
     * monitor status + alur penilaian (grup terpisah di bawah, role:user,admin karena
     * pegawai biasa bisa jadi penilai) + Hasil Penilaian & export.
     */
    Route::middleware('role:admin')->prefix('soft-comp')->name('soft-comp.')->group(function () {
        Route::get('/', fn () => view('soft-comp.index'))->name('index');

        Route::prefix('master-soal')->name('master-soal.')->group(function () {
            Route::get('/', [SoalSoftCompController::class, 'index'])->name('index');

            Route::get('/tipe/data', [SoalSoftCompController::class, 'dataTipe'])->name('tipe.data');
            Route::post('/tipe', [SoalSoftCompController::class, 'storeTipe'])->name('tipe.store');
            Route::put('/tipe/{tipe}', [SoalSoftCompController::class, 'updateTipe'])->name('tipe.update');
            Route::delete('/tipe/{tipe}', [SoalSoftCompController::class, 'destroyTipe'])->name('tipe.destroy');

            Route::get('/data', [SoalSoftCompController::class, 'dataSoal'])->name('data');
            Route::post('/', [SoalSoftCompController::class, 'store'])->name('store');
            Route::put('/{soal}', [SoalSoftCompController::class, 'update'])->name('update');
            Route::delete('/{soal}', [SoalSoftCompController::class, 'destroy'])->name('destroy');
            Route::get('/{soal}/jawaban', [SoalSoftCompController::class, 'dataJawaban'])->name('jawaban.data');
            Route::post('/{soal}/jawaban', [SoalSoftCompController::class, 'simpanJawabanSkala'])->name('jawaban.store');
        });

        Route::prefix('standar')->name('standar.')->group(function () {
            Route::get('/', [StandarSoftCompController::class, 'index'])->name('index');
            Route::get('/data', [StandarSoftCompController::class, 'data'])->name('data');
            Route::get('/export/pdf', [StandarSoftCompController::class, 'exportPdf'])->name('export.pdf');
            Route::get('/export/excel', [StandarSoftCompController::class, 'exportExcel'])->name('export.excel');
            Route::get('/opsi', [StandarSoftCompController::class, 'opsi'])->name('opsi');
            Route::post('/', [StandarSoftCompController::class, 'store'])->name('store');
            Route::put('/{standar}', [StandarSoftCompController::class, 'update'])->name('update');
            Route::delete('/{standar}', [StandarSoftCompController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('status')->name('status.')->group(function () {
            Route::get('/', [StatusPenilaianSoftCompController::class, 'index'])->name('index');
            Route::get('/data', [StatusPenilaianSoftCompController::class, 'data'])->name('data');
            Route::get('/export/pdf', [StatusPenilaianSoftCompController::class, 'exportPdf'])->name('export.pdf');
            Route::get('/export/excel', [StatusPenilaianSoftCompController::class, 'exportExcel'])->name('export.excel');
        });

        Route::prefix('hasil')->name('hasil.')->group(function () {
            Route::get('/', [HasilPenilaianSoftCompController::class, 'index'])->name('index');
            Route::get('/rekap', [HasilPenilaianSoftCompController::class, 'rekap'])->name('rekap');
            Route::get('/detail-soal', [HasilPenilaianSoftCompController::class, 'detailSoal'])->name('detail-soal');
            Route::get('/export/pdf', [HasilPenilaianSoftCompController::class, 'exportPdf'])->name('export.pdf');
            Route::get('/export/excel', [HasilPenilaianSoftCompController::class, 'exportExcel'])->name('export.excel');
        });
    });

    // Alur penilai Soft Competency (role:user,atasan,admin -- pegawai biasa maupun atasan
    // bisa jadi penilai; akses 'atasan' tidak boleh mencabut kemampuan ini, lihat catatan
    // serupa di grup kpi-individu di atas).
    // URL path tetap /penilaian-soft-comp (di luar prefix admin-only soft-comp di atas),
    // tapi nama route disamakan pola soft-comp.* spy konsisten dgn sub-modul lain.
    Route::middleware('role:user,atasan,admin')->prefix('penilaian-soft-comp')->name('soft-comp.penilaian.')->group(function () {
        Route::get('/', [PenilaianSoftCompController::class, 'index'])->name('index');
        Route::get('/data', [PenilaianSoftCompController::class, 'dataTugas'])->name('data');
        Route::get('/kandidat', [PenilaianSoftCompController::class, 'kandidat'])->name('kandidat');
        Route::post('/pilih', [PenilaianSoftCompController::class, 'pilih'])->name('pilih');
        Route::post('/mulai', [PenilaianSoftCompController::class, 'mulai'])->name('mulai');
        Route::get('/{penilaian:idpenilaian}', [PenilaianSoftCompController::class, 'show'])->name('show');
        Route::get('/{penilaian:idpenilaian}/soal', [PenilaianSoftCompController::class, 'dataSoal'])->name('soal');
        Route::post('/{penilaian:idpenilaian}/jawaban', [PenilaianSoftCompController::class, 'simpanJawaban'])->name('jawaban.store');
        Route::post('/{penilaian:idpenilaian}/submit', [PenilaianSoftCompController::class, 'submitFinal'])->name('submit');
    });

    // Alur karyawan mengerjakan ujian Hard Competency (role:user,atasan,admin -- pegawai
    // biasa maupun atasan mengerjakan ujian; akses 'atasan' tidak boleh mencabut kemampuan
    // ini, lihat catatan serupa di grup kpi-individu di atas), timer 15 menit + auto-simpan
    // per soal. URL path di luar prefix admin-only hard-comp di bawah, tapi nama route
    // disamakan pola hard-comp.* spy konsisten dgn sub-modul lain (mengikuti pola
    // soft-comp.penilaian.*).
    Route::middleware('role:user,atasan,admin')->prefix('ujian-hard-comp')->name('hard-comp.kerjakan.')->group(function () {
        Route::get('/', [SesiUjianHardController::class, 'index'])->name('index');
        Route::get('/data', [SesiUjianHardController::class, 'dataTugas'])->name('data');
        Route::post('/mulai', [SesiUjianHardController::class, 'mulai'])->name('mulai');
        Route::get('/{sesi}', [SesiUjianHardController::class, 'show'])->name('show');
        Route::get('/{sesi}/soal', [SesiUjianHardController::class, 'dataSoal'])->name('soal');
        Route::post('/{sesi}/jawaban', [SesiUjianHardController::class, 'simpanJawaban'])->name('jawaban.store');
        Route::post('/{sesi}/submit', [SesiUjianHardController::class, 'submitFinal'])->name('submit');

        // Pengajuan jam ujian di luar jadwal normal (sisi karyawan: ajukan + lihat punya sendiri).
        Route::prefix('permintaan-waktu')->name('permintaan-waktu.')->group(function () {
            Route::post('/', [PermintaanWaktuHardController::class, 'ajukan'])->name('ajukan');
            Route::get('/punya-saya', [PermintaanWaktuHardController::class, 'punyaKu'])->name('punya-saya');
        });
    });

    /*
     * Modul Hard Competency (Ujian) -- SISI ADMIN saja.
     * Layar pengerjaan ujian oleh karyawan ada di grup route.kerjakan di atas (timer 15
     * menit + auto-simpan) -- tabel sesi_ujian_hard & jawaban_sesi_hard menampung hasilnya.
     *
     * Catatan: di sistem lama ada DUA subsistem "hard" yang tidak nyambung -- ujian
     * (penilaian_hard) dan penilaian-oleh-rekan (penilaianHard, rusak & tidak dipakai).
     * Yang di-port ke sini hanya subsistem ujian. Jangan campur keduanya.
     */
    Route::middleware('role:admin')->prefix('hard-comp')->name('hard-comp.')->group(function () {
        Route::get('/', fn () => view('hard-comp.index'))->name('index');

        Route::prefix('master-soal')->name('master-soal.')->group(function () {
            Route::get('/', [SoalHardCompController::class, 'index'])->name('index');

            Route::get('/tipe/data', [SoalHardCompController::class, 'dataTipe'])->name('tipe.data');
            Route::post('/tipe', [SoalHardCompController::class, 'storeTipe'])->name('tipe.store');
            Route::put('/tipe/{tipe}', [SoalHardCompController::class, 'updateTipe'])->name('tipe.update');
            Route::delete('/tipe/{tipe}', [SoalHardCompController::class, 'destroyTipe'])->name('tipe.destroy');
            Route::get('/tipe/{tipe}/preview', [SoalHardCompController::class, 'previewTipe'])->name('tipe.preview');

            Route::get('/data', [SoalHardCompController::class, 'dataSoal'])->name('data');
            // Soal + seluruh pilihan jawabannya disimpan dalam satu request (modal Edit gabungan).
            Route::post('/', [SoalHardCompController::class, 'simpan'])->name('store');
            Route::put('/{soal}', [SoalHardCompController::class, 'simpan'])->name('update');
            Route::delete('/{soal}', [SoalHardCompController::class, 'destroy'])->name('destroy');
            Route::get('/{soal}/jawaban', [SoalHardCompController::class, 'dataJawaban'])->name('jawaban.data');
        });

        Route::prefix('jadwal')->name('jadwal.')->group(function () {
            Route::get('/', [JadwalUjianHardController::class, 'index'])->name('index');
            Route::post('/', [JadwalUjianHardController::class, 'simpan'])->name('simpan');
        });

        Route::prefix('status')->name('status.')->group(function () {
            Route::get('/', [StatusUjianHardController::class, 'index'])->name('index');
            Route::get('/data', [StatusUjianHardController::class, 'data'])->name('data');
        });

        Route::prefix('hasil')->name('hasil.')->group(function () {
            Route::get('/', [HasilHardCompController::class, 'index'])->name('index');
            Route::get('/rekap', [HasilHardCompController::class, 'rekap'])->name('rekap');
            Route::get('/detail', [HasilHardCompController::class, 'detail'])->name('detail');
            Route::get('/export/pdf', [HasilHardCompController::class, 'exportPdf'])->name('export.pdf');
            Route::get('/export/excel', [HasilHardCompController::class, 'exportExcel'])->name('export.excel');
        });

        // Approval admin utk pengajuan jam ujian karyawan di luar jadwal normal.
        Route::prefix('permintaan-waktu')->name('permintaan-waktu.')->group(function () {
            Route::get('/', [PermintaanWaktuHardAdminController::class, 'index'])->name('index');
            Route::get('/data', [PermintaanWaktuHardAdminController::class, 'data'])->name('data');
            Route::post('/{permintaan}/approve', [PermintaanWaktuHardAdminController::class, 'approve'])->name('approve');
            Route::post('/{permintaan}/reject', [PermintaanWaktuHardAdminController::class, 'reject'])->name('reject');
        });
    });

    // Modul Master Data -- Pegawai/Jabatan/Assignment Soft Competency/Reset/Setting, role admin
    Route::middleware('role:admin')->prefix('master-data')->name('master-data.')->group(function () {
        Route::get('/', fn () => view('master-data.index'))->name('index');

        Route::prefix('pegawai')->name('pegawai.')->group(function () {
            Route::get('/', [PegawaiController::class, 'index'])->name('index');
            Route::get('/data', [PegawaiController::class, 'data'])->name('data');
            Route::post('/', [PegawaiController::class, 'store'])->name('store');
            Route::put('/{pegawai}', [PegawaiController::class, 'update'])->name('update');
            Route::put('/{pegawai}/reset-password', [PegawaiController::class, 'resetPassword'])->name('reset-password');
            Route::delete('/{pegawai}', [PegawaiController::class, 'destroy'])->name('destroy');
        });

        // Halaman Jabatan digabung jadi tab di dalam halaman Data Pegawai --
        // tidak ada route index tersendiri, hanya endpoint data/CRUD-nya.
        Route::prefix('jabatan')->name('jabatan.')->group(function () {
            Route::get('/data', [JabatanController::class, 'data'])->name('data');
            Route::post('/', [JabatanController::class, 'store'])->name('store');
            Route::put('/{jabatan}', [JabatanController::class, 'update'])->name('update');
            Route::delete('/{jabatan}', [JabatanController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('penilai-soft-comp')->name('penilai-soft-comp.')->group(function () {
            Route::get('/', [PenilaiSoftCompController::class, 'index'])->name('index');
            Route::get('/data', [PenilaiSoftCompController::class, 'data'])->name('data');
            Route::post('/', [PenilaiSoftCompController::class, 'store'])->name('store');
            Route::put('/{penilaiSoftComp}', [PenilaiSoftCompController::class, 'update'])->name('update');
            Route::delete('/{penilaiSoftComp}', [PenilaiSoftCompController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('reset')->name('reset.')->group(function () {
            Route::get('/', [ResetPenilaianController::class, 'index'])->name('index');
            Route::get('/pratinjau', [ResetPenilaianController::class, 'pratinjau'])->name('pratinjau');
            Route::post('/', [ResetPenilaianController::class, 'reset'])->name('reset');
        });

        Route::prefix('kpi-reset')->name('kpi-reset.')->group(function () {
            Route::get('/', [ResetKpiController::class, 'index'])->name('index');
            Route::get('/pratinjau', [ResetKpiController::class, 'pratinjau'])->name('pratinjau');
            Route::post('/', [ResetKpiController::class, 'reset'])->name('reset');
        });

        Route::prefix('setting')->name('setting.')->group(function () {
            Route::get('/', [SettingController::class, 'index'])->name('index');
            Route::post('/', [SettingController::class, 'simpan'])->name('simpan');
            Route::post('/jadwal-approval', [SettingController::class, 'simpanJadwalApproval'])->name('jadwal-approval');
        });

        // Admin: CRUD target KPI Individu per karyawan (beda-beda per orang).
        // Dipanggil dari panel detail Laporan KPI Individu, bukan halaman tersendiri.
        Route::prefix('kpi-individu')->name('kpi.')->group(function () {
            Route::post('/{nik}', [KpiIndividuAdminController::class, 'store'])->name('store');
            Route::delete('/{nik}/{kpi}', [KpiIndividuAdminController::class, 'destroy'])->name('destroy');
        });

        // Admin: punishment/reward pencapaian KPI (poin persen), per karyawan atau semua karyawan/periode.
        // Dipanggil dari tab "Punishment/Reward" di Laporan KPI Individu, bukan halaman tersendiri.
        Route::prefix('punishment-reward')->name('punishment-reward.')->group(function () {
            Route::get('/data', [KpiPunishmentRewardController::class, 'data'])->name('data');
            Route::get('/template', [KpiPunishmentRewardController::class, 'template'])->name('template');
            Route::post('/import', [KpiPunishmentRewardController::class, 'import'])->name('import');
            Route::post('/', [KpiPunishmentRewardController::class, 'store'])->name('store');
            Route::delete('/', [KpiPunishmentRewardController::class, 'destroy'])->name('destroy');
        });

        // Admin: assignment atasan->karyawan per periode (siapa jadi atasan siapa).
        Route::prefix('atasan-karyawan')->name('atasan-karyawan.')->group(function () {
            Route::get('/', [AtasanKaryawanController::class, 'index'])->name('index');
            Route::get('/data', [AtasanKaryawanController::class, 'data'])->name('data');
            Route::get('/opsi', [AtasanKaryawanController::class, 'getOpsiAtasan'])->name('opsi');
            Route::post('/', [AtasanKaryawanController::class, 'store'])->name('store');
            Route::put('/{atasanKaryawan}', [AtasanKaryawanController::class, 'update'])->name('update');
            Route::delete('/{atasanKaryawan}', [AtasanKaryawanController::class, 'destroy'])->name('destroy');
        });

        // Admin: relasi "kenal" antar karyawan -- syarat eligibility penilai Soft Comp lintas departemen.
        Route::prefix('kenal-karyawan')->name('kenal-karyawan.')->group(function () {
            Route::get('/', [KenalKaryawanController::class, 'index'])->name('index');
            Route::get('/data', [KenalKaryawanController::class, 'data'])->name('data');
            Route::get('/opsi', [KenalKaryawanController::class, 'getOpsiKaryawan'])->name('opsi');
            Route::get('/eligible/{nik}', [KenalKaryawanController::class, 'eligible'])->name('eligible');
            Route::get('/ringkasan/{nik}', [KenalKaryawanController::class, 'ringkasanPenilai'])->name('ringkasan');
            Route::post('/', [KenalKaryawanController::class, 'store'])->name('store');
            Route::delete('/{kenalKaryawan}', [KenalKaryawanController::class, 'destroy'])->name('destroy');
        });
    });

    // Laporan rekap KPI Individu semua karyawan + panel detail per-KPI, admin-only.
    Route::middleware('role:admin')->prefix('laporan/kpi-individu')->name('laporan.kpi.')->group(function () {
        Route::get('/', [LaporanKpiIndividuController::class, 'index'])->name('index');
        Route::get('/data', [LaporanKpiIndividuController::class, 'data'])->name('data');
        Route::get('/detail', [LaporanKpiIndividuController::class, 'detail'])->name('detail');
        Route::get('/kpi/{kpi}', [LaporanKpiIndividuController::class, 'lihatKpi'])->name('lihat-kpi');
        Route::get('/kpi-wajib', [LaporanKpiIndividuController::class, 'kpiWajib'])->name('kpi-wajib');
        Route::get('/export/pdf', [LaporanKpiIndividuController::class, 'exportPdf'])->name('export.pdf');
        Route::get('/export/excel', [LaporanKpiIndividuController::class, 'exportExcel'])->name('export.excel');
    });

    // Laporan Penilaian Gabungan (PAK) = KPI Individu + Soft Comp + Hard Comp, admin-only.
    Route::middleware('role:admin')->prefix('laporan/nilai-pak')->name('laporan.nilai-pak.')->group(function () {
        Route::get('/', [LaporanNilaiPakController::class, 'index'])->name('index');
        Route::get('/data', [LaporanNilaiPakController::class, 'rekap'])->name('data');
        Route::get('/detail', [LaporanNilaiPakController::class, 'detail'])->name('detail');
        Route::get('/export/pdf', [LaporanNilaiPakController::class, 'exportPdf'])->name('export.pdf');
        Route::get('/export/excel', [LaporanNilaiPakController::class, 'exportExcel'])->name('export.excel');
        Route::post('/penyesuaian', [LaporanNilaiPakController::class, 'simpanPenyesuaian'])
            ->middleware('throttle:30,1,tulis')
            ->name('penyesuaian');
        Route::post('/justifikasi/buka', [LaporanNilaiPakController::class, 'bukaJustifikasi'])
            ->middleware('throttle:30,1,tulis')
            ->name('justifikasi.buka');
        Route::post('/justifikasi/buka-kembali', [LaporanNilaiPakController::class, 'bukaKembaliJustifikasi'])
            ->middleware('throttle:30,1,tulis')
            ->name('justifikasi.buka-kembali');
        Route::post('/justifikasi/tutup', [LaporanNilaiPakController::class, 'tutupJustifikasi'])
            ->middleware('throttle:30,1,tulis')
            ->name('justifikasi.tutup');
    });

    // Justifikasi Nilai PAK untuk SVP & Direksi (hanya jika dibuka admin untuk periode terkait).
    Route::middleware('role:atasan')->prefix('justifikasi')->name('justifikasi.')->group(function () {
        Route::get('/', [JustifikasiSvpController::class, 'index'])
            ->middleware('throttle:120,1,baca')
            ->name('index');
        Route::get('/data', [JustifikasiSvpController::class, 'data'])
            ->middleware('throttle:120,1,baca')
            ->name('data');
        Route::post('/simpan', [JustifikasiSvpController::class, 'simpan'])
            ->middleware('throttle:30,1,tulis')
            ->name('simpan');

        Route::prefix('direksi')->name('direksi.')->group(function () {
            Route::get('/', [JustifikasiSvpController::class, 'indexDireksi'])
                ->middleware('throttle:120,1,baca')
                ->name('index');
            Route::get('/data', [JustifikasiSvpController::class, 'dataDireksi'])
                ->middleware('throttle:120,1,baca')
                ->name('data');
            Route::post('/simpan', [JustifikasiSvpController::class, 'simpanDireksi'])
                ->middleware('throttle:30,1,tulis')
                ->name('simpan');
        });
    });

    // Sebaran kategori A-D read-only (seluruh perusahaan & per departemen) untuk Direksi dan Admin.
    Route::middleware('role:atasan,admin', 'throttle:120,1,baca')
        ->get('/justifikasi/direksi/sebaran', [JustifikasiSvpController::class, 'sebaranDireksi'])
        ->name('justifikasi.direksi.sebaran');

    // Admin: gate akhir approval KPI Individu (setelah disetujui atasan). Per-orang, bukan per-KPI.
    // Limit GET (baca/polling) dipisah dari POST (mutasi) -- keduanya berbagi kuota kalau
    // digabung dalam 1 middleware instance, bikin aktivitas baca normal bisa kena limit mutasi.
    Route::middleware('role:admin', 'throttle:120,1,baca')->prefix('kpi-approval')->name('kpi-approval.')->group(function () {
        Route::get('/pending', [KpiApprovalController::class, 'dataPending'])->name('pending');
    });
    Route::middleware('role:admin', 'throttle:30,1,tulis')->prefix('kpi-approval')->name('kpi-approval.')->group(function () {
        Route::post('/kpi/{kpi}/revisi', [KpiApprovalController::class, 'revisi'])->name('revisi');
        Route::post('/{nik}/approve', [KpiApprovalController::class, 'approve'])->name('approve');
        Route::post('/{nik}/reject', [KpiApprovalController::class, 'reject'])->name('reject');
    });

    // Riwayat kronologis approve/reject/kembalikan -- dipakai Atasan 2 & Admin utk lihat jejak keputusan sebelumnya.
    Route::middleware('role:atasan,admin')->prefix('kpi-riwayat')->name('kpi-riwayat.')->group(function () {
        Route::get('/target-kpi/{kpiIndividuId}', [KpiRiwayatController::class, 'targetKpi'])->name('target-kpi');
        Route::get('/capaian/{kpiCapaianKuartalId}', [KpiRiwayatController::class, 'capaian'])->name('capaian');
    });

    // Dashboard Atasan: approve/reject usulan KPI karyawan bawahan + skor 1-4.
    // Limit GET (baca/polling) dipisah dari POST (mutasi) -- keduanya berbagi kuota kalau
    // digabung dalam 1 middleware instance, bikin aktivitas baca normal bisa kena limit mutasi.
    Route::middleware('role:atasan,admin', 'throttle:120,1,baca')->prefix('atasan/kpi')->name('atasan.kpi.')->group(function () {
        Route::get('/', [AtasanKpiController::class, 'index'])->name('index');
        Route::get('/pending', [AtasanKpiController::class, 'dataPending'])->name('pending');
        Route::get('/riwayat', [AtasanKpiController::class, 'dataRiwayat'])->name('riwayat');
    });
    Route::middleware('role:atasan,admin', 'throttle:30,1,tulis')->prefix('atasan/kpi')->name('atasan.kpi.')->group(function () {
        Route::post('/{kpi}/approve', [AtasanKpiController::class, 'approve'])->name('approve');
        Route::post('/{kpi}/reject', [AtasanKpiController::class, 'reject'])->name('reject');
    });

    // Atasan dari atasan (C): gate ke-2 approval target KPI, setelah disetujui atasan langsung (B). Per-orang, bukan per-KPI.
    Route::middleware('role:atasan,admin', 'throttle:120,1,baca')->prefix('atasan/kpi-persetujuan')->name('atasan.kpi-persetujuan.')->group(function () {
        Route::get('/pending', [AtasanKpiApprovalController::class, 'dataPendingAtasan2'])->name('pending');
    });
    Route::middleware('role:atasan,admin', 'throttle:30,1,tulis')->prefix('atasan/kpi-persetujuan')->name('atasan.kpi-persetujuan.')->group(function () {
        Route::post('/kpi/{kpi}/revisi', [AtasanKpiApprovalController::class, 'revisiKpi'])->name('revisi');
        Route::post('/{nik}/approve', [AtasanKpiApprovalController::class, 'approveAtasan2'])->name('approve');
        Route::post('/{nik}/reject', [AtasanKpiApprovalController::class, 'rejectAtasan2'])->name('reject');
    });

    // Atasan langsung (B): menilai capaian kuartal karyawan (evidence + klaim skor -> acc/kembalikan).
    Route::middleware('role:atasan,admin', 'throttle:120,1,baca')->prefix('atasan/penilaian')->name('atasan.penilaian.')->group(function () {
        Route::get('/karyawan', [PenilaianCapaianController::class, 'dataKaryawan'])->name('karyawan');
        Route::get('/karyawan/{nik}', [PenilaianCapaianController::class, 'dataCapaianKaryawan'])->name('karyawan.data');
    });
    Route::middleware('role:atasan,admin', 'throttle:30,1,tulis')->prefix('atasan/penilaian')->name('atasan.penilaian.')->group(function () {
        Route::post('/{capaian}/nilai', [PenilaianCapaianController::class, 'nilai'])->name('nilai');
        Route::post('/{capaian}/kembalikan', [PenilaianCapaianController::class, 'kembalikan'])->name('kembalikan');
    });

    // Atasan dari atasan (C): approve/kembalikan hasil penilaian B.
    Route::middleware('role:atasan,admin', 'throttle:120,1,baca')->prefix('atasan/penilaian-approval')->name('atasan.penilaian-approval.')->group(function () {
        Route::get('/pending', [PenilaianCapaianApprovalController::class, 'dataPendingAtasan2'])->name('pending');
    });
    Route::middleware('role:atasan,admin', 'throttle:30,1,tulis')->prefix('atasan/penilaian-approval')->name('atasan.penilaian-approval.')->group(function () {
        Route::post('/{capaian}/approve', [PenilaianCapaianApprovalController::class, 'approveAtasan2'])->name('approve');
        Route::post('/{capaian}/kembalikan', [PenilaianCapaianApprovalController::class, 'kembalikanAtasan2'])->name('kembalikan');
    });

    // Admin: gate akhir rantai penilaian capaian.
    Route::middleware('role:admin', 'throttle:120,1,baca')->prefix('penilaian-capaian-approval')->name('penilaian-capaian-approval.')->group(function () {
        Route::get('/pending', [PenilaianCapaianApprovalController::class, 'dataPendingAdmin'])->name('pending');
    });
    Route::middleware('role:admin', 'throttle:30,1,tulis')->prefix('penilaian-capaian-approval')->name('penilaian-capaian-approval.')->group(function () {
        Route::post('/{capaian}/approve', [PenilaianCapaianApprovalController::class, 'approveAdmin'])->name('approve');
        Route::post('/{capaian}/kembalikan', [PenilaianCapaianApprovalController::class, 'kembalikanAdmin'])->name('kembalikan');
    });
});
