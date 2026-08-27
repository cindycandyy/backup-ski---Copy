<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'PAK Laravel')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    @auth
    <nav class="bg-white border-b border-slate-200 text-slate-900">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 py-3.5 flex items-center justify-between gap-4">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-bold text-lg tracking-tight shrink-0">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-teal-600 text-white text-sm">PAK</span>
                <span class="hidden sm:inline">Penilaian Akhir Karyawan</span>
            </a>

            <div class="flex items-center gap-3 text-sm shrink-0">
                <a href="{{ route('panduan') }}" id="navPanduanIcon" class="text-slate-400 hover:text-slate-700 p-1.5" title="Cara pakai aplikasi ini"></a>
                <span class="relative inline-flex">
                    <span id="navBellIcon" class="text-slate-400 hover:text-slate-700 cursor-default p-1.5"
                          title="{{ $jumlahTugasPending > 0 ? $jumlahTugasPending.' tugas menunggu Anda' : 'Tidak ada tugas yang menunggu' }}"></span>
                    @if($jumlahTugasPending > 0)
                    <span class="absolute top-0 right-0 inline-flex items-center justify-center min-w-[1.1rem] h-[1.1rem] px-1 rounded-full bg-rose-600 text-white text-[0.65rem] font-bold leading-none">{{ $jumlahTugasPending > 99 ? '99+' : $jumlahTugasPending }}</span>
                    @endif
                </span>
                <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 hover:opacity-80 transition">
                    @if(auth()->user()->foto)
                    <img src="{{ asset('storage/fotoProfil/'.auth()->user()->foto) }}" alt="Foto profil {{ auth()->user()->nama }}" class="h-9 w-9 rounded-full object-cover shrink-0">
                    @else
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-teal-600 text-white text-sm font-bold shrink-0">
                        {{ strtoupper(substr(auth()->user()->nama, 0, 1)) }}
                    </span>
                    @endif
                    <div class="text-right hidden sm:block">
                        <div class="font-semibold leading-tight">{{ auth()->user()->nama }}</div>
                        <div class="text-slate-500 text-xs leading-tight">{{ auth()->user()->jabatan ?? 'Belum diatur' }}</div>
                    </div>
                </a>
            </div>
        </div>
    </nav>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var bell = document.getElementById('navBellIcon');
            if (bell) bell.innerHTML = pakIcon(LucideIcons.Bell);
            var panduan = document.getElementById('navPanduanIcon');
            if (panduan) panduan.innerHTML = pakIcon(LucideIcons.HelpCircle);
            var searchIcon = document.getElementById('navSearchIcon');
            if (searchIcon) searchIcon.innerHTML = pakIcon(LucideIcons.Search);
        });
    </script>
    @endauth

    <main class="max-w-5xl mx-auto px-4 sm:px-6 py-8">
        @hasSection('page-title')
        <div class="mb-6 flex items-start justify-between gap-4 flex-wrap">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">@yield('page-title')</h1>
                @hasSection('page-subtitle')
                <p class="text-sm text-slate-500 mt-1">@yield('page-subtitle')</p>
                @endif
            </div>
            @hasSection('page-actions')
            {{-- x-data kosong: menandai subtree ini sebagai scope Alpine supaya tombol
                 aksi yang memakai $store (mis. tombol tambah di Data Pegawai & Jabatan)
                 ikut diproses Alpine. --}}
            <div class="flex gap-2" x-data>@yield('page-actions')</div>
            @endif
        </div>
        @endif
        @yield('content')
    </main>

    @auth
    @include('components.konfirmasi-hapus')
    @include('components.info-popup')
    @endauth

    {{-- Modal/tab kini ditangani Alpine.js (dimuat lewat @vite di atas) + JS murni, bukan Bootstrap lagi. --}}
    <script src="{{ asset('js/error-helper.js') }}"></script>
    @yield('scripts')
</body>
</html>
