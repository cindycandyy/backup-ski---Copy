<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanJawabanPenilaianRequest;
use App\Models\JawabanSki;
use App\Models\MenilaiSki;
use App\Models\PenilaianDetailSki;
use App\Models\PenilaianSki;
use App\Models\SkiEvidence;
use App\Models\StandarPegSki;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Port dari penilaian_ski.php, entri_ski.php, soal_ski.php, selesai_ski.php.
 *
 * Perubahan desain yang disengaja dari kode lama (lihat plan Irisan 4a):
 * - Upsert per soal (bukan delete-all+reinsert per sesi yang bergantung trik DOM tab tersembunyi).
 * - firstOrCreate saat mulai sesi (bukan insert polos yang bisa duplikat kalau diklik 2x).
 * - Guard kepemilikan eksplisit (nikpenilai = auth()->nik) di semua endpoint.
 * - Jumlah tab tipe soal dinamis, bukan hardcode angka 3 seperti di soal_ski.php lama.
 */
class PenilaianSkiController extends Controller
{
    private const TIPE_TARGET_KINERJA = 'Target Kinerja';

    public function index(): View
    {
        return view('ski.penilaian.index');
    }

    /** Port query gabungan penilaian_ski.php -- daftar pegawai yang harus dinilai + status. */
    public function dataTugas(Request $request): JsonResponse
    {
        $nikPenilai = $request->user()->nik;
        $periode = (int) $request->query('periode', now()->year);
        $quarter = $request->query('quarter', 'Q1');

        $tugas = MenilaiSki::where('penilai', $nikPenilai)
            ->where('periode', $periode)
            ->where('nikmenilai', '!=', $nikPenilai)
            ->get()
            ->map(function (MenilaiSki $m) use ($periode, $quarter) {
                $pegawai = User::firstWhere('nik', $m->nikmenilai);

                $jmlSoal = StandarPegSki::where('nik', $m->nikmenilai)
                    ->where('periode', $periode)
                    ->whereHas('soalSki.tipeSki', fn ($q) => $q->where('tipe', self::TIPE_TARGET_KINERJA))
                    ->count();

                $jmlEvidence = SkiEvidence::where('nik', $m->nikmenilai)
                    ->where('periode', $periode)
                    ->distinct('soal_ski_id')
                    ->count('soal_ski_id');

                $sesi = PenilaianSki::where('nikpenilai', request()->user()->nik)
                    ->where('nik', $m->nikmenilai)
                    ->where('periode', $periode)
                    ->where('quarter', $quarter)
                    ->first();

                $siapDinilai = $jmlSoal > 0 && $jmlEvidence >= $jmlSoal;
                $persenUpload = $jmlSoal > 0 ? min(100, round(($jmlEvidence / $jmlSoal) * 100)) : 0;

                return [
                    'nik' => $m->nikmenilai,
                    'nama' => $pegawai->nama ?? '-',
                    'jabatan' => $pegawai->jabatan ?? '-',
                    'jml_soal' => $jmlSoal,
                    'jml_evidence' => $jmlEvidence,
                    'siap_dinilai' => $siapDinilai,
                    'persen_upload' => $persenUpload,
                    'idpenilaian' => $sesi?->idpenilaian,
                    'tersimpan' => $sesi?->tersimpan ?? 'n',
                    'status' => $sesi?->status,
                ];
            });

        return response()->json(['pesan' => 'berhasil', 'data' => $tugas]);
    }

    /** Port entri_ski.php act=nilai -- mulai sesi penilaian baru (firstOrCreate, bukan insert polos). */
    public function mulai(Request $request): JsonResponse
    {
        $nikPenilai = $request->user()->nik;
        $validated = $request->validate([
            'nik' => ['required', 'string', 'max:20'],
            'periode' => ['required', 'digits:4'],
            'quarter' => ['required', 'in:Q1,Q2,Q3,Q4'],
        ]);

        if ($validated['nik'] === $nikPenilai) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Tidak dapat menilai diri sendiri.'], 422);
        }

        $ditugaskan = MenilaiSki::where('penilai', $nikPenilai)
            ->where('nikmenilai', $validated['nik'])
            ->where('periode', $validated['periode'])
            ->exists();

        if (! $ditugaskan) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Anda tidak ditugaskan menilai pegawai ini.'], 403);
        }

        $jmlSoal = StandarPegSki::where('nik', $validated['nik'])
            ->where('periode', $validated['periode'])
            ->whereHas('soalSki.tipeSki', fn ($q) => $q->where('tipe', self::TIPE_TARGET_KINERJA))
            ->count();

        $jmlEvidence = SkiEvidence::where('nik', $validated['nik'])
            ->where('periode', $validated['periode'])
            ->distinct('soal_ski_id')
            ->count('soal_ski_id');

        if ($jmlSoal === 0 || $jmlEvidence < $jmlSoal) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Evidence pegawai ini belum lengkap, penilaian belum bisa dimulai.'], 422);
        }

        $sesi = PenilaianSki::firstOrCreate(
            [
                'nikpenilai' => $nikPenilai,
                'nik' => $validated['nik'],
                'periode' => $validated['periode'],
                'quarter' => $validated['quarter'],
            ],
            ['tgl' => now(), 'status' => 'proses', 'tersimpan' => 'n']
        );

        return response()->json(['pesan' => 'berhasil', 'idpenilaian' => $sesi->idpenilaian]);
    }

    public function show(Request $request, PenilaianSki $penilaian): View
    {
        if ($penilaian->nikpenilai !== $request->user()->nik) {
            abort(403, 'Anda tidak memiliki akses ke sesi penilaian ini.');
        }

        return view('ski.penilaian.show', ['penilaian' => $penilaian]);
    }

    /** Port soal_ski.php -- soal standar pegawai (grouped by tipe) + opsi jawaban + jawaban tersimpan. */
    public function dataSoal(Request $request, PenilaianSki $penilaian): JsonResponse
    {
        if ($penilaian->nikpenilai !== $request->user()->nik) {
            abort(403, 'Anda tidak memiliki akses ke sesi penilaian ini.');
        }

        $standarList = StandarPegSki::with(['soalSki.tipeSki', 'soalSki.jawaban'])
            ->where('nik', $penilaian->nik)
            ->where('periode', $penilaian->periode)
            ->get();

        $jawabanTersimpan = $penilaian->detail()->pluck('jawaban_ski_id', 'soal_ski_id');

        $data = $standarList->groupBy(fn ($sp) => $sp->soalSki->tipeSki->tipe)
            ->map(function ($group) use ($jawabanTersimpan) {
                return $group->map(function (StandarPegSki $sp) use ($jawabanTersimpan) {
                    $soal = $sp->soalSki;

                    return [
                        'soal_ski_id' => $soal->id,
                        'soal' => $soal->soal,
                        'opsi' => $soal->jawaban->map(fn ($j) => [
                            'id' => $j->id,
                            'jawaban' => $j->jawaban,
                            'bobot' => $j->bobot,
                        ]),
                        'jawaban_terpilih' => $jawabanTersimpan->get($soal->id),
                    ];
                })->values();
            });

        return response()->json([
            'pesan' => 'berhasil',
            'tersimpan' => $penilaian->tersimpan,
            'data' => $data,
        ]);
    }

    /** Upsert 1 jawaban per soal -- menggantikan pola delete-all+reinsert kode lama. */
    public function simpanJawaban(SimpanJawabanPenilaianRequest $request, PenilaianSki $penilaian): JsonResponse
    {
        if ($penilaian->nikpenilai !== $request->user()->nik) {
            abort(403, 'Anda tidak memiliki akses ke sesi penilaian ini.');
        }

        if ($penilaian->isTersimpan()) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Penilaian ini sudah final, tidak bisa diedit lagi.'], 422);
        }

        $validated = $request->validated();
        $jawaban = JawabanSki::find($validated['jawaban_ski_id']);

        PenilaianDetailSki::updateOrCreate(
            ['penilaian_ski_id' => $penilaian->idpenilaian, 'soal_ski_id' => $validated['soal_ski_id']],
            ['jawaban_ski_id' => $jawaban->id, 'bobot' => $jawaban->bobot]
        );

        return response()->json(['pesan' => 'berhasil']);
    }

    /** Port selesai_ski.php -- validasi kelengkapan lalu finalisasi. */
    public function submitFinal(Request $request, PenilaianSki $penilaian): JsonResponse
    {
        if ($penilaian->nikpenilai !== $request->user()->nik) {
            abort(403, 'Anda tidak memiliki akses ke sesi penilaian ini.');
        }

        if ($penilaian->isTersimpan()) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Penilaian ini sudah final.'], 422);
        }

        $jmlSoal = StandarPegSki::where('nik', $penilaian->nik)
            ->where('periode', $penilaian->periode)
            ->whereHas('soalSki.tipeSki', fn ($q) => $q->where('tipe', self::TIPE_TARGET_KINERJA))
            ->count();

        $jmlJawaban = $penilaian->detail()->count();

        if ($jmlSoal !== $jmlJawaban) {
            return response()->json([
                'pesan' => 'gagal',
                'error' => "Cek kembali penilaian Anda: {$jmlJawaban} dari {$jmlSoal} soal sudah dijawab. Semua soal wajib dijawab sebelum disimpan final.",
            ], 422);
        }

        $penilaian->update(['tersimpan' => 'y', 'status' => 'selesai']);

        return response()->json(['pesan' => 'berhasil']);
    }
}
