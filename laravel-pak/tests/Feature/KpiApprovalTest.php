<?php

namespace Tests\Feature;

use App\Models\AtasanKaryawan;
use App\Models\KpiCapaianKuartal;
use App\Models\KpiIndividu;
use App\Models\User;
use App\Services\TugasPendingCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Alur approval KPI Individu end-to-end: Fase 1 (target KPI, 3 tingkat) dan Fase 2
 * (capaian, 3 tingkat) -- termasuk guard kepemilikan (atasan lain tidak bisa proses tim
 * yang bukan miliknya).
 */
class KpiApprovalTest extends TestCase
{
    use RefreshDatabase;

    private User $karyawan;

    private User $atasan1;

    private User $atasan2;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->karyawan = User::factory()->create(['akses' => 'user']);
        $this->atasan1 = User::factory()->create(['akses' => 'atasan']);
        $this->atasan2 = User::factory()->create(['akses' => 'atasan']);
        $this->admin = User::factory()->admin()->create();

        $periode = now()->year;
        AtasanKaryawan::create(['atasan_nik' => $this->atasan1->nik, 'karyawan_nik' => $this->karyawan->nik, 'periode' => $periode]);
        AtasanKaryawan::create(['atasan_nik' => $this->atasan2->nik, 'karyawan_nik' => $this->atasan1->nik, 'periode' => $periode]);
    }

    /* ---------------- Fase 1: Target KPI ---------------- */

    public function test_atasan1_approve_kpi_pindah_ke_menunggu_atasan2(): void
    {
        $kpi = KpiIndividu::factory()->menungguAtasan()->create(['karyawan_id' => $this->karyawan->nik]);

        $this->actingAs($this->atasan1)
            ->postJson("/atasan/kpi/{$kpi->id}/approve")
            ->assertOk()
            ->assertJson(['pesan' => 'berhasil']);

        $this->assertSame('menunggu_atasan_2', $kpi->fresh()->status_approval);
    }

    public function test_atasan1_reject_kpi_wajib_catatan(): void
    {
        $kpi = KpiIndividu::factory()->menungguAtasan()->create(['karyawan_id' => $this->karyawan->nik]);

        $this->actingAs($this->atasan1)
            ->postJson("/atasan/kpi/{$kpi->id}/reject", [])
            ->assertStatus(422);

        $this->actingAs($this->atasan1)
            ->postJson("/atasan/kpi/{$kpi->id}/reject", ['catatan_penolakan' => 'Target tidak jelas'])
            ->assertOk();

        $kpi->refresh();
        $this->assertSame('ditolak', $kpi->status_approval);
        $this->assertSame('Target tidak jelas', $kpi->catatan_penolakan);
    }

    public function test_atasan_lain_tidak_bisa_approve_kpi_bukan_timnya(): void
    {
        $atasanLain = User::factory()->create(['akses' => 'atasan']);
        $kpi = KpiIndividu::factory()->menungguAtasan()->create(['karyawan_id' => $this->karyawan->nik]);

        $this->actingAs($atasanLain)
            ->postJson("/atasan/kpi/{$kpi->id}/approve")
            ->assertStatus(404);

        $this->assertSame('menunggu_atasan', $kpi->fresh()->status_approval);
    }

    public function test_atasan2_approve_per_orang_wajib_catatan_dan_bulk(): void
    {
        $kpi1 = KpiIndividu::factory()->menungguAtasan2()->create(['karyawan_id' => $this->karyawan->nik]);
        $kpi2 = KpiIndividu::factory()->menungguAtasan2()->create(['karyawan_id' => $this->karyawan->nik]);

        $this->actingAs($this->atasan2)
            ->postJson("/atasan/kpi-persetujuan/{$this->karyawan->nik}/approve", [])
            ->assertStatus(422);

        $this->actingAs($this->atasan2)
            ->postJson("/atasan/kpi-persetujuan/{$this->karyawan->nik}/approve", ['catatan_atasan_2' => 'Ok, lanjut'])
            ->assertOk();

        $this->assertSame('menunggu_admin', $kpi1->fresh()->status_approval);
        $this->assertSame('menunggu_admin', $kpi2->fresh()->status_approval);
        $this->assertSame('Ok, lanjut', $kpi1->fresh()->catatan_atasan_2);
    }

    public function test_admin_approve_per_orang_bulk_ke_aktif(): void
    {
        $kpi1 = KpiIndividu::factory()->menungguAdmin()->create(['karyawan_id' => $this->karyawan->nik]);
        $kpi2 = KpiIndividu::factory()->menungguAdmin()->create(['karyawan_id' => $this->karyawan->nik]);

        $this->actingAs($this->admin)
            ->postJson("/kpi-approval/{$this->karyawan->nik}/approve")
            ->assertOk();

        $this->assertSame('aktif', $kpi1->fresh()->status_approval);
        $this->assertSame('aktif', $kpi2->fresh()->status_approval);
    }

    /* ---------------- Fase 2: Capaian ---------------- */

    public function test_atasan1_nilai_capaian_pindah_ke_menunggu_atasan2(): void
    {
        $kpi = KpiIndividu::factory()->aktif()->create(['karyawan_id' => $this->karyawan->nik]);
        $capaian = KpiCapaianKuartal::factory()->menungguAtasan1()->create(['kpi_individu_id' => $kpi->id]);

        $this->actingAs($this->atasan1)
            ->postJson("/atasan/penilaian/{$capaian->id}/nilai", ['skor_final' => 3])
            ->assertOk();

        $capaian->refresh();
        $this->assertSame('menunggu_atasan_2', $capaian->status_penilaian);
        $this->assertSame(3, $capaian->skor_final);
    }

    public function test_atasan2_approve_capaian_wajib_catatan(): void
    {
        $kpi = KpiIndividu::factory()->aktif()->create(['karyawan_id' => $this->karyawan->nik]);
        $capaian = KpiCapaianKuartal::factory()->menungguAtasan2()->create(['kpi_individu_id' => $kpi->id]);

        $this->actingAs($this->atasan2)
            ->postJson("/atasan/penilaian-approval/{$capaian->id}/approve", [])
            ->assertStatus(422);

        $this->actingAs($this->atasan2)
            ->postJson("/atasan/penilaian-approval/{$capaian->id}/approve", ['catatan_atasan_2' => 'Sesuai evidence'])
            ->assertOk();

        $this->assertSame('menunggu_admin', $capaian->fresh()->status_penilaian);
    }

    public function test_admin_approve_capaian_final(): void
    {
        $kpi = KpiIndividu::factory()->aktif()->create(['karyawan_id' => $this->karyawan->nik]);
        $capaian = KpiCapaianKuartal::factory()->menungguAdmin()->create(['kpi_individu_id' => $kpi->id]);

        $this->actingAs($this->admin)
            ->postJson("/penilaian-capaian-approval/{$capaian->id}/approve")
            ->assertOk();

        $this->assertSame('disetujui', $capaian->fresh()->status_penilaian);
    }

    public function test_admin_kembalikan_capaian_wajib_catatan(): void
    {
        $kpi = KpiIndividu::factory()->aktif()->create(['karyawan_id' => $this->karyawan->nik]);
        $capaian = KpiCapaianKuartal::factory()->menungguAdmin()->create(['kpi_individu_id' => $kpi->id]);

        $this->actingAs($this->admin)
            ->postJson("/penilaian-capaian-approval/{$capaian->id}/kembalikan", [])
            ->assertStatus(422);

        $this->actingAs($this->admin)
            ->postJson("/penilaian-capaian-approval/{$capaian->id}/kembalikan", ['catatan_pengembalian' => 'Skor tidak sesuai evidence'])
            ->assertOk();

        $capaian->refresh();
        $this->assertSame('menunggu_atasan_1', $capaian->status_penilaian);
        $this->assertSame('Skor tidak sesuai evidence', $capaian->catatan_pengembalian);
    }

    public function test_atasan2_kembalikan_capaian_langsung_ke_karyawan(): void
    {
        $kpi = KpiIndividu::factory()->aktif()->create(['karyawan_id' => $this->karyawan->nik]);
        $capaian = KpiCapaianKuartal::factory()->menungguAtasan2()->create(['kpi_individu_id' => $kpi->id]);

        $this->actingAs($this->atasan2)
            ->postJson("/atasan/penilaian-approval/{$capaian->id}/kembalikan", ['catatan_pengembalian' => 'Evidence kurang jelas'])
            ->assertOk();

        $capaian->refresh();
        $this->assertSame('dikembalikan', $capaian->status_penilaian);
        $this->assertSame($this->atasan2->nik, $capaian->dikembalikan_oleh);
    }

    public function test_pending_atasan_dipisah_per_jenis_dan_dihitung_per_orang(): void
    {
        KpiIndividu::factory()->menungguAtasan()->count(2)->create(['karyawan_id' => $this->karyawan->nik]);
        $aktif = KpiIndividu::factory()->aktif()->create(['karyawan_id' => $this->karyawan->nik]);
        KpiCapaianKuartal::factory()->menungguAtasan1()->create(['kpi_individu_id' => $aktif->id]);
        KpiCapaianKuartal::factory()->menungguAtasan1()->create(['kpi_individu_id' => $aktif->id, 'kuartal' => 'Q2']);
        KpiCapaianKuartal::factory()->menungguAtasan2()->create(['kpi_individu_id' => $aktif->id, 'kuartal' => 'Q3']);

        $hitung = app(TugasPendingCalculator::class);
        $periode = now()->year;

        $this->assertSame(1, $hitung->menungguApprovalTargetKpi($this->atasan1, $periode));
        $this->assertSame(1, $hitung->menungguPenilaianCapaian($this->atasan1, $periode));
        $this->assertSame(0, $hitung->menungguApprovalTargetKpi($this->atasan2, $periode));
        $this->assertSame(1, $hitung->menungguPenilaianCapaian($this->atasan2, $periode));

        $this->actingAs($this->atasan1)->get(route('dashboard'))
            ->assertOk()->assertSee('Approve KPI Karyawan')->assertSee('Menilai KPI Karyawan');
    }

    public function test_halaman_atasan_dipisah_per_jenis(): void
    {
        $this->actingAs($this->atasan1)->get(route('atasan.kpi.index', ['jenis' => 'target']))
            ->assertOk()
            ->assertSee('id="tabPersetujuanTargetKpi"', false)
            ->assertSee('id="bodyRiwayat"', false)
            ->assertDontSee('id="tabPersetujuanTim"', false)
            ->assertDontSee('id="badgeJumlahPersetujuan"', false)
            ->assertDontSee('id="bodyRekap"', false);

        $this->get(route('atasan.kpi.index', ['jenis' => 'capaian']))
            ->assertOk()
            ->assertSee('id="tabPersetujuanTim"', false)
            ->assertDontSee('id="bodyRekap"', false)
            ->assertDontSee('id="tabPersetujuanTargetKpi"', false)
            ->assertDontSee('id="badgeJumlahPersetujuanTargetKpi"', false)
            ->assertSee('id="bodyRiwayat"', false);
    }

    public function test_riwayat_penilaian_capaian_hanya_yang_sudah_diproses(): void
    {
        $kpi = KpiIndividu::factory()->aktif()->create(['karyawan_id' => $this->karyawan->nik]);
        KpiCapaianKuartal::factory()->menungguAtasan1()->create(['kpi_individu_id' => $kpi->id, 'kuartal' => 'Q1']);
        KpiCapaianKuartal::factory()->menungguAtasan2()->create(['kpi_individu_id' => $kpi->id, 'kuartal' => 'Q2']);

        $data = $this->actingAs($this->atasan1)
            ->getJson(route('atasan.kpi.riwayat', ['jenis' => 'capaian', 'periode' => now()->year]))
            ->assertOk()->json('data');

        $this->assertCount(1, $data);
        $this->assertSame('menunggu_atasan_2', $data[0]['status_approval']);
        $this->assertSame($this->karyawan->nik, $data[0]['karyawan_nik']);
    }
}
