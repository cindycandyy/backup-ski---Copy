<?php

namespace Tests\Unit;

use App\Exports\LaporanNilaiPakExport;
use App\Services\NilaiPakCalculator;
use PHPUnit\Framework\TestCase;

class NilaiPakJustifikasiTest extends TestCase
{
    private function baris(
        string $jabatan,
        string $dep,
        ?float $pak,
        string $huruf = 'A',
        bool $data = true,
        ?float $nilaiAkhir = null,
        ?string $hurufAkhir = null,
        float $penyesuaian = 0.0,
    ): array {
        $akhir = $pak === null ? null : ($nilaiAkhir ?? $pak);
        $hAkhir = $hurufAkhir ?? $huruf;

        return [
            'nik' => 'X', 'nama' => 'N', 'jabatan' => $jabatan, 'departemen' => $dep,
            'kpi_persen' => $data ? 90.0 : null, 'kpi_kontribusi' => 1.0, 'soft_nilai_kkj' => null, 'soft_kontribusi' => 0.0,
            'hard_nilai_kkj' => null, 'hard_kontribusi' => 0.0, 'nilai_pak' => $pak,
            'kategori' => ['huruf' => $huruf, 'label' => $huruf, 'warna' => 'success'],
            'penyesuaian' => $penyesuaian,
            'alasan_penyesuaian' => null,
            'nilai_akhir' => $akhir,
            'kategori_akhir' => ['huruf' => $hAkhir, 'label' => $hAkhir, 'warna' => 'success'],
        ];
    }

    private function justifikasi(array $baris): array
    {
        return NilaiPakCalculator::tambahJustifikasi(collect($baris))->pluck('justifikasi')->all();
    }

    public function test_sebaran_lengkap_dan_tidak_lengkap(): void
    {
        $lengkap = $this->justifikasi([
            $this->baris('SVP Produksi', 'Produksi', 3.0, 'C'),
            $this->baris('Staf', 'Produksi', 3.8, 'A'), $this->baris('Staf', 'Produksi', 3.4, 'B'),
            $this->baris('Staf', 'Produksi', 3.0, 'C'), $this->baris('Staf', 'Produksi', 2.0, 'D'),
        ]);
        $this->assertSame(['Lengkap (A:1, B:1, C:1, D:1)', '-', '-', '-', '-'], $lengkap);

        $kurang = $this->justifikasi([
            $this->baris('SVP Produksi', 'Produksi', 3.0, 'C'),
            $this->baris('Staf', 'Produksi', 3.8, 'A'), $this->baris('Staf', 'Produksi', 3.9, 'A'),
        ]);
        $this->assertSame('Belum lengkap: tidak ada B, C, D (A:2, B:0, C:0, D:0)', $kurang[0]);
    }

    public function test_svp_belum_final_dan_tanpa_data_tidak_dihitung(): void
    {
        $hasil = $this->justifikasi([
            $this->baris('Pjs. SVP Riset', 'Riset', 3.0, 'C'),
            $this->baris('Staf', 'Riset', null, '-'),
            $this->baris('Staf', 'Riset', 0.0, 'D', false),
        ]);
        $this->assertSame('Belum ada nilai final', $hasil[0]);
    }

    public function test_vp_dan_pjs_vp_tidak_masuk_sebaran_svp_sedangkan_avp_tetap_masuk(): void
    {
        $hasil = $this->justifikasi([
            $this->baris('SVP Produksi', 'Produksi', 3.0, 'C'),
            $this->baris('VP Produksi', 'Produksi', 3.8, 'A'),
            $this->baris('Pjs. VP Produksi', 'Produksi', 3.4, 'B'),
            $this->baris('AVP Produksi', 'Produksi', 3.0, 'C'),
            $this->baris('Staf Produksi', 'Produksi', 2.0, 'D'),
        ]);
        $this->assertSame('Belum lengkap: tidak ada A, B (A:0, B:0, C:1, D:1)', $hasil[0]);
        $this->assertSame('-', $hasil[1]);
        $this->assertSame('-', $hasil[2]);
        $this->assertSame('-', $hasil[3]);
    }

    public function test_justifikasi_dihitung_dari_nilai_akhir_dan_kategori_akhir(): void
    {
        // Nilai asli tidak punya D (hanya A, B, C, C), namun setelah penyesuaian satu C turun ke D -> lengkap.
        $hasil = $this->justifikasi([
            $this->baris('SVP Produksi', 'Produksi', 3.0, 'C'),
            $this->baris('Staf', 'Produksi', 3.8, 'A'),
            $this->baris('Staf', 'Produksi', 3.4, 'B'),
            $this->baris('Staf', 'Produksi', 3.0, 'C'),
            $this->baris('Staf', 'Produksi', 2.9, 'C', true, 2.7, 'D', -0.20),
        ]);
        $this->assertSame('Lengkap (A:1, B:1, C:1, D:1)', $hasil[0]);
    }

    public function test_kolom_justifikasi_ikut_di_excel(): void
    {
        $data = NilaiPakCalculator::tambahJustifikasi(collect([
            $this->baris('SVP Produksi', 'Produksi', 3.0, 'C'),
            $this->baris('Staf', 'Produksi', 3.5, 'B', true, 3.7, 'A', 0.20),
        ]));
        $export = new LaporanNilaiPakExport($data);

        $headings = $export->headings();
        $this->assertContains('Penyesuaian', $headings);
        $this->assertContains('Nilai Akhir', $headings);
        $this->assertContains('Justifikasi', $headings);
        $this->assertSame(count($headings), count($export->map($data[0])));
        $this->assertSame('Belum lengkap: tidak ada B, C, D (A:1, B:0, C:0, D:0)', $export->map($data[0])[13]);
        $this->assertSame(0.2, $export->map($data[1])[11]);
        $this->assertSame(3.7, $export->map($data[1])[12]);
        $this->assertSame('A (A)', $export->map($data[1])[14]);
    }
}
