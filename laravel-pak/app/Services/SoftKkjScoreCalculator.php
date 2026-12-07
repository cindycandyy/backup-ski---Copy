<?php

namespace App\Services;

use App\Models\HasilPenilaianSoftComp;
use App\Models\PenilaiSoftComp;
use App\Models\PenilaianSoftComp;
use App\Models\StandarSoftComp;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Port dari fungsiNilai.php `hitungSoftKKJ()` + prosesNilai.php (agregasi).
 *
 * Beda dari sistem lama: prosesNilai.php lama memindahkan bobot lewat kolom wide
 * (penilai1..penilai10) yang posisinya ditentukan urutan GROUP_CONCAT -- rapuh dan
 * tidak berhubungan dengan slot menilai2 aslinya. Di sini penilaian_detail_soft_comp
 * sudah ternormalisasi (1 baris per penilai per soal), jadi agregasi cukup query
 * langsung tanpa trik pivot posisional.
 */
class SoftKkjScoreCalculator
{
    /**
     * Nilai bobot jawaban tertinggi (skala jawaban 0-5, dikonfirmasi dari data produksi
     * asli -- lihat migrasi skala 4->6 opsi). Std jabatan (StandarSoftComp::STD_MAKS)
     * juga kebetulan 1-5, jadi rasio rerata/std sudah sejajar skala tanpa normalisasi
     * tambahan. SATU titik ubah kalau skala jawaban berubah lagi di masa depan.
     */
    private const MAKS_SKALA = 5;

    // Grade band diskalakan linear dari band lama (kalibrasi utk skala 0-4: 3.6/3.2/2.8,
    // yaitu 90%/80%/70% dari skala) ke skala 0-5 baru, proporsi dipertahankan sama.
    private const MIN_PAK = 4.5;

    private const MIN_B = 4.0;

    private const MIN_C = 3.5;

    public function __construct(private readonly OutlierCalculator $outlier) {}

    /**
     * Agregasi ulang hasil_penilaian_soft_comp utk 1 pegawai+periode. Hanya jalan
     * kalau seluruh penilai yang ditugaskan (penilai_soft_comp) sudah submit final
     * (tersimpan='y') -- port pengecekan `proses` flag di prosesNilai.php lama.
     * Kalau belum lengkap, tidak melakukan apa-apa (biar hasil lama, kalau ada,
     * tidak dihapus sebelum data barunya lengkap).
     */
    public function agregasi(string $nik, int $periode): void
    {
        if (! $this->semuaPenilaiSudahSubmit($nik, $periode)) {
            return;
        }

        $pegawai = User::firstWhere('nik', $nik);
        $standar = StandarSoftComp::berlaku()
            ->where('jabatan_id', $pegawai?->jabatan_id)
            ->get()
            ->keyBy('soal_soft_comp_id');

        if ($standar->isEmpty()) {
            return;
        }

        $bobotPerSoal = PenilaianSoftComp::where('nik', $nik)
            ->where('periode', $periode)
            ->where('tersimpan', 'y')
            ->whereIn('nikpenilai', array_values(array_filter(PenilaiSoftComp::where('nik', $nik)->where('periode', $periode)->first()->only(PenilaiSoftComp::SLOT_KEYS))))
            ->with('detail')
            ->get()
            ->flatMap(fn (PenilaianSoftComp $p) => $p->detail)
            ->groupBy('soal_soft_comp_id');

        $baris = $standar->map(function (StandarSoftComp $s) use ($bobotPerSoal) {
            $nilai = ($bobotPerSoal->get($s->soal_soft_comp_id) ?? collect())->pluck('bobot')->all();
            $rerataSoal = $this->outlier->rataTanpaOutlier($nilai);
            $kkjSoal = $s->std > 0 ? min((float) self::MAKS_SKALA, ($rerataSoal / $s->std) * self::MAKS_SKALA) : 0.0;

            return [
                'soal_soft_comp_id' => $s->soal_soft_comp_id,
                'rerata_soal' => round($rerataSoal, 2),
                'kkj_soal' => round($kkjSoal, 2),
                'std' => $s->std,
            ];
        })->values();

        DB::transaction(function () use ($nik, $periode, $baris) {
            HasilPenilaianSoftComp::where('nik', $nik)->where('periode', $periode)->delete();

            $baris->each(fn (array $row) => HasilPenilaianSoftComp::create([
                'nik' => $nik,
                'periode' => $periode,
                ...$row,
            ]));
        });
    }

    /**
     * Nilai akhir 1 pegawai utk 1 periode -- rata-rata SIMPEL (tanpa outlier trimming
     * lagi di level ini) lintas soal dari hasil_penilaian_soft_comp.
     *
     * @return array{rata_total: float, nilai_kkj: float, grade: string, pak_20: float}|null null kalau belum ada hasil
     */
    public function nilaiAkhir(string $nik, int $periode): ?array
    {
        $rows = HasilPenilaianSoftComp::where('nik', $nik)->where('periode', $periode)->get();

        return $this->hitungDariRows($rows);
    }

    /**
     * Sama seperti nilaiAkhir(), tapi utk BANYAK NIK sekaligus dgn 1 query -- dipakai laporan
     * rekap semua pegawai (HasilPenilaianSoftCompController::rows()) supaya tidak query per NIK.
     *
     * @param  iterable<string>  $nikList
     * @return array<string, array{rata_total: float, nilai_kkj: float, grade: string, pak_20: float}>
     */
    public function nilaiAkhirBatch(iterable $nikList, int $periode): array
    {
        $rowsByNik = HasilPenilaianSoftComp::whereIn('nik', $nikList)->where('periode', $periode)->get()->groupBy('nik');

        return $rowsByNik->map(fn ($rows) => $this->hitungDariRows($rows))->filter()->all();
    }

    /**
     * @param  \Illuminate\Support\Collection<int, HasilPenilaianSoftComp>  $rows
     * @return array{rata_total: float, nilai_kkj: float, grade: string, pak_20: float}|null
     */
    private function hitungDariRows($rows): ?array
    {
        if ($rows->isEmpty()) {
            return null;
        }

        $rataTotal = $rows->avg('rerata_soal');
        $nilaiKkj = $rows->avg('kkj_soal');

        return [
            'rata_total' => round($rataTotal, 2),
            'nilai_kkj' => round($nilaiKkj, 2),
            'grade' => $this->grade($nilaiKkj),
            'pak_20' => round($nilaiKkj / self::MAKS_SKALA * 4 * 0.2, 2),
        ];
    }

    private function grade(float $nilaiKkj): string
    {
        return match (true) {
            $nilaiKkj > self::MIN_PAK => 'A',
            $nilaiKkj > self::MIN_B => 'B',
            $nilaiKkj > self::MIN_C => 'C',
            default => 'D',
        };
    }

    private function semuaPenilaiSudahSubmit(string $nik, int $periode): bool
    {
        $assignment = PenilaiSoftComp::where('nik', $nik)->where('periode', $periode)->first();

        if (! $assignment) {
            return false;
        }

        $ditugaskan = collect(PenilaiSoftComp::SLOT_KEYS)
            ->map(fn (string $key) => $assignment->{$key})
            ->filter()
            ->unique()
            ->values();

        if ($ditugaskan->isEmpty()) {
            return false;
        }

        $sudahSubmit = PenilaianSoftComp::where('nik', $nik)
            ->where('periode', $periode)
            ->where('tersimpan', 'y')
            ->whereIn('nikpenilai', $ditugaskan)
            ->count();

        return $sudahSubmit === $ditugaskan->count();
    }
}
