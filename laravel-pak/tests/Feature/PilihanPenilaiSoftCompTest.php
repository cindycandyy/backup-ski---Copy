<?php

namespace Tests\Feature;

use App\Models\AtasanKaryawan;
use App\Models\Departemen;
use App\Models\Direktorat;
use App\Models\PenilaiSoftComp;
use App\Models\Setting;
use App\Models\User;
use App\Services\PilihanPenilaiSoftComp;
use App\Services\TugasPendingCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PilihanPenilaiSoftCompTest extends TestCase
{
    use RefreshDatabase;

    private const PERIODE = 2027;

    private Direktorat $dir1;

    private Direktorat $dir2;

    private Departemen $deptA;

    private Departemen $deptB;

    private Departemen $deptC;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::set('periode_aktif', (string) self::PERIODE);

        $this->dir1 = Direktorat::create(['nama' => 'Direktorat Operasi']);
        $this->dir2 = Direktorat::create(['nama' => 'Direktorat Keuangan']);

        $this->deptA = Departemen::create(['nama' => 'Departemen A', 'direktorat_id' => $this->dir1->id]);
        $this->deptB = Departemen::create(['nama' => 'Departemen B', 'direktorat_id' => $this->dir1->id]);
        $this->deptC = Departemen::create(['nama' => 'Departemen C', 'direktorat_id' => $this->dir2->id]);
    }

    public function test_kandidat_hanya_mengembalikan_pegawai_departemen_b_aktif_non_admin_bukan_bawahan(): void
    {
        $saya = User::factory()->create(['departemen_id' => $this->deptA->id]);
        User::factory()->create(['departemen_id' => $this->deptA->id]);
        $b1 = User::factory()->create(['departemen_id' => $this->deptB->id]);
        $b2 = User::factory()->create(['departemen_id' => $this->deptB->id]);
        $bBawahan = User::factory()->create(['departemen_id' => $this->deptB->id]);
        AtasanKaryawan::create(['atasan_nik' => $saya->nik, 'karyawan_nik' => $bBawahan->nik, 'periode' => self::PERIODE]);

        User::factory()->admin()->create(['departemen_id' => $this->deptB->id]);
        User::factory()->create(['departemen_id' => $this->deptB->id, 'aktif' => false]);
        User::factory()->create(['departemen_id' => $this->deptC->id]);

        $niks = collect($this->actingAs($saya)->getJson('/penilaian-soft-comp/kandidat')->assertOk()->json('data'))
            ->pluck('nik')->sort()->values()->all();

        $this->assertSame(collect([$b1->nik, $b2->nik])->sort()->values()->all(), $niks);
    }

    public function test_tiga_pemilih_memilih_orang_sama_berhasil_keempat_ditolak_dan_hilang_dari_kandidat(): void
    {
        $pemilihA = User::factory()->count(4)->create(['departemen_id' => $this->deptA->id]);
        $targetB = User::factory()->create(['departemen_id' => $this->deptB->id]);

        foreach ($pemilihA->take(3) as $u) {
            $this->actingAs($u)->postJson('/penilaian-soft-comp/pilih', ['nik' => $targetB->nik])->assertOk();
        }

        $keempat = $pemilihA[3];
        $this->actingAs($keempat)->postJson('/penilaian-soft-comp/pilih', ['nik' => $targetB->nik])->assertStatus(422);

        $kandidatKeempat = collect($this->actingAs($keempat)->getJson('/penilaian-soft-comp/kandidat')->assertOk()->json('data'))
            ->pluck('nik')->all();
        $this->assertNotContains($targetB->nik, $kandidatKeempat);
    }

    public function test_hanya_satu_departemen_lain_boleh_3_dari_sana_ke_4_ditolak(): void
    {
        $saya = User::factory()->create(['departemen_id' => $this->deptA->id]);
        $kandidatB = User::factory()->count(4)->create(['departemen_id' => $this->deptB->id]);

        foreach ($kandidatB->take(3) as $b) {
            $this->actingAs($saya)->postJson('/penilaian-soft-comp/pilih', ['nik' => $b->nik])->assertOk();
        }

        $this->actingAs($saya)->postJson('/penilaian-soft-comp/pilih', ['nik' => $kandidatB[3]->nik])->assertStatus(422);
    }

    public function test_memilih_orang_sama_dua_kali_atau_departemen_c_atau_bawahan_sendiri_ditolak(): void
    {
        $saya = User::factory()->create(['departemen_id' => $this->deptA->id]);
        $targetB = User::factory()->create(['departemen_id' => $this->deptB->id]);
        $bawahanB = User::factory()->create(['departemen_id' => $this->deptB->id]);
        $targetC = User::factory()->create(['departemen_id' => $this->deptC->id]);

        AtasanKaryawan::create(['atasan_nik' => $saya->nik, 'karyawan_nik' => $bawahanB->nik, 'periode' => self::PERIODE]);

        $this->actingAs($saya)->postJson('/penilaian-soft-comp/pilih', ['nik' => $targetB->nik])->assertOk();
        $this->actingAs($saya)->postJson('/penilaian-soft-comp/pilih', ['nik' => $targetB->nik])->assertStatus(422);
        $this->actingAs($saya)->postJson('/penilaian-soft-comp/pilih', ['nik' => $targetC->nik])->assertStatus(422);
        $this->actingAs($saya)->postJson('/penilaian-soft-comp/pilih', ['nik' => $bawahanB->nik])->assertStatus(422);
    }

    public function test_maksimal_2_dari_departemen_yang_sama(): void
    {
        $deptD = Departemen::create(['nama' => 'Departemen D', 'direktorat_id' => $this->dir1->id]);
        $saya = User::factory()->create(['departemen_id' => $this->deptA->id]);
        [$b1, $b2, $b3] = User::factory()->count(3)->create(['departemen_id' => $this->deptB->id])->all();
        [$d1, $d2] = User::factory()->count(2)->create(['departemen_id' => $deptD->id])->all();

        $this->actingAs($saya)->postJson('/penilaian-soft-comp/pilih', ['nik' => $b1->nik])->assertOk();
        $this->postJson('/penilaian-soft-comp/pilih', ['nik' => $b2->nik])->assertOk();

        // sudah 2 dari departemen B -> pilihan ke-3 wajib dari departemen lain (2 + 1)
        $this->assertEqualsCanonicalizing([$d1->nik, $d2->nik], collect($this->getJson('/penilaian-soft-comp/kandidat')->json('data'))->pluck('nik')->all());
        $this->postJson('/penilaian-soft-comp/pilih', ['nik' => $b3->nik])->assertStatus(422);
        $this->postJson('/penilaian-soft-comp/pilih', ['nik' => $d1->nik])->assertOk();
        $this->getJson('/penilaian-soft-comp/data')->assertJsonPath('sisa_pilihan', 0);
    }

    public function test_tiga_departemen_berbeda_juga_boleh(): void
    {
        $saya = User::factory()->create(['departemen_id' => $this->deptA->id]);
        $lain = [$this->deptB];
        foreach (['D', 'E'] as $n) {
            $lain[] = Departemen::create(['nama' => "Departemen {$n}", 'direktorat_id' => $this->dir1->id]);
        }

        foreach ($lain as $dept) {
            $u = User::factory()->create(['departemen_id' => $dept->id]);
            $this->actingAs($saya)->postJson('/penilaian-soft-comp/pilih', ['nik' => $u->nik])->assertOk();
        }

        $this->getJson('/penilaian-soft-comp/data')->assertJsonPath('sisa_pilihan', 0);
    }

    public function test_sisa_pilihan_satu_jika_hanya_satu_kandidat_dan_nol_setelah_dipilih(): void
    {
        $saya = User::factory()->create(['departemen_id' => $this->deptA->id]);
        $satuB = User::factory()->create(['departemen_id' => $this->deptB->id]);

        $this->actingAs($saya)->getJson('/penilaian-soft-comp/data')
            ->assertOk()
            ->assertJsonPath('sisa_pilihan', 1);

        $this->assertSame(1, app(TugasPendingCalculator::class)->tugasPenilaianSoftCompBelumSelesai($saya, self::PERIODE));

        $this->actingAs($saya)->postJson('/penilaian-soft-comp/pilih', ['nik' => $satuB->nik])->assertOk();

        $this->actingAs($saya)->getJson('/penilaian-soft-comp/data')
            ->assertOk()
            ->assertJsonPath('sisa_pilihan', 0);
    }

    public function test_periode_non_aktif_atau_sebelum_mulai_periode_memberi_sisa_pilihan_nol(): void
    {
        $saya = User::factory()->create(['departemen_id' => $this->deptA->id]);
        User::factory()->count(3)->create(['departemen_id' => $this->deptB->id]);

        // Periode 2026 bukan periode_aktif (2027) -> sisa_pilihan 0
        $this->actingAs($saya)->getJson('/penilaian-soft-comp/data?periode=2026')
            ->assertOk()
            ->assertJsonPath('sisa_pilihan', 0);

        // Periode sebelum MULAI_PERIODE (2026) -> sisa_pilihan 0 walau diset aktif
        Setting::set('periode_aktif', '2025');
        $this->actingAs($saya)->getJson('/penilaian-soft-comp/data?periode=2025')
            ->assertOk()
            ->assertJsonPath('sisa_pilihan', 0);
    }

    public function test_generator_departemen_6_orang_7_orang_dan_2_orang(): void
    {
        $unitEnam = User::factory()->count(6)->create(['departemen_id' => $this->deptA->id]);
        $unitDua = User::factory()->count(2)->create(['departemen_id' => $this->deptB->id]);
        $unitTujuh = User::factory()->count(7)->create(['departemen_id' => $this->deptC->id]);

        $this->artisan('softcomp:generate-penilai', ['periode' => self::PERIODE, '--dry-run' => true])
            ->assertExitCode(0);
        $this->assertSame(0, PenilaiSoftComp::count());

        $this->artisan('softcomp:generate-penilai', ['periode' => self::PERIODE])
            ->assertExitCode(0);

        // Menolak generate ulang pada periode yang sudah punya assignment
        $this->artisan('softcomp:generate-penilai', ['periode' => self::PERIODE])
            ->assertExitCode(1);

        $rows = PenilaiSoftComp::where('periode', self::PERIODE)->get()->keyBy('nik');
        $this->assertCount(15, $rows);

        foreach ($rows as $nik => $row) {
            $slots = collect(PenilaiSoftComp::SLOT_KEYS)->map(fn ($k) => $row->{$k})->filter()->values();
            $this->assertNotContains($nik, $slots->all(), "NIK {$nik} tidak boleh menilai dirinya sendiri.");
            $this->assertSame($slots->count(), $slots->unique()->count(), "Slot penilai {$nik} tidak boleh duplikat.");
            $this->assertLessThanOrEqual(5, $slots->count());
            $this->assertNull($row->penilai_6);
            $this->assertNull($row->penilai_7);
            $this->assertNull($row->penilai_8);
        }

        // Departemen 6 orang: tiap orang menilai tepat 5 rekan dan dinilai tepat 5 rekan
        foreach ($unitEnam as $u) {
            $this->assertSame(5, PenilaiSoftComp::where('periode', self::PERIODE)->dinilaiOleh($u->nik)->count());
        }

        // Departemen 2 orang: masing-masing tepat 1
        foreach ($unitDua as $u) {
            $this->assertSame(1, PenilaiSoftComp::where('periode', self::PERIODE)->dinilaiOleh($u->nik)->count());
        }

        // Departemen 7 orang: tiap NIK muncul paling banyak 5 kali sbg penilai wajib
        foreach ($unitTujuh as $u) {
            $jml = PenilaiSoftComp::where('periode', self::PERIODE)->dinilaiOleh($u->nik)->count();
            $this->assertGreaterThanOrEqual(3, $jml);
            $this->assertLessThanOrEqual(5, $jml);
        }
    }

    public function test_generator_atasan_dengan_7_bawahan_mendapat_tepat_5_wajib_semuanya_bawahan(): void
    {
        $atasan = User::factory()->create(['akses' => 'atasan', 'departemen_id' => $this->deptA->id]);
        User::factory()->count(3)->create(['departemen_id' => $this->deptA->id]);
        $bawahan = User::factory()->count(4)->create(['departemen_id' => $this->deptA->id])
            ->merge(User::factory()->count(3)->create(['departemen_id' => $this->deptB->id]));

        foreach ($bawahan as $sub) {
            AtasanKaryawan::create([
                'atasan_nik' => $atasan->nik,
                'karyawan_nik' => $sub->nik,
                'periode' => self::PERIODE,
            ]);
        }

        $this->artisan('softcomp:generate-penilai', ['periode' => self::PERIODE])->assertExitCode(0);

        $dinilaiAtasan = PenilaiSoftComp::where('periode', self::PERIODE)->dinilaiOleh($atasan->nik)->pluck('nik');
        $this->assertCount(5, $dinilaiAtasan);
        $this->assertEmpty($dinilaiAtasan->diff($bawahan->pluck('nik'))->all());
    }

    public function test_generator_atasan_dengan_2_bawahan_mendapat_2_bawahan_ditambah_3_rekan_unit(): void
    {
        $atasan = User::factory()->create(['akses' => 'atasan', 'departemen_id' => $this->deptA->id]);
        $bawahan = collect([
            User::factory()->create(['departemen_id' => $this->deptA->id]),
            User::factory()->create(['departemen_id' => $this->deptB->id]),
        ]);
        $rekanUnit = User::factory()->count(3)->create(['departemen_id' => $this->deptA->id]);

        foreach ($bawahan as $sub) {
            AtasanKaryawan::create([
                'atasan_nik' => $atasan->nik,
                'karyawan_nik' => $sub->nik,
                'periode' => self::PERIODE,
            ]);
        }

        $this->artisan('softcomp:generate-penilai', ['periode' => self::PERIODE])->assertExitCode(0);

        $dinilaiAtasan = PenilaiSoftComp::where('periode', self::PERIODE)->dinilaiOleh($atasan->nik)->pluck('nik')->sort()->values()->all();
        $harapan = $bawahan->pluck('nik')->merge($rekanUnit->pluck('nik'))->sort()->values()->all();

        $this->assertSame($harapan, $dinilaiAtasan);
    }

    public function test_bawahan_lintas_departemen_tidak_memakan_jatah_pilihan_dan_masuk_kelompok_wajib(): void
    {
        $atasan = User::factory()->create(['akses' => 'atasan', 'departemen_id' => $this->deptA->id]);
        $pemilihLainA = User::factory()->count(3)->create(['departemen_id' => $this->deptA->id]);
        $bawahanLintas = User::factory()->create(['departemen_id' => $this->deptB->id]);
        $kandidatB = User::factory()->count(3)->create(['departemen_id' => $this->deptB->id]);

        AtasanKaryawan::create([
            'atasan_nik' => $atasan->nik,
            'karyawan_nik' => $bawahanLintas->nik,
            'periode' => self::PERIODE,
        ]);

        PenilaiSoftComp::create([
            'nik' => $bawahanLintas->nik,
            'periode' => self::PERIODE,
            'penilai_1' => $atasan->nik,
        ]);

        $res = $this->actingAs($atasan)->getJson('/penilaian-soft-comp/data')->assertOk();
        $res->assertJsonPath('sisa_pilihan', 3);
        $this->assertSame('unit', collect($res->json('data'))->firstWhere('nik', $bawahanLintas->nik)['kelompok']);

        // Atasan masih bisa mengambil penuh 3 pilihan lintas departemen
        foreach ($kandidatB as $b) {
            $this->actingAs($atasan)->postJson('/penilaian-soft-comp/pilih', ['nik' => $b->nik])->assertOk();
        }
        $this->actingAs($atasan)->getJson('/penilaian-soft-comp/data')->assertOk()->assertJsonPath('sisa_pilihan', 0);

        // Kuota dipilih milik bawahanLintas tetap 3 (atasan langsungnya tidak dihitung sbg pemilih lintas dept)
        foreach ($pemilihLainA as $u) {
            $this->actingAs($u)->postJson('/penilaian-soft-comp/pilih', ['nik' => $bawahanLintas->nik])->assertOk();
        }
    }

    public function test_helper_level_pimpinan_mendeteksi_svp_vp_avp_dan_mengabaikan_jabatan_lain(): void
    {
        $service = app(PilihanPenilaiSoftComp::class);

        $this->assertSame('VP', $service->levelPimpinan(new User(['jabatan' => 'VP Keuangan'])));
        $this->assertSame('VP', $service->levelPimpinan(new User(['jabatan' => 'Pjs. VP Penjualan Wilayah II'])));
        $this->assertSame('VP', $service->levelPimpinan(new User(['jabatan' => 'Pj. VP Operasional'])));
        $this->assertSame('SVP', $service->levelPimpinan(new User(['jabatan' => 'SVP Komersial'])));
        $this->assertSame('SVP', $service->levelPimpinan(new User(['jabatan' => 'svp komersial'])));
        $this->assertSame('AVP', $service->levelPimpinan(new User(['jabatan' => 'AVP Pabrik I'])));

        $this->assertSame('VP', $service->levelPimpinan(new User(['jabatan' => 'Staf Madya Departemen Komersial'])));
        $this->assertSame('VP', $service->levelPimpinan(new User(['jabatan' => 'Pj. Staf Madya Departemen Komersial'])));
        $this->assertSame('SVP', $service->levelPimpinan(new User(['jabatan' => 'Staf Utama Direktorat Operasi'])));
        $this->assertSame('SVP', $service->levelPimpinan(new User(['jabatan' => 'SPM Penagihan Piutang Macet'])));
        $this->assertNull($service->levelPimpinan(new User(['jabatan' => 'Staf Muda Utama'])));
        $this->assertNull($service->levelPimpinan(new User(['jabatan' => 'Staf Muda Keuangan'])));
        $this->assertNull($service->levelPimpinan(new User(['jabatan' => 'Direktur Utama'])));
        $this->assertNull($service->levelPimpinan(new User(['jabatan' => 'Staf VP Keuangan'])));
        $this->assertNull($service->levelPimpinan(new User(['jabatan' => ''])));
    }

    public function test_svp_melihat_sesama_svp_di_semua_direktorat_tapi_staf_tetap_se_direktorat(): void
    {
        $svpA = User::factory()->create(['departemen_id' => $this->deptA->id, 'jabatan' => 'SVP Operasi']);
        $svpSatuDept = User::factory()->create(['departemen_id' => $this->deptA->id, 'jabatan' => 'SVP Operasi II']);
        $svpB = User::factory()->create(['departemen_id' => $this->deptB->id, 'jabatan' => 'SVP Produksi']);
        $stafB = User::factory()->create(['departemen_id' => $this->deptB->id, 'jabatan' => 'Staf Muda Produksi']);
        $svpC = User::factory()->create(['departemen_id' => $this->deptC->id, 'jabatan' => 'SVP Komersial']);
        $stafC = User::factory()->create(['departemen_id' => $this->deptC->id, 'jabatan' => 'Staf Muda Komersial']);

        $res = $this->actingAs($svpA)->getJson('/penilaian-soft-comp/kandidat')->assertOk();
        $res->assertJsonPath('label_level', 'SVP');

        $sesama = collect($res->json('sesama_level'));
        $data = collect($res->json('data'));

        // sesama_level: SVP dept lain di direktorat mana pun (termasuk direktorat C); SVP satu dept tidak muncul
        $this->assertEqualsCanonicalizing([$svpB->nik, $svpC->nik], $sesama->pluck('nik')->all());
        $this->assertSame('Departemen B', $sesama->firstWhere('nik', $svpB->nik)['departemen']);
        // data (acak se-direktorat) hanya staf se-direktorat; tidak menduplikasi sesama_level
        $this->assertEqualsCanonicalizing([$stafB->nik], $data->pluck('nik')->all());
        $this->assertNotContains($svpSatuDept->nik, $sesama->pluck('nik')->all());

        // SVP boleh memilih SVP lintas direktorat, tetapi staf lintas direktorat dan SVP satu dept ditolak
        $this->actingAs($svpA)->postJson('/penilaian-soft-comp/pilih', ['nik' => $svpB->nik])->assertOk();
        $this->actingAs($svpA)->postJson('/penilaian-soft-comp/pilih', ['nik' => $svpC->nik])->assertOk();
        $this->actingAs($svpA)->postJson('/penilaian-soft-comp/pilih', ['nik' => $stafC->nik])->assertStatus(422);
        $this->actingAs($svpA)->postJson('/penilaian-soft-comp/pilih', ['nik' => $svpSatuDept->nik])->assertStatus(422);
    }

    public function test_vp_tetap_dapat_sesama_vp_lintas_direktorat_walau_tidak_ada_calon_se_direktorat_dan_tidak_menjangkau_level_lain(): void
    {
        $vpA = User::factory()->create(['departemen_id' => $this->deptA->id, 'jabatan' => 'VP Operasi']);
        $vpC = User::factory()->create(['departemen_id' => $this->deptC->id, 'jabatan' => 'Staf Madya Komersial']);
        $svpC = User::factory()->create(['departemen_id' => $this->deptC->id, 'jabatan' => 'SVP Komersial']);
        $avpC = User::factory()->create(['departemen_id' => $this->deptC->id, 'jabatan' => 'AVP Penjualan']);

        $res = $this->actingAs($vpA)->getJson('/penilaian-soft-comp/kandidat')->assertOk();
        $this->assertEqualsCanonicalizing([$vpC->nik], collect($res->json('sesama_level'))->pluck('nik')->all());
        $this->assertSame([], $res->json('data'));

        $this->actingAs($vpA)->postJson('/penilaian-soft-comp/pilih', ['nik' => $svpC->nik])->assertStatus(422);
        $this->actingAs($vpA)->postJson('/penilaian-soft-comp/pilih', ['nik' => $avpC->nik])->assertStatus(422);
        $this->actingAs($vpA)->postJson('/penilaian-soft-comp/pilih', ['nik' => $vpC->nik])->assertOk();
    }

    public function test_avp_tetap_dibatasi_se_direktorat(): void
    {
        $avpA = User::factory()->create(['departemen_id' => $this->deptA->id, 'jabatan' => 'AVP Operasi']);
        $avpB = User::factory()->create(['departemen_id' => $this->deptB->id, 'jabatan' => 'AVP Produksi']);
        $avpC = User::factory()->create(['departemen_id' => $this->deptC->id, 'jabatan' => 'AVP Komersial']);

        $res = $this->actingAs($avpA)->getJson('/penilaian-soft-comp/kandidat')->assertOk();
        $this->assertEqualsCanonicalizing([$avpB->nik], collect($res->json('sesama_level'))->pluck('nik')->all());
        $this->actingAs($avpA)->postJson('/penilaian-soft-comp/pilih', ['nik' => $avpC->nik])->assertStatus(422);
    }

    public function test_staf_biasa_dan_pelaksana_tidak_mendapat_sesama_level_dan_menolak_svp_lintas_direktorat(): void
    {
        $staf = User::factory()->create(['departemen_id' => $this->deptA->id, 'jabatan' => 'Staf Muda Operasi']);
        $pjStaf = User::factory()->create(['departemen_id' => $this->deptA->id, 'jabatan' => 'Pelaksana Komersial']);
        $stafB = User::factory()->create(['departemen_id' => $this->deptB->id, 'jabatan' => 'Staf Muda Produksi']);
        $svpC = User::factory()->create(['departemen_id' => $this->deptC->id, 'jabatan' => 'SVP Komersial']);

        foreach ([$staf, $pjStaf] as $penilai) {
            $res = $this->actingAs($penilai)->getJson('/penilaian-soft-comp/kandidat')->assertOk();
            $res->assertJsonPath('label_level', null);
            $this->assertSame([], $res->json('sesama_level'));
            $this->assertEqualsCanonicalizing([$stafB->nik], collect($res->json('data'))->pluck('nik')->all());

            $this->actingAs($penilai)->postJson('/penilaian-soft-comp/pilih', ['nik' => $svpC->nik])->assertStatus(422);
        }
    }

    public function test_vp_hanya_mendapat_sesama_vp_termasuk_pjs_vp_bukan_svp_atau_avp(): void
    {
        $vpA = User::factory()->create(['departemen_id' => $this->deptA->id, 'jabatan' => 'VP Operasi']);
        $vpC = User::factory()->create(['departemen_id' => $this->deptB->id, 'jabatan' => 'VP Keuangan']);
        $pjsVpC = User::factory()->create(['departemen_id' => $this->deptB->id, 'jabatan' => 'Pjs. VP Penjualan Wilayah II']);
        $svpC = User::factory()->create(['departemen_id' => $this->deptB->id, 'jabatan' => 'SVP Komersial']);
        $avpC = User::factory()->create(['departemen_id' => $this->deptB->id, 'jabatan' => 'AVP Pabrik I']);

        $res = $this->actingAs($vpA)->getJson('/penilaian-soft-comp/kandidat')->assertOk();
        $res->assertJsonPath('label_level', 'VP');
        $this->assertEqualsCanonicalizing(
            [$vpC->nik, $pjsVpC->nik],
            collect($res->json('sesama_level'))->pluck('nik')->all()
        );

        // SVP & AVP se-direktorat bukan sesama level (hanya muncul di daftar acak), VP/Pjs. VP bisa dipilih
        $this->assertNotContains($svpC->nik, collect($res->json('sesama_level'))->pluck('nik')->all());
        $this->assertNotContains($avpC->nik, collect($res->json('sesama_level'))->pluck('nik')->all());
        $this->actingAs($vpA)->postJson('/penilaian-soft-comp/pilih', ['nik' => $pjsVpC->nik])->assertOk();
    }

    public function test_jabatan_setara_dianggap_satu_level(): void
    {
        $svp = User::factory()->create(['departemen_id' => $this->deptA->id, 'jabatan' => 'SVP Operasi']);
        $spm = User::factory()->create(['departemen_id' => $this->deptB->id, 'jabatan' => 'SPM Penagihan Piutang Macet']);
        $utama = User::factory()->create(['departemen_id' => $this->deptB->id, 'jabatan' => 'Staf Utama Direktorat Keuangan']);
        $madya = User::factory()->create(['departemen_id' => $this->deptB->id, 'jabatan' => 'Staf Madya Penagihan']);

        $res = $this->actingAs($svp)->getJson('/penilaian-soft-comp/kandidat')->assertOk();
        $res->assertJsonPath('label_setara', 'SVP, SPM, Staf Utama');
        $sesama = collect($res->json('sesama_level'))->pluck('nik')->all();
        $this->assertContains($spm->nik, $sesama);
        $this->assertContains($utama->nik, $sesama);
        $this->assertNotContains($madya->nik, $sesama);
    }

    public function test_aturan_lama_tetap_berlaku_untuk_kandidat_sesama_level(): void
    {
        $deptD = Departemen::create(['nama' => 'Departemen D', 'direktorat_id' => $this->dir1->id]);
        $deptE = Departemen::create(['nama' => 'Departemen E', 'direktorat_id' => $this->dir1->id]);

        $svpSaya = User::factory()->create(['departemen_id' => $this->deptA->id, 'jabatan' => 'SVP Operasi']);
        $stafB = User::factory()->create(['departemen_id' => $this->deptB->id, 'jabatan' => 'Staf Muda']);
        $svpC = User::factory()->create(['departemen_id' => $this->deptB->id, 'jabatan' => 'SVP Keuangan']);
        $svpD = User::factory()->create(['departemen_id' => $deptD->id, 'jabatan' => 'SVP Komersial']);
        $svpE = User::factory()->create(['departemen_id' => $deptE->id, 'jabatan' => 'SVP SDM']);
        $svpBawahan = User::factory()->create(['departemen_id' => $deptD->id, 'jabatan' => 'SVP Pabrik']);
        AtasanKaryawan::create(['atasan_nik' => $svpSaya->nik, 'karyawan_nik' => $svpBawahan->nik, 'periode' => self::PERIODE]);

        // Diri sendiri dan bawahan tidak boleh dipilih dan tidak muncul di sesama_level
        $sesamaAwal = collect($this->actingAs($svpSaya)->getJson('/penilaian-soft-comp/kandidat')->assertOk()->json('sesama_level'))
            ->pluck('nik')->all();
        $this->assertNotContains($svpSaya->nik, $sesamaAwal);
        $this->assertNotContains($svpBawahan->nik, $sesamaAwal);
        $this->actingAs($svpSaya)->postJson('/penilaian-soft-comp/pilih', ['nik' => $svpSaya->nik])->assertStatus(422);
        $this->actingAs($svpSaya)->postJson('/penilaian-soft-comp/pilih', ['nik' => $svpBawahan->nik])->assertStatus(422);

        // Jatah 3 total berbagi antara se-direktorat (1) + sesama level (2) = 3 -> pilihan ke-4 ditolak & sesama_level kosong
        $this->actingAs($svpSaya)->postJson('/penilaian-soft-comp/pilih', ['nik' => $stafB->nik])->assertOk();
        $this->actingAs($svpSaya)->postJson('/penilaian-soft-comp/pilih', ['nik' => $svpC->nik])->assertOk();
        $this->actingAs($svpSaya)->postJson('/penilaian-soft-comp/pilih', ['nik' => $svpD->nik])->assertOk();

        $this->actingAs($svpSaya)->postJson('/penilaian-soft-comp/pilih', ['nik' => $svpE->nik])->assertStatus(422);
        $this->actingAs($svpSaya)->getJson('/penilaian-soft-comp/data')->assertJsonPath('sisa_pilihan', 0);
        $this->assertTrue(app(PilihanPenilaiSoftComp::class)->kandidatSesamaLevel($svpSaya, self::PERIODE)->isEmpty());
        $this->actingAs($svpSaya)->getJson('/penilaian-soft-comp/kandidat')
            ->assertOk()
            ->assertJsonPath('sesama_level', [])
            ->assertJsonPath('data', []);

        // Maks 3 penilai per orang yang dinilai (svpC sudah dipilih svpSaya + 2 SVP lain -> SVP ke-4 ditolak)
        $svpLain = User::factory()->count(3)->create(['departemen_id' => $deptD->id, 'jabatan' => 'SVP Proyek']);
        $this->actingAs($svpLain[0])->postJson('/penilaian-soft-comp/pilih', ['nik' => $svpC->nik])->assertOk();
        $this->actingAs($svpLain[1])->postJson('/penilaian-soft-comp/pilih', ['nik' => $svpC->nik])->assertOk();
        $this->actingAs($svpLain[2])->postJson('/penilaian-soft-comp/pilih', ['nik' => $svpC->nik])->assertStatus(422);

        // Maks tugas 8 total: SVP dengan 7 tugas wajib hanya bisa memilih 1 lagi, ke-2 ditolak
        $svpSibuk = User::factory()->create(['departemen_id' => $this->deptA->id, 'jabatan' => 'SVP Teknik']);
        $rekanWajib = User::factory()->count(7)->create(['departemen_id' => $this->deptA->id]);
        foreach ($rekanWajib as $r) {
            PenilaiSoftComp::create(['nik' => $r->nik, 'periode' => self::PERIODE, 'penilai_1' => $svpSibuk->nik]);
        }

        $this->actingAs($svpSibuk)->getJson('/penilaian-soft-comp/data')->assertJsonPath('sisa_pilihan', 1);
        $this->actingAs($svpSibuk)->postJson('/penilaian-soft-comp/pilih', ['nik' => $svpE->nik])->assertOk();
        $this->actingAs($svpSibuk)->postJson('/penilaian-soft-comp/pilih', ['nik' => $svpD->nik])->assertStatus(422);
        $this->actingAs($svpSibuk)->getJson('/penilaian-soft-comp/data')->assertJsonPath('sisa_pilihan', 0);
    }

    public function test_direktur_tidak_muncul_sebagai_kandidat_dan_tidak_bisa_dipilih_staf(): void
    {
        $staf = User::factory()->create(['departemen_id' => $this->deptA->id, 'jabatan' => 'Staf Utama Direktorat Operasi']);
        $direktur = User::factory()->create(['departemen_id' => $this->deptB->id, 'jabatan' => 'Direktur Operasi']);
        $svpB = User::factory()->create(['departemen_id' => $this->deptB->id, 'jabatan' => 'SVP Produksi']);

        $res = $this->actingAs($staf)->getJson('/penilaian-soft-comp/kandidat')->assertOk();
        $semua = collect($res->json('sesama_level'))->merge($res->json('data'))->pluck('nik')->all();
        $this->assertContains($svpB->nik, $semua);
        $this->assertNotContains($direktur->nik, $semua);
        $this->actingAs($staf)->postJson('/penilaian-soft-comp/pilih', ['nik' => $direktur->nik])->assertStatus(422);
    }
}
