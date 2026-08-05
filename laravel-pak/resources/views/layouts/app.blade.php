<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'PAK Laravel')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-size: 15px; }
        .kpi-progress-4seg { display:flex; width:160px; height:20px; border:1px solid #ccc; border-radius:3px; overflow:hidden; }
        .kpi-progress-4seg .seg { flex:1; border-right:1px solid #fff; }
        .kpi-progress-4seg .seg:last-child { border-right:none; }
        .kpi-quarter-labels { display:flex; width:160px; font-size:11px; text-align:center; color:#666; }
        .kpi-quarter-labels span { flex:1; }
        .kpi-avg-label { font-size:13px; margin-bottom:2px; }
        .employee-avatar-fallback {
            width:64px; height:64px; border-radius:50%; background:#3f51b5; color:#fff;
            display:flex; align-items:center; justify-content:center; font-size:24px; font-weight:bold;
        }
    </style>
</head>
<body class="bg-light">
    @auth
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4">
        <div class="container-fluid">
            <a class="navbar-brand" href="{{ route('dashboard') }}">PAK Laravel</a>
            <div class="d-flex align-items-center text-white gap-3">
                <span>{{ auth()->user()->nama }} ({{ auth()->user()->akses }})</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-light">Logout</button>
                </form>
            </div>
        </div>
    </nav>
    @endauth

    <div class="container pb-5">
        @yield('content')
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/error-helper.js') }}"></script>
    @yield('scripts')
</body>
</html>
