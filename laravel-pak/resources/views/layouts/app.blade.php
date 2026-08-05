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
    <nav class="bg-slate-900 text-white">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-3.5 flex items-center justify-between gap-4">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-bold text-lg tracking-tight">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-500 text-white text-sm">PAK</span>
                <span class="hidden sm:inline">Penilaian Akhir Karyawan</span>
            </a>
            <div class="flex items-center gap-4 text-sm">
                <div class="text-right hidden sm:block">
                    <div class="font-semibold leading-tight">{{ auth()->user()->nama }}</div>
                    <div class="text-slate-400 text-xs leading-tight capitalize">{{ auth()->user()->akses }}</div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn-secondary btn-sm !bg-slate-800 !border-slate-700 !text-white hover:!bg-slate-700">
                        Logout
                    </button>
                </form>
            </div>
        </div>
    </nav>
    @endauth

    <main class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
        @yield('content')
    </main>

    {{-- Bootstrap JS dipertahankan HANYA untuk perilaku modal/tab (data-bs-toggle, dst) yang dipakai
         beberapa view -- CSS Bootstrap sudah dilepas total, digantikan Tailwind di atas. --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/error-helper.js') }}"></script>
    @yield('scripts')
</body>
</html>
