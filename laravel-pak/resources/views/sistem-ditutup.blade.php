<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Demo Sistem Ditutup - PAK</title>
    {{-- Gaya sendiri (tanpa Vite/Tailwind): halaman ini harus tetap tampil rapi tanpa bergantung pada build CSS. --}}
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; box-sizing: border-box; background: #f1f5f9; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color: #0f172a; }
        main { width: 100%; max-width: 420px; background: #fff; border-radius: 16px; box-shadow: 0 20px 40px rgba(15, 23, 42, .12); padding: 40px 32px; text-align: center; box-sizing: border-box; }
        .ikon { width: 56px; height: 56px; margin: 0 auto; border-radius: 50%; background: #fef3c7; color: #d97706; display: flex; align-items: center; justify-content: center; }
        h1 { margin: 20px 0 0; font-size: 20px; font-weight: 600; }
        p { margin: 8px 0 0; font-size: 14px; line-height: 1.5; color: #475569; }
        a { display: inline-block; margin-top: 24px; font-size: 14px; color: #64748b; }
    </style>
</head>
<body>
    <main>
        <div class="ikon">
            <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
            </svg>
        </div>
        <h1>Demo sistem ditutup</h1>
        <p>{{ $pesan ?: 'Terima kasih sudah mencoba. Akun Anda tidak dapat digunakan lagi pada demo ini.' }}</p>
        <a href="{{ route('login') }}">Kembali ke halaman login</a>
    </main>
</body>
</html>
