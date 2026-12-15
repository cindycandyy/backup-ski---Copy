<?php

namespace Tests\Feature;

use App\Models\AtasanKaryawan;
use App\Models\Departemen;
use App\Models\Direktorat;
use App\Models\PenilaianSoftComp;
use App\Models\PenilaiSoftComp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RapikanPenilaiSoftCompTest extends TestCase
{
    use RefreshDatabase;

    private const PERIODE = 2026;

    private Direktorat $dir1;

    private Direktorat $dir2;

    private Departemen $deptA;

    private Departemen $deptB;

    private Departemen $deptC;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir1 = Direktorat::create(['nama' => 'Direktorat SDM & Umum']);
        $this->dir2 = Direktorat::create(['nama' => 'Direktorat Operasi']);

        $this->deptA = Departemen::create(['nama' => 'Departemen SDM', 'direktorat_id' => $this->dir1->id]);
        $this->deptB = Departemen::create(['nama' => 'Departemen Umum', 'direktorat_id' => $this->dir1->id]);
        $this->deptC = Departemen::create(['nama' => 'Departemen Produksi', 'direktorat_id' => $this->dir2->id]);
    }

    /**
     * (a) Pasangan lintas direktorat yang basi dihapus dan wajib dilengkapi jadi 5.
     */
    public function test_pasangan_lintas_direktorat_basi_dihapus_dan_wajib_dilengkapi_jadi_lima(): void
    {
        $penilai = User::factory()->create(['departemen_id' => $this->deptA->id]);
        $rekanA = User::factory()->count(6)->create(['departemen_id' => $this->deptA->id]);
        $rekanB = User::factory()->count(3)->create(['departemen_id' => $this->deptB->id]);
        $orangDirLain = User::factory()->count(2)->create(['departemen_id' => $this->deptC->id]);

        // Awal: 3 wajib (deptA) + 3 pilihan sah (deptB, dir1) + 2 pilihan basi (deptC, dir2) = 8 tugas
        foreach ($rekanA->take(3) as $t) {
            PenilaiSoftComp::create(['nik' => $t->nik, 'periode' => self::PERIODE, 'penilai_1' => $penilai->nik]);
        }
        foreach ($rekanB as $t) {
            PenilaiSoftComp::create(['nik' => $t->nik, 'periode' => self::PERIODE, 'penilai_1' => $penilai->nik]);
        }
        foreach ($orangDirLain as $t) {
            PenilaiSoftComp::create(['nik' => $t->nik, 'periode' => self::PERIODE, 'penilai_1' => $penilai->nik]);
        }

        $this->artisan('softcomp:rapikan-penilai', [
            'periode' => self::PERIODE,
            '--detail' => $penilai->nik,
        ])
            ->expectsOutputToContain("Detail NIK {$penilai->nik}")
            ->expectsOutputToContain('Pola: w3/p5 -> w5/p3')
            ->expectsOutputToContain('lintas direktorat')
            ->assertExitCode(0);

        $dinilai = PenilaiSoftComp::where('periode', self::PERIODE)
            ->dinilaiOleh($penilai->nik)
            ->pluck('nik')
            ->all();

        // 2 target lintas direktorat harus terhapus dari penugasan $penilai
        foreach ($orangDirLain as $t) {
            $this->assertNotContains($t->nik, $dinilai);
            $row = PenilaiSoftComp::where('periode', self::PERIODE)->where('nik', $t->nik)->first();
            $slots = collect(PenilaiSoftComp::SLOT_KEYS)->map(fn ($k) => $row->{$k})->filter()->all();
            $this->assertNotContains($penilai->nik, $slots);
        }

        // 3 pilihan se-direktorat tetap dipertahankan
        foreach ($rekanB as $t) {
            $this->assertContains($t->nik, $dinilai);
        }

        // Wajib dilengkapi dari 3 menjadi 5 (baris rekanA yang belum ada ikut dibuat)
        $wajibAkhir = collect($dinilai)->intersect($rekanA->pluck('nik'));
        $this->assertCount(5, $wajibAkhir);
        $this->assertCount(8, $dinilai);
    }

    /**
     * (b) Pasangan lintas departemen se-direktorat maksimal 3 dipertahankan, kelebihan dihapus.
     */
    public function test_pilihan_se_direktorat_maksimal_tiga_dipertahankan_kelebihan_dihapus(): void
    {
        $penilai = User::factory()->create(['departemen_id' => $this->deptA->id]);
        $rekanA = User::factory()->count(5)->create(['departemen_id' => $this->deptA->id]);
        $rekanB = User::factory()->count(5)->create(['departemen_id' => $this->deptB->id]);

        // Awal: 3 wajib (deptA) + 5 pilihan se-direktorat (deptB)
        foreach ($rekanA->take(3) as $t) {
            PenilaiSoftComp::create(['nik' => $t->nik, 'periode' => self::PERIODE, 'penilai_1' => $penilai->nik]);
        }
        foreach ($rekanB as $t) {
            PenilaiSoftComp::create(['nik' => $t->nik, 'periode' => self::PERIODE, 'penilai_1' => $penilai->nik]);
        }

        $this->artisan('softcomp:rapikan-penilai', ['periode' => self::PERIODE])
            ->expectsOutputToContain('kelebihan >3: 2')
            ->assertExitCode(0);

        $dinilai = PenilaiSoftComp::where('periode', self::PERIODE)
            ->dinilaiOleh($penilai->nik)
            ->pluck('nik');

        $pilihanAkhir = $dinilai->intersect($rekanB->pluck('nik'));
        $wajibAkhir = $dinilai->intersect($rekanA->pluck('nik'));

        $this->assertCount(3, $pilihanAkhir);
        $this->assertCount(5, $wajibAkhir);
        $this->assertCount(8, $dinilai);
    }

    /**
     * (c) Pasangan dengan sesi PenilaianSoftComp tidak pernah dihapus (baik lintas dir maupun kelebihan >3),
     * dan tetap dihitung ke kategori + batas MAKS_TUGAS 8.
     */
    public function test_pasangan_dengan_sesi_penilaian_tidak_pernah_dihapus(): void
    {
        $penilai = User::factory()->create(['departemen_id' => $this->deptA->id]);
        $rekanA = User::factory()->count(6)->create(['departemen_id' => $this->deptA->id]);
        $rekanB = User::factory()->count(4)->create(['departemen_id' => $this->deptB->id]);
        $lintasDirProtected = User::factory()->create(['departemen_id' => $this->deptC->id]);
        $lintasDirBiasa = User::factory()->create(['departemen_id' => $this->deptC->id]);

        // Awal: 2 wajib + 1 lintasDir (dilindungi) + 1 lintasDir (tidak) + 3 deptB (dilindungi) + 1 deptB (tidak)
        foreach ($rekanA->take(2) as $t) {
            PenilaiSoftComp::create(['nik' => $t->nik, 'periode' => self::PERIODE, 'penilai_1' => $penilai->nik]);
        }
        PenilaiSoftComp::create(['nik' => $lintasDirProtected->nik, 'periode' => self::PERIODE, 'penilai_1' => $penilai->nik]);
        PenilaiSoftComp::create(['nik' => $lintasDirBiasa->nik, 'periode' => self::PERIODE, 'penilai_1' => $penilai->nik]);
        foreach ($rekanB as $t) {
            PenilaiSoftComp::create(['nik' => $t->nik, 'periode' => self::PERIODE, 'penilai_1' => $penilai->nik]);
        }

        // Buat sesi penilaian (dilindungi) untuk lintasDirProtected dan 3 orang deptB (total 4 pilihan dilindungi)
        $targetsDilindungi = collect([$lintasDirProtected])->merge($rekanB->take(3));
        foreach ($targetsDilindungi as $t) {
            PenilaianSoftComp::create([
                'nikpenilai' => $penilai->nik,
                'nik' => $t->nik,
                'periode' => self::PERIODE,
                'status' => 'proses',
                'tersimpan' => 'n',
            ]);
        }

        $this->artisan('softcomp:rapikan-penilai', ['periode' => self::PERIODE])
            ->assertExitCode(0);

        $dinilai = PenilaiSoftComp::where('periode', self::PERIODE)
            ->dinilaiOleh($penilai->nik)
            ->pluck('nik')
            ->all();

        // Semua 4 pasangan dilindungi WAJIB tetap ada
        foreach ($targetsDilindungi as $t) {
            $this->assertContains($t->nik, $dinilai, "Pasangan dilindungi {$t->nik} tidak boleh dihapus.");
        }

        // Lintas direktorat tidak dilindungi & kelebihan deptB tidak dilindungi harus dihapus
        $this->assertNotContains($lintasDirBiasa->nik, $dinilai);
        $this->assertNotContains($rekanB[3]->nik, $dinilai);

        // Karena 4 pilihan dilindungi dipertahankan, wajib hanya ditambah sampai total 8 (bukan 9)
        $wajibAkhir = collect($dinilai)->intersect($rekanA->pluck('nik'));
        $this->assertCount(4, $wajibAkhir);
        $this->assertCount(8, $dinilai);
    }

    /**
     * (d) --dry-run tidak mengubah data apa pun di database.
     */
    public function test_dry_run_tidak_mengubah_data(): void
    {
        $penilai = User::factory()->create(['departemen_id' => $this->deptA->id]);
        $rekanA = User::factory()->count(5)->create(['departemen_id' => $this->deptA->id]);
        $orangDirLain = User::factory()->count(2)->create(['departemen_id' => $this->deptC->id]);

        PenilaiSoftComp::create(['nik' => $rekanA[0]->nik, 'periode' => self::PERIODE, 'penilai_1' => $penilai->nik]);
        foreach ($orangDirLain as $t) {
            PenilaiSoftComp::create(['nik' => $t->nik, 'periode' => self::PERIODE, 'penilai_1' => $penilai->nik]);
        }

        $snapshotSebelum = PenilaiSoftComp::orderBy('id')->get()->map->only(
            array_merge(['id', 'nik', 'periode'], PenilaiSoftComp::SLOT_KEYS)
        )->all();

        $this->artisan('softcomp:rapikan-penilai', [
            'periode' => self::PERIODE,
            '--dry-run' => true,
        ])
            ->expectsOutputToContain('[DRY-RUN]')
            ->expectsOutputToContain('Dry run selesai')
            ->assertExitCode(0);

        $snapshotSesudah = PenilaiSoftComp::orderBy('id')->get()->map->only(
            array_merge(['id', 'nik', 'periode'], PenilaiSoftComp::SLOT_KEYS)
        )->all();

        $this->assertSame($snapshotSebelum, $snapshotSesudah);
    }

    /**
     * (e) Tidak ada baris > 8 penilai, tidak ada penilai > 8 tugas, tidak ada self-assessment,
     * dan prioritas bawahan langsung serta departemen kecil (<5 rekan) ditangani dengan benar.
     */
    public function test_invarian_batas_delapan_tanpa_menilai_diri_sendiri_dan_prioritas_bawahan(): void
    {
        $deptKecil = Departemen::create(['nama' => 'Departemen Mini', 'direktorat_id' => $this->dir1->id]);

        $atasan = User::factory()->create(['akses' => 'atasan', 'departemen_id' => $this->deptA->id]);
        $rekanA = User::factory()->count(7)->create(['departemen_id' => $this->deptA->id]);
        $bawahanLintas = User::factory()->count(2)->create(['departemen_id' => $this->deptB->id]);
        $rekanB = User::factory()->count(6)->create(['departemen_id' => $this->deptB->id]);
        $orangC = User::factory()->count(4)->create(['departemen_id' => $this->deptC->id]);
        $unitMini = User::factory()->count(2)->create(['departemen_id' => $deptKecil->id]);
        User::factory()->admin()->create(['departemen_id' => $this->deptA->id]);
        User::factory()->create(['departemen_id' => $this->deptA->id, 'aktif' => false]);

        foreach ($bawahanLintas as $sub) {
            AtasanKaryawan::create([
                'atasan_nik' => $atasan->nik,
                'karyawan_nik' => $sub->nik,
                'periode' => self::PERIODE,
            ]);
        }

        // Beri beberapa penugasan acak campur aduk termasuk lintas direktorat & kelebihan pilihan
        PenilaiSoftComp::create([
            'nik' => $rekanA[0]->nik,
            'periode' => self::PERIODE,
            'penilai_1' => $rekanA[1]->nik,
            'penilai_2' => $rekanB[0]->nik,
            'penilai_3' => $rekanB[1]->nik,
            'penilai_4' => $rekanB[2]->nik,
            'penilai_5' => $orangC[0]->nik,
            'penilai_6' => $orangC[1]->nik,
        ]);
        foreach ($rekanB->take(4) as $b) {
            PenilaiSoftComp::create([
                'nik' => $b->nik,
                'periode' => self::PERIODE,
                'penilai_1' => $atasan->nik,
                'penilai_2' => $orangC[0]->nik,
            ]);
        }

        $this->artisan('softcomp:rapikan-penilai', ['periode' => self::PERIODE])
            ->expectsOutputToContain($unitMini[0]->nik)
            ->assertExitCode(0);

        $rows = PenilaiSoftComp::where('periode', self::PERIODE)->get();
        $tugasPerPenilai = [];

        foreach ($rows as $row) {
            $slots = collect(PenilaiSoftComp::SLOT_KEYS)->map(fn ($k) => $row->{$k})->filter()->values();

            $this->assertLessThanOrEqual(8, $slots->count(), "Baris {$row->nik} melebihi 8 penilai.");
            $this->assertSame($slots->count(), $slots->unique()->count(), "Baris {$row->nik} punya penilai duplikat.");
            $this->assertNotContains($row->nik, $slots->all(), "NIK {$row->nik} menilai dirinya sendiri.");

            foreach ($slots as $pNik) {
                $tugasPerPenilai[$pNik] = ($tugasPerPenilai[$pNik] ?? 0) + 1;
            }
        }

        foreach ($tugasPerPenilai as $pNik => $jumlah) {
            $this->assertLessThanOrEqual(8, $jumlah, "Penilai {$pNik} memiliki {$jumlah} tugas (>8).");
        }

        // Atasan harus memprioritaskan 2 bawahan langsungnya ke dalam 5 wajib
        $dinilaiAtasan = PenilaiSoftComp::where('periode', self::PERIODE)->dinilaiOleh($atasan->nik)->pluck('nik')->all();
        foreach ($bawahanLintas as $sub) {
            $this->assertContains($sub->nik, $dinilaiAtasan);
        }

        // Departemen mini (2 orang -> 1 rekan) tidak dipaksa melampaui 1 wajib
        foreach ($unitMini as $u) {
            $this->assertSame(1, PenilaiSoftComp::where('periode', self::PERIODE)->dinilaiOleh($u->nik)->count());
        }
    }

    /**
     * (f) Menjalankan perintah dua kali berturut-turut bersifat idempoten (run ke-2 tidak mengubah apa pun).
     */
    public function test_idempoten_saat_dijalankan_dua_kali_berturut_turut(): void
    {
        $penilaiA = User::factory()->count(8)->create(['departemen_id' => $this->deptA->id]);
        $penilaiB = User::factory()->count(7)->create(['departemen_id' => $this->deptB->id]);
        $penilaiC = User::factory()->count(6)->create(['departemen_id' => $this->deptC->id]);

        // Seed campuran: beberapa wajib + lintas direktorat + kelebihan pilihan
        PenilaiSoftComp::create([
            'nik' => $penilaiC[0]->nik,
            'periode' => self::PERIODE,
            'penilai_1' => $penilaiA[0]->nik,
            'penilai_2' => $penilaiB[0]->nik,
        ]);
        foreach ($penilaiB->take(5) as $b) {
            PenilaiSoftComp::create([
                'nik' => $b->nik,
                'periode' => self::PERIODE,
                'penilai_1' => $penilaiA[0]->nik,
                'penilai_2' => $penilaiA[1]->nik,
            ]);
        }

        // Run pertama
        $this->artisan('softcomp:rapikan-penilai', ['periode' => self::PERIODE])
            ->assertExitCode(0);

        $snapshotSetelahRun1 = PenilaiSoftComp::where('periode', self::PERIODE)
            ->orderBy('nik')
            ->get()
            ->map->only(array_merge(['nik', 'periode'], PenilaiSoftComp::SLOT_KEYS))
            ->all();

        // Run kedua: tidak boleh ada penghapusan, penambahan, atau perubahan baris
        $this->artisan('softcomp:rapikan-penilai', ['periode' => self::PERIODE])
            ->expectsOutputToContain('Pasangan dihapus: 0 (lintas direktorat: 0, kelebihan >3: 0, kelebihan pilihan masuk >3: 0)')
            ->expectsOutputToContain('Pasangan ditambah (wajib): 0')
            ->expectsOutputToContain('Tidak ada perubahan yang perlu disimpan.')
            ->assertExitCode(0);

        $snapshotSetelahRun2 = PenilaiSoftComp::where('periode', self::PERIODE)
            ->orderBy('nik')
            ->get()
            ->map->only(array_merge(['nik', 'periode'], PenilaiSoftComp::SLOT_KEYS))
            ->all();

        $this->assertSame($snapshotSetelahRun1, $snapshotSetelahRun2);
    }

    /**
     * (g) Target dengan 5 pilihan masuk + 3 wajib masuk dipangkas menjadi 3 pilihan masuk
     * (slot paling awal dipertahankan), sehingga slot terbuka dan rekan satu departemen
     * yang kurang wajib terisi hingga 5 wajib; --dry-run melaporkan hitungan terpisah dan
     * perintah tetap idempoten.
     */
    public function test_pilihan_masuk_kelebihan_dipangkas_slot_awal_dipertahankan_dan_wajib_terisi_lima(): void
    {
        $target = User::factory()->create(['departemen_id' => $this->deptA->id]);
        $rekanA = User::factory()->count(5)->create(['departemen_id' => $this->deptA->id]);
        $pilihanB = User::factory()->count(5)->create(['departemen_id' => $this->deptB->id]);

        // Baris target penuh 8 slot: 3 wajib (rekanA[0..2]) + 5 pilihan (pilihanB[0..4]) berselang-seling
        PenilaiSoftComp::create([
            'nik' => $target->nik,
            'periode' => self::PERIODE,
            'penilai_1' => $rekanA[0]->nik,
            'penilai_2' => $pilihanB[0]->nik,
            'penilai_3' => $pilihanB[1]->nik,
            'penilai_4' => $rekanA[1]->nik,
            'penilai_5' => $pilihanB[2]->nik,
            'penilai_6' => $pilihanB[3]->nik,
            'penilai_7' => $rekanA[2]->nik,
            'penilai_8' => $pilihanB[4]->nik,
        ]);

        // Dry-run harus menampilkan hitungan kelebihan pilihan masuk secara terpisah tanpa mengubah DB
        $this->artisan('softcomp:rapikan-penilai', [
            'periode' => self::PERIODE,
            '--dry-run' => true,
        ])
            ->expectsOutputToContain('kelebihan pilihan masuk >3: 2')
            ->expectsOutputToContain('Dry run selesai')
            ->assertExitCode(0);

        $rowDryRun = PenilaiSoftComp::where('periode', self::PERIODE)->where('nik', $target->nik)->first();
        $this->assertSame($pilihanB[3]->nik, $rowDryRun->penilai_6);
        $this->assertSame($pilihanB[4]->nik, $rowDryRun->penilai_8);

        // Jalankan perintah sebenarnya
        $this->artisan('softcomp:rapikan-penilai', ['periode' => self::PERIODE])
            ->expectsOutputToContain('kelebihan pilihan masuk >3: 2')
            ->assertExitCode(0);

        $rowTarget = PenilaiSoftComp::where('periode', self::PERIODE)->where('nik', $target->nik)->first();
        $slotsTarget = collect(PenilaiSoftComp::SLOT_KEYS)->map(fn ($k) => $rowTarget->{$k})->filter()->values();

        // Pilihan masuk tepat 3 (yang paling awal slotnya: pilihanB[0..2]); pilihanB[3..4] dibuang
        $pilihanMasukAkhir = $slotsTarget->intersect($pilihanB->pluck('nik'))->values()->all();
        $this->assertSame(
            [$pilihanB[0]->nik, $pilihanB[1]->nik, $pilihanB[2]->nik],
            $pilihanMasukAkhir
        );
        $this->assertNotContains($pilihanB[3]->nik, $slotsTarget->all());
        $this->assertNotContains($pilihanB[4]->nik, $slotsTarget->all());

        // 2 slot yang bebas langsung diisi rekan satu departemen sehingga target punya 5 wajib + 3 pilihan = 8
        $wajibMasukAkhir = $slotsTarget->intersect($rekanA->pluck('nik'));
        $this->assertCount(5, $wajibMasukAkhir);
        $this->assertCount(8, $slotsTarget);

        // Semua rekan satu departemen (khususnya rekanA[3] & rekanA[4] yang tadinya terblokir) kini punya 5 wajib
        $semuaDeptA = $rekanA->pluck('nik')->push($target->nik);
        foreach ($rekanA as $rekan) {
            $dinilaiRekan = PenilaiSoftComp::where('periode', self::PERIODE)->dinilaiOleh($rekan->nik)->pluck('nik');
            $this->assertCount(5, $dinilaiRekan->intersect($semuaDeptA));
            $this->assertContains($target->nik, $dinilaiRekan->all());
        }

        // Run kedua harus idempoten (tidak ada perubahan)
        $this->artisan('softcomp:rapikan-penilai', ['periode' => self::PERIODE])
            ->expectsOutputToContain('Pasangan dihapus: 0 (lintas direktorat: 0, kelebihan >3: 0, kelebihan pilihan masuk >3: 0)')
            ->expectsOutputToContain('Pasangan ditambah (wajib): 0')
            ->expectsOutputToContain('Tidak ada perubahan yang perlu disimpan.')
            ->assertExitCode(0);
    }

    /**
     * (h) Pasangan pilihan masuk yang sudah memiliki sesi PenilaianSoftComp tidak pernah dihapus,
     * dan atasan langsung lintas departemen tidak dihitung sebagai pilihan masuk.
     */
    public function test_pilihan_masuk_dengan_sesi_dan_atasan_lintas_departemen_tidak_terhapus(): void
    {
        $target1 = User::factory()->create(['departemen_id' => $this->deptA->id]);
        $target2 = User::factory()->create(['departemen_id' => $this->deptA->id]);
        $target3 = User::factory()->create(['departemen_id' => $this->deptA->id]);
        $rekanA = User::factory()->count(3)->create(['departemen_id' => $this->deptA->id]);
        $pilihanB = User::factory()->count(5)->create(['departemen_id' => $this->deptB->id]);
        $atasanLintas = User::factory()->create(['akses' => 'atasan', 'departemen_id' => $this->deptB->id]);

        AtasanKaryawan::create([
            'atasan_nik' => $atasanLintas->nik,
            'karyawan_nik' => $target3->nik,
            'periode' => self::PERIODE,
        ]);

        // Target 1: 5 pilihan masuk (slot 1..5) + 3 wajib (slot 6..8); slot pilihan terakhir (pilihanB[4]) punya sesi
        PenilaiSoftComp::create([
            'nik' => $target1->nik,
            'periode' => self::PERIODE,
            'penilai_1' => $pilihanB[0]->nik,
            'penilai_2' => $pilihanB[1]->nik,
            'penilai_3' => $pilihanB[2]->nik,
            'penilai_4' => $pilihanB[3]->nik,
            'penilai_5' => $pilihanB[4]->nik,
            'penilai_6' => $rekanA[0]->nik,
            'penilai_7' => $rekanA[1]->nik,
            'penilai_8' => $rekanA[2]->nik,
        ]);
        PenilaianSoftComp::create([
            'nikpenilai' => $pilihanB[4]->nik,
            'nik' => $target1->nik,
            'periode' => self::PERIODE,
            'status' => 'proses',
            'tersimpan' => 'n',
        ]);

        // Target 2: 4 pilihan masuk dengan sesi (slot 1..4) + 1 pilihan masuk tanpa sesi (slot 5)
        PenilaiSoftComp::create([
            'nik' => $target2->nik,
            'periode' => self::PERIODE,
            'penilai_1' => $pilihanB[0]->nik,
            'penilai_2' => $pilihanB[1]->nik,
            'penilai_3' => $pilihanB[2]->nik,
            'penilai_4' => $pilihanB[3]->nik,
            'penilai_5' => $pilihanB[4]->nik,
        ]);
        foreach ($pilihanB->take(4) as $p) {
            PenilaianSoftComp::create([
                'nikpenilai' => $p->nik,
                'nik' => $target2->nik,
                'periode' => self::PERIODE,
                'status' => 'proses',
                'tersimpan' => 'n',
            ]);
        }

        // Target 3: 1 atasan lintas departemen + 3 pilihan masuk -> bukan kelebihan, tidak ada yang dihapus
        PenilaiSoftComp::create([
            'nik' => $target3->nik,
            'periode' => self::PERIODE,
            'penilai_1' => $atasanLintas->nik,
            'penilai_2' => $pilihanB[0]->nik,
            'penilai_3' => $pilihanB[1]->nik,
            'penilai_4' => $pilihanB[2]->nik,
        ]);

        $this->artisan('softcomp:rapikan-penilai', ['periode' => self::PERIODE])
            ->expectsOutputToContain('kelebihan pilihan masuk >3: 3')
            ->assertExitCode(0);

        // Target 1: pilihanB[4] (sesi) + pilihanB[0..1] (2 slot paling awal) dipertahankan; pilihanB[2..3] dibuang; wajib jadi 5
        $row1 = PenilaiSoftComp::where('periode', self::PERIODE)->where('nik', $target1->nik)->first();
        $slots1 = collect(PenilaiSoftComp::SLOT_KEYS)->map(fn ($k) => $row1->{$k})->filter()->values();
        $pilihan1 = $slots1->intersect($pilihanB->pluck('nik'))->values()->all();
        $this->assertSame([$pilihanB[0]->nik, $pilihanB[1]->nik, $pilihanB[4]->nik], $pilihan1);
        $this->assertNotContains($pilihanB[2]->nik, $slots1->all());
        $this->assertNotContains($pilihanB[3]->nik, $slots1->all());
        $wajibDeptA = $rekanA->pluck('nik')->merge([$target2->nik, $target3->nik]);
        $this->assertCount(5, $slots1->intersect($wajibDeptA));
        $this->assertCount(8, $slots1);

        // Target 2: 4 pasangan bersesi tetap utuh, hanya pilihanB[4] tanpa sesi yang dihapus
        $row2 = PenilaiSoftComp::where('periode', self::PERIODE)->where('nik', $target2->nik)->first();
        $slots2 = collect(PenilaiSoftComp::SLOT_KEYS)->map(fn ($k) => $row2->{$k})->filter()->values();
        foreach ($pilihanB->take(4) as $p) {
            $this->assertContains($p->nik, $slots2->all());
        }
        $this->assertNotContains($pilihanB[4]->nik, $slots2->all());
        $this->assertLessThanOrEqual(8, $slots2->count());

        // Target 3: atasan lintas departemen + 3 pilihan masuk seluruhnya tetap dipertahankan
        $row3 = PenilaiSoftComp::where('periode', self::PERIODE)->where('nik', $target3->nik)->first();
        $slots3 = collect(PenilaiSoftComp::SLOT_KEYS)->map(fn ($k) => $row3->{$k})->filter()->values();
        $this->assertContains($atasanLintas->nik, $slots3->all());
        foreach ($pilihanB->take(3) as $p) {
            $this->assertContains($p->nik, $slots3->all());
        }

        // Run kedua tetap idempoten meskipun target2 masih punya 4 pilihan bersesi
        $this->artisan('softcomp:rapikan-penilai', ['periode' => self::PERIODE])
            ->expectsOutputToContain('Pasangan dihapus: 0 (lintas direktorat: 0, kelebihan >3: 0, kelebihan pilihan masuk >3: 0)')
            ->expectsOutputToContain('Pasangan ditambah (wajib): 0')
            ->expectsOutputToContain('Tidak ada perubahan yang perlu disimpan.')
            ->assertExitCode(0);
    }

    /**
     * (i) Departemen 7 orang di mana tanpa tukar pasangan ada 1 penilai berhenti di 4 wajib
     * (karena satu-satunya target dengan wajib masuk < 5 adalah dirinya sendiri).
     * Setelah perintah, semua 7 penilai memiliki 5 wajib, pasangan bersesi tidak berubah,
     * dry-run tidak menyimpan, dan run kedua bersifat idempoten.
     */
    public function test_tukar_pasangan_departemen_tujuh_orang_semua_lima_wajib_sesi_utuh_dan_idempoten(): void
    {
        $u = User::factory()->count(7)->create(['departemen_id' => $this->deptA->id]);

        // Seed awal (34 pasangan wajib):
        // u[0..5] masing-masing punya 5 wajib keluar dan 5 wajib masuk (penuh);
        // u[6] hanya punya 4 wajib keluar (menilai u[0..3]) dan 4 wajib masuk (dinilai u[2..5]).
        // Tanpa tukar pasangan, u[6] pasti berhenti di 4 wajib karena u[4] & u[5] sudah penuh (5)
        // dan satu-satunya target < 5 wajib masuk adalah u[6] sendiri.
        $seed = [
            0 => [1, 2, 3, 4, 6],
            1 => [0, 2, 3, 5, 6],
            2 => [0, 1, 4, 5, 6],
            3 => [0, 1, 4, 5, 6],
            4 => [0, 1, 2, 3, 5],
            5 => [0, 1, 2, 3, 4],
            6 => [2, 3, 4, 5],
        ];

        foreach ($seed as $targetIdx => $penilaiIdxs) {
            $data = ['nik' => $u[$targetIdx]->nik, 'periode' => self::PERIODE];
            foreach ($penilaiIdxs as $slotPos => $pIdx) {
                $data['penilai_'.($slotPos + 1)] = $u[$pIdx]->nik;
            }
            PenilaiSoftComp::create($data);
        }

        // Lindungi u[0]->u[4], u[0]->u[5], dan u[2]->u[6] dengan sesi penilaian.
        // Tukar pasangan harus melewati pasangan bersesi tersebut dan memilih kandidat lain (mis. u[1]->u[4]).
        $pasanganBersesi = [
            [$u[0]->nik, $u[4]->nik],
            [$u[0]->nik, $u[5]->nik],
            [$u[2]->nik, $u[6]->nik],
        ];
        foreach ($pasanganBersesi as [$rNik, $tNik]) {
            PenilaianSoftComp::create([
                'nikpenilai' => $rNik,
                'nik' => $tNik,
                'periode' => self::PERIODE,
                'status' => 'proses',
                'tersimpan' => 'n',
            ]);
        }

        $snapshotSebelum = PenilaiSoftComp::where('periode', self::PERIODE)
            ->orderBy('nik')
            ->get()
            ->map->only(array_merge(['nik', 'periode'], PenilaiSoftComp::SLOT_KEYS))
            ->all();

        // Dry-run harus melaporkan tukar pasangan: 1 tanpa mengubah DB
        $this->artisan('softcomp:rapikan-penilai', [
            'periode' => self::PERIODE,
            '--dry-run' => true,
        ])
            ->expectsOutputToContain('[DRY-RUN]')
            ->expectsOutputToContain('tukar pasangan: 1')
            ->expectsOutputToContain('Dry run selesai')
            ->assertExitCode(0);

        $snapshotSetelahDryRun = PenilaiSoftComp::where('periode', self::PERIODE)
            ->orderBy('nik')
            ->get()
            ->map->only(array_merge(['nik', 'periode'], PenilaiSoftComp::SLOT_KEYS))
            ->all();
        $this->assertSame($snapshotSebelum, $snapshotSetelahDryRun);

        // Jalankan perintah sebenarnya
        $this->artisan('softcomp:rapikan-penilai', ['periode' => self::PERIODE])
            ->expectsOutputToContain('tukar pasangan: 1')
            ->expectsOutputToContain('Penilai tetap < 5 wajib: 0 orang')
            ->assertExitCode(0);

        $semuaNikDeptA = $u->pluck('nik');

        // Semua 7 penilai harus punya tepat 5 wajib keluar dan tepat 5 wajib masuk, tanpa self-assessment/duplikat
        foreach ($u as $pegawai) {
            $dinilai = PenilaiSoftComp::where('periode', self::PERIODE)
                ->dinilaiOleh($pegawai->nik)
                ->pluck('nik');
            $this->assertCount(5, $dinilai->intersect($semuaNikDeptA), "Penilai {$pegawai->nik} seharusnya punya 5 wajib keluar.");
            $this->assertNotContains($pegawai->nik, $dinilai->all());

            $row = PenilaiSoftComp::where('periode', self::PERIODE)->where('nik', $pegawai->nik)->first();
            $slots = collect(PenilaiSoftComp::SLOT_KEYS)->map(fn ($k) => $row->{$k})->filter()->values();
            $this->assertCount(5, $slots, "Target {$pegawai->nik} seharusnya punya 5 wajib masuk.");
            $this->assertSame($slots->count(), $slots->unique()->count());
            $this->assertNotContains($pegawai->nik, $slots->all());
        }

        // Semua pasangan bersesi tetap utuh
        foreach ($pasanganBersesi as [$rNik, $tNik]) {
            $row = PenilaiSoftComp::where('periode', self::PERIODE)->where('nik', $tNik)->first();
            $slots = collect(PenilaiSoftComp::SLOT_KEYS)->map(fn ($k) => $row->{$k})->filter()->all();
            $this->assertContains($rNik, $slots, "Pasangan bersesi {$rNik} -> {$tNik} tidak boleh berubah.");
        }

        $snapshotSetelahRun1 = PenilaiSoftComp::where('periode', self::PERIODE)
            ->orderBy('nik')
            ->get()
            ->map->only(array_merge(['nik', 'periode'], PenilaiSoftComp::SLOT_KEYS))
            ->all();

        // Run kedua harus idempoten (tidak ada perubahan maupun tukar pasangan)
        $this->artisan('softcomp:rapikan-penilai', ['periode' => self::PERIODE])
            ->expectsOutputToContain('Pasangan dihapus: 0 (lintas direktorat: 0, kelebihan >3: 0, kelebihan pilihan masuk >3: 0)')
            ->expectsOutputToContain('Pasangan ditambah (wajib): 0 (tukar pasangan: 0)')
            ->expectsOutputToContain('Tidak ada perubahan yang perlu disimpan.')
            ->assertExitCode(0);

        $snapshotSetelahRun2 = PenilaiSoftComp::where('periode', self::PERIODE)
            ->orderBy('nik')
            ->get()
            ->map->only(array_merge(['nik', 'periode'], PenilaiSoftComp::SLOT_KEYS))
            ->all();
        $this->assertSame($snapshotSetelahRun1, $snapshotSetelahRun2);
    }

    /**
     * (j) Ketika seluruh kandidat swap 1 langkah terblokir pasangan bersesi, fallback swap 2 langkah
     * tetap mampu melengkapi 5 wajib tanpa menyentuh pasangan bersesi dan tetap idempoten.
     */
    public function test_tukar_pasangan_fallback_dua_langkah_saat_swap_tunggal_terblokir_sesi(): void
    {
        $u = User::factory()->count(7)->create(['departemen_id' => $this->deptA->id]);

        $seed = [
            0 => [1, 2, 3, 4, 6],
            1 => [0, 2, 3, 5, 6],
            2 => [0, 1, 4, 5, 6],
            3 => [0, 1, 4, 5, 6],
            4 => [0, 1, 2, 3, 5],
            5 => [0, 1, 2, 3, 4],
            6 => [2, 3, 4, 5],
        ];

        foreach ($seed as $targetIdx => $penilaiIdxs) {
            $data = ['nik' => $u[$targetIdx]->nik, 'periode' => self::PERIODE];
            foreach ($penilaiIdxs as $slotPos => $pIdx) {
                $data['penilai_'.($slotPos + 1)] = $u[$pIdx]->nik;
            }
            PenilaiSoftComp::create($data);
        }

        // Lindungi seluruh kandidat swap 1 langkah (u[0]->u[4], u[1]->u[4], u[0]->u[5], u[1]->u[5])
        $pasanganBersesi = [
            [$u[0]->nik, $u[4]->nik],
            [$u[1]->nik, $u[4]->nik],
            [$u[0]->nik, $u[5]->nik],
            [$u[1]->nik, $u[5]->nik],
        ];
        foreach ($pasanganBersesi as [$rNik, $tNik]) {
            PenilaianSoftComp::create([
                'nikpenilai' => $rNik,
                'nik' => $tNik,
                'periode' => self::PERIODE,
                'status' => 'proses',
                'tersimpan' => 'n',
            ]);
        }

        $this->artisan('softcomp:rapikan-penilai', ['periode' => self::PERIODE])
            ->expectsOutputToContain('tukar pasangan: 1')
            ->expectsOutputToContain('Penilai tetap < 5 wajib: 0 orang')
            ->assertExitCode(0);

        $semuaNikDeptA = $u->pluck('nik');
        foreach ($u as $pegawai) {
            $dinilai = PenilaiSoftComp::where('periode', self::PERIODE)
                ->dinilaiOleh($pegawai->nik)
                ->pluck('nik');
            $this->assertCount(5, $dinilai->intersect($semuaNikDeptA));

            $row = PenilaiSoftComp::where('periode', self::PERIODE)->where('nik', $pegawai->nik)->first();
            $slots = collect(PenilaiSoftComp::SLOT_KEYS)->map(fn ($k) => $row->{$k})->filter()->values();
            $this->assertCount(5, $slots);
        }

        foreach ($pasanganBersesi as [$rNik, $tNik]) {
            $row = PenilaiSoftComp::where('periode', self::PERIODE)->where('nik', $tNik)->first();
            $slots = collect(PenilaiSoftComp::SLOT_KEYS)->map(fn ($k) => $row->{$k})->filter()->all();
            $this->assertContains($rNik, $slots);
        }

        $this->artisan('softcomp:rapikan-penilai', ['periode' => self::PERIODE])
            ->expectsOutputToContain('Pasangan ditambah (wajib): 0 (tukar pasangan: 0)')
            ->expectsOutputToContain('Tidak ada perubahan yang perlu disimpan.')
            ->assertExitCode(0);
    }

    public function test_isi_pilihan_setara_mengisi_tiga_pilihan_sesama_level_dan_tidak_mengisi_ulang(): void
    {
        $stafUtama = User::factory()->create(['departemen_id' => $this->deptA->id, 'jabatan' => 'Staf Utama Direktorat Operasi']);
        $svp = User::factory()->count(4)->sequence(
            ['departemen_id' => $this->deptB->id, 'jabatan' => 'SVP Produksi'],
            ['departemen_id' => $this->deptB->id, 'jabatan' => 'SVP Komersial'],
            ['departemen_id' => $this->deptB->id, 'jabatan' => 'SPM Penagihan'],
            ['departemen_id' => $this->deptB->id, 'jabatan' => 'Staf Utama Direktorat Utama'],
        )->create();
        $stafBiasa = User::factory()->create(['departemen_id' => $this->deptB->id, 'jabatan' => 'Staf Muda Komersial']);
        $svpLain = User::factory()->create(['departemen_id' => $this->deptC->id, 'jabatan' => 'SVP Direktorat Lain']); // lintas direktorat: boleh, sesama level

        $this->artisan('softcomp:isi-pilihan-setara', ['periode' => self::PERIODE, '--dry-run' => true])->assertExitCode(0);
        $this->assertSame(0, PenilaiSoftComp::where('periode', self::PERIODE)->dinilaiOleh($stafUtama->nik)->count());

        $this->artisan('softcomp:isi-pilihan-setara', ['periode' => self::PERIODE])->assertExitCode(0);
        $dinilai = PenilaiSoftComp::where('periode', self::PERIODE)->dinilaiOleh($stafUtama->nik)->pluck('nik');
        $this->assertCount(3, $dinilai);
        $this->assertEmpty($dinilai->intersect([$stafBiasa->nik]));
        $this->assertCount(3, $dinilai->intersect($svp->pluck('nik')->push($svpLain->nik)));

        $this->artisan('softcomp:isi-pilihan-setara', ['periode' => self::PERIODE])->assertExitCode(0);
        $this->assertCount(3, PenilaiSoftComp::where('periode', self::PERIODE)->dinilaiOleh($stafUtama->nik)->get());
    }

    public function test_rapikan_tidak_menghapus_pilihan_vp_lintas_direktorat_tapi_staf_biasa_tetap_dihapus(): void
    {
        $vp = User::factory()->create(['departemen_id' => $this->deptA->id, 'jabatan' => 'VP Umum']);
        $vpLain = User::factory()->create(['departemen_id' => $this->deptC->id, 'jabatan' => 'Staf Madya Produksi']);
        $svpLain = User::factory()->create(['departemen_id' => $this->deptC->id, 'jabatan' => 'SVP Produksi']);
        $stafLain = User::factory()->create(['departemen_id' => $this->deptC->id, 'jabatan' => 'Staf Muda Produksi']);
        $penilaiStaf = User::factory()->create(['departemen_id' => $this->deptA->id, 'jabatan' => 'Staf Muda Umum']);
        $vpLain2 = User::factory()->create(['departemen_id' => $this->deptC->id, 'jabatan' => 'VP Operasi']);

        foreach ([$vpLain, $svpLain, $stafLain] as $t) {
            PenilaiSoftComp::create(['nik' => $t->nik, 'periode' => self::PERIODE, 'penilai_1' => $vp->nik]);
        }
        PenilaiSoftComp::create(['nik' => $vpLain2->nik, 'periode' => self::PERIODE, 'penilai_1' => $penilaiStaf->nik]);

        $this->artisan('softcomp:rapikan-penilai', ['periode' => self::PERIODE])->assertExitCode(0);

        $dinilaiVp = PenilaiSoftComp::where('periode', self::PERIODE)->dinilaiOleh($vp->nik)->pluck('nik');
        $this->assertTrue($dinilaiVp->contains($vpLain->nik), 'VP sesama level lintas direktorat harus dipertahankan');
        $this->assertFalse($dinilaiVp->contains($svpLain->nik), 'SVP bukan sesama level VP, tetap dihapus');
        $this->assertFalse($dinilaiVp->contains($stafLain->nik), 'staf lintas direktorat tetap dihapus');
        $this->assertFalse(PenilaiSoftComp::where('periode', self::PERIODE)->dinilaiOleh($penilaiStaf->nik)->pluck('nik')->contains($vpLain2->nik), 'penilai staf tidak dapat pengecualian level');
    }
}
