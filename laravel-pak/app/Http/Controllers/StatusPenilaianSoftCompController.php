<?php

namespace App\Http\Controllers;

use App\Exports\StatusPenilaianSoftCompExport;
use App\Models\Departemen;
use App\Models\PenilaiSoftComp;
use App\Models\PenilaianSoftComp;
use App\Models\Setting;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Status Penilaian Soft Competency -- port bagian MONITOR dari penilaian_admin.php
 * ("Status Penilaian Soft Competency" di sistem lama). Halaman ini read-only.
 *
 * Kolom "Sudah Menilai" dihitung dari sesi penilaian_soft_comp yang sudah final
 * (tersimpan='y') utk nik+periode ini, sekarang tabelnya sudah ada (lihat
 * PenilaianSoftCompController).
 */
class StatusPenilaianSoftCompController extends Controller
{
    public function index(): View
    {
        return view('soft-comp.status.index', [
            'departemenList' => Departemen::orderBy('nama')->get(),
            'periodeAktif' => (int) Setting::get('periode_aktif', (string) now()->year),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $validated = $this->validasiFilter($request);

        return response()->json([
            'pesan' => 'berhasil',
            'data' => $this->rows((int) $validated['periode'], $validated['departemen_id'] ?? null),
        ]);
    }

    public function exportPdf(Request $request): Response
    {
        $validated = $this->validasiFilter($request);
        $periode = (int) $validated['periode'];
        $data = $this->rows($periode, $validated['departemen_id'] ?? null);
        $departemen = ($validated['departemen_id'] ?? null)
            ? Departemen::find($validated['departemen_id'])?->nama
            : null;

        return Pdf::loadView('soft-comp.status.pdf', compact('data', 'periode', 'departemen'))
            ->download("status-penilaian-soft-comp-{$periode}.pdf");
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $validated = $this->validasiFilter($request);
        $periode = (int) $validated['periode'];

        return Excel::download(
            new StatusPenilaianSoftCompExport($this->rows($periode, $validated['departemen_id'] ?? null)),
            "status-penilaian-soft-comp-{$periode}.xlsx"
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function validasiFilter(Request $request): array
    {
        return $request->validate([
            'periode' => ['required', 'digits:4'],
            'departemen_id' => ['nullable', 'integer', 'exists:departemen,id'],
        ], [
            'periode.required' => 'Periode wajib dipilih.',
        ]);
    }

    /**
     * Satu sumber kebenaran untuk tabel di layar maupun file export.
     *
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    private function rows(int $periode, ?int $departemenId): \Illuminate\Support\Collection
    {
        $pegawai = User::with(['departemenRef', 'jabatanRef'])
            ->when($departemenId, fn ($q, $dep) => $q->where('departemen_id', $dep))
            ->orderBy('nama')
            ->get();

        // Ambil semua assignment + sesi selesai periode ini sekali, lalu dicocokkan di
        // memori (menghindari query per pegawai).
        $assignment = PenilaiSoftComp::untukPeriode($periode)->get()->keyBy('nik');
        $sudahMenilai = PenilaianSoftComp::where('periode', $periode)
            ->where('tersimpan', 'y')
            ->get()
            ->countBy('nik');

        return $pegawai->map(function (User $u) use ($assignment, $sudahMenilai) {
            $row = $assignment->get($u->nik);

            $jumlahPenilai = $row
                ? collect(PenilaiSoftComp::SLOT_KEYS)->filter(fn ($k) => ! empty($row->{$k}))->count()
                : 0;

            return [
                'nik' => $u->nik,
                'nama' => $u->nama,
                'jabatan' => $u->jabatanRef->nama ?? $u->jabatan ?? '-',
                'departemen' => $u->departemenRef->nama ?? $u->departemen ?? '-',
                'foto' => $u->foto,
                'jumlah_penilai' => $jumlahPenilai,
                'sudah_menilai' => $sudahMenilai->get($u->nik, 0),
                'status' => $jumlahPenilai > 0 ? 'siap' : 'belum',
            ];
        });
    }
}
