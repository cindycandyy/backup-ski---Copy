<?php

namespace App\Http\Controllers;

use App\Models\JawabanHardComp;
use App\Models\JawabanSesiHard;
use App\Models\Setting;
use App\Models\SesiUjianHard;
use App\Models\TipeHardComp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Layar pengerjaan ujian Hard Competency oleh karyawan -- port hardc.php + kerja_hard.php.
 * Pola guard & upsert sama persis PenilaianSoftCompController: kepemilikan eksplisit
 * (nik = auth()->nik) di semua endpoint, upsert per soal, firstOrCreate sesi.
 *
 * Beda dari Soft Comp: ada batas waktu keras (SesiUjianHard::durasiMenit(), dihitung sekali
 * saat sesi dibuat lewat waktu_mulai/waktu_akhir, TIDAK direset kalau karyawan reload/keluar
 * masuk halaman) dan gerbang jadwal global (SesiUjianHard::sedangTerbuka() -- ujian cuma bisa
 * dimulai/dilanjutkan selama jadwal yang diatur admin masih terbuka). Submit final tetap bisa
 * dilakukan sesudah waktu habis (auto-submit sisi client), tapi TIDAK bisa mulai sesi baru
 * atau mengubah jawaban sesudah waktu_akhir lewat -- dijaga di server, bukan cuma client.
 */
class SesiUjianHardController extends Controller
{
    public function index(Request $request): View
    {
        $nik = $request->user()->nik;

        return view('hard-comp.kerjakan.index', [
            'terbuka' => SesiUjianHard::sedangTerbuka($nik),
            'alasan' => SesiUjianHard::alasanTertutup(nik: $nik),
            'durasiMenit' => SesiUjianHard::durasiMenit(),
        ]);
    }

    /** Daftar set soal (tipe) + status pengerjaan milik karyawan login, untuk periode berjalan. */
    public function dataTugas(Request $request): JsonResponse
    {
        $nik = $request->user()->nik;
        $periode = (int) Setting::get('periode_aktif', (string) now()->year);

        $tipeList = TipeHardComp::orderBy('urutan')
            ->withCount(['soal' => fn ($q) => $q->where('aktif', true)])
            ->get();

        $sesiList = SesiUjianHard::where('nik', $nik)->where('periode', $periode)->get()->keyBy('tipe_hard_comp_id');

        $data = $tipeList->map(function (TipeHardComp $tipe) use ($sesiList) {
            $sesi = $sesiList->get($tipe->id);

            return [
                'tipe_hard_comp_id' => $tipe->id,
                'nama' => $tipe->nama,
                'jumlah_soal' => $tipe->soal_count,
                'sesi_id' => $sesi?->id,
                'status' => $sesi?->status,
                'waktu_akhir' => $sesi?->waktu_akhir?->toIso8601String(),
            ];
        });

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    /** Mulai/lanjutkan sesi ujian (firstOrCreate, bukan insert polos supaya tidak duplikat kalau diklik 2x). */
    public function mulai(Request $request): JsonResponse
    {
        $nik = $request->user()->nik;

        if (! SesiUjianHard::sedangTerbuka($nik)) {
            return response()->json(['pesan' => 'gagal', 'error' => SesiUjianHard::alasanTertutup(nik: $nik)], 422);
        }

        $validated = $request->validate([
            'tipe_hard_comp_id' => ['required', 'integer', 'exists:tipe_hard_comp,id'],
        ]);
        $periode = (int) Setting::get('periode_aktif', (string) now()->year);

        $adaSoal = JawabanHardComp::whereHas('soal', fn ($q) => $q->where('tipe_hard_comp_id', $validated['tipe_hard_comp_id'])->where('aktif', true))->exists();

        if (! $adaSoal) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Set soal ini belum punya soal aktif dengan pilihan jawaban.'], 422);
        }

        $sesi = SesiUjianHard::firstOrCreate(
            ['nik' => $nik, 'tipe_hard_comp_id' => $validated['tipe_hard_comp_id'], 'periode' => $periode],
            ['waktu_mulai' => now(), 'waktu_akhir' => now()->addMinutes(SesiUjianHard::durasiMenit()), 'status' => 'proses']
        );

        return response()->json(['pesan' => 'berhasil', 'sesi_id' => $sesi->id]);
    }

    public function show(Request $request, SesiUjianHard $sesi): View
    {
        if ($sesi->nik !== $request->user()->nik) {
            abort(403, 'Anda tidak memiliki akses ke sesi ujian ini.');
        }

        return view('hard-comp.kerjakan.show', ['sesi' => $sesi]);
    }

    /** Soal aktif utk tipe pada sesi ini (jawaban diacak sisi client) + jawaban tersimpan. */
    public function dataSoal(Request $request, SesiUjianHard $sesi): JsonResponse
    {
        if ($sesi->nik !== $request->user()->nik) {
            abort(403, 'Anda tidak memiliki akses ke sesi ujian ini.');
        }

        $soalList = $sesi->tipe->soal()->where('aktif', true)->with('jawaban')->get();
        $jawabanTersimpan = $sesi->jawaban()->pluck('jawaban_hard_comp_id', 'soal_hard_comp_id');

        $data = $soalList->map(fn ($soal) => [
            'soal_hard_comp_id' => $soal->id,
            'no_soal' => $soal->no_soal,
            'soal' => $soal->soal,
            'opsi' => $soal->jawaban->map(fn (JawabanHardComp $j) => [
                'id' => $j->id,
                'jawaban' => $j->jawaban,
            ]),
            'jawaban_terpilih' => $jawabanTersimpan->get($soal->id),
        ])->values();

        return response()->json([
            'pesan' => 'berhasil',
            'status' => $sesi->status,
            'waktu_akhir' => $sesi->waktu_akhir->toIso8601String(),
            'data' => $data,
        ]);
    }

    /** Upsert 1 jawaban per soal, nilai disimpan sbg snapshot dari jawaban_hard_comp.nilai saat ini. */
    public function simpanJawaban(Request $request, SesiUjianHard $sesi): JsonResponse
    {
        if ($sesi->nik !== $request->user()->nik) {
            abort(403, 'Anda tidak memiliki akses ke sesi ujian ini.');
        }

        if ($sesi->isDisimpan()) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Sesi ujian ini sudah final, tidak bisa diedit lagi.'], 422);
        }

        if (now()->greaterThan($sesi->waktu_akhir)) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Waktu pengerjaan sudah habis.'], 422);
        }

        $validated = $request->validate([
            'soal_hard_comp_id' => ['required', 'integer', 'exists:soal_hard_comp,id'],
            'jawaban_hard_comp_id' => ['required', 'integer', 'exists:jawaban_hard_comp,id'],
        ]);

        $jawaban = JawabanHardComp::find($validated['jawaban_hard_comp_id']);

        if ($jawaban->soal_hard_comp_id !== (int) $validated['soal_hard_comp_id']) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Jawaban yang dipilih tidak sesuai dengan soal.'], 422);
        }

        JawabanSesiHard::updateOrCreate(
            ['sesi_ujian_hard_id' => $sesi->id, 'soal_hard_comp_id' => $validated['soal_hard_comp_id']],
            ['jawaban_hard_comp_id' => $jawaban->id, 'nilai' => $jawaban->nilai]
        );

        return response()->json(['pesan' => 'berhasil']);
    }

    /**
     * Finalisasi sesi. Boleh dipanggil meski waktu sudah habis (auto-submit sisi client saat
     * timer 0) -- yang TIDAK boleh cuma mengubah jawaban sesudah waktu habis (dijaga di
     * simpanJawaban()). Soal yang belum terjawab saat waktu habis dianggap tidak dijawab
     * (nilai 0), bukan menahan submit -- beda dari Soft Comp yang mewajibkan semua terjawab,
     * krn di sini ada batas waktu keras yang bisa membuat soal memang tak sempat dijawab.
     */
    public function submitFinal(Request $request, SesiUjianHard $sesi): JsonResponse
    {
        if ($sesi->nik !== $request->user()->nik) {
            abort(403, 'Anda tidak memiliki akses ke sesi ujian ini.');
        }

        if ($sesi->isDisimpan()) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Sesi ujian ini sudah final.'], 422);
        }

        $sesi->update(['status' => 'disimpan']);

        return response()->json(['pesan' => 'berhasil']);
    }
}
