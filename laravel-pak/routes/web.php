<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BoundaryIndicatorController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HasilPenilaianSkiController;
use App\Http\Controllers\JabatanController;
use App\Http\Controllers\KpiIndividuController;
use App\Http\Controllers\MasterSoalSkiController;
use App\Http\Controllers\MenilaiSkiController;
use App\Http\Controllers\PegawaiController;
use App\Http\Controllers\PenilaianSkiController;
use App\Http\Controllers\PenilaiSoftCompController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ResetPenilaianController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SkiEvidenceController;
use App\Http\Controllers\SoalSoftCompController;
use App\Http\Controllers\StandarSkiController;
use App\Http\Controllers\StandarSoftCompController;
use App\Http\Controllers\StatusPenilaianSoftCompController;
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
    Route::middleware('role:user,admin')->prefix('kpi-individu')->name('kpi.')->group(function () {
        Route::get('/', [KpiIndividuController::class, 'index'])->name('index');
        Route::get('/data', [KpiIndividuController::class, 'data'])->name('data');
        Route::get('/{kpi}', [KpiIndividuController::class, 'show'])->name('show');
        Route::post('/', [KpiIndividuController::class, 'store'])->name('store');
        Route::delete('/{kpi}', [KpiIndividuController::class, 'destroy'])->name('destroy');
        Route::post('/capaian', [KpiIndividuController::class, 'uploadCapaian'])->name('capaian.store');
        Route::get('/data/boundary-indicator', [BoundaryIndicatorController::class, 'data'])->name('boundary');
    });

    // Modul Upload Evidence SKI -- Fase 2 Irisan 3, role user (karyawan biasa, bukan admin)
    Route::middleware('role:user,admin')->prefix('ski/upload')->name('ski.upload.')->group(function () {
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
    Route::middleware('role:user,admin')->prefix('ski/verifikasi')->name('ski.verifikasi.')->group(function () {
        Route::get('/', [VerifikasiSkiController::class, 'index'])->name('index');
        Route::get('/data', [VerifikasiSkiController::class, 'dataKaryawan'])->name('data');
        Route::get('/{penilaian:idpenilaian}/soal', [VerifikasiSkiController::class, 'dataSoal'])->name('soal');
        Route::post('/{penilaian:idpenilaian}/koreksi', [VerifikasiSkiController::class, 'simpanKoreksi'])->name('koreksi.store');
        Route::post('/{penilaian:idpenilaian}/verifikasi', [VerifikasiSkiController::class, 'verifikasi'])->name('verifikasi');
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
     * Modul Soft Competency (KKJ) -- Fase 4, BARU SEBAGIAN.
     * Yang ada di sini cuma tahap penyiapan data (soal/kategori/standar) + monitor status.
     * Hasil Penilaian belum dibangun: rumus outlier-nya masih menunggu review stakeholder
     * (lihat TODO-CODING-LARAVEL.md). Jangan tambahkan route hasil/skoring sebelum itu selesai.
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
            Route::get('/opsi', [StandarSoftCompController::class, 'opsi'])->name('opsi');
            Route::post('/', [StandarSoftCompController::class, 'store'])->name('store');
            Route::put('/{standar}', [StandarSoftCompController::class, 'update'])->name('update');
            Route::delete('/{standar}', [StandarSoftCompController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('status')->name('status.')->group(function () {
            Route::get('/', [StatusPenilaianSoftCompController::class, 'index'])->name('index');
            Route::get('/data', [StatusPenilaianSoftCompController::class, 'data'])->name('data');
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
        });
    });
});
