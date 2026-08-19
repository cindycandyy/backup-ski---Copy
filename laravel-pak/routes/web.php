<?php

use App\Http\Controllers\Admin\AtasanKaryawanController;
use App\Http\Controllers\Admin\KpiApprovalController;
use App\Http\Controllers\Admin\KpiIndividuAdminController;
use App\Http\Controllers\Admin\PenilaianCapaianApprovalController;
use App\Http\Controllers\AtasanKpiApprovalController;
use App\Http\Controllers\AtasanKpiController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HasilHardCompController;
use App\Http\Controllers\HasilPenilaianSkiController;
use App\Http\Controllers\HasilPenilaianSoftCompController;
use App\Http\Controllers\JabatanController;
use App\Http\Controllers\JadwalUjianHardController;
use App\Http\Controllers\KpiIndividuController;
use App\Http\Controllers\KpiRiwayatController;
use App\Http\Controllers\LaporanKpiIndividuController;
use App\Http\Controllers\MasterSoalSkiController;
use App\Http\Controllers\MenilaiSkiController;
use App\Http\Controllers\PegawaiController;
use App\Http\Controllers\PenilaianCapaianController;
use App\Http\Controllers\PenilaianSkiController;
use App\Http\Controllers\PenilaianSoftCompController;
use App\Http\Controllers\PenilaiSoftCompController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ResetPenilaianController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SkiEvidenceController;
use App\Http\Controllers\SoalHardCompController;
use App\Http\Controllers\SoalSoftCompController;
use App\Http\Controllers\StandarSkiController;
use App\Http\Controllers\StandarSoftCompController;
use App\Http\Controllers\StatusPenilaianSoftCompController;
use App\Http\Controllers\StatusUjianHardController;
use App\Http\Controllers\VerifikasiSkiController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // Modul KPI Individu / SKI Karyawan -- Fase 1 pilot (role user, sama seperti sistem lama)
    // throttle:30,1 -- batasi submit/upload berulang (double-klik, script otomatis), longgar
    // krn ini interaksi normal user (bukan API publik), bukan proteksi keamanan ketat.
    Route::middleware('role:user,admin', 'throttle:30,1')->prefix('kpi-individu')->name('kpi.')->group(function () {
        Route::get('/', [KpiIndividuController::class, 'index'])->name('index');
        Route::get('/data', [KpiIndividuController::class, 'data'])->name('data');
        Route::get('/{kpi}', [KpiIndividuController::class, 'show'])->name('show');
        Route::post('/', [KpiIndividuController::class, 'store'])->name('store');
        Route::delete('/{kpi}', [KpiIndividuController::class, 'destroy'])->name('destroy');
        Route::post('/capaian', [KpiIndividuController::class, 'uploadCapaian'])->name('capaian.store');
    });

    // Modul Upload Evidence SKI -- Fase 2 Irisan 3, role user (karyawan biasa, bukan admin)
    Route::middleware('role:user,admin', 'throttle:30,1')->prefix('ski/upload')->name('ski.upload.')->group(function () {
        Route::get('/', [SkiEvidenceController::class, 'index'])->name('index');
        Route::get('/data', [SkiEvidenceController::class, 'dataSoal'])->name('data');
        Route::get('/soal/{soal}/evidence', [SkiEvidenceController::class, 'evidenceList'])->name('evidence.list');
        Route::post('/evidence', [SkiEvidenceController::class, 'store'])->name('evidence.store');
        Route::delete('/evidence/{evidence}', [SkiEvidenceController::class, 'destroy'])->name('evidence.destroy');
        Route::put('/standar/{standar}/penjelasan', [SkiEvidenceController::class, 'simpanPenjelasan'])->name('penjelasan.store');
    });

    // Modul Proses Penilaian SKI -- Fase 2 Irisan 4a (alur Penilai), role user (karyawan biasa yg jadi penilai)
    Route::middleware('role:user,admin')->prefix('ski/penilaian')->name('ski.penilaian.')->group(function () {
        Route::get('/', [PenilaianSkiController::class, 'index'])->name('index');
        Route::get('/data', [PenilaianSkiController::class, 'dataTugas'])->name('data');
        Route::post('/mulai', [PenilaianSkiController::class, 'mulai'])->name('mulai');
        Route::get('/{penilaian:idpenilaian}', [PenilaianSkiController::class, 'show'])->name('show');
        Route::get('/{penilaian:idpenilaian}/soal', [PenilaianSkiController::class, 'dataSoal'])->name('soal');
        Route::post('/{penilaian:idpenilaian}/jawaban', [PenilaianSkiController::class, 'simpanJawaban'])->name('jawaban.store');
        Route::post('/{penilaian:idpenilaian}/submit', [PenilaianSkiController::class, 'submitFinal'])->name('submit');
    });

    // Modul Verifikasi SKI -- Fase 2 Irisan 4b (alur Approver/SDM), role user (approver adalah pegawai yg ditunjuk, bukan admin sistem)
    Route::middleware('role:user,admin', 'throttle:30,1')->prefix('ski/verifikasi')->name('ski.verifikasi.')->group(function () {
        Route::get('/', [VerifikasiSkiController::class, 'index'])->name('index');
        Route::get('/data', [VerifikasiSkiController::class, 'dataKaryawan'])->name('data');
        Route::get('/{penilaian:idpenilaian}/soal', [VerifikasiSkiController::class, 'dataSoal'])->name('soal');
        Route::post('/{penilaian:idpenilaian}/koreksi', [VerifikasiSkiController::class, 'simpanKoreksi'])->name('koreksi.store');
        Route::post('/{penilaian:idpenilaian}/verifikasi', [VerifikasiSkiController::class, 'verifikasi'])->name('verifikasi');
        Route::post('/{penilaian:idpenilaian}/kembalikan', [VerifikasiSkiController::class, 'kembalikan'])->name('kembalikan');
    });

    // Modul SKI Utama -- Fase 2 irisan pertama (Master Soal + Standar + Approval), role admin
    Route::middleware('role:admin')->prefix('ski')->name('ski.')->group(function () {
        Route::prefix('master-soal')->name('master-soal.')->group(function () {
            Route::get('/', [MasterSoalSkiController::class, 'index'])->name('index');
            Route::get('/data', [MasterSoalSkiController::class, 'data'])->name('data');
            Route::get('/{soal}', [MasterSoalSkiController::class, 'show'])->name('show');
            Route::post('/', [MasterSoalSkiController::class, 'store'])->name('store');
            Route::put('/{soal}', [MasterSoalSkiController::class, 'update'])->name('update');
            Route::delete('/{soal}', [MasterSoalSkiController::class, 'destroy'])->name('destroy');
            Route::post('/{soal}/jawaban', [MasterSoalSkiController::class, 'simpanJawabanSkala'])->name('jawaban.store');
            Route::delete('/jawaban/{jawaban}', [MasterSoalSkiController::class, 'hapusJawaban'])->name('jawaban.destroy');
        });

        Route::prefix('standar')->name('standar.')->group(function () {
            Route::get('/', [StandarSkiController::class, 'index'])->name('index');
            Route::get('/data', [StandarSkiController::class, 'data'])->name('data');
            Route::post('/', [StandarSkiController::class, 'store'])->name('store');
            Route::post('/approve', [StandarSkiController::class, 'approve'])->name('approve');
            Route::post('/unapprove', [StandarSkiController::class, 'unapprove'])->name('unapprove');
            Route::delete('/{standar}', [StandarSkiController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('menilai')->name('menilai.')->group(function () {
            Route::get('/', [MenilaiSkiController::class, 'index'])->name('index');
            Route::get('/data', [MenilaiSkiController::class, 'data'])->name('data');
            Route::get('/opsi-penilai', [MenilaiSkiController::class, 'getOpsiPenilai'])->name('opsi-penilai');
            Route::post('/', [MenilaiSkiController::class, 'store'])->name('store');
            Route::put('/{menilai}', [MenilaiSkiController::class, 'update'])->name('update');
            Route::delete('/{menilai}', [MenilaiSkiController::class, 'destroy'])->name('destroy');
        });

        // Irisan 5: rekap hasil penilaian SKI per kuartal; Irisan 6/7: export PDF/Excel asli
        Route::prefix('hasil')->name('hasil.')->group(function () {
            Route::get('/', [HasilPenilaianSkiController::class, 'index'])->name('index');
            Route::get('/rekap', [HasilPenilaianSkiController::class, 'rekap'])->name('rekap');
            Route::get('/detail-kuartal', [HasilPenilaianSkiController::class, 'detailKuartal'])->name('detail-kuartal');
            Route::get('/detail-soal', [HasilPenilaianSkiController::class, 'detailSoal'])->name('detail-soal');
            Route::get('/export/pdf', [HasilPenilaianSkiController::class, 'exportPdf'])->name('export.pdf');
            Route::get('/export/excel', [HasilPenilaianSkiController::class, 'exportExcel'])->name('export.excel');
        });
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

    // Alur penilai Soft Competency (role:user,admin -- pegawai biasa bisa jadi penilai).
    // URL path tetap /penilaian-soft-comp (di luar prefix admin-only soft-comp di atas),
    // tapi nama route disamakan pola soft-comp.* spy konsisten dgn sub-modul lain.
    Route::middleware('role:user,admin')->prefix('penilaian-soft-comp')->name('soft-comp.penilaian.')->group(function () {
        Route::get('/', [PenilaianSoftCompController::class, 'index'])->name('index');
        Route::get('/data', [PenilaianSoftCompController::class, 'dataTugas'])->name('data');
        Route::post('/mulai', [PenilaianSoftCompController::class, 'mulai'])->name('mulai');
        Route::get('/{penilaian:idpenilaian}', [PenilaianSoftCompController::class, 'show'])->name('show');
        Route::get('/{penilaian:idpenilaian}/soal', [PenilaianSoftCompController::class, 'dataSoal'])->name('soal');
        Route::post('/{penilaian:idpenilaian}/jawaban', [PenilaianSoftCompController::class, 'simpanJawaban'])->name('jawaban.store');
        Route::post('/{penilaian:idpenilaian}/submit', [PenilaianSoftCompController::class, 'submitFinal'])->name('submit');
    });

    /*
     * Modul Hard Competency (Ujian) -- SISI ADMIN saja.
     * Layar pengerjaan ujian oleh karyawan (timer 15 menit + auto-simpan) BELUM dibangun;
     * tabel sesi_ujian_hard & jawaban_sesi_hard sudah siap menampung hasilnya.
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
    });

    // Modul Master Data -- Pegawai/Jabatan/Assignment Soft Competency/Reset/Setting, role admin
    Route::middleware('role:admin')->prefix('master-data')->name('master-data.')->group(function () {
        Route::get('/', fn () => view('master-data.index'))->name('index');

        Route::prefix('pegawai')->name('pegawai.')->group(function () {
            Route::get('/', [PegawaiController::class, 'index'])->name('index');
            Route::get('/data', [PegawaiController::class, 'data'])->name('data');
            Route::post('/', [PegawaiController::class, 'store'])->name('store');
            Route::put('/{pegawai}', [PegawaiController::class, 'update'])->name('update');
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

        // Admin: assignment atasan->karyawan per periode (siapa jadi atasan siapa).
        Route::prefix('atasan-karyawan')->name('atasan-karyawan.')->group(function () {
            Route::get('/', [AtasanKaryawanController::class, 'index'])->name('index');
            Route::get('/data', [AtasanKaryawanController::class, 'data'])->name('data');
            Route::get('/opsi', [AtasanKaryawanController::class, 'getOpsiAtasan'])->name('opsi');
            Route::post('/', [AtasanKaryawanController::class, 'store'])->name('store');
            Route::put('/{atasanKaryawan}', [AtasanKaryawanController::class, 'update'])->name('update');
            Route::delete('/{atasanKaryawan}', [AtasanKaryawanController::class, 'destroy'])->name('destroy');
        });
    });

    // Laporan rekap KPI Individu semua karyawan + panel detail per-KPI, admin-only.
    Route::middleware('role:admin')->prefix('laporan/kpi-individu')->name('laporan.kpi.')->group(function () {
        Route::get('/', [LaporanKpiIndividuController::class, 'index'])->name('index');
        Route::get('/data', [LaporanKpiIndividuController::class, 'data'])->name('data');
        Route::get('/detail', [LaporanKpiIndividuController::class, 'detail'])->name('detail');
        Route::get('/kpi-wajib', [LaporanKpiIndividuController::class, 'kpiWajib'])->name('kpi-wajib');
        Route::get('/export/pdf', [LaporanKpiIndividuController::class, 'exportPdf'])->name('export.pdf');
        Route::get('/export/excel', [LaporanKpiIndividuController::class, 'exportExcel'])->name('export.excel');
    });

    // Admin: gate akhir approval KPI Individu (setelah disetujui atasan). Per-orang, bukan per-KPI.
    // Limit GET (baca/polling) dipisah dari POST (mutasi) -- keduanya berbagi kuota kalau
    // digabung dalam 1 middleware instance, bikin aktivitas baca normal bisa kena limit mutasi.
    Route::middleware('role:admin', 'throttle:120,1')->prefix('kpi-approval')->name('kpi-approval.')->group(function () {
        Route::get('/pending', [KpiApprovalController::class, 'dataPending'])->name('pending');
    });
    Route::middleware('role:admin', 'throttle:30,1')->prefix('kpi-approval')->name('kpi-approval.')->group(function () {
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
    Route::middleware('role:atasan,admin', 'throttle:120,1')->prefix('atasan/kpi')->name('atasan.kpi.')->group(function () {
        Route::get('/', [AtasanKpiController::class, 'index'])->name('index');
        Route::get('/pending', [AtasanKpiController::class, 'dataPending'])->name('pending');
        Route::get('/riwayat', [AtasanKpiController::class, 'dataRiwayat'])->name('riwayat');
        Route::get('/rekap-karyawan', [AtasanKpiController::class, 'dataRekapKaryawan'])->name('rekap');
    });
    Route::middleware('role:atasan,admin', 'throttle:30,1')->prefix('atasan/kpi')->name('atasan.kpi.')->group(function () {
        Route::post('/{kpi}/approve', [AtasanKpiController::class, 'approve'])->name('approve');
        Route::post('/{kpi}/reject', [AtasanKpiController::class, 'reject'])->name('reject');
    });

    // Atasan dari atasan (C): gate ke-2 approval target KPI, setelah disetujui atasan langsung (B). Per-orang, bukan per-KPI.
    Route::middleware('role:atasan,admin', 'throttle:120,1')->prefix('atasan/kpi-persetujuan')->name('atasan.kpi-persetujuan.')->group(function () {
        Route::get('/pending', [AtasanKpiApprovalController::class, 'dataPendingAtasan2'])->name('pending');
    });
    Route::middleware('role:atasan,admin', 'throttle:30,1')->prefix('atasan/kpi-persetujuan')->name('atasan.kpi-persetujuan.')->group(function () {
        Route::post('/{nik}/approve', [AtasanKpiApprovalController::class, 'approveAtasan2'])->name('approve');
        Route::post('/{nik}/reject', [AtasanKpiApprovalController::class, 'rejectAtasan2'])->name('reject');
    });

    // Atasan langsung (B): menilai capaian kuartal karyawan (evidence + klaim skor -> acc/kembalikan).
    Route::middleware('role:atasan,admin', 'throttle:120,1')->prefix('atasan/penilaian')->name('atasan.penilaian.')->group(function () {
        Route::get('/karyawan', [PenilaianCapaianController::class, 'dataKaryawan'])->name('karyawan');
        Route::get('/karyawan/{nik}', [PenilaianCapaianController::class, 'dataCapaianKaryawan'])->name('karyawan.data');
    });
    Route::middleware('role:atasan,admin', 'throttle:30,1')->prefix('atasan/penilaian')->name('atasan.penilaian.')->group(function () {
        Route::post('/{capaian}/nilai', [PenilaianCapaianController::class, 'nilai'])->name('nilai');
        Route::post('/{capaian}/kembalikan', [PenilaianCapaianController::class, 'kembalikan'])->name('kembalikan');
    });

    // Atasan dari atasan (C): approve/kembalikan hasil penilaian B.
    Route::middleware('role:atasan,admin', 'throttle:120,1')->prefix('atasan/penilaian-approval')->name('atasan.penilaian-approval.')->group(function () {
        Route::get('/pending', [PenilaianCapaianApprovalController::class, 'dataPendingAtasan2'])->name('pending');
    });
    Route::middleware('role:atasan,admin', 'throttle:30,1')->prefix('atasan/penilaian-approval')->name('atasan.penilaian-approval.')->group(function () {
        Route::post('/{capaian}/approve', [PenilaianCapaianApprovalController::class, 'approveAtasan2'])->name('approve');
        Route::post('/{capaian}/kembalikan', [PenilaianCapaianApprovalController::class, 'kembalikanAtasan2'])->name('kembalikan');
    });

    // Admin: gate akhir rantai penilaian capaian.
    Route::middleware('role:admin', 'throttle:120,1')->prefix('penilaian-capaian-approval')->name('penilaian-capaian-approval.')->group(function () {
        Route::get('/pending', [PenilaianCapaianApprovalController::class, 'dataPendingAdmin'])->name('pending');
    });
    Route::middleware('role:admin', 'throttle:30,1')->prefix('penilaian-capaian-approval')->name('penilaian-capaian-approval.')->group(function () {
        Route::post('/{capaian}/approve', [PenilaianCapaianApprovalController::class, 'approveAdmin'])->name('approve');
        Route::post('/{capaian}/kembalikan', [PenilaianCapaianApprovalController::class, 'kembalikanAdmin'])->name('kembalikan');
    });
});
