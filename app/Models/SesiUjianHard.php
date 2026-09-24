<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class SesiUjianHard extends Model
{
    use HasFactory;

    protected $table = 'sesi_ujian_hard';

    /** Dipakai kalau admin belum pernah mengatur durasi sama sekali (sistem lama: kerja_hard.php:14). */
    private const DURASI_MENIT_DEFAULT = 15;

    private const KEY_TGL_MULAI = 'hard_tgl_mulai';

    private const KEY_TGL_BERAKHIR = 'hard_tgl_berakhir';

    private const KEY_JAM_AWAL = 'hard_jam_awal';

    private const KEY_JAM_AKHIR = 'hard_jam_akhir';

    private const KEY_DURASI_MENIT = 'hard_durasi_menit';

    protected $fillable = [
        'nik',
        'tipe_hard_comp_id',
        'periode',
        'waktu_mulai',
        'waktu_akhir',
        'status',
    ];

    protected $casts = [
        'periode' => 'integer',
        'waktu_mulai' => 'datetime',
        'waktu_akhir' => 'datetime',
    ];

    public function tipe(): BelongsTo
    {
        return $this->belongsTo(TipeHardComp::class, 'tipe_hard_comp_id');
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nik', 'nik');
    }

    public function jawaban(): HasMany
    {
        return $this->hasMany(JawabanSesiHard::class);
    }

    public function isDisimpan(): bool
    {
        return $this->status === 'disimpan';
    }

    /**
     * Jadwal buka/tutup ujian, dibaca dari `settings` (Setting::get/set) -- satu-satunya
     * sumber, dipakai bersama oleh JadwalUjianHardController (admin, atur jadwal) dan
     * SesiUjianHardController (karyawan, mengerjakan ujian) supaya aturan buka/tutup
     * tidak pernah didefinisikan dua kali secara terpisah.
     *
     * @return array{tgl_mulai: string, tgl_berakhir: string, jam_awal: string, jam_akhir: string}
     */
    public static function jadwal(): array
    {
        return [
            'tgl_mulai' => Setting::get(self::KEY_TGL_MULAI, now()->toDateString()),
            'tgl_berakhir' => Setting::get(self::KEY_TGL_BERAKHIR, now()->toDateString()),
            'jam_awal' => Setting::get(self::KEY_JAM_AWAL, '08:00'),
            'jam_akhir' => Setting::get(self::KEY_JAM_AKHIR, '16:00'),
        ];
    }

    /** Durasi pengerjaan satu set soal, dalam menit -- diatur admin, berlaku sama rata ke semua karyawan. */
    public static function durasiMenit(): int
    {
        return (int) Setting::get(self::KEY_DURASI_MENIT, (string) self::DURASI_MENIT_DEFAULT);
    }

    /**
     * Alasan ujian tertutup saat ini, atau null kalau sedang terbuka -- persis logika
     * JadwalUjianHardController::alasanTertutup() sebelum diekstrak ke sini.
     *
     * Kalau $nik diisi dan karyawan itu punya PermintaanWaktuHard yang disetujui DAN sedang
     * berlaku (tanggal+jam sekarang ada di jendela yang disetujui), jendela jam normal
     * dilewati -- khusus utk karyawan itu, khusus utk saat itu saja (bukan flag permanen,
     * query at-request-time lewat PermintaanWaktuHard::approvedUntukSekarang()).
     *
     * @param  array{tgl_mulai: string, tgl_berakhir: string, jam_awal: string, jam_akhir: string}|null  $jadwal
     */
    public static function alasanTertutup(?array $jadwal = null, ?string $nik = null): ?string
    {
        if ($nik !== null && PermintaanWaktuHard::approvedUntukSekarang($nik)) {
            return null;
        }

        $jadwal ??= self::jadwal();
        $hariIni = now()->toDateString();

        if ($hariIni < $jadwal['tgl_mulai']) {
            return 'Belum masuk tanggal mulai ('.Carbon::parse($jadwal['tgl_mulai'])->translatedFormat('d F Y').').';
        }

        if ($hariIni > $jadwal['tgl_berakhir']) {
            return 'Sudah lewat tanggal berakhir ('.Carbon::parse($jadwal['tgl_berakhir'])->translatedFormat('d F Y').').';
        }

        $jamSekarang = now()->format('H:i');

        if ($jamSekarang < $jadwal['jam_awal'] || $jamSekarang > $jadwal['jam_akhir']) {
            return 'Di luar jam pengerjaan ('.$jadwal['jam_awal'].' - '.$jadwal['jam_akhir'].').';
        }

        return null;
    }

    public static function sedangTerbuka(?string $nik = null): bool
    {
        return self::alasanTertutup(nik: $nik) === null;
    }
}
