{{--
    Kerangka bersama seluruh export PDF (dompdf). Gaya diambil dari ski/hasil/pdf.blade.php
    yang lebih dulu ada, supaya semua laporan tampil seragam.
    Dipakai dengan @extends + section 'judul', 'sub', dan 'tabel'.
--}}
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>@yield('judul')</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; color: #1e293b; }
        h1 { font-size: 16px; margin-bottom: 2px; }
        p.sub { margin-top: 0; color: #475569; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background-color: #1e293b; color: #fff; }
        tr:nth-child(even) { background-color: #f8fafc; }
        td.center, th.center { text-align: center; }
    </style>
</head>
<body>
    <h1>@yield('judul')</h1>
    <p class="sub">@yield('sub')</p>

    @yield('tabel')
</body>
</html>
