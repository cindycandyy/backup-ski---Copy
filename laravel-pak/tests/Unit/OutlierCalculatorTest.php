<?php

namespace Tests\Unit;

use App\Services\OutlierCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class OutlierCalculatorTest extends TestCase
{
    /** @param array<int, int|float|string|null> $nilai */
    #[DataProvider('kasus')]
    public function test_rata_tanpa_outlier(string $keterangan, array $nilai, float $harapan): void
    {
        $this->assertEqualsWithDelta(
            $harapan,
            (new OutlierCalculator)->rataTanpaOutlier($nilai),
            0.0001,
            $keterangan
        );
    }

    /** @return array<int, array{string, array<int, int|float|string|null>, float}> */
    public static function kasus(): array
    {
        return [
            ['tidak ada penilai', [], 0.0],
            ['semua nilai tidak sah', [-1, null, ''], 0.0],
            ['nilai 0 ikut dihitung', [0, 0, 5], 5 / 3],
            ['n<4 tidak dipangkas', [3, 3, 4], 3.3333333333333335],
            ['n<4 walau ada yang menyimpang', [1, 4], 2.5],
            ['seragam penuh', [3, 3, 3, 3, 3], 3.0],

            // Inti keputusan bisnis: saat penilai bulat sepakat, yang menyimpang dibuang.
            ['4 dari 5 sepakat, 1 menyimpang ke atas', [3, 3, 3, 3, 4], 3.0],
            ['7 dari 8 sepakat, 1 menyimpang ke atas', [3, 3, 3, 3, 3, 3, 3, 4], 3.0],
            ['7 dari 8 sepakat, 1 menyimpang ke bawah', [1, 3, 3, 3, 3, 3, 3, 3], 3.0],
            ['sepakat di nilai tertinggi', [4, 4, 4, 4, 1], 4.0],
            ['sepakat di nilai terendah', [1, 1, 1, 1, 4], 1.0],
            ['semua sepakat 4', [4, 4, 4, 4], 4.0],

            // IQR != 0: 1.5*IQR, tidak ada yang terbuang pada skala 1-4.
            ['tidak sepakat, terbelah dua', [3, 3, 4, 4], 3.5],
            ['tidak sepakat, menyebar', [2, 3, 3, 4], 3.0],
            ['tersebar penuh 1-4', [1, 2, 3, 4], 2.5],

            // Nilai 0 adalah jawaban sah, namun dipangkas sbg outlier saat penilai lain bulat sepakat.
            ['4 dari 5 sepakat, nilai 0 dipangkas sebagai outlier', [3, 3, 3, 3, 0], 3.0],
            ['null dan string kosong dilewati', [null, 3, '', 3, 3, 3], 3.0],
            ['nilai dari kolom DB bertipe string', ['3', '3', '3', '3', '4'], 3.0],
        ];
    }

    public function test_beda_dari_sistem_lama_toleransi_dua(): void
    {
        // filterOutlier.php lama (+-2) mengembalikan 2.75 di sini karena nilai 1
        // masih lolos batas 1..5. Dengan +-0.5 nilai menyimpang itu dibuang.
        $this->assertEqualsWithDelta(
            3.0,
            (new OutlierCalculator)->rataTanpaOutlier([1, 3, 3, 3, 3, 3, 3, 3]),
            0.0001
        );
    }
}
