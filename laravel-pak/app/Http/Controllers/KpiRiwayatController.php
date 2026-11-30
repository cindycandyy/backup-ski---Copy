<?php

namespace App\Http\Controllers;

use App\Models\AtasanKaryawan;
use App\Models\KpiCapaianKuartal;
use App\Models\KpiIndividu;
use App\Models\KpiRiwayatApproval;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Riwayat kronologis keputusan approve/reject/kembalikan, dipakai atasan & admin utk lihat
 * jejak sebelum ambil keputusan lanjutan.
 *
 * Guard kepemilikan: admin boleh lihat riwayat siapa pun, atasan HANYA boleh lihat riwayat
 * KPI/capaian milik karyawan yang di-assign ke dia (AtasanKaryawan, periode yang sama) --
 * pola sama persis AtasanKpiController::bolehDiproses() / PenilaianCapaianController::
 * diAssignKe(). Sebelumnya endpoint ini menerima ID mentah dari URL tanpa pengecekan sama
 * sekali, jadi atasan mana pun bisa membaca riwayat approval karyawan di luar timnya.
 */
class KpiRiwayatController extends Controller
{
    public function targetKpi(Request $request, int $kpiIndividuId): JsonResponse
    {
        $kpi = KpiIndividu::find($kpiIndividuId);

        if (! $kpi || ! $this->bolehLihat($request, $kpi->karyawan_id, $kpi->periode)) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Data tidak ditemukan atau bukan anggota tim Anda'], 404);
        }

        $data = $this->format(KpiRiwayatApproval::where('kpi_individu_id', $kpiIndividuId));

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    public function capaian(Request $request, int $kpiCapaianKuartalId): JsonResponse
    {
        $capaian = KpiCapaianKuartal::with('kpiIndividu')->find($kpiCapaianKuartalId);

        if (! $capaian || ! $capaian->kpiIndividu || ! $this->bolehLihat($request, $capaian->kpiIndividu->karyawan_id, $capaian->kpiIndividu->periode)) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Data tidak ditemukan atau bukan anggota tim Anda'], 404);
        }

        $data = $this->format(KpiRiwayatApproval::where('kpi_capaian_kuartal_id', $kpiCapaianKuartalId));

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    private function bolehLihat(Request $request, string $karyawanNik, int $periode): bool
    {
        if ($request->user()->hasRole('admin')) {
            return true;
        }

        $nik = $request->user()->nik;
        $atasan1 = AtasanKaryawan::where('karyawan_nik', $karyawanNik)->where('periode', $periode)->pluck('atasan_nik');

        // atasan langsung, atau atasannya atasan (Atasan 2 juga memutuskan, jadi perlu melihat jejaknya)
        return $atasan1->contains($nik) || AtasanKaryawan::where('atasan_nik', $nik)
            ->whereIn('karyawan_nik', $atasan1)
            ->where('periode', $periode)
            ->exists();
    }

    private function format($query)
    {
        return $query->orderBy('created_at')
            ->get()
            ->map(fn (KpiRiwayatApproval $r) => [
                'tingkat' => $r->tingkat,
                'aksi' => $r->aksi,
                'oleh' => $r->oleh,
                'catatan' => $r->catatan,
                'tanggal' => $r->created_at->translatedFormat('d M Y H:i'),
            ]);
    }
}
