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
    @php $adminSidebar = auth()->user()->hasRole('admin'); @endphp
    <nav class="bg-white border-b border-slate-200 text-slate-900">
        <div class="{{ $adminSidebar ? 'px-4 sm:px-6' : 'max-w-5xl mx-auto px-4 sm:px-6' }} py-3.5 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 shrink-0">
                @if($adminSidebar)
                <button type="button" id="navSidebarToggle" class="lg:hidden text-slate-500 hover:text-slate-700 p-1.5" title="Buka menu" aria-label="Buka menu navigasi"></button>
                @endif
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-bold text-lg tracking-tight">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-teal-600 text-white text-sm shrink-0">PAK</span>
                    <span>Penilaian Akhir Karyawan</span>
                </a>
            </div>

            <div class="flex items-center gap-3 text-sm shrink-0">
                <a href="{{ route('panduan') }}" class="hidden sm:flex items-center gap-1.5 text-slate-500 hover:text-slate-700 px-2 py-1.5 rounded-lg hover:bg-slate-50" title="Cara pakai aplikasi ini">
                    <span id="navPanduanIcon"></span>
                    <span class="text-sm font-medium">Panduan</span>
                </a>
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
            var toggle = document.getElementById('navSidebarToggle');
            if (toggle) toggle.innerHTML = pakIcon(LucideIcons.Menu);
        });
    </script>
    @endauth

    @if($adminSidebar ?? false)
    @php
    $navUtama = [
        ['route' => 'dashboard', 'title' => 'Dashboard', 'ikon' => 'LayoutDashboard'],
        ['route' => 'laporan.kpi.index', 'title' => 'KPI', 'sub' => 'Target & capaian kinerja', 'ikon' => 'ChartColumn', 'badge' => $sidebarBadgeKpi ?? 0],
        ['route' => 'soft-comp.index', 'title' => 'Soft Comp', 'sub' => 'Penilaian sikap kerja', 'ikon' => 'ChartLine'],
        ['route' => 'hard-comp.index', 'title' => 'HardComp', 'sub' => 'Ujian pengetahuan kerja', 'ikon' => 'FilePen', 'badge' => $sidebarBadgeHardComp ?? 0],
        ['route' => 'laporan.nilai-pak.index', 'title' => 'Penilaian Gabungan (PAK)', 'sub' => 'Nilai akhir kinerja karyawan', 'ikon' => 'Trophy'],
    ];
    $navData = [
        ['route' => 'master-data.index', 'title' => 'Master Data', 'sub' => 'Data pegawai & pengaturan', 'ikon' => 'Database'],
    ];
    @endphp
    <div class="lg:flex">
        <aside id="sidebarAdmin"
               class="hidden lg:flex lg:flex-col w-64 shrink-0 bg-white border-r border-slate-200 lg:min-h-[calc(100vh-61px)]
                      fixed lg:sticky top-[61px] left-0 z-30 h-[calc(100vh-61px)] lg:h-auto overflow-y-auto">
            <nav class="p-3 flex-1">
                <p class="px-3 pt-2 pb-1.5 text-xs font-semibold uppercase tracking-wide text-slate-400">Menu</p>
                @foreach($navUtama as $item)
                @php $aktif = request()->routeIs($item['route'].'*'); @endphp
                <a href="{{ route($item['route']) }}"
                   class="flex items-start gap-2.5 px-3 py-2.5 mb-0.5 rounded-lg transition
                          {{ $aktif ? 'bg-teal-50 text-teal-700' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                    <span class="shrink-0 mt-0.5 {{ $aktif ? 'text-teal-600' : 'text-slate-400' }}" data-ikon="{{ $item['ikon'] }}"></span>
                    <span class="flex-1 min-w-0">
                        <span class="block text-sm font-semibold">{{ $item['title'] }}</span>
                        @if(!empty($item['sub']))
                        <span class="block text-xs {{ $aktif ? 'text-teal-600/80' : 'text-slate-400' }}">{{ $item['sub'] }}</span>
                        @endif
                    </span>
                    @if(!empty($item['badge']))
                    <span class="shrink-0 inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1.5 rounded-full bg-rose-600 text-white text-[0.7rem] font-bold leading-none">{{ $item['badge'] > 99 ? '99+' : $item['badge'] }}</span>
                    @endif
                </a>
                @endforeach

                <p class="px-3 pt-4 pb-1.5 text-xs font-semibold uppercase tracking-wide text-slate-400">Data</p>
                @foreach($navData as $item)
                @php $aktif = request()->routeIs($item['route'].'*'); @endphp
                <a href="{{ route($item['route']) }}"
                   class="flex items-start gap-2.5 px-3 py-2.5 mb-0.5 rounded-lg transition
                          {{ $aktif ? 'bg-teal-50 text-teal-700' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                    <span class="shrink-0 mt-0.5 {{ $aktif ? 'text-teal-600' : 'text-slate-400' }}" data-ikon="{{ $item['ikon'] }}"></span>
                    <span class="flex-1 min-w-0">
                        <span class="block text-sm font-semibold">{{ $item['title'] }}</span>
                        @if(!empty($item['sub']))
                        <span class="block text-xs {{ $aktif ? 'text-teal-600/80' : 'text-slate-400' }}">{{ $item['sub'] }}</span>
                        @endif
                    </span>
                </a>
                @endforeach
            </nav>
        </aside>
        <div id="sidebarOverlay" class="hidden fixed inset-0 bg-slate-900/30 z-20 lg:hidden"></div>

        <main class="flex-1 min-w-0 px-4 sm:px-6 py-8 max-w-5xl mx-auto lg:mx-0">
            @hasSection('page-title')
            <div class="mb-6 flex items-start justify-between gap-4 flex-wrap">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">@yield('page-title')</h1>
                    @hasSection('page-subtitle')
                    <p class="text-sm text-slate-500 mt-1">@yield('page-subtitle')</p>
                    @endif
                </div>
                @hasSection('page-actions')
                <div class="flex gap-2" x-data>@yield('page-actions')</div>
                @endif
            </div>
            @endif
            @yield('content')
        </main>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('#sidebarAdmin [data-ikon]').forEach(function (el) {
                var node = LucideIcons[el.getAttribute('data-ikon')];
                if (node) el.innerHTML = pakIcon(node, 18);
            });
            var toggle = document.getElementById('navSidebarToggle');
            var sidebar = document.getElementById('sidebarAdmin');
            var overlay = document.getElementById('sidebarOverlay');
            function tutup() {
                sidebar.classList.add('hidden');
                overlay.classList.add('hidden');
            }
            if (toggle && sidebar && overlay) {
                toggle.addEventListener('click', function () {
                    sidebar.classList.remove('hidden');
                    overlay.classList.remove('hidden');
                });
                overlay.addEventListener('click', tutup);
            }
        });
    </script>
    @else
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
    @endif

    @auth
    @include('components.konfirmasi-hapus')
    @include('components.info-popup')
    @endauth

    {{-- Modal/tab kini ditangani Alpine.js (dimuat lewat @vite di atas) + JS murni, bukan Bootstrap lagi. --}}
    <script src="{{ asset('js/error-helper.js') }}"></script>
    @yield('scripts')
</body>
</html>
