{{--
    Partial konten error, dipakai oleh 403/404/419.blade.php -- masing-masing mengoper
    $kode/$ikon/$kelasIkon/$judul/$pesan. $kelasIkon HARUS berisi kombinasi class Tailwind
    LENGKAP (bukan disusun dari variabel warna terpisah), karena Tailwind v4 memindai file
    blade secara statis -- "bg-{{ $warna }}-50" tidak akan terdeteksi compiler dan gagal
    ter-generate di CSS output.
--}}
<div class="min-h-[60vh] flex items-center justify-center py-12">
    <div class="max-w-md w-full text-center">
        <div class="mx-auto mb-6 inline-flex h-16 w-16 items-center justify-center rounded-2xl {{ $kelasIkon }}" data-ikon="{{ $ikon }}"></div>
        <p class="text-xs font-semibold uppercase tracking-[0.1em] {{ $kelasLabel }} mb-2">Error {{ $kode }}</p>
        <h1 class="text-2xl font-bold text-slate-900 mb-2">{{ $judul }}</h1>
        <p class="text-slate-500 mb-8">{{ $pesan }}</p>
        <a href="{{ route('dashboard') }}" class="btn-primary">Ke Dashboard</a>
    </div>
</div>
