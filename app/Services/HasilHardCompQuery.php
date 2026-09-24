<?php

namespace App\Services;

use App\Models\SesiUjianHard;
use App\Models\TipeHardComp;
use App\Models\User;
use App\Support\PegawaiLookup;
use Illuminate\Support\Collection;

/**
 * Perhitungan nilai Hard Competency. Port dari detailNilai_hard.php.
 *
 * Rumus dipertahankan apa adanya dari sistem lama (detailNilai_hard.php:8):
 *     nilai_kkj = if(SUM(nilai)/100*4 > 4, 4, SUM(nilai)/100*4)
 * yaitu skor mentah diskalakan ke rentang 0-4, lalu dibatasi maksimal 4.
 * Nilai akhir pegawai = rata-rata nilai_kkj seluruh set soal yang dikerjakan.
 *
 * BEDA dengan Soft Competency: Hard TIDAK memakai aturan outlier +-2 sama sekali
 * (tidak ada satu pun file Hard di sistem lama yang memanggilnya), jadi modul ini
 * tidak menunggu konfirmasi rumus dari tim SDM.
 */
class HasilHardCompQuery
{
    /**
     * Skor mentah maksimal satu set soal. Sistem lama mematok 100
     * (20 soal x 5 poin), dipakai sebagai pembagi saat menskalakan ke 0-4.
     */
    private const SKOR_MAKSIMAL = 100;

    /** Batas atas nilai KKJ setelah penskalaan. */
    private const NILAI_MAKSIMAL = 4;

    /**
     * Bobot Hard Competency terhadap nilai PAK akhir.
     * Sistem lama tidak konsisten: 20% di satu file, 10% di file lain. Dipakai 10%
     * mengikuti hasilPAK.php yang benar-benar menghitung nilai akhir.
     */
    public const BOBOT_PAK = 0.1;

    /**
     * Skala nilai mentah satu set soal menjadi nilai KKJ 0-4.
     */
    public function nilaiKkj(float $skorMentah): float
    {
        $skala = $skorMentah / self::SKOR_MAKSIMAL * self::NILAI_MAKSIMAL;

        return round(min(self::NILAI_MAKSIMAL, $skala), 2);
    }

    /**
     * Kategori huruf dari nilai KKJ.
     *
     * PERBAIKAN dari sistem lama: detailNilai_hard.php:20 memakai
     * `switch($pak){ case ($pak > 3.6 && $pak <= 4): ... }`. PHP membandingkan
     * string $pak dengan hasil boolean tiap case, sehingga case pertama selalu
     * cocok dan SEMUA baris tampil sebagai "A". Di sini dipakai match(true).
     *
     * @return array{huruf: string, label: string, warna: string}
     */
    public function kategori(float $nilaiKkj): array
    {
        return match (true) {
            $nilaiKkj > 3.6 => ['huruf' => 'A', 'label' => 'Sangat Baik', 'warna' => 'success'],
            $nilaiKkj > 3.2 => ['huruf' => 'B', 'label' => 'Baik', 'warna' => 'primary'],
            $nilaiKkj > 2.8 => ['huruf' => 'C', 'label' => 'Sedang', 'warna' => 'warning'],
            default => ['huruf' => 'D', 'label' => 'Kurang', 'warna' => 'danger'],
        };
    }

    /**
     * Rekap nilai seluruh pegawai yang sudah menyimpan hasil ujian pada satu periode.
     *
     * @return Collection<int, array{nik: string, nama: string, jabatan: string, departemen: string, jml_set: int, total_nilai: float, nilai_kkj: float, pak: float, kategori: array{huruf: string, label: string, warna: string}}>
     */
    public function rekapPerPegawai(int $periode, ?string $departemen = null): Collection
    {
        $perSesi = $this->skorPerSesi($periode);
        $pegawaiByNik = PegawaiLookup::byNik($perSesi->pluck('nik')->unique());

        return $perSesi->groupBy('nik')
            ->map(function (Collection $rows, string $nik) use ($pegawaiByNik) {
                $pegawai = $pegawaiByNik->get($nik);
                $nilaiKkj = round($rows->avg('nilai_kkj'), 2);

                return [
                    'nik' => $nik,
                    'nama' => $pegawai->nama ?? '-',
                    'jabatan' => $pegawai->jabatan ?? '-',
                    'departemen' => $pegawai->departemen ?? '-',
                    'jml_set' => $rows->count(),
                    'total_nilai' => round($rows->sum('total_nilai'), 2),
                    'nilai_kkj' => $nilaiKkj,
                    'pak' => round($nilaiKkj * self::BOBOT_PAK, 2),
                    'kategori' => $this->kategori($nilaiKkj),
                ];
            })
            ->when($departemen, fn (Collection $c) => $c->filter(fn ($r) => $r['departemen'] === $departemen))
            ->sortBy('nama')
            ->values();
    }

    /**
     * Rincian nilai per set soal untuk 1 pegawai (drill-down).
     *
     * @return array{items: Collection<int, array{tipe: string, total_nilai: float, nilai_kkj: float, kategori: array{huruf: string, label: string, warna: string}}>, nilai_kkj: float, pak: float, kategori: array{huruf: string, label: string, warna: string}}
     */
    public function detailPerTipe(string $nik, int $periode): array
    {
        $items = $this->skorPerSesi($periode, $nik)
            ->map(fn (array $r) => [
                'tipe' => $r['tipe'],
                'total_nilai' => $r['total_nilai'],
                'nilai_kkj' => $r['nilai_kkj'],
                'kategori' => $this->kategori($r['nilai_kkj']),
            ])
            ->values();

        $nilaiKkj = $items->count() > 0 ? round($items->avg('nilai_kkj'), 2) : 0.0;

        return [
            'items' => $items,
            'nilai_kkj' => $nilaiKkj,
            'pak' => round($nilaiKkj * self::BOBOT_PAK, 2),
            'kategori' => $this->kategori($nilaiKkj),
        ];
    }

    /**
     * Skor mentah + nilai KKJ tiap sesi ujian yang sudah disimpan.
     * Hanya sesi berstatus `disimpan` yang dihitung -- sesi yang masih `proses`
     * jawabannya belum final.
     *
     * @return Collection<int, array{nik: string, tipe: string, total_nilai: float, nilai_kkj: float}>
     */
    private function skorPerSesi(int $periode, ?string $nik = null): Collection
    {
        return SesiUjianHard::query()
            ->with('tipe')
            ->where('sesi_ujian_hard.periode', $periode)
            ->where('sesi_ujian_hard.status', 'disimpan')
            ->when($nik, fn ($q) => $q->where('sesi_ujian_hard.nik', $nik))
            ->leftJoin('jawaban_sesi_hard', 'jawaban_sesi_hard.sesi_ujian_hard_id', '=', 'sesi_ujian_hard.id')
            ->groupBy('sesi_ujian_hard.id')
            ->selectRaw('sesi_ujian_hard.*, COALESCE(SUM(jawaban_sesi_hard.nilai), 0) as total_nilai')
            ->get()
            ->map(fn (SesiUjianHard $s) => [
                'nik' => $s->nik,
                'tipe' => $s->tipe->nama ?? '-',
                'total_nilai' => (float) $s->total_nilai,
                'nilai_kkj' => $this->nilaiKkj((float) $s->total_nilai),
            ]);
    }

    /**
     * Status pengerjaan tiap pegawai per set soal, termasuk yang belum mengerjakan.
     * Port penilaian_adminHard.php -- TAPI diperbaiki: file lama membaca tabel Soft
     * Competency (menilai2/penilaian2) dan sama sekali tidak menyentuh tabel Hard,
     * jadi angka yang ditampilkannya selama ini salah.
     *
     * @return Collection<int, array{nik: string, nama: string, departemen: string, tipe: string, status: string, total_nilai: ?float, nilai_kkj: ?float}>
     */
    public function statusPengerjaan(int $periode, ?string $departemen = null): Collection
    {
        $pegawai = User::query()
            ->whereNotNull('nik')
            ->when($departemen, fn ($q) => $q->where('departemen', $departemen))
            ->orderBy('nama')
            ->get();

        $tipeList = TipeHardComp::orderBy('urutan')->get();

        $sesi = SesiUjianHard::query()
            ->where('sesi_ujian_hard.periode', $periode)
            ->leftJoin('jawaban_sesi_hard', 'jawaban_sesi_hard.sesi_ujian_hard_id', '=', 'sesi_ujian_hard.id')
            ->groupBy('sesi_ujian_hard.id')
            ->selectRaw('sesi_ujian_hard.*, COALESCE(SUM(jawaban_sesi_hard.nilai), 0) as total_nilai, COUNT(jawaban_sesi_hard.id) as jml_dijawab')
            ->get()
            ->keyBy(fn (SesiUjianHard $s) => $s->nik.'|'.$s->tipe_hard_comp_id);

        $hasil = collect();

        foreach ($pegawai as $user) {
            foreach ($tipeList as $tipe) {
                $s = $sesi->get($user->nik.'|'.$tipe->id);

                $hasil->push([
                    'nik' => $user->nik,
                    'nama' => $user->nama ?? '-',
                    'departemen' => $user->departemen ?? '-',
                    'tipe' => $tipe->nama,
                    'status' => $s === null ? 'belum' : $s->status,
                    'jml_dijawab' => $s?->jml_dijawab ?? 0,
                    'total_nilai' => $s && $s->status === 'disimpan' ? (float) $s->total_nilai : null,
                    'nilai_kkj' => $s && $s->status === 'disimpan' ? $this->nilaiKkj((float) $s->total_nilai) : null,
                ]);
            }
        }

        return $hasil;
    }
}
