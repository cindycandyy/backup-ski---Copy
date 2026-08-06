<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanStandarSkiRequest;
use App\Models\SoalSki;
use App\Models\StandarPegSki;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Port dari standard_ski.php, standard_ski_edit.php, getDataTargetSKI.php, soal_ski_user.php (act=app/unapp/hp_ok).
 *
 * CATATAN SEMENTARA (didummy-kan): approval standar SKI di sistem lama dilakukan Manager/Direktur
 * berdasarkan assignment di tabel menilai_ski (belum dimigrasi -- itu bagian modul "Proses Penilaian SKI"
 * yang menyusul di irisan berikutnya). Untuk sekarang, approve/unapprove digate ke role 'admin' saja
 * sebagai representasi sementara "atasan/SDM". Perlu direvisi begitu menilai_ski dimigrasi.
 */
class StandarSkiController extends Controller
{
    public function index(): View
    {
        return view('ski.standar.index');
    }

    /** Port getDataTargetSKI.php -- daftar standar milik 1 pegawai pada 1 periode. */
    public function data(Request $request): JsonResponse
    {
        $nik = $request->query('nik');
        $periode = $request->query('periode');

        if (! $nik || ! $periode) {
            return response()->json(['pesan' => 'gagal', 'error' => 'nik dan periode wajib diisi'], 422);
        }

        $standar = StandarPegSki::with('soalSki.tipeSki')
            ->untukPegawaiPeriode($nik, $periode)
            ->get()
            ->map(fn (StandarPegSki $sp) => [
                'id' => $sp->id,
                'soal_ski_id' => $sp->soal_ski_id,
                'soal' => $sp->soalSki->soal,
                'tipe' => $sp->soalSki->tipeSki->tipe,
                'nama_jabatan' => $sp->nama_jabatan,
                'app' => $sp->app,
            ]);

        return response()->json(['pesan' => 'berhasil', 'data' => $standar]);
    }

    /** Port standard_ski.php -- assign 1 soal ke 1 pegawai (INSERT standarpeg_ski). */
    public function store(SimpanStandarSkiRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $soal = SoalSki::findOrFail($validated['soal_ski_id']);

        $standar = StandarPegSki::updateOrCreate(
            [
                'soal_ski_id' => $validated['soal_ski_id'],
                'iddep' => $validated['iddep'],
                'nik' => $validated['nik'],
            ],
            [
                'nama_jabatan' => $request->user()->jabatan,
                'periode' => $soal->periode,
            ]
        );

        return response()->json(['pesan' => 'berhasil', 'id' => $standar->id]);
    }

    /** Port soal_ski_user.php act=app -- approve semua standar milik 1 pegawai/periode sekaligus. */
    public function approve(Request $request): JsonResponse
    {
        if (! $request->user()->hasRole('admin')) {
            abort(403, 'Hanya admin yang dapat menyetujui standar penilaian.');
        }

        $validated = $request->validate([
            'nik' => ['required', 'string'],
            'periode' => ['required', 'digits:4'],
        ]);

        $affected = StandarPegSki::untukPegawaiPeriode($validated['nik'], $validated['periode'])
            ->update(['app' => 'y']);

        return response()->json(['pesan' => 'berhasil', 'jumlah' => $affected]);
    }

    /** Port soal_ski_user.php act=unapp. */
    public function unapprove(Request $request): JsonResponse
    {
        if (! $request->user()->hasRole('admin')) {
            abort(403, 'Hanya admin yang dapat membatalkan persetujuan standar.');
        }

        $validated = $request->validate([
            'nik' => ['required', 'string'],
            'periode' => ['required', 'digits:4'],
        ]);

        $affected = StandarPegSki::untukPegawaiPeriode($validated['nik'], $validated['periode'])
            ->update(['app' => 'n']);

        return response()->json(['pesan' => 'berhasil', 'jumlah' => $affected]);
    }

    /** Port soal_ski_user.php act=hp_ok -- hanya boleh hapus standar yang belum diapprove. */
    public function destroy(Request $request, StandarPegSki $standar): JsonResponse
    {
        if (! $request->user()->hasRole('admin')) {
            abort(403, 'Hanya admin yang dapat menghapus standar penilaian.');
        }

        if ($standar->isApproved()) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Standar yang sudah diapprove tidak bisa dihapus'], 422);
        }

        $standar->delete();

        return response()->json(['pesan' => 'berhasil']);
    }
}
