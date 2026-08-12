<?php

namespace App\Http\Controllers;

use App\Models\HasilPenilaianSki;
use App\Models\JawabanSki;
use App\Models\MenilaiSki;
use App\Models\PenilaianDetailSki;
use App\Models\PenilaianSki;
use App\Models\StandarPegSki;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Port dari verifikasi_ski.php, lihatSoal_ski2.php, verifikasi_nilai_ski.php, jawaban_penilaian.php.
 *
 * Perubahan desain yang disengaja dari kode lama (lihat plan Irisan 4b):
 * - Guard kepemilikan eksplisit (approver = auth()->nik) di semua endpoint, bukan hanya di query dropdown awal.
 * - Upsert per soal untuk koreksi jawaban (bukan delete-all+reinsert per sesi).
 * - Agregat dihitung dari satu sesi penilai yang jelas (menilai_ski unique per nikmenilai+periode),
 *   bukan GROUP_CONCAT+ambil elemen pertama seperti kode lama (dead code untuk skema multi-penilai yang tidak mungkin terjadi).
 * - Verifikasi hanya bisa dilakukan atas sesi yang sudah tersimpan='y' (guard server-side, bukan sekadar sembunyi tombol di JS).
 */
class VerifikasiSkiController extends Controller
{
    public function index(): View
    {
        return view('ski.verifikasi.index');
    }

    /** Port query dropdown karyawan di verifikasi_ski.php -- discope ke approver yang login. */
    public function dataKaryawan(Request $request): JsonResponse
    {
        $approver = $request->user()->nik;
        $periode = (int) $request->query('periode', now()->year);
        $quarter = $request->query('quarter', 'Q1');

        $daftar = MenilaiSki::where('approver', $approver)
            ->where('periode', $periode)
            ->get()
            ->map(function (MenilaiSki $m) use ($periode, $quarter) {
                $pegawai = User::firstWhere('nik', $m->nikmenilai);
                $penilai = User::firstWhere('nik', $m->penilai);

                $sesi = PenilaianSki::where('nikpenilai', $m->penilai)
                    ->where('nik', $m->nikmenilai)
                    ->where('periode', $periode)
                    ->where('quarter', $quarter)
                    ->first();

                return [
                    'nik' => $m->nikmenilai,
                    'nama' => $pegawai->nama ?? '-',
                    'nikpenilai' => $m->penilai,
                    'nama_penilai' => $penilai->nama ?? '-',
                    'idpenilaian' => $sesi?->idpenilaian,
                    'tersimpan' => $sesi?->tersimpan ?? 'n',
                    'verifikasi' => $sesi?->verifikasi ?? 'n',
                ];
            });

        return response()->json(['pesan' => 'berhasil', 'data' => $daftar]);
    }

    /** Port lihatSoal_ski2.php + jawaban_penilaian.php -- soal+opsi+jawaban existing+penjelasan. */
    public function dataSoal(Request $request, PenilaianSki $penilaian): JsonResponse
    {
        $ditugaskan = MenilaiSki::where('nikmenilai', $penilaian->nik)
            ->where('periode', $penilaian->periode)
            ->where('approver', $request->user()->nik)
            ->exists();

        if (! $ditugaskan) {
            abort(403, 'Anda bukan approver untuk sesi penilaian ini.');
        }

        if (! $penilaian->isTersimpan()) {
            return response()->json([
                'pesan' => 'gagal',
                'error' => 'Penilai belum menyimpan penilaian secara final, verifikasi belum bisa dilakukan.',
            ], 422);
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
                        'penjelasan' => $sp->penjelasan,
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
            'verifikasi' => $penilaian->verifikasi,
            'verifikator' => $penilaian->verifikator,
            'tgl_verifikasi' => $penilaian->tgl_verifikasi,
            'data' => $data,
        ]);
    }

    /** Upsert 1 jawaban per soal -- koreksi SDM sebelum verifikasi final. */
    public function simpanKoreksi(Request $request, PenilaianSki $penilaian): JsonResponse
    {
        $ditugaskan = MenilaiSki::where('nikmenilai', $penilaian->nik)
            ->where('periode', $penilaian->periode)
            ->where('approver', $request->user()->nik)
            ->exists();

        if (! $ditugaskan) {
            abort(403, 'Anda bukan approver untuk sesi penilaian ini.');
        }

        if ($penilaian->isVerified()) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Penilaian ini sudah diverifikasi, tidak bisa dikoreksi lagi.'], 422);
        }

        $validated = $request->validate([
            'soal_ski_id' => ['required', 'integer', 'exists:soal_ski,id'],
            'jawaban_ski_id' => ['required', 'integer', 'exists:jawaban_ski,id'],
        ]);

        $jawaban = JawabanSki::where('id', $validated['jawaban_ski_id'])
            ->where('soal_ski_id', $validated['soal_ski_id'])
            ->first();

        if (! $jawaban) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Jawaban yang dipilih tidak sesuai dengan soal.'], 422);
        }

        PenilaianDetailSki::updateOrCreate(
            ['penilaian_ski_id' => $penilaian->idpenilaian, 'soal_ski_id' => $validated['soal_ski_id']],
            ['jawaban_ski_id' => $jawaban->id, 'bobot' => $jawaban->bobot]
        );

        return response()->json(['pesan' => 'berhasil']);
    }

    /** Port inti verifikasi_nilai_ski.php -- kunci verifikasi + hitung ulang agregat hasil_penilaian_ski. */
    public function verifikasi(Request $request, PenilaianSki $penilaian): JsonResponse
    {
        $ditugaskan = MenilaiSki::where('nikmenilai', $penilaian->nik)
            ->where('periode', $penilaian->periode)
            ->where('approver', $request->user()->nik)
            ->exists();

        if (! $ditugaskan) {
            abort(403, 'Anda bukan approver untuk sesi penilaian ini.');
        }

        if (! $penilaian->isTersimpan()) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Penilai belum menyimpan penilaian secara final.'], 422);
        }

        $request->validate([
            'terverifikasi' => ['required', 'accepted'],
        ], [
            'terverifikasi.accepted' => 'Checkbox terverifikasi harus dicentang terlebih dahulu.',
        ]);

        DB::transaction(function () use ($request, $penilaian) {
            $penilaian->update([
                'verifikasi' => 'y',
                'verifikator' => $request->user()->nik,
                'tgl_verifikasi' => now(),
            ]);

            HasilPenilaianSki::where('nik', $penilaian->nik)
                ->where('periode', $penilaian->periode)
                ->where('quarter', $penilaian->quarter)
                ->delete();

            $penilaian->detail->each(function (PenilaianDetailSki $detail) use ($penilaian) {
                HasilPenilaianSki::create([
                    'nik' => $penilaian->nik,
                    'periode' => $penilaian->periode,
                    'quarter' => $penilaian->quarter,
                    'soal_ski_id' => $detail->soal_ski_id,
                    'nikpenilai' => $penilaian->nikpenilai,
                    'bobot' => $detail->bobot,
                ]);
            });
        });

        return response()->json(['pesan' => 'berhasil']);
    }

    /**
     * Kembalikan ke penilai utk revisi -- alternatif dari verifikasi() saat approver menganggap
     * penilaian tidak adil/perlu ditinjau ulang, drpd diam-diam menimpa jawaban lewat simpanKoreksi().
     * Reset tersimpan='n' spy penilai bisa edit ulang (guard isTersimpan() di PenilaianSkiController).
     */
    public function kembalikan(Request $request, PenilaianSki $penilaian): JsonResponse
    {
        $ditugaskan = MenilaiSki::where('nikmenilai', $penilaian->nik)
            ->where('periode', $penilaian->periode)
            ->where('approver', $request->user()->nik)
            ->exists();

        if (! $ditugaskan) {
            abort(403, 'Anda bukan approver untuk sesi penilaian ini.');
        }

        if ($penilaian->isVerified()) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Penilaian ini sudah diverifikasi, tidak bisa dikembalikan lagi.'], 422);
        }

        if (! $penilaian->isTersimpan()) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Penilai belum menyimpan penilaian secara final.'], 422);
        }

        $validated = $request->validate([
            'catatan_pengembalian' => ['required', 'string', 'max:1000'],
        ]);

        $penilaian->update([
            'status' => 'proses',
            'tersimpan' => 'n',
            'catatan_pengembalian' => $validated['catatan_pengembalian'],
            'dikembalikan_oleh' => $request->user()->nik,
        ]);

        return response()->json(['pesan' => 'berhasil']);
    }
}
