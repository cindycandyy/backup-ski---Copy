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
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                    <img src="{{ asset('images/petrosida-logo.png') }}" alt="PT Petrosida Gresik" class="h-7 w-auto shrink-0">
                    <span class="hidden md:block text-xs font-semibold text-slate-400 uppercase tracking-wide leading-tight border-l border-slate-200 pl-2.5">Penilaian<br>Akhir Karyawan</span>
                </a>
            </div>

            <div class="flex items-center gap-3 text-sm shrink-0">
                @if($adaTugasJustifikasiSvp ?? false)
                @php $justifikasiAktif = request()->routeIs('justifikasi.index'); @endphp
                <a id="navJustifikasiLink" href="{{ route('justifikasi.index') }}" class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg transition-colors {{ $justifikasiAktif ? 'bg-teal-50 text-teal-700' : 'text-slate-600 hover:text-teal-700 hover:bg-teal-50/70' }}" title="Justifikasi Nilai PAK">
                    <span id="navJustifikasiIcon"></span>
                    <span class="text-sm font-medium">Justifikasi Nilai PAK</span>
                </a>
                @elseif($adaTugasJustifikasiDireksi ?? false)
                @php $justifikasiDireksiAktif = request()->routeIs('justifikasi.direksi.*'); @endphp
                <a id="navJustifikasiLink" href="{{ route('justifikasi.direksi.index') }}" class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg transition-colors {{ $justifikasiDireksiAktif ? 'bg-teal-50 text-teal-700' : 'text-slate-600 hover:text-teal-700 hover:bg-teal-50/70' }}" title="Justifikasi SVP &amp; VP">
                    <span id="navJustifikasiIcon"></span>
                    <span class="text-sm font-medium">Justifikasi SVP &amp; VP</span>
                </a>
                @endif
                <a href="{{ route('panduan') }}" class="hidden sm:flex items-center gap-1.5 text-slate-500 hover:text-slate-700 px-2 py-1.5 rounded-lg hover:bg-slate-50" title="Cara pakai aplikasi ini">
                    <span id="navPanduanIcon"></span>
                    <span class="text-sm font-medium">Panduan</span>
                </a>
                <div class="relative inline-flex" x-data="notifBel()" @keydown.escape.window="buka = false" @click.outside="buka = false">
                    <button type="button" class="relative text-slate-400 hover:text-slate-700 p-1.5" @click="toggle()"
                            :aria-expanded="buka" aria-label="Notifikasi tugas pending">
                        <span id="navBellIcon"></span>
                        @if($jumlahTugasPending > 0)
                        <span class="absolute top-0 right-0 inline-flex items-center justify-center min-w-[1.1rem] h-[1.1rem] px-1 rounded-full bg-rose-600 text-white text-[0.65rem] font-bold leading-none">{{ $jumlahTugasPending > 99 ? '99+' : $jumlahTugasPending }}</span>
                        @endif
                    </button>
                    <div x-show="buka" x-transition x-cloak class="notif-bel-panel">
                        <div class="px-3 pb-2 mb-1 border-b border-slate-100 text-sm font-semibold text-slate-700">Notifikasi</div>
                        <p class="px-3 py-4 text-sm text-slate-400" x-show="loading">Memuat&hellip;</p>
                        <p class="px-3 py-4 text-sm text-slate-400" x-show="!loading && daftar.length === 0">Tidak ada tugas yang menunggu.</p>
                        <template x-for="n in daftar" :key="n.label + '-' + n.route">
                            <a :href="n.route" class="flex items-start gap-3 px-3 py-2.5 hover:bg-teal-50 transition-colors">
                                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-600" x-html="ikon(n.ikon)"></span>
                                <span class="min-w-0">
                                    <span class="flex items-center gap-2">
                                        <span class="text-sm font-semibold text-slate-800" x-text="n.label"></span>
                                        <span class="badge-warning" x-text="n.jumlah"></span>
                                    </span>
                                    <span class="block text-xs text-slate-500 mt-0.5" x-text="n.tanpa_angka ? n.deskripsi : (n.jumlah + ' ' + n.deskripsi)"></span>
                                </span>
                            </a>
                        </template>
                    </div>
                </div>
                <div class="hidden sm:block w-px h-8 bg-slate-200"></div>

                <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 hover:opacity-80 transition min-w-0">
                    @if(auth()->user()->foto)
                    <img src="{{ asset('storage/fotoProfil/'.auth()->user()->foto) }}" alt="Foto profil {{ auth()->user()->nama }}" class="h-9 w-9 rounded-full object-cover shrink-0">
                    @else
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-teal-600 text-white text-sm font-bold shrink-0">
                        {{ strtoupper(substr(auth()->user()->nama, 0, 1)) }}
                    </span>
                    @endif
                    <div class="text-left hidden sm:block min-w-0 max-w-[12rem]">
                        <div class="font-semibold leading-tight truncate">{{ auth()->user()->nama }}</div>
                        <div class="text-slate-500 text-xs leading-tight truncate">{{ auth()->user()->jabatan ?? 'Belum diatur' }}</div>
                    </div>
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-slate-400 hover:text-rose-600 hover:bg-rose-50 p-1.5 rounded-lg transition-colors" title="Keluar dari akun" aria-label="Logout">
                        <span id="navLogoutIcon"></span>
                    </button>
                </form>
            </div>
        </div>
    </nav>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var bell = document.getElementById('navBellIcon');
            if (bell) bell.innerHTML = pakIcon(LucideIcons.Bell);
            var panduan = document.getElementById('navPanduanIcon');
            if (panduan) panduan.innerHTML = pakIcon(LucideIcons.HelpCircle);
            var justifikasiIcon = document.getElementById('navJustifikasiIcon');
            if (justifikasiIcon) justifikasiIcon.innerHTML = pakIcon(LucideIcons.Trophy);
            var searchIcon = document.getElementById('navSearchIcon');
            if (searchIcon) searchIcon.innerHTML = pakIcon(LucideIcons.Search);
            var toggle = document.getElementById('navSidebarToggle');
            if (toggle) toggle.innerHTML = pakIcon(LucideIcons.Menu);
            var logout = document.getElementById('navLogoutIcon');
            if (logout) logout.innerHTML = pakIcon(LucideIcons.LogOut);
        });

        function notifBel() {
            return {
                buka: false,
                loading: false,
                loaded: false,
                daftar: [],
                toggle() {
                    this.buka = !this.buka;
                    if (this.buka && !this.loaded) this.muat();
                },
                muat() {
                    this.loading = true;
                    fetch("{{ route('notifikasi') }}", { headers: { 'Accept': 'application/json' } })
                        .then(r => r.json())
                        .then(res => { this.daftar = res.data || []; this.loaded = true; })
                        .finally(() => { this.loading = false; });
                },
                ikon(nama) {
                    var node = LucideIcons[nama];
                    return node ? pakIcon(node, 16) : '';
                },
            };
        }
    </script>
    @endauth

    @if($adminSidebar ?? false)
    @php
    $navUtama = [
        ['route' => 'dashboard', 'title' => 'Dashboard', 'ikon' => 'LayoutDashboard'],
        ['route' => 'laporan.kpi.index', 'title' => 'KPI', 'sub' => 'Target & capaian kinerja', 'ikon' => 'ChartColumn', 'badge' => $sidebarBadgeKpi ?? 0],
        ['route' => 'soft-comp.index', 'title' => 'Soft Comp', 'sub' => 'Penilaian sikap kerja', 'ikon' => 'ChartLine'],
        ['route' => 'hard-comp.index', 'title' => 'HardComp', 'sub' => 'Ujian pengetahuan kerja', 'ikon' => 'FilePen'],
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

        <main class="flex-1 min-w-0 px-4 sm:px-6 py-8">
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
    @include('components.pengumuman-penilaian')
    @endauth

    {{-- Modal/tab kini ditangani Alpine.js (dimuat lewat @vite di atas) + JS murni, bukan Bootstrap lagi. --}}
    <script>window.PAK_HANYA_Q4 = @json(\App\Models\Setting::hanyaQ4());</script>
    <script src="{{ asset('js/error-helper.js') }}?v={{ filemtime(public_path('js/error-helper.js')) }}"></script>
    @yield('scripts')
</body>
</html>
