<?php

namespace App\Http\Controllers;

use App\Http\Requests\UploadEvidenceSkiRequest;
use App\Models\Setting;
use App\Models\SkiEvidence;
use App\Models\SoalSki;
use App\Models\StandarPegSki;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Port dari upload_ski.php, uploadJawaban_ski.php (Target Kinerja), uploadJawaban_ski2.php
 * (Target Wajib), dataSKI.php, hp_upload_ski.php, getJawaban_ski.php, jawabSKI.php.
 *
 * Guard: milik NIK sendiri untuk Target Kinerja (pola sama seperti modul KPI Individu),
 * BUKAN role:admin -- ini modul yang dipakai karyawan biasa untuk upload bukti dukung.
 */
class SkiEvidenceController extends Controller
{
    private const TIPE_TARGET_KINERJA = 'Target Kinerja';

    public function index(Request $request): View
    {
        $periode = (int) Setting::get('periode_aktif', (string) now()->year);

        return view('ski.upload.index', [
            'user' => $request->user(),
            'periode' => $periode,
        ]);
    }

    /** Port getDataTargetSKI.php gabungan getJawaban_ski.php -- daftar soal per tipe + jumlah evidence. */
    public function dataSoal(Request $request): JsonResponse
    {
        $nik = $request->user()->nik;
        $periode = (int) $request->query('periode', now()->year);

        $standarList = StandarPegSki::with(['soalSki.tipeSki', 'soalSki.evidence' => function ($q) use ($nik, $periode) {
            $q->where('periode', $periode)->where(function ($qq) use ($nik) {
                $qq->where('nik', $nik)->orWhereNull('nik');
            });
        }])
            ->untukPegawaiPeriode($nik, $periode)
            ->get()
            ->map(function (StandarPegSki $sp) {
                return [
                    'standar_id' => $sp->id,
                    'soal_ski_id' => $sp->soal_ski_id,
                    'soal' => $sp->soalSki->soal,
                    'tipe' => $sp->soalSki->tipeSki->tipe,
                    'app' => $sp->app,
                    'penjelasan' => $sp->penjelasan,
                    'jumlah_evidence' => $sp->soalSki->evidence->count(),
                ];
            });

        return response()->json(['pesan' => 'berhasil', 'data' => $standarList]);
    }

    /** Port dataSKI.php -- list evidence 1 soal (per-nik utk Target Kinerja, shared utk Target Wajib). */
    public function evidenceList(Request $request, SoalSki $soal): JsonResponse
    {
        $nik = $request->user()->nik;
        $periode = (int) $request->query('periode', now()->year);
        $isTargetKinerja = $soal->tipeSki->tipe === self::TIPE_TARGET_KINERJA;

        $evidence = SkiEvidence::where('soal_ski_id', $soal->id)
            ->where('periode', $periode)
            ->when($isTargetKinerja, fn ($q) => $q->where('nik', $nik))
            ->whenNot($isTargetKinerja, fn ($q) => $q->whereNull('nik'))
            ->orderBy('id')
            ->get(['id', 'nama_file', 'file_path', 'created_at']);

        return response()->json(['pesan' => 'berhasil', 'data' => $evidence]);
    }

    /** Port uploadJawaban_ski.php (Target Kinerja) + uploadJawaban_ski2.php (Target Wajib). */
    public function store(UploadEvidenceSkiRequest $request): JsonResponse
    {
        $nik = $request->user()->nik;
        $validated = $request->validated();

        $soal = SoalSki::with('tipeSki')->findOrFail($validated['soal_ski_id']);
        $isTargetKinerja = $soal->tipeSki->tipe === self::TIPE_TARGET_KINERJA;

        if ($isTargetKinerja) {
            // Guard: hanya boleh upload kalau standar milik NIK ini untuk soal ini sudah diapprove
            // (mengikuti perilaku asli upload_ski.php: opsi upload cuma tampil setelah app='y').
            $standar = StandarPegSki::where('soal_ski_id', $soal->id)
                ->where('nik', $nik)
                ->where('periode', $validated['periode'])
                ->first();

            if (! $standar || ! $standar->isApproved()) {
                return response()->json([
                    'pesan' => 'gagal',
                    'error' => 'Soal SKI ini belum diapprove oleh atasan, evidence belum bisa diunggah.',
                ], 422);
            }
        }

        $file = $request->file('file');
        $ext = $file->getClientOriginalExtension();

        if ($isTargetKinerja) {
            $folder = 'fileSki';
            $namaFile = "{$validated['periode']}_{$nik}_{$soal->id}_".now()->timestamp.".{$ext}";
            $evidenceNik = $nik;
        } else {
            $folder = 'fileKewajiban';
            $namaFile = "{$validated['periode']}_{$soal->id}.{$ext}";
            $evidenceNik = null;

            // Target Wajib: 1 file per soal per periode (shared) -- upload baru menggantikan yang lama.
            $lama = SkiEvidence::where('soal_ski_id', $soal->id)
                ->where('periode', $validated['periode'])
                ->whereNull('nik')
                ->first();
            if ($lama) {
                Storage::disk('public')->delete($folder.'/'.$lama->file_path);
                $lama->delete();
            }
        }

        $file->storeAs($folder, $namaFile, 'public');

        $evidence = SkiEvidence::create([
            'soal_ski_id' => $soal->id,
            'nik' => $evidenceNik,
            'periode' => $validated['periode'],
            'nama_file' => $validated['nama_file'] ?? null,
            'file_path' => $namaFile,
            'uploaded_by' => $nik,
        ]);

        return response()->json(['pesan' => 'berhasil', 'id' => $evidence->id]);
    }

    /** Port hp_upload_ski.php. */
    public function destroy(Request $request, SkiEvidence $evidence): JsonResponse
    {
        $nik = $request->user()->nik;
        $soal = $evidence->soalSki()->with('tipeSki')->first();
        $isTargetKinerja = $soal->tipeSki->tipe === self::TIPE_TARGET_KINERJA;

        if ($isTargetKinerja) {
            // Target Kinerja: hanya pemilik yang boleh hapus.
            if ($evidence->nik !== $nik) {
                abort(403, 'Anda tidak memiliki akses ke evidence ini.');
            }
        } else {
            // Target Wajib: shared resource, dibatasi role admin (bukan pemilik perorangan).
            if (! $request->user()->hasRole('admin')) {
                abort(403, 'Hanya admin yang dapat menghapus evidence Target Wajib.');
            }
        }

        $folder = $isTargetKinerja ? 'fileSki' : 'fileKewajiban';
        Storage::disk('public')->delete($folder.'/'.$evidence->file_path);
        $evidence->delete();

        return response()->json(['pesan' => 'berhasil']);
    }

    /** Port jawabSKI.php -- update penjelasan ketercapaian (kolom baru di standarpeg_ski). */
    public function simpanPenjelasan(Request $request, StandarPegSki $standar): JsonResponse
    {
        if ($standar->nik !== $request->user()->nik) {
            abort(403, 'Anda tidak memiliki akses ke data ini.');
        }

        $validated = $request->validate([
            'penjelasan' => ['nullable', 'string'],
        ]);

        $standar->update(['penjelasan' => $validated['penjelasan'] ?? null]);

        return response()->json(['pesan' => 'berhasil']);
    }
}
