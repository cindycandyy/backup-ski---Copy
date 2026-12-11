<?php

namespace Tests\Feature;

use App\Models\JustifikasiDibuka;
use App\Models\KpiIndividu;
use App\Models\User;
use App\Services\TugasPendingCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JustifikasiSvpTest extends TestCase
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

    public function test_admin_bisa_buka_idempotent_dan_tutup_akses_justifikasi_svp(): void
    {
        $periode = now()->year;
        $admin = User::factory()->create(['akses' => 'admin']);
        $svp = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'SVP Produksi',
            'departemen' => 'Produksi',
        ]);
        $staf = User::factory()->create([
            'akses' => 'user',
            'jabatan' => 'Staf Produksi',
            'departemen' => 'Produksi',
        ]);

        // Buka pertama kali
        $this->actingAs($admin)->postJson(route('laporan.nilai-pak.justifikasi.buka'), [
            'nik_svp' => $svp->nik,
            'periode' => $periode,
        ])->assertOk()->assertJson(['pesan' => 'berhasil', 'dibuka' => true]);

        // Buka kedua kali (idempotent)
        $this->actingAs($admin)->postJson(route('laporan.nilai-pak.justifikasi.buka'), [
            'nik_svp' => $svp->nik,
            'periode' => $periode,
        ])->assertOk()->assertJson(['pesan' => 'berhasil', 'dibuka' => true]);

        $this->assertDatabaseCount('justifikasi_dibuka', 1);
        $this->assertDatabaseHas('justifikasi_dibuka', [
            'nik_svp' => $svp->nik,
            'periode' => $periode,
            'dibuka_oleh' => $admin->nik,
        ]);

        // Endpoint rekap admin melaporkan SVP yang sedang dibuka
        $rekap = $this->actingAs($admin)
            ->getJson(route('laporan.nilai-pak.data', ['periode' => $periode]))
            ->assertOk();
        $this->assertContains($svp->nik, $rekap->json('justifikasi_dibuka'));

        // Target non-SVP ditolak (422)
        $this->actingAs($admin)->postJson(route('laporan.nilai-pak.justifikasi.buka'), [
            'nik_svp' => $staf->nik,
            'periode' => $periode,
        ])->assertStatus(422)->assertJsonPath('pesan', 'gagal');

        // Non-admin ditolak (403)
        $this->actingAs($svp)->postJson(route('laporan.nilai-pak.justifikasi.buka'), [
            'nik_svp' => $svp->nik,
            'periode' => $periode,
        ])->assertStatus(403);

        // Tutup akses SVP
        $this->actingAs($admin)->postJson(route('laporan.nilai-pak.justifikasi.tutup'), [
            'nik_svp' => $svp->nik,
            'periode' => $periode,
        ])->assertOk()->assertJson(['pesan' => 'berhasil', 'dibuka' => false]);

        $this->assertDatabaseMissing('justifikasi_dibuka', [
            'nik_svp' => $svp->nik,
            'periode' => $periode,
        ]);
    }

    public function test_svp_tanpa_tugas_lihat_halaman_kosong_dan_ditolak_akses_data_maupun_simpan(): void
    {
        $periode = now()->year;
        $svp = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'SVP Produksi',
            'departemen' => 'Produksi',
        ]);
        $bawahan = User::factory()->create([
            'akses' => 'user',
            'jabatan' => 'Staf Produksi',
            'departemen' => 'Produksi',
        ]);
        $this->buatKpiAktif($bawahan, $periode, 85);

        // Halaman menampilkan keadaan kosong ramah
        $this->actingAs($svp)->get(route('justifikasi.index'))
            ->assertOk()
            ->assertSee('Belum ada tugas justifikasi dari admin');

        // Endpoint data & simpan ditolak 403
        $this->actingAs($svp)->getJson(route('justifikasi.data', ['periode' => $periode]))
            ->assertStatus(403);

        $this->actingAs($svp)->postJson(route('justifikasi.simpan'), [
            'periode' => $periode,
            'data' => [
                ['nik' => $bawahan->nik, 'nilai' => 0.15, 'alasan' => 'Penyesuaian kinerja'],
            ],
        ])->assertStatus(403);

        // Menu & notifikasi tidak muncul
        $this->actingAs($svp)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Justifikasi Nilai PAK');

        $notif = $this->actingAs($svp)->getJson(route('notifikasi'))->assertOk();
        $this->assertFalse(
            collect($notif->json('data'))->contains('label', 'Justifikasi Nilai PAK')
        );
    }

    public function test_svp_dengan_tugas_lihat_bawahan_departemennya_saja_serta_menu_dan_notifikasi(): void
    {
        $periode = now()->year;
        $admin = User::factory()->create(['akses' => 'admin']);
        $svp = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'Pjs. SVP Produksi',
            'departemen' => 'Produksi',
        ]);
        $svpLainDiDepSama = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'Pj. SVP Produksi',
            'departemen' => 'Produksi',
        ]);
        $vpDiDepSama = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'VP Produksi',
            'departemen' => 'Produksi',
        ]);
        $pjsVpDiDepSama = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'Pjs. VP Produksi',
            'departemen' => 'Produksi',
        ]);
        $avpDiDepSama = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'AVP Produksi',
            'departemen' => 'Produksi',
        ]);
        $bawahan1 = User::factory()->create([
            'akses' => 'user',
            'jabatan' => 'Staf Produksi',
            'departemen' => 'Produksi',
        ]);
        $bawahan2 = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'Manager Produksi',
            'departemen' => 'Produksi',
        ]);
        $karyawanLain = User::factory()->create([
            'akses' => 'user',
            'jabatan' => 'Staf Keuangan',
            'departemen' => 'Keuangan',
        ]);

        foreach ([$svp, $svpLainDiDepSama, $vpDiDepSama, $pjsVpDiDepSama, $avpDiDepSama, $bawahan1, $bawahan2, $karyawanLain] as $u) {
            $this->buatKpiAktif($u, $periode, 90);
        }

        JustifikasiDibuka::create([
            'nik_svp' => $svp->nik,
            'periode' => $periode,
            'dibuka_oleh' => $admin->nik,
        ]);

        // Halaman utama tampil panel (bukan keadaan kosong)
        $this->actingAs($svp)->get(route('justifikasi.index'))
            ->assertOk()
            ->assertDontSee('Belum ada tugas justifikasi dari admin')
            ->assertSee('Justifikasi Penilaian');

        // Data hanya bawahan non-SVP di departemen Produksi
        $res = $this->actingAs($svp)
            ->getJson(route('justifikasi.data', ['periode' => $periode]))
            ->assertOk()
            ->assertJsonPath('pesan', 'berhasil')
            ->assertJsonPath('periode', $periode);

        $niks = collect($res->json('data'))->pluck('nik')->all();
        $this->assertContains($bawahan1->nik, $niks);
        $this->assertContains($bawahan2->nik, $niks);
        $this->assertContains($avpDiDepSama->nik, $niks);
        $this->assertNotContains($svp->nik, $niks);
        $this->assertNotContains($svpLainDiDepSama->nik, $niks);
        $this->assertNotContains($vpDiDepSama->nik, $niks);
        $this->assertNotContains($pjsVpDiDepSama->nik, $niks);
        $this->assertNotContains($karyawanLain->nik, $niks);

        // Menu di dashboard & navbar tampil
        $this->actingAs($svp)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Justifikasi Nilai PAK');

        // Notifikasi mencantumkan pesan permintaan admin untuk periode tersebut
        $notif = $this->actingAs($svp)->getJson(route('notifikasi'))->assertOk();
        $entri = collect($notif->json('data'))->firstWhere('label', 'Justifikasi Nilai PAK');
        $this->assertNotNull($entri);
        $this->assertSame("Admin meminta justifikasi nilai PAK periode {$periode}", $entri['deskripsi']);

        // Setelah admin menutup akses, data ditolak 403 dan notifikasi hilang
        $this->actingAs($admin)->postJson(route('laporan.nilai-pak.justifikasi.tutup'), [
            'nik_svp' => $svp->nik,
            'periode' => $periode,
        ])->assertOk();

        $this->actingAs($svp)->getJson(route('justifikasi.data', ['periode' => $periode]))
            ->assertStatus(403);

        $notifSetelahTutup = $this->actingAs($svp)->getJson(route('notifikasi'))->assertOk();
        $this->assertNull(collect($notifSetelahTutup->json('data'))->firstWhere('label', 'Justifikasi Nilai PAK'));
    }

    public function test_svp_simpan_sukses_tercatat_diubah_oleh_nik_svp(): void
    {
        $periode = now()->year;
        $admin = User::factory()->create(['akses' => 'admin']);
        $svp = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'SVP Produksi',
            'departemen' => 'Produksi',
        ]);
        $bawahan = User::factory()->create([
            'akses' => 'user',
            'jabatan' => 'Staf Produksi',
            'departemen' => 'Produksi',
        ]);
        $this->buatKpiAktif($bawahan, $periode, 90);

        $tugas = JustifikasiDibuka::create([
            'nik_svp' => $svp->nik,
            'periode' => $periode,
            'dibuka_oleh' => $admin->nik,
        ]);

        $this->actingAs($svp)->postJson(route('justifikasi.simpan'), [
            'periode' => $periode,
            'data' => [
                ['nik' => $bawahan->nik, 'nilai' => 0.20, 'alasan' => 'Kontribusi proyek efisiensi produksi'],
            ],
        ])->assertOk()->assertJson(['pesan' => 'berhasil', 'selesai' => true]);

        $this->assertDatabaseHas('penyesuaian_pak', [
            'nik' => $bawahan->nik,
            'periode' => $periode,
            'nilai' => 0.20,
            'alasan' => 'Kontribusi proyek efisiensi produksi',
            'diubah_oleh' => $svp->nik,
        ]);

        $tugas->refresh();
        $this->assertNotNull($tugas->selesai_at);
        $this->assertSame($svp->nik, $tugas->selesai_oleh);

        // Simpan kedua sebelum admin membuka kembali ditolak 403
        $this->actingAs($svp)->postJson(route('justifikasi.simpan'), [
            'periode' => $periode,
            'data' => [
                ['nik' => $bawahan->nik, 'nilai' => 0, 'alasan' => null],
            ],
        ])->assertStatus(403)->assertJsonPath('pesan', 'gagal');

        // Setelah admin buka kembali, SVP bisa menyimpan lagi (nilai 0 menghapus penyesuaian)
        $this->actingAs($admin)->postJson(route('laporan.nilai-pak.justifikasi.buka-kembali'), [
            'nik_svp' => $svp->nik,
            'periode' => $periode,
        ])->assertOk()->assertJson(['pesan' => 'berhasil', 'dibuka' => true, 'selesai' => false]);

        $this->actingAs($svp)->postJson(route('justifikasi.simpan'), [
            'periode' => $periode,
            'data' => [
                ['nik' => $bawahan->nik, 'nilai' => 0, 'alasan' => null],
            ],
        ])->assertOk()->assertJson(['pesan' => 'berhasil', 'selesai' => true]);

        $this->assertDatabaseMissing('penyesuaian_pak', [
            'nik' => $bawahan->nik,
            'periode' => $periode,
        ]);
    }

    public function test_svp_setelah_simpan_tugas_hilang_halaman_readonly_dan_admin_buka_kembali(): void
    {
        $periode = now()->year;
        $admin = User::factory()->create(['akses' => 'admin']);
        $svp = User::factory()->create([
            'akses' => 'atasan',
            'nama' => 'Budi Santoso',
            'jabatan' => 'SVP Produksi',
            'departemen' => 'Produksi',
        ]);
        $bawahan = User::factory()->create([
            'akses' => 'user',
            'jabatan' => 'Staf Produksi',
            'departemen' => 'Produksi',
        ]);
        $this->buatKpiAktif($bawahan, $periode, 90);

        $tugas = JustifikasiDibuka::create([
            'nik_svp' => $svp->nik,
            'periode' => $periode,
            'dibuka_oleh' => $admin->nik,
        ]);

        $calculator = app(TugasPendingCalculator::class);

        // Sebelum disimpan: tugas pending = 1, menu & notifikasi muncul
        $this->assertSame([$periode], $calculator->periodeJustifikasiSvp($svp));
        $this->assertSame(1, $calculator->menungguJustifikasiSvp($svp));
        $this->actingAs($svp)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Justifikasi Nilai PAK');
        $this->actingAs($svp)->getJson(route('justifikasi.data', ['periode' => $periode]))
            ->assertOk()
            ->assertJsonPath('selesai', false)
            ->assertJsonPath('read_only', false);

        // Simpan justifikasi sukses -> selesai_at terisi
        $this->actingAs($svp)->postJson(route('justifikasi.simpan'), [
            'periode' => $periode,
            'data' => [
                ['nik' => $bawahan->nik, 'nilai' => 0.15, 'alasan' => 'Peningkatan efisiensi lini'],
            ],
        ])->assertOk()->assertJsonPath('selesai', true);

        $tugas->refresh();
        $this->assertNotNull($tugas->selesai_at);
        $this->assertSame($svp->nik, $tugas->selesai_oleh);

        // Pending count = 0, menu navbar, kartu dashboard, dan notifikasi hilang
        $this->assertSame([], $calculator->periodeJustifikasiSvp($svp));
        $this->assertSame(0, $calculator->menungguJustifikasiSvp($svp));
        $this->assertSame(0, $calculator->totalPending($svp, $periode));

        $this->actingAs($svp)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Justifikasi Nilai PAK');

        $notifSetelahSimpan = $this->actingAs($svp)->getJson(route('notifikasi'))->assertOk();
        $this->assertNull(collect($notifSetelahSimpan->json('data'))->firstWhere('label', 'Justifikasi Nilai PAK'));

        // Halaman /justifikasi tampil dalam keadaan read-only "sudah dikirim"
        $this->actingAs($svp)->get(route('justifikasi.index'))
            ->assertOk()
            ->assertSee("Justifikasi periode {$periode} sudah dikirim")
            ->assertSee($svp->nama)
            ->assertSee('data-readonly="true"', false);

        $this->actingAs($svp)->getJson(route('justifikasi.data', ['periode' => $periode]))
            ->assertOk()
            ->assertJsonPath('selesai', true)
            ->assertJsonPath('read_only', true)
            ->assertJsonPath('selesai_info.selesai_oleh', $svp->nik)
            ->assertJsonPath('selesai_info.selesai_oleh_nama', $svp->nama);

        // POST simpan kedua ditolak 403 dan tidak mengubah nilai
        $this->actingAs($svp)->postJson(route('justifikasi.simpan'), [
            'periode' => $periode,
            'data' => [
                ['nik' => $bawahan->nik, 'nilai' => 0.30, 'alasan' => 'Coba ubah setelah selesai'],
            ],
        ])->assertStatus(403)->assertJsonPath('pesan', 'gagal');

        $this->assertDatabaseHas('penyesuaian_pak', [
            'nik' => $bawahan->nik,
            'periode' => $periode,
            'nilai' => 0.15,
        ]);

        // Admin menekan endpoint buka (idempotent) TIDAK mereset selesai_at
        $this->actingAs($admin)->postJson(route('laporan.nilai-pak.justifikasi.buka'), [
            'nik_svp' => $svp->nik,
            'periode' => $periode,
        ])->assertOk()->assertJsonPath('dibuka', true)->assertJsonPath('selesai', true);

        $tugas->refresh();
        $this->assertNotNull($tugas->selesai_at);
        $this->assertSame(0, $calculator->menungguJustifikasiSvp($svp));

        // Rekap admin melaporkan status selesai SVP
        $rekap = $this->actingAs($admin)
            ->getJson(route('laporan.nilai-pak.data', ['periode' => $periode]))
            ->assertOk();
        $this->assertSame($svp->nik, $rekap->json("justifikasi_selesai.{$svp->nik}.selesai_oleh"));

        // Admin tetap bisa mengedit penyesuaian kapan saja
        $this->actingAs($admin)->postJson(route('laporan.nilai-pak.penyesuaian'), [
            'periode' => $periode,
            'data' => [
                ['nik' => $bawahan->nik, 'nilai' => 0.25, 'alasan' => 'Kalibrasi akhir oleh admin'],
            ],
        ])->assertOk()->assertJson(['pesan' => 'berhasil']);

        // Non-admin ditolak memanggil buka-kembali
        $this->actingAs($svp)->postJson(route('laporan.nilai-pak.justifikasi.buka-kembali'), [
            'nik_svp' => $svp->nik,
            'periode' => $periode,
        ])->assertStatus(403);

        // Admin menekan "Buka kembali" -> selesai_at & selesai_oleh direset ke null
        $this->actingAs($admin)->postJson(route('laporan.nilai-pak.justifikasi.buka-kembali'), [
            'nik_svp' => $svp->nik,
            'periode' => $periode,
        ])->assertOk()->assertJson([
            'pesan' => 'berhasil',
            'dibuka' => true,
            'selesai' => false,
            'selesai_info' => null,
        ]);

        $tugas->refresh();
        $this->assertNull($tugas->selesai_at);
        $this->assertNull($tugas->selesai_oleh);

        // Tugas muncul lagi di menu, dashboard, notifikasi, dan bisa disimpan lagi
        $this->assertSame([$periode], $calculator->periodeJustifikasiSvp($svp));
        $this->assertSame(1, $calculator->menungguJustifikasiSvp($svp));
        $this->actingAs($svp)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Justifikasi Nilai PAK');
        $notifKembali = $this->actingAs($svp)->getJson(route('notifikasi'))->assertOk();
        $this->assertNotNull(collect($notifKembali->json('data'))->firstWhere('label', 'Justifikasi Nilai PAK'));

        $this->actingAs($svp)->get(route('justifikasi.index'))
            ->assertOk()
            ->assertDontSee("Justifikasi periode {$periode} sudah dikirim")
            ->assertSee('data-readonly="false"', false);

        $this->actingAs($svp)->postJson(route('justifikasi.simpan'), [
            'periode' => $periode,
            'data' => [
                ['nik' => $bawahan->nik, 'nilai' => 0.20, 'alasan' => 'Revisi setelah dibuka kembali admin'],
            ],
        ])->assertOk()->assertJsonPath('selesai', true);

        $this->assertDatabaseHas('penyesuaian_pak', [
            'nik' => $bawahan->nik,
            'periode' => $periode,
            'nilai' => 0.20,
            'diubah_oleh' => $svp->nik,
        ]);
    }

    public function test_ditolak_untuk_nik_luar_departemen_svp_lain_dan_user_biasa(): void
    {
        $periode = now()->year;
        $admin = User::factory()->create(['akses' => 'admin']);
        $svpProduksi = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'SVP Produksi',
            'departemen' => 'Produksi',
        ]);
        $svpKeuangan = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'SVP Keuangan',
            'departemen' => 'Keuangan',
        ]);
        $atasanNonSvp = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'Manager Produksi',
            'departemen' => 'Produksi',
        ]);
        $userBiasa = User::factory()->create([
            'akses' => 'user',
            'jabatan' => 'Staf Produksi',
            'departemen' => 'Produksi',
        ]);
        $stafKeuangan = User::factory()->create([
            'akses' => 'user',
            'jabatan' => 'Staf Keuangan',
            'departemen' => 'Keuangan',
        ]);
        $vpProduksi = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'VP Produksi',
            'departemen' => 'Produksi',
        ]);
        $pjsVpProduksi = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'Pjs. VP Produksi',
            'departemen' => 'Produksi',
        ]);

        foreach ([$svpProduksi, $svpKeuangan, $userBiasa, $stafKeuangan, $vpProduksi, $pjsVpProduksi] as $u) {
            $this->buatKpiAktif($u, $periode, 85);
        }

        JustifikasiDibuka::create([
            'nik_svp' => $svpProduksi->nik,
            'periode' => $periode,
            'dibuka_oleh' => $admin->nik,
        ]);

        // NIK di luar departemen -> 403
        $this->actingAs($svpProduksi)->postJson(route('justifikasi.simpan'), [
            'periode' => $periode,
            'data' => [
                ['nik' => $stafKeuangan->nik, 'nilai' => 0.10, 'alasan' => 'Coba ubah departemen lain'],
            ],
        ])->assertStatus(403);

        // NIK SVP sendiri -> 403
        $this->actingAs($svpProduksi)->postJson(route('justifikasi.simpan'), [
            'periode' => $periode,
            'data' => [
                ['nik' => $svpProduksi->nik, 'nilai' => 0.10, 'alasan' => 'Coba ubah nilai sendiri'],
            ],
        ])->assertStatus(403);

        // NIK VP & Pjs. VP di departemen sendiri -> 403 (bukan staf, dijustifikasi Direksi)
        foreach ([$vpProduksi, $pjsVpProduksi] as $vp) {
            $this->actingAs($svpProduksi)->postJson(route('justifikasi.simpan'), [
                'periode' => $periode,
                'data' => [
                    ['nik' => $vp->nik, 'nilai' => 0.10, 'alasan' => 'Coba ubah nilai VP departemen'],
                ],
            ])->assertStatus(403);
        }

        // SVP lain yang tidak dibuka tugasnya -> 403
        $this->actingAs($svpKeuangan)->getJson(route('justifikasi.data', ['periode' => $periode]))
            ->assertStatus(403);
        $this->actingAs($svpKeuangan)->postJson(route('justifikasi.simpan'), [
            'periode' => $periode,
            'data' => [
                ['nik' => $stafKeuangan->nik, 'nilai' => 0.10, 'alasan' => 'Belum dibuka admin'],
            ],
        ])->assertStatus(403);

        // Atasan non-SVP -> 403
        $this->actingAs($atasanNonSvp)->get(route('justifikasi.index'))->assertStatus(403);
        $this->actingAs($atasanNonSvp)->getJson(route('justifikasi.data', ['periode' => $periode]))->assertStatus(403);
        $this->actingAs($atasanNonSvp)->postJson(route('justifikasi.simpan'), [
            'periode' => $periode,
            'data' => [
                ['nik' => $userBiasa->nik, 'nilai' => 0.10, 'alasan' => 'Atasan biasa bukan SVP'],
            ],
        ])->assertStatus(403);

        // User biasa (non-atasan) -> 403
        $this->actingAs($userBiasa)->get(route('justifikasi.index'))->assertStatus(403);
        $this->actingAs($userBiasa)->getJson(route('justifikasi.data', ['periode' => $periode]))->assertStatus(403);
        $this->actingAs($userBiasa)->postJson(route('justifikasi.simpan'), [
            'periode' => $periode,
            'data' => [
                ['nik' => $userBiasa->nik, 'nilai' => 0.10, 'alasan' => 'User biasa coba akses'],
            ],
        ])->assertStatus(403);

        $this->assertDatabaseCount('penyesuaian_pak', 0);
        $this->assertDatabaseHas('justifikasi_dibuka', [
            'nik_svp' => $svpProduksi->nik,
            'periode' => $periode,
            'selesai_at' => null,
            'selesai_oleh' => null,
        ]);
    }

    public function test_svp_validasi_nilai_melebihi_batas_dan_alasan_kosong(): void
    {
        $periode = now()->year;
        $admin = User::factory()->create(['akses' => 'admin']);
        $svp = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'SVP Produksi',
            'departemen' => 'Produksi',
        ]);
        $bawahan = User::factory()->create([
            'akses' => 'user',
            'jabatan' => 'Staf Produksi',
            'departemen' => 'Produksi',
        ]);
        $this->buatKpiAktif($bawahan, $periode, 85);

        JustifikasiDibuka::create([
            'nik_svp' => $svp->nik,
            'periode' => $periode,
            'dibuka_oleh' => $admin->nik,
        ]);

        // Nilai > 0.30 ditolak (422)
        $this->actingAs($svp)->postJson(route('justifikasi.simpan'), [
            'periode' => $periode,
            'data' => [
                ['nik' => $bawahan->nik, 'nilai' => 0.35, 'alasan' => 'Alasan cukup panjang'],
            ],
        ])->assertStatus(422)->assertJsonPath('pesan', 'gagal');

        // Alasan kosong saat nilai != 0 ditolak (422)
        $this->actingAs($svp)->postJson(route('justifikasi.simpan'), [
            'periode' => $periode,
            'data' => [
                ['nik' => $bawahan->nik, 'nilai' => 0.15, 'alasan' => ''],
            ],
        ])->assertStatus(422)->assertJsonPath('pesan', 'gagal');

        $this->assertDatabaseCount('penyesuaian_pak', 0);
        $this->assertDatabaseHas('justifikasi_dibuka', [
            'nik_svp' => $svp->nik,
            'periode' => $periode,
            'selesai_at' => null,
            'selesai_oleh' => null,
        ]);
    }
}
