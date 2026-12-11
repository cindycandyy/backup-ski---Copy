<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanJawabanPenilaianSoftCompRequest;
use App\Models\AtasanKaryawan;
use App\Models\JawabanSoftComp;
use App\Models\PenilaiSoftComp;
use App\Models\PenilaianDetailSoftComp;
use App\Models\PenilaianSoftComp;
use App\Models\Setting;
use App\Models\StandarSoftComp;
use App\Models\User;
use App\Services\PilihanPenilaiSoftComp;
use App\Services\SoftKkjScoreCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Port dari penilaian_admin.php (sisi penilai), penilai.php, prosesNilai.php.
 *
 * Beda dari SKI: tidak ada tahap approval/verifikasi terpisah (dikonfirmasi user) --
 * begitu semua penilai yang ditugaskan (penilai_soft_comp) submit final, agregasi ke
 * hasil_penilaian_soft_comp langsung terpicu di submitFinal(). Juga tidak ada quarter
 * (Soft Comp/KKJ legacy hanya berperiode tahun) dan tidak ada gate evidence (Soft Comp
 * legacy tidak mensyaratkan evidence sebelum dinilai, beda dari SKI).
 *
 * Pola guard & upsert sama persis PenilaianSkiController: kepemilikan eksplisit
 * (nikpenilai = auth()->nik) di semua endpoint, upsert per soal, firstOrCreate sesi.
 */
class PenilaianSoftCompController extends Controller
{
    public function __construct(
        private readonly SoftKkjScoreCalculator $calculator,
        private readonly PilihanPenilaiSoftComp $pilihan,
    ) {}

    private function periodeAktif(): int
    {
        return (int) Setting::get('periode_aktif', (string) now()->year);
    }

    public function index(): View
    {
        return view('penilaian-soft-comp.index');
    }

    public function kandidat(Request $request): JsonResponse
    {
        $saya = $request->user();
        $periode = $this->periodeAktif();
        $adaSisa = $this->pilihan->sisa($saya, $periode) > 0;
        $sesamaLevel = $adaSisa ? $this->pilihan->kandidatSesamaLevel($saya, $periode) : collect();
        $nikSesama = $sesamaLevel->pluck('nik');
        $list = $adaSisa
            ? $this->pilihan->kandidat($saya, $periode)
                ->reject(fn (User $u) => $nikSesama->contains($u->nik))
                ->shuffle()
                ->take(6)
            : collect();

        $format = fn (User $u) => [
            'nik' => $u->nik,
            'nama' => $u->nama,
            'jabatan' => $u->jabatan,
            'departemen' => $u->departemenRef?->nama,
        ];

        return response()->json([
            'pesan' => 'berhasil',
            'label_level' => $this->pilihan->levelPimpinan($saya),
            'label_setara' => $this->pilihan->jabatanSetara($this->pilihan->levelPimpinan($saya)),
            'sesama_level' => $sesamaLevel->map($format)->values(),
            'data' => $list->map($format)->values(),
        ]);
    }

    public function pilih(Request $request): JsonResponse
    {
        $validated = $request->validate(['nik' => ['required', 'string', 'max:20']]);
        $error = $this->pilihan->pilih($request->user(), $validated['nik'], $this->periodeAktif());

        return $error
            ? response()->json(['pesan' => 'gagal', 'error' => $error], 422)
            : response()->json(['pesan' => 'berhasil']);
    }

    /** Daftar pegawai yang harus dinilai oleh penilai login (dicari lewat slot penilai_1..8) + status. */
    public function dataTugas(Request $request): JsonResponse
    {
        $saya = $request->user();
        $nikPenilai = $saya->nik;
        $deptSaya = $saya->departemen_id;
        $periode = (int) $request->query('periode', $this->periodeAktif());
        $bawahanSaya = AtasanKaryawan::where('atasan_nik', $nikPenilai)
            ->where('periode', $periode)
            ->pluck('karyawan_nik');

        $tugas = PenilaiSoftComp::where('periode', $periode)
            ->dinilaiOleh($nikPenilai)
            ->where('nik', '!=', $nikPenilai)
            ->get()
            ->map(function (PenilaiSoftComp $p) use ($nikPenilai, $deptSaya, $periode, $bawahanSaya) {
                $pegawai = User::firstWhere('nik', $p->nik);
                $wajib = ($deptSaya !== null && $pegawai?->departemen_id === $deptSaya)
                    || $bawahanSaya->contains($p->nik);

                $sesi = PenilaianSoftComp::where('nikpenilai', $nikPenilai)
                    ->where('nik', $p->nik)
                    ->where('periode', $periode)
                    ->first();

                return [
                    'nik' => $p->nik,
                    'nama' => $pegawai->nama ?? '-',
                    'jabatan' => $pegawai->jabatan ?? '-',
                    'kelompok' => $wajib ? 'unit' : 'pilihan',
                    'idpenilaian' => $sesi?->idpenilaian,
                    'tersimpan' => $sesi?->tersimpan ?? 'n',
                    'status' => $sesi?->status,
                ];
            });

        return response()->json([
            'pesan' => 'berhasil',
            'data' => $tugas,
            'sisa_pilihan' => $periode === $this->periodeAktif() ? $this->pilihan->sisa($saya, $periode) : 0,
        ]);
    }

    /** Mulai sesi penilaian baru (firstOrCreate, bukan insert polos supaya tidak duplikat kalau diklik 2x). */
    public function mulai(Request $request): JsonResponse
    {
        $nikPenilai = $request->user()->nik;
        $validated = $request->validate([
            'nik' => ['required', 'string', 'max:20'],
            'periode' => ['required', 'digits:4'],
        ]);

        if ($validated['nik'] === $nikPenilai) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Tidak dapat menilai diri sendiri.'], 422);
        }

        $ditugaskan = PenilaiSoftComp::where('nik', $validated['nik'])
            ->where('periode', $validated['periode'])
            ->where(function ($q) use ($nikPenilai) {
                foreach (PenilaiSoftComp::SLOT_KEYS as $slot) {
                    $q->orWhere($slot, $nikPenilai);
                }
            })
            ->exists();

        if (! $ditugaskan) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Anda tidak ditugaskan menilai pegawai ini.'], 403);
        }

        $sesi = PenilaianSoftComp::firstOrCreate(
            ['nikpenilai' => $nikPenilai, 'nik' => $validated['nik'], 'periode' => $validated['periode']],
            ['tgl' => now(), 'status' => 'proses', 'tersimpan' => 'n']
        );

        return response()->json(['pesan' => 'berhasil', 'idpenilaian' => $sesi->idpenilaian]);
    }

    public function show(Request $request, PenilaianSoftComp $penilaian): View
    {
        if ($penilaian->nikpenilai !== $request->user()->nik) {
            abort(403, 'Anda tidak memiliki akses ke sesi penilaian ini.');
        }

        return view('penilaian-soft-comp.show', ['penilaian' => $penilaian]);
    }

    /** Soal standar (grouped by tipe) yang berlaku utk jabatan pegawai yang dinilai + opsi jawaban + jawaban tersimpan. */
    public function dataSoal(Request $request, PenilaianSoftComp $penilaian): JsonResponse
    {
        if ($penilaian->nikpenilai !== $request->user()->nik) {
            abort(403, 'Anda tidak memiliki akses ke sesi penilaian ini.');
        }

        $jabatanId = User::firstWhere('nik', $penilaian->nik)?->jabatan_id;

        $standarList = StandarSoftComp::with(['soal.tipe', 'soal.jawaban'])
            ->berlaku()
            ->where('jabatan_id', $jabatanId)
            ->get();

        $jawabanTersimpan = $penilaian->detail()->pluck('jawaban_soft_comp_id', 'soal_soft_comp_id');

        $data = $standarList->groupBy(fn (StandarSoftComp $s) => $s->soal->tipe->nama ?? '-')
            ->map(function ($group) use ($jawabanTersimpan) {
                return $group->map(function (StandarSoftComp $s) use ($jawabanTersimpan) {
                    $soal = $s->soal;

                    return [
                        'soal_soft_comp_id' => $soal->id,
                        'kompetensi' => $soal->kompetensi,
                        'deskripsi' => $soal->deskripsi,
                        'opsi' => $soal->jawaban->map(fn (JawabanSoftComp $j) => [
                            'id' => $j->id,
                            'jawaban' => $j->jawaban,
                            'keterangan' => $j->keterangan,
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

    /** Upsert 1 jawaban per soal. */
    public function simpanJawaban(SimpanJawabanPenilaianSoftCompRequest $request, PenilaianSoftComp $penilaian): JsonResponse
    {
        if ($penilaian->nikpenilai !== $request->user()->nik) {
            abort(403, 'Anda tidak memiliki akses ke sesi penilaian ini.');
        }

        if ($penilaian->isTersimpan()) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Penilaian ini sudah final, tidak bisa diedit lagi.'], 422);
        }

        $validated = $request->validated();
        $jawaban = JawabanSoftComp::find($validated['jawaban_soft_comp_id']);

        PenilaianDetailSoftComp::updateOrCreate(
            ['penilaian_soft_comp_id' => $penilaian->idpenilaian, 'soal_soft_comp_id' => $validated['soal_soft_comp_id']],
            ['jawaban_soft_comp_id' => $jawaban->id, 'bobot' => $jawaban->bobot]
        );

        return response()->json(['pesan' => 'berhasil']);
    }

    /** Validasi kelengkapan lalu finalisasi + trigger agregasi (menggantikan tombol admin prosesNilai.php manual). */
    public function submitFinal(Request $request, PenilaianSoftComp $penilaian): JsonResponse
    {
        if ($penilaian->nikpenilai !== $request->user()->nik) {
            abort(403, 'Anda tidak memiliki akses ke sesi penilaian ini.');
        }

        if ($penilaian->isTersimpan()) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Penilaian ini sudah final.'], 422);
        }

        $jabatanId = User::firstWhere('nik', $penilaian->nik)?->jabatan_id;
        $soalIds = StandarSoftComp::berlaku()->where('jabatan_id', $jabatanId)->pluck('soal_soft_comp_id');
        $jmlSoal = $soalIds->count();
        $jmlJawaban = $penilaian->detail()->whereIn('soal_soft_comp_id', $soalIds)->count();

        if ($jmlSoal !== $jmlJawaban) {
            return response()->json([
                'pesan' => 'gagal',
                'error' => "Cek kembali penilaian Anda: {$jmlJawaban} dari {$jmlSoal} soal sudah dijawab. Semua soal wajib dijawab sebelum disimpan final.",
            ], 422);
        }

        $penilaian->update(['tersimpan' => 'y', 'status' => 'selesai']);

        $this->calculator->agregasi($penilaian->nik, $penilaian->periode);

        return response()->json(['pesan' => 'berhasil']);
    }
}
