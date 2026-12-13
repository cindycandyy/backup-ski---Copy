<?php

namespace Tests\Feature;

use App\Models\JustifikasiDibuka;
use App\Models\KpiIndividu;
use App\Models\User;
use App\Services\TugasPendingCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JustifikasiDireksiTest extends TestCase
{
    use RefreshDatabase;

    private function buatKpiAktif(User $karyawan, int $periode, float $persen): void
    {
        KpiIndividu::create([
            'karyawan_id' => $karyawan->nik,
            'nama' => 'KPI Utama',
            'tipe_kpi' => 'Teknis Individu',
            'target' => '100',
            'bobot' => 100,
            'tipe_validitas' => 'DOKUMEN',
            'frekuensi' => 'Yearly',
            'status' => 'aktif',
            'status_approval' => 'aktif',
            'periode' => $periode,
        ])->capaianKuartal()->create([
            'kuartal' => 'Q4',
            'tahun' => $periode,
            'persentase_capaian' => $persen,
        ]);
    }

    public function test_admin_bisa_buka_idempotent_dan_tutup_justifikasi_pimpinan(): void
    {
        $periode = now()->year;
        $admin = User::factory()->create(['akses' => 'admin']);
        $dirut = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'Direktur Utama',
            'departemen' => 'Direksi',
        ]);

        // Buka pertama kali
        $this->actingAs($admin)->postJson(route('laporan.nilai-pak.justifikasi.buka'), [
            'jenis' => 'pimpinan',
            'periode' => $periode,
        ])->assertOk()->assertJson(['pesan' => 'berhasil', 'dibuka' => true]);

        // Buka kedua kali (idempotent)
        $this->actingAs($admin)->postJson(route('laporan.nilai-pak.justifikasi.buka'), [
            'jenis' => 'pimpinan',
            'periode' => $periode,
        ])->assertOk()->assertJson(['pesan' => 'berhasil', 'dibuka' => true]);

        $this->assertDatabaseCount('justifikasi_dibuka', 1);
        $this->assertDatabaseHas('justifikasi_dibuka', [
            'jenis' => JustifikasiDibuka::JENIS_PIMPINAN,
            'nik_svp' => JustifikasiDibuka::NIK_PIMPINAN,
            'periode' => $periode,
            'dibuka_oleh' => $admin->nik,
        ]);

        // Endpoint rekap admin melaporkan status pimpinan terbuka dan tidak mencampur '*' ke daftar nik_svp
        $rekap = $this->actingAs($admin)
            ->getJson(route('laporan.nilai-pak.data', ['periode' => $periode]))
            ->assertOk();
        $this->assertTrue($rekap->json('justifikasi_pimpinan_dibuka'));
        $this->assertNotContains(JustifikasiDibuka::NIK_PIMPINAN, $rekap->json('justifikasi_dibuka'));

        // Non-admin (direktur) tidak boleh membuka tugas
        $this->actingAs($dirut)->postJson(route('laporan.nilai-pak.justifikasi.buka'), [
            'jenis' => 'pimpinan',
            'periode' => $periode,
        ])->assertStatus(403);

        // Tutup akses direksi
        $this->actingAs($admin)->postJson(route('laporan.nilai-pak.justifikasi.tutup'), [
            'jenis' => 'pimpinan',
            'periode' => $periode,
        ])->assertOk()->assertJson(['pesan' => 'berhasil', 'dibuka' => false]);

        $this->assertDatabaseMissing('justifikasi_dibuka', [
            'jenis' => JustifikasiDibuka::JENIS_PIMPINAN,
            'periode' => $periode,
        ]);

        $rekapTutup = $this->actingAs($admin)
            ->getJson(route('laporan.nilai-pak.data', ['periode' => $periode]))
            ->assertOk();
        $this->assertFalse($rekapTutup->json('justifikasi_pimpinan_dibuka'));
    }

    public function test_direktur_tanpa_tugas_tidak_bisa_lihat_data_maupun_simpan(): void
    {
        $periode = now()->year;
        $dirut = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'Direktur Utama',
            'departemen' => 'Direksi',
        ]);
        $svp = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'SVP Produksi',
            'departemen' => 'Produksi',
        ]);
        $this->buatKpiAktif($svp, $periode, 90);

        // Halaman menampilkan keadaan kosong ramah
        $this->actingAs($dirut)->get(route('justifikasi.direksi.index'))
            ->assertOk()
            ->assertSee('Belum ada tugas justifikasi dari admin');

        // Endpoint data & simpan ditolak 403
        $this->actingAs($dirut)->getJson(route('justifikasi.direksi.data', ['periode' => $periode]))
            ->assertStatus(403);

        $this->actingAs($dirut)->postJson(route('justifikasi.direksi.simpan'), [
            'periode' => $periode,
            'data' => [
                ['nik' => $svp->nik, 'nilai' => 0.15, 'alasan' => 'Penyesuaian pimpinan'],
            ],
        ])->assertStatus(403);

        // Menu, kartu dashboard, dan notifikasi tidak muncul
        $this->actingAs($dirut)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Justifikasi SVP &amp; VP', false);

        $notif = $this->actingAs($dirut)->getJson(route('notifikasi'))->assertOk();
        $this->assertFalse(
            collect($notif->json('data'))->contains('label', 'Justifikasi SVP & VP')
        );
    }

    public function test_direksi_melihat_semua_svp_vp_lintas_departemen_tanpa_staf_dan_lihat_menu_notifikasi(): void
    {
        $periode = now()->year;
        $admin = User::factory()->create(['akses' => 'admin']);
        $dirut = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'Direktur Utama',
            'departemen' => 'Direksi',
        ]);
        $dirops = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'Direktur Operasi',
            'departemen' => 'Direksi',
        ]);
        $dirkeu = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'Direktur Keuangan',
            'departemen' => 'Direksi',
        ]);

        $svpProduksi = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'SVP Produksi',
            'departemen' => 'Produksi',
        ]);
        $pjsSvpRiset = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'Pjs. SVP Riset',
            'departemen' => 'Riset',
        ]);
        $vpKeuangan = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'VP Keuangan',
            'departemen' => 'Keuangan',
        ]);
        $pjsVpSdm = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'Pjs. VP SDM',
            'departemen' => 'SDM',
        ]);
        $avpProduksi = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'AVP Produksi',
            'departemen' => 'Produksi',
        ]);
        $stafProduksi = User::factory()->create([
            'akses' => 'user',
            'jabatan' => 'Staf Produksi',
            'departemen' => 'Produksi',
        ]);

        foreach ([$svpProduksi, $pjsSvpRiset, $vpKeuangan, $pjsVpSdm, $avpProduksi, $stafProduksi] as $u) {
            $this->buatKpiAktif($u, $periode, 90);
        }

        JustifikasiDibuka::create([
            'jenis' => JustifikasiDibuka::JENIS_PIMPINAN,
            'nik_svp' => JustifikasiDibuka::NIK_PIMPINAN,
            'periode' => $periode,
            'dibuka_oleh' => $admin->nik,
        ]);

        // Ketiga direktur melihat menu, kartu Perlu ditindak di dashboard, dan notifikasi
        foreach ([$dirut, $dirops, $dirkeu] as $direktur) {
            $this->actingAs($direktur)->get(route('dashboard'))
                ->assertOk()
                ->assertSee('Justifikasi SVP &amp; VP', false)
                ->assertSee('Perlu ditindak');

            $notif = $this->actingAs($direktur)->getJson(route('notifikasi'))->assertOk();
            $entri = collect($notif->json('data'))->firstWhere('label', 'Justifikasi SVP & VP');
            $this->assertNotNull($entri);
            $this->assertSame("Admin meminta justifikasi nilai PAK SVP & VP periode {$periode}", $entri['deskripsi']);

            $this->actingAs($direktur)->get(route('justifikasi.direksi.index'))
                ->assertOk()
                ->assertDontSee('Belum ada tugas justifikasi dari admin')
                ->assertSee('Justifikasi nilai akhir SVP &amp; VP seluruh perusahaan', false);
        }

        // Data direksi memuat SEMUA SVP+VP lintas departemen, tanpa AVP, staf biasa, maupun direksi
        $res = $this->actingAs($dirut)
            ->getJson(route('justifikasi.direksi.data', ['periode' => $periode]))
            ->assertOk()
            ->assertJsonPath('pesan', 'berhasil')
            ->assertJsonPath('periode', $periode);

        $niks = collect($res->json('data'))->pluck('nik')->all();
        $this->assertContains($svpProduksi->nik, $niks);
        $this->assertContains($pjsSvpRiset->nik, $niks);
        $this->assertContains($vpKeuangan->nik, $niks);
        $this->assertContains($pjsVpSdm->nik, $niks);
        $this->assertNotContains($avpProduksi->nik, $niks);
        $this->assertNotContains($stafProduksi->nik, $niks);
        $this->assertNotContains($dirut->nik, $niks);

        // Setelah admin menutup akses, data ditolak 403 dan notifikasi hilang
        $this->actingAs($admin)->postJson(route('laporan.nilai-pak.justifikasi.tutup'), [
            'jenis' => 'pimpinan',
            'periode' => $periode,
        ])->assertOk();

        $this->actingAs($dirut)->getJson(route('justifikasi.direksi.data', ['periode' => $periode]))
            ->assertStatus(403);

        $notifTutup = $this->actingAs($dirops)->getJson(route('notifikasi'))->assertOk();
        $this->assertNull(collect($notifTutup->json('data'))->firstWhere('label', 'Justifikasi SVP & VP'));
    }

    public function test_direksi_simpan_selesai_menghilangkan_tugas_readonly_dan_admin_buka_kembali(): void
    {
        $periode = now()->year;
        $admin = User::factory()->create(['akses' => 'admin']);
        $dirops = User::factory()->create([
            'akses' => 'atasan',
            'nama' => 'Siti Rahma',
            'jabatan' => 'Direktur Operasi',
            'departemen' => 'Direksi',
        ]);
        $dirkeu = User::factory()->create([
            'akses' => 'atasan',
            'nama' => 'Andi Wijaya',
            'jabatan' => 'Direktur Keuangan',
            'departemen' => 'Direksi',
        ]);
        $vp = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'Pjs. VP Produksi',
            'departemen' => 'Produksi',
        ]);
        $svp = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'SVP Keuangan',
            'departemen' => 'Keuangan',
        ]);
        $this->buatKpiAktif($vp, $periode, 90);
        $this->buatKpiAktif($svp, $periode, 85);

        $tugas = JustifikasiDibuka::create([
            'jenis' => JustifikasiDibuka::JENIS_PIMPINAN,
            'nik_svp' => JustifikasiDibuka::NIK_PIMPINAN,
            'periode' => $periode,
            'dibuka_oleh' => $admin->nik,
        ]);

        $calculator = app(TugasPendingCalculator::class);

        // Direktur Operasi menyimpan -> tugas pimpinan selesai
        $this->actingAs($dirops)->postJson(route('justifikasi.direksi.simpan'), [
            'periode' => $periode,
            'data' => [
                ['nik' => $vp->nik, 'nilai' => 0.20, 'alasan' => 'Pencapaian target operasional tahunan'],
                ['nik' => $svp->nik, 'nilai' => -0.10, 'alasan' => 'Kalibrasi sebaran pimpinan perusahaan'],
            ],
        ])->assertOk()->assertJson(['pesan' => 'berhasil', 'selesai' => true]);

        $this->assertDatabaseHas('penyesuaian_pak', [
            'nik' => $vp->nik,
            'periode' => $periode,
            'nilai' => 0.20,
            'alasan' => 'Pencapaian target operasional tahunan',
            'diubah_oleh' => $dirops->nik,
        ]);

        $tugas->refresh();
        $this->assertNotNull($tugas->selesai_at);
        $this->assertSame($dirops->nik, $tugas->selesai_oleh);

        // Untuk semua direktur: pending count = 0, menu & kartu & notifikasi hilang, halaman read-only, POST kedua ditolak
        foreach ([$dirops, $dirkeu] as $direktur) {
            $this->assertSame([], $calculator->periodeJustifikasiDireksi($direktur));
            $this->assertSame(0, $calculator->menungguJustifikasiDireksi($direktur));
            $this->assertSame(0, $calculator->totalPending($direktur, $periode));

            $this->actingAs($direktur)->get(route('dashboard'))
                ->assertOk()
                ->assertDontSee('Justifikasi SVP &amp; VP', false);

            $notif = $this->actingAs($direktur)->getJson(route('notifikasi'))->assertOk();
            $this->assertNull(collect($notif->json('data'))->firstWhere('label', 'Justifikasi SVP & VP'));

            $this->actingAs($direktur)->get(route('justifikasi.direksi.index'))
                ->assertOk()
                ->assertSee("Justifikasi periode {$periode} sudah dikirim")
                ->assertSee($dirops->nama)
                ->assertSee('data-readonly="true"', false);

            $this->actingAs($direktur)->getJson(route('justifikasi.direksi.data', ['periode' => $periode]))
                ->assertOk()
                ->assertJsonPath('selesai', true)
                ->assertJsonPath('read_only', true)
                ->assertJsonPath('selesai_info.selesai_oleh', $dirops->nik)
                ->assertJsonPath('selesai_info.selesai_oleh_nama', $dirops->nama);
        }

        // Direktur Keuangan mencoba menyimpan lagi saat sudah selesai -> ditolak 403
        $this->actingAs($dirkeu)->postJson(route('justifikasi.direksi.simpan'), [
            'periode' => $periode,
            'data' => [
                ['nik' => $vp->nik, 'nilai' => 0.15, 'alasan' => 'Revisi rapat kalibrasi direksi'],
            ],
        ])->assertStatus(403)->assertJsonPath('pesan', 'gagal');

        // Nilai sebelumnya tidak tertimpa
        $this->assertDatabaseHas('penyesuaian_pak', [
            'nik' => $vp->nik,
            'periode' => $periode,
            'nilai' => 0.20,
            'diubah_oleh' => $dirops->nik,
        ]);

        // Admin menekan buka (idempotent) TIDAK mereset selesai_at
        $this->actingAs($admin)->postJson(route('laporan.nilai-pak.justifikasi.buka'), [
            'jenis' => 'pimpinan',
            'periode' => $periode,
        ])->assertOk()->assertJsonPath('dibuka', true)->assertJsonPath('selesai', true);

        $rekap = $this->actingAs($admin)
            ->getJson(route('laporan.nilai-pak.data', ['periode' => $periode]))
            ->assertOk();
        $this->assertTrue($rekap->json('justifikasi_pimpinan_dibuka'));
        $this->assertSame($dirops->nik, $rekap->json('justifikasi_pimpinan_selesai.selesai_oleh'));

        // Admin menekan "Buka kembali" -> tugas muncul lagi & bisa disimpan lagi oleh Direktur Keuangan
        $this->actingAs($admin)->postJson(route('laporan.nilai-pak.justifikasi.buka-kembali'), [
            'jenis' => 'pimpinan',
            'periode' => $periode,
        ])->assertOk()->assertJson(['pesan' => 'berhasil', 'dibuka' => true, 'selesai' => false]);

        $tugas->refresh();
        $this->assertNull($tugas->selesai_at);
        $this->assertNull($tugas->selesai_oleh);

        $this->assertSame([$periode], $calculator->periodeJustifikasiDireksi($dirkeu));
        $this->actingAs($dirkeu)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Justifikasi SVP &amp; VP', false);

        $this->actingAs($dirkeu)->postJson(route('justifikasi.direksi.simpan'), [
            'periode' => $periode,
            'data' => [
                ['nik' => $vp->nik, 'nilai' => 0.15, 'alasan' => 'Revisi rapat kalibrasi direksi'],
            ],
        ])->assertOk()->assertJson(['pesan' => 'berhasil', 'selesai' => true]);

        $this->assertDatabaseHas('penyesuaian_pak', [
            'nik' => $vp->nik,
            'periode' => $periode,
            'nilai' => 0.15,
            'alasan' => 'Revisi rapat kalibrasi direksi',
            'diubah_oleh' => $dirkeu->nik,
        ]);
        $tugas->refresh();
        $this->assertNotNull($tugas->selesai_at);
        $this->assertSame($dirkeu->nik, $tugas->selesai_oleh);
    }

    public function test_otorisasi_dan_validasi_ketat_direksi_serta_isolasi_svp_vs_direksi(): void
    {
        $periode = now()->year;
        $admin = User::factory()->create(['akses' => 'admin']);
        $dirut = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'Direktur Utama',
            'departemen' => 'Direksi',
        ]);
        $svp = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'SVP Produksi',
            'departemen' => 'Produksi',
        ]);
        $vp = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'VP Produksi',
            'departemen' => 'Produksi',
        ]);
        $vpNonAktif = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'VP Pemasaran',
            'departemen' => 'Pemasaran',
            'aktif' => false,
        ]);
        $avp = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'AVP Produksi',
            'departemen' => 'Produksi',
        ]);
        $staf = User::factory()->create([
            'akses' => 'user',
            'jabatan' => 'Staf Produksi',
            'departemen' => 'Produksi',
        ]);

        foreach ([$svp, $vp, $vpNonAktif, $avp, $staf, $dirut] as $u) {
            $this->buatKpiAktif($u, $periode, 85);
        }

        JustifikasiDibuka::create([
            'jenis' => JustifikasiDibuka::JENIS_PIMPINAN,
            'nik_svp' => JustifikasiDibuka::NIK_PIMPINAN,
            'periode' => $periode,
            'dibuka_oleh' => $admin->nik,
        ]);
        JustifikasiDibuka::create([
            'jenis' => JustifikasiDibuka::JENIS_STAF,
            'nik_svp' => $svp->nik,
            'periode' => $periode,
            'dibuka_oleh' => $admin->nik,
        ]);

        // Direksi ditolak menyimpan NIK staf biasa, AVP, VP non-aktif, maupun Direktur (403)
        foreach ([$staf, $avp, $vpNonAktif, $dirut] as $targetTerlarang) {
            $this->actingAs($dirut)->postJson(route('justifikasi.direksi.simpan'), [
                'periode' => $periode,
                'data' => [
                    ['nik' => $targetTerlarang->nik, 'nilai' => 0.10, 'alasan' => 'Coba ubah target bukan pimpinan aktif'],
                ],
            ])->assertStatus(403);
        }

        // Validasi nilai > 0.30 ditolak (422)
        $this->actingAs($dirut)->postJson(route('justifikasi.direksi.simpan'), [
            'periode' => $periode,
            'data' => [
                ['nik' => $svp->nik, 'nilai' => 3.05, 'alasan' => 'Alasan cukup panjang'],
            ],
        ])->assertStatus(422)->assertJsonPath('pesan', 'gagal');

        // Validasi alasan kosong ditolak (422)
        $this->actingAs($dirut)->postJson(route('justifikasi.direksi.simpan'), [
            'periode' => $periode,
            'data' => [
                ['nik' => $vp->nik, 'nilai' => 0.15, 'alasan' => ''],
            ],
        ])->assertStatus(422)->assertJsonPath('pesan', 'gagal');

        // SVP tidak boleh akses halaman/data/simpan direksi (403)
        $this->actingAs($svp)->get(route('justifikasi.direksi.index'))->assertStatus(403);
        $this->actingAs($svp)->getJson(route('justifikasi.direksi.data', ['periode' => $periode]))->assertStatus(403);
        $this->actingAs($svp)->postJson(route('justifikasi.direksi.simpan'), [
            'periode' => $periode,
            'data' => [
                ['nik' => $vp->nik, 'nilai' => 0.10, 'alasan' => 'SVP coba akses direksi'],
            ],
        ])->assertStatus(403);

        // Direktur tidak boleh akses halaman/data/simpan SVP (403)
        $this->actingAs($dirut)->get(route('justifikasi.index'))->assertStatus(403);
        $this->actingAs($dirut)->getJson(route('justifikasi.data', ['periode' => $periode]))->assertStatus(403);
        $this->actingAs($dirut)->postJson(route('justifikasi.simpan'), [
            'periode' => $periode,
            'data' => [
                ['nik' => $staf->nik, 'nilai' => 0.10, 'alasan' => 'Direktur coba akses SVP'],
            ],
        ])->assertStatus(403);

        // Atasan non-direksi (AVP/VP) dan user biasa tidak boleh akses halaman direksi (403)
        foreach ([$avp, $vp, $staf] as $nonDireksi) {
            $this->actingAs($nonDireksi)->get(route('justifikasi.direksi.index'))->assertStatus(403);
            $this->actingAs($nonDireksi)->getJson(route('justifikasi.direksi.data', ['periode' => $periode]))->assertStatus(403);
            $this->actingAs($nonDireksi)->postJson(route('justifikasi.direksi.simpan'), [
                'periode' => $periode,
                'data' => [
                    ['nik' => $svp->nik, 'nilai' => 0.10, 'alasan' => 'Non direksi coba simpan'],
                ],
            ])->assertStatus(403);
        }

        $this->assertDatabaseCount('penyesuaian_pak', 0);
    }
}
