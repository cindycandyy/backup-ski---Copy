<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureHasRole::class,
        ]);

        // Server ini diakses lewat reverse proxy (Cloudflare Tunnel) -- tanpa ini Laravel
        // salah deteksi skema koneksi (HTTP bukan HTTPS), bikin cookie/CSRF gagal & request
        // fetch AJAX macet diam-diam. Aman percaya semua proxy krn server tidak diekspos
        // langsung ke internet, hanya lewat tunnel.
        $middleware->trustProxies(at: '*');

        // Penutupan sistem terjadwal lewat Setting admin (default: tidak aktif).
        $middleware->web(append: [\App\Http\Middleware\TutupSistem::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        /*
         * Terjemahkan exception framework jadi pesan berbahasa Indonesia yang dimengerti
         * tim SDM. Tanpa ini, route-model binding yang gagal memunculkan teks internal
         * Laravel apa adanya di kotak alert, mis:
         *     "No query results for model [App\Models\User] 3"
         *
         * Hanya berlaku untuk request yang meminta JSON (semua aksi fetch di app ini),
         * supaya halaman web biasa & halaman error Laravel tidak ikut berubah.
         *
         * Bentuk respons memakai kunci `error` -- bukan `message` -- karena
         * extractErrorMessage() di public/js/error-helper.js sudah memprioritaskan
         * data.error, jadi sisi klien tidak perlu diubah sama sekali.
         */
        $exceptions->render(function (ModelNotFoundException $e, Request $request) {
            if (! $request->expectsJson()) {
                return null;
            }

            return response()->json([
                'pesan' => 'gagal',
                'error' => 'Data yang dimaksud sudah tidak ada. Mungkin sudah dihapus dari perangkat/tab lain.',
            ], 404);
        });

        $exceptions->render(function (AuthorizationException $e, Request $request) {
            if (! $request->expectsJson()) {
                return null;
            }

            return response()->json([
                'pesan' => 'gagal',
                'error' => 'Anda tidak memiliki akses untuk melakukan tindakan ini.',
            ], 403);
        });

        /*
         * abort(403) tanpa argumen pesan menghasilkan teks default Symfony berbahasa
         * Inggris ("This action is unauthorized.") atau string kosong. Kalau abort()
         * sudah membawa pesan sendiri, pesan itu dipertahankan -- yang diganti hanya
         * yang kosong atau masih bawaan bahasa Inggris.
         */
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if (! $request->expectsJson()) {
                return null;
            }

            $status = $e->getStatusCode();
            $pesan = trim($e->getMessage());

            $bawaanInggris = [
                '',
                'This action is unauthorized.',
                'Unauthenticated.',
                'Forbidden',
                'Not Found',
                'Server Error',
            ];

            /*
             * Route-model binding yang gagal dibungkus Laravel jadi NotFoundHttpException
             * yang MEMBAWA pesan asli ModelNotFoundException ("No query results for model
             * [App\Models\Jabatan] 6"). Karena itu pesannya harus dikenali di sini juga --
             * handler ModelNotFoundException di atas tidak pernah kebagian menanganinya.
             */
            $bocorInternal = str_contains($pesan, 'No query results for model')
                || str_contains($pesan, 'App\\Models\\');

            if (! $bocorInternal && ! in_array($pesan, $bawaanInggris, true)) {
                return response()->json(['pesan' => 'gagal', 'error' => $pesan], $status);
            }

            if ($bocorInternal) {
                return response()->json([
                    'pesan' => 'gagal',
                    'error' => 'Data yang dimaksud sudah tidak ada. Mungkin sudah dihapus dari perangkat/tab lain.',
                ], 404);
            }

            $default = match ($status) {
                403 => 'Anda tidak memiliki akses untuk melakukan tindakan ini.',
                404 => 'Data yang dimaksud tidak ditemukan.',
                419 => 'Sesi Anda sudah berakhir. Silakan muat ulang halaman lalu coba lagi.',
                default => 'Terjadi kesalahan pada sistem. Silakan coba lagi.',
            };

            return response()->json(['pesan' => 'gagal', 'error' => $default], $status);
        });

        /*
         * Jaring terakhir untuk error tak terduga. Sengaja HANYA aktif saat APP_DEBUG=false
         * supaya pesan asli tetap terlihat waktu pengembangan -- handler ini tidak boleh
         * menutupi bug yang sedang dicari.
         */
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->expectsJson() || config('app.debug')) {
                return null;
            }

            // Bukan error tak terduga -- biarkan Laravel balas 422/401 dengan pesan aslinya.
            if ($e instanceof \Illuminate\Validation\ValidationException
                || $e instanceof \Illuminate\Auth\AuthenticationException
                || $e instanceof \Illuminate\Http\Exceptions\HttpResponseException) {
                return null;
            }

            return response()->json([
                'pesan' => 'gagal',
                'error' => 'Terjadi kesalahan pada sistem. Silakan coba lagi atau hubungi admin.',
            ], 500);
        });
    })->create();
