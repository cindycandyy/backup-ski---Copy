<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KpiIndividu;
use App\Models\KpiPunishmentReward;
use App\Models\Setting;
use App\Services\KpiScoreCalculator;
use App\Support\PegawaiLookup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Punishment/Reward KPI -- admin bisa mengurangi/menambah pencapaian KPI akhir karyawan
 * (per poin persen, bukan perkalian) untuk 1 periode, berlaku ke 1 karyawan atau semua
 * karyawan. Satu record aktif per karyawan(/semua)+periode -- pemberian baru MENIMPA yang
 * lama (bukan menumpuk), lihat unique index di migration. Diterapkan di
 * KpiScoreCalculator::hitungTotalKaryawan(). UI-nya tab "Punishment/Reward" di halaman
 * Laporan KPI Individu (resources/views/laporan/kpi-individu/index.blade.php), bukan
 * halaman tersendiri.
 */
class KpiPunishmentRewardController extends Controller
{
    /**
     * Daftar tetap 7 indikator KPI Wajib (urutan kolom D..J pada template Excel)
     * beserta jenis efeknya: punishment, reward, atau keduanya (both).
     *
     * @var array<string, 'punishment'|'reward'|'both'>
     */
    public const INDIKATOR_WAJIB = [
        'Zero Indisipliner' => 'punishment',
        'Zero Accident' => 'punishment',
        'Compliance Commitment' => 'punishment',
        'Learning Effectiveness' => 'reward',
        'Corporate Innovation Contribution' => 'reward',
        'Performance Management Compliance' => 'both',
        'Risk Management Compliance' => 'both',
    ];

    /** Poin standar tiap indikator (baris 4 template; admin boleh mengubahnya di Excel, 0-10). */
    public const POIN_STANDAR = [
        'Zero Indisipliner' => 2,
        'Zero Accident' => 1,
        'Compliance Commitment' => 1,
        'Learning Effectiveness' => 3,
        'Corporate Innovation Contribution' => 2,
        'Performance Management Compliance' => 3,
        'Risk Management Compliance' => 2,
    ];

    private const BATAS_POIN = 10;

    public function __construct(private readonly KpiScoreCalculator $calculator) {}

    public function data(Request $request): JsonResponse
    {
        $periode = (int) $request->query('periode', Setting::get('periode_aktif', (string) now()->year));

        $data = $this->calculator->rekapSemuaKaryawan($periode)->map(function (array $r) {
            $pr = $r['punishment_reward'];

            return [
                'nik' => $r['nik'],
                'nama' => $r['nama'],
                'jabatan' => $r['jabatan'],
                'departemen' => $r['departemen'],
                'total_bobot' => $r['total_bobot'],
                'total_pencapaian' => $r['total_pencapaian'],
                'tipe' => $pr?->tipe,
                'persen' => $pr?->persen,
                'alasan' => $pr?->alasan,
                'berlaku_semua' => $pr?->karyawan_id === null && $pr !== null,
            ];
        });

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'periode' => ['required', 'digits:4'],
            'nik' => ['nullable', 'string', 'max:20', 'exists:users,nik'],
            'tipe' => ['required', 'in:punishment,reward'],
            'persen' => ['required', 'integer', 'min:1', 'max:100'],
            'alasan' => ['nullable', 'string', 'max:1000'],
        ]);

        $pr = KpiPunishmentReward::updateOrCreate(
            ['karyawan_id' => $validated['nik'] ?? null, 'periode' => $validated['periode']],
            [
                'tipe' => $validated['tipe'],
                'persen' => $validated['persen'],
                'alasan' => $validated['alasan'] ?? null,
                'diberikan_oleh' => $request->user()->nik,
            ]
        );

        return response()->json(['pesan' => 'berhasil', 'id' => $pr->id]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'periode' => ['required', 'digits:4'],
            'nik' => ['nullable', 'string', 'max:20'],
        ]);

        KpiPunishmentReward::where('periode', $validated['periode'])
            ->where('karyawan_id', $validated['nik'] ?? null)
            ->delete();

        return response()->json(['pesan' => 'berhasil']);
    }

    /** Unduh template Excel penilaian KPI Wajib berisi daftar karyawan ber-KPI aktif pada periode terpilih. */
    public function template(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'periode' => ['nullable', 'digits:4'],
        ]);

        $periode = (int) ($validated['periode'] ?? Setting::get('periode_aktif', (string) now()->year));
        $karyawanList = $this->daftarKaryawanPeriode($periode);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Penilaian');

        $sheet->setCellValue('A1', 'Penilaian KPI Wajib');
        $sheet->setCellValueExplicit('B1', $periode, DataType::TYPE_NUMERIC);

        $sheet->setCellValue('A2', 'NIK');
        $sheet->setCellValue('B2', 'Nama');
        $sheet->setCellValue('C2', 'Departemen');
        $sheet->setCellValue('A3', 'Jenis');
        $sheet->setCellValue('A4', 'Poin (%)');

        $labelJenis = [
            'punishment' => 'Punishment',
            'reward' => 'Reward',
            'both' => 'Reward/Punishment',
        ];

        $indeksIndikator = 0;
        foreach (self::INDIKATOR_WAJIB as $namaIndikator => $jenis) {
            $kolom = chr(ord('D') + $indeksIndikator);
            $sheet->setCellValue("{$kolom}2", $namaIndikator);
            $sheet->setCellValue("{$kolom}3", $labelJenis[$jenis]);
            $sheet->setCellValueExplicit("{$kolom}4", self::POIN_STANDAR[$namaIndikator], DataType::TYPE_NUMERIC);
            $indeksIndikator++;
        }

        $validasiPilihan = new DataValidation();
        $validasiPilihan->setType(DataValidation::TYPE_LIST);
        $validasiPilihan->setErrorStyle(DataValidation::STYLE_STOP);
        $validasiPilihan->setAllowBlank(true);
        $validasiPilihan->setShowDropDown(true);
        $validasiPilihan->setShowErrorMessage(true);
        $validasiPilihan->setErrorTitle('Isian Tidak Valid');
        $validasiPilihan->setError('Isi hanya dengan "Ya", "Tidak", atau kosongkan sel.');
        $validasiPilihan->setFormula1('"Ya,Tidak"');

        $baris = 5;
        $jumlahIndikator = count(self::INDIKATOR_WAJIB);
        foreach ($karyawanList as $karyawan) {
            $sheet->setCellValueExplicit("A{$baris}", $karyawan['nik'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("B{$baris}", $karyawan['nama'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C{$baris}", $karyawan['departemen'], DataType::TYPE_STRING);

            for ($i = 0; $i < $jumlahIndikator; $i++) {
                $kolom = chr(ord('D') + $i);
                $sheet->setDataValidation("{$kolom}{$baris}", clone $validasiPilihan);
            }
            $baris++;
        }

        $sheet->freezePane('D5');
        $sheet->getStyle('A1:B1')->getFont()->setBold(true);
        $sheet->getStyle('A2:J2')->getFont()->setBold(true);
        $sheet->getStyle('A3:A4')->getFont()->setBold(true);
        $sheet->getStyle('A2:J4')->getAlignment()
            ->setWrapText(true)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('D2:J4')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A2:J4')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setARGB('FFF1F5F9');

        $sheet->getColumnDimension('A')->setWidth(16);
        $sheet->getColumnDimension('B')->setWidth(28);
        $sheet->getColumnDimension('C')->setWidth(22);
        for ($i = 0; $i < $jumlahIndikator; $i++) {
            $sheet->getColumnDimension(chr(ord('D') + $i))->setWidth(20);
        }

        $this->isiSheetPetunjuk($spreadsheet->createSheet());

        // getStyle() pada sheet Petunjuk memindahkan active sheet, jadi kembalikan ke Penilaian.
        $spreadsheet->setActiveSheetIndex(0);
        $sheet->setSelectedCell('D5');

        return response()->streamDownload(function () use ($spreadsheet) {
            (new XlsxWriter($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, "template-kpi-wajib-{$periode}.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /** Pratinjau (terapkan=0) atau simpan (terapkan=1) penilaian KPI Wajib dari file Excel. */
    public function import(Request $request): JsonResponse
    {
        if (is_string($request->input('terapkan'))) {
            $nilaiTerapkan = strtolower(trim($request->input('terapkan')));
            if ($nilaiTerapkan === 'true') {
                $request->merge(['terapkan' => true]);
            } elseif ($nilaiTerapkan === 'false') {
                $request->merge(['terapkan' => false]);
            }
        }

        $validated = $request->validate([
            'file' => ['required', 'file', 'extensions:xlsx', 'mimes:xlsx,zip', 'max:2048'],
            'periode' => ['required', 'digits:4'],
            'terapkan' => ['nullable', 'boolean'],
        ]);

        $periode = (int) $validated['periode'];
        $terapkan = $request->boolean('terapkan');

        try {
            $reader = new XlsxReader();
            $lokasiFile = $request->file('file')->getRealPath();
            if (! $lokasiFile || ! $reader->canRead($lokasiFile)) {
                return $this->tolakImpor('File Excel tidak dapat dibaca. Pastikan file berformat .xlsx yang valid.');
            }
            $spreadsheet = $reader->load($lokasiFile);
        } catch (\Throwable) {
            return $this->tolakImpor('File Excel tidak dapat dibaca. Pastikan file berformat .xlsx yang valid.');
        }

        $sheet = $spreadsheet->getSheetByName('Penilaian');
        if ($sheet === null) {
            $spreadsheet->disconnectWorksheets();

            return $this->tolakImpor('Sheet "Penilaian" tidak ditemukan pada file Excel.');
        }

        $nilaiB1 = $this->bacaSel($sheet, 'B1');
        $periodeB1 = $this->parseBilanganBulat($nilaiB1);
        if ($periodeB1 === null || $periodeB1 !== $periode) {
            $teksB1 = $this->formatTeksSel($nilaiB1);
            $labelB1 = $teksB1 !== '' ? $teksB1 : 'kosong';
            $spreadsheet->disconnectWorksheets();

            return $this->tolakImpor("Periode pada sel B1 ({$labelB1}) tidak sesuai dengan periode yang dipilih ({$periode}).");
        }

        $indikatorNama = array_keys(self::INDIKATOR_WAJIB);
        $indikatorJenis = array_values(self::INDIKATOR_WAJIB);
        $headerWajib = array_merge(['NIK', 'Nama', 'Departemen'], $indikatorNama);

        foreach ($headerWajib as $idx => $judulDiharapkan) {
            $kolom = chr(ord('A') + $idx);
            $judulAktual = trim((string) ($this->bacaSel($sheet, "{$kolom}2") ?? ''));
            if ($judulAktual !== $judulDiharapkan) {
                $spreadsheet->disconnectWorksheets();

                return $this->tolakImpor("Header baris 2 pada kolom {$kolom} tidak sesuai template (harus \"{$judulDiharapkan}\").");
            }
        }

        $poinIndikator = [];
        foreach ($indikatorNama as $i => $namaIndikator) {
            $kolom = chr(ord('D') + $i);
            $poin = $this->parseBilanganBulat($this->bacaSel($sheet, "{$kolom}4"));
            if ($poin === null || $poin < 0 || $poin > self::BATAS_POIN) {
                $spreadsheet->disconnectWorksheets();

                return $this->tolakImpor("Baris 4 kolom {$kolom} ({$namaIndikator}): poin harus berupa bilangan bulat 0 sampai 10.");
            }
            $poinIndikator[$i] = $poin;
        }

        $karyawanByNik = $this->daftarKaryawanPeriode($periode)->keyBy('nik');
        $nikPunyaRecordSendiri = KpiPunishmentReward::where('periode', $periode)
            ->whereNotNull('karyawan_id')
            ->pluck('karyawan_id')
            ->flip()
            ->all();

        $ringkasan = [
            'reward' => 0,
            'punishment' => 0,
            'normal' => 0,
            'dilewati' => 0,
        ];
        $data = [];
        $errors = [];
        $nikTerbaca = [];

        $jumlahIndikator = count($indikatorNama);
        $barisTerakhir = $sheet->getHighestRow();

        for ($baris = 5; $baris <= $barisTerakhir; $baris++) {
            $nik = $this->formatTeksSel($this->bacaSel($sheet, "A{$baris}"));

            $nilaiIndikator = [];
            $semuaKosong = true;
            for ($i = 0; $i < $jumlahIndikator; $i++) {
                $kolom = chr(ord('D') + $i);
                $teksSel = $this->formatTeksSel($this->bacaSel($sheet, "{$kolom}{$baris}"));
                $nilaiIndikator[$i] = $teksSel;
                if ($teksSel !== '') {
                    $semuaKosong = false;
                }
            }

            if ($nik === '' && $semuaKosong) {
                continue;
            }

            if ($nik === '') {
                $errors[] = "Baris {$baris}: NIK kosong tetapi terdapat isian penilaian.";
                continue;
            }

            if (! $karyawanByNik->has($nik)) {
                $errors[] = "Baris {$baris}: NIK \"{$nik}\" tidak ditemukan dalam daftar karyawan aktif KPI periode {$periode}.";
                continue;
            }

            if (isset($nikTerbaca[$nik])) {
                $errors[] = "Baris {$baris}: NIK \"{$nik}\" duplikat (sudah muncul pada baris {$nikTerbaca[$nik]}).";
                continue;
            }
            $nikTerbaca[$nik] = $baris;

            if ($semuaKosong) {
                $ringkasan['dilewati']++;
                continue;
            }

            $barisValid = true;
            $totalPoin = 0;
            $bagianRincian = [];

            foreach ($indikatorNama as $i => $namaIndikator) {
                $isi = $nilaiIndikator[$i];
                if ($isi === '') {
                    continue;
                }

                $kolom = chr(ord('D') + $i);
                $isiNormal = strtolower($isi);
                if ($isiNormal !== 'ya' && $isiNormal !== 'tidak') {
                    $errors[] = "Baris {$baris} kolom {$kolom} ({$namaIndikator}): nilai \"{$isi}\" tidak valid (isi Ya, Tidak, atau kosongkan).";
                    $barisValid = false;
                    continue;
                }

                $ya = $isiNormal === 'ya';
                $poin = $poinIndikator[$i];
                $efek = match ($indikatorJenis[$i]) {
                    'punishment' => $ya ? 0 : -$poin,
                    'reward' => $ya ? $poin : 0,
                    'both' => $ya ? $poin : -$poin,
                };

                $totalPoin += $efek;
                if ($efek !== 0) {
                    $tanda = $efek > 0 ? "+{$efek}" : (string) $efek;
                    $bagianRincian[] = "{$namaIndikator} {$tanda}";
                }
            }

            if (! $barisValid) {
                continue;
            }

            $net = max(-self::BATAS_POIN, min(self::BATAS_POIN, $totalPoin));
            if ($net > 0) {
                $tipe = 'reward';
                $persen = $net;
                $ringkasan['reward']++;
            } elseif ($net < 0) {
                $tipe = 'punishment';
                $persen = abs($net);
                $ringkasan['punishment']++;
            } else {
                $tipe = 'normal';
                $persen = 0;
                $ringkasan['normal']++;
            }

            $rincian = count($bagianRincian) > 0 ? implode(', ', $bagianRincian) : '-';
            if (! $terapkan && $tipe === 'normal' && isset($nikPunyaRecordSendiri[$nik])) {
                $rincian .= ' (data lama akan dihapus)';
            }

            $pegawai = $karyawanByNik->get($nik);
            $data[] = [
                'nik' => $nik,
                'nama' => $pegawai['nama'],
                'departemen' => $pegawai['departemen'],
                'rincian' => $rincian,
                'tipe' => $tipe,
                'persen' => $persen,
            ];
        }

        $spreadsheet->disconnectWorksheets();

        if ($terapkan) {
            if (! empty($errors)) {
                return response()->json([
                    'pesan' => 'gagal',
                    'error' => 'Terdapat kesalahan pada data Excel. Perbaiki terlebih dahulu sebelum menerapkan.',
                    'ringkasan' => $ringkasan,
                    'data' => $data,
                    'errors' => $errors,
                ], 422);
            }

            $diberikanOleh = $request->user()->nik;
            DB::transaction(function () use ($data, $periode, $diberikanOleh) {
                foreach ($data as $barisData) {
                    if ($barisData['tipe'] === 'normal') {
                        KpiPunishmentReward::where('periode', $periode)
                            ->whereNotNull('karyawan_id')
                            ->where('karyawan_id', $barisData['nik'])
                            ->delete();
                        continue;
                    }

                    KpiPunishmentReward::updateOrCreate(
                        [
                            'karyawan_id' => $barisData['nik'],
                            'periode' => $periode,
                        ],
                        [
                            'tipe' => $barisData['tipe'],
                            'persen' => $barisData['persen'],
                            'alasan' => 'KPI Wajib: '.$barisData['rincian'],
                            'diberikan_oleh' => $diberikanOleh,
                        ]
                    );
                }
            });
        }

        return response()->json([
            'pesan' => 'berhasil',
            'ringkasan' => $ringkasan,
            'data' => $data,
            'errors' => $errors,
        ]);
    }

    /**
     * Daftar karyawan yang memiliki KPI aktif pada satu periode (sumber query sama dengan
     * KpiScoreCalculator::rekapSemuaKaryawan(), hanya mengambil nik/nama/departemen).
     *
     * @return Collection<int, array{nik: string, nama: string, departemen: string}>
     */
    private function daftarKaryawanPeriode(int $periode): Collection
    {
        $nikList = KpiIndividu::where('periode', $periode)->aktif()->distinct()->pluck('karyawan_id');
        $pegawaiByNik = PegawaiLookup::byNik($nikList);

        return $nikList
            ->map(function (string $nik) use ($pegawaiByNik) {
                $pegawai = $pegawaiByNik->get($nik);

                return [
                    'nik' => (string) $nik,
                    'nama' => (string) ($pegawai->nama ?? '-'),
                    'departemen' => (string) ($pegawai->departemen ?? '-'),
                ];
            })
            ->sortBy('nama')
            ->values();
    }

    /** Isi sheet ke-2 ("Petunjuk") dengan panduan singkat, tabel aturan poin, dan contoh perhitungan. */
    private function isiSheetPetunjuk(Worksheet $petunjuk): void
    {
        $petunjuk->setTitle('Petunjuk');
        $petunjuk->setCellValue('A1', 'Petunjuk Pengisian Penilaian KPI Wajib');

        $langkah = [
            '1. Unduh template dari menu Laporan KPI Individu (tab Punishment/Reward) sesuai periode penilaian yang benar.',
            '2. Isi hanya kolom D sampai J pada sheet "Penilaian" dengan pilihan "Ya" atau "Tidak".',
            '3. "Ya" berarti target indikator tercapai (contoh: "Ya" pada Zero Accident berarti TIDAK terjadi kecelakaan kerja).',
            '4. Kosongkan sel apabila indikator belum dinilai (tidak memengaruhi nilai). Karyawan dengan seluruh 7 sel kosong akan dilewati.',
            '5. Baris "Poin (%)" pada baris 4 (kolom D–J) boleh diubah dengan bilangan bulat 0 sampai 10 (bawaan: Zero Indisipliner 2, Zero Accident 1, Compliance Commitment 1, Learning Effectiveness 3, Corporate Innovation 2, Performance Management 3, Risk Management 2). Nilai bersih dibatasi -10% s.d. +10%.',
            '6. Jangan mengubah NIK, nama sheet "Penilaian", angka periode di B1, maupun judul header di baris 2.',
            '7. Unggah file pada tab Punishment/Reward, klik "Pratinjau" untuk memeriksa hasil perhitungan, lalu klik "Terapkan".',
            '8. Menerapkan hasil impor akan menimpa punishment/reward sebelumnya milik karyawan tersebut pada periode yang sama.',
        ];

        $baris = 3;
        foreach ($langkah as $teks) {
            $petunjuk->setCellValue("A{$baris}", $teks);
            $baris++;
        }

        $baris++;
        $barisJudulTabel = $baris;
        $petunjuk->setCellValue("A{$baris}", 'Tabel Aturan Perhitungan Poin');
        $baris++;

        $barisHeaderTabel = $baris;
        $petunjuk->fromArray(
            [
                ['Jenis Indikator', 'Isi "Ya" (Tercapai)', 'Isi "Tidak" (Tidak Tercapai)', 'Kosong (Belum Dinilai)'],
                ['Punishment', '0', '-Poin', '0 (tidak dihitung)'],
                ['Reward', '+Poin', '0', '0 (tidak dihitung)'],
                ['Reward/Punishment', '+Poin', '-Poin', '0 (tidak dihitung)'],
            ],
            null,
            "A{$baris}",
            true
        );
        $baris += 4;

        $petunjuk->setCellValue("A{$baris}", 'Hasil bersih: Total > 0 => Reward (+Total%), Total < 0 => Punishment (-|Total|%), Total = 0 => Normal (maksimal ±10%).');
        $baris += 2;

        $barisJudulContoh = $baris;
        $petunjuk->setCellValue("A{$baris}", 'Contoh Perhitungan (dengan Poin bawaan)');
        $baris++;
        $petunjuk->setCellValue("A{$baris}", 'Learning Effectiveness = Ya (+3), Corporate Innovation Contribution = Ya (+2), Compliance Commitment = Tidak (-1), indikator lain kosong.');
        $baris++;
        $petunjuk->setCellValue("A{$baris}", 'Total bersih = +3 + 2 - 1 = +4 => Hasil akhir: Reward 4%.');

        $petunjuk->getStyle('A1')->getFont()->setBold(true);
        $petunjuk->getStyle("A{$barisJudulTabel}")->getFont()->setBold(true);
        $petunjuk->getStyle("A{$barisHeaderTabel}:D{$barisHeaderTabel}")->getFont()->setBold(true);
        $petunjuk->getStyle("A{$barisHeaderTabel}:D{$barisHeaderTabel}")->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setARGB('FFF1F5F9');
        $petunjuk->getStyle("A{$barisJudulContoh}")->getFont()->setBold(true);

        $petunjuk->getColumnDimension('A')->setWidth(32);
        $petunjuk->getColumnDimension('B')->setWidth(24);
        $petunjuk->getColumnDimension('C')->setWidth(28);
        $petunjuk->getColumnDimension('D')->setWidth(24);
    }

    /** Baca nilai sel tanpa mengeksekusi formula (gunakan nilai kalkulasi terakhir untuk sel formula). */
    private function bacaSel(Worksheet $sheet, string $koordinat): mixed
    {
        if (! $sheet->cellExists($koordinat)) {
            return null;
        }

        $cell = $sheet->getCell($koordinat);
        if ($cell->isFormula()) {
            return $cell->getOldCalculatedValue();
        }

        $nilai = $cell->getValue();

        return $nilai instanceof RichText ? $nilai->getPlainText() : $nilai;
    }

    /** Konversi isi sel ke teks ter-trim (menjaga boolean FALSE agar tidak dianggap kosong). */
    private function formatTeksSel(mixed $nilai): string
    {
        if ($nilai === null) {
            return '';
        }
        if (is_bool($nilai)) {
            return $nilai ? 'TRUE' : 'FALSE';
        }
        if (is_float($nilai) && is_finite($nilai) && floor($nilai) === $nilai) {
            return sprintf('%.0f', $nilai);
        }

        return trim((string) $nilai);
    }

    /** Parse nilai sel menjadi integer jika murni bilangan bulat (tanpa pecahan), selain itu null. */
    private function parseBilanganBulat(mixed $nilai): ?int
    {
        if ($nilai === null || is_bool($nilai)) {
            return null;
        }
        if (is_int($nilai)) {
            return $nilai;
        }
        if (is_float($nilai)) {
            return is_finite($nilai) && floor($nilai) === $nilai ? (int) $nilai : null;
        }
        if (is_string($nilai)) {
            $teks = trim($nilai);

            return preg_match('/^-?\d+$/', $teks) === 1 ? (int) $teks : null;
        }

        return null;
    }

    private function tolakImpor(string $pesan): JsonResponse
    {
        return response()->json([
            'pesan' => 'gagal',
            'error' => $pesan,
            'message' => $pesan,
            'errors' => ['file' => [$pesan]],
        ], 422);
    }
}
