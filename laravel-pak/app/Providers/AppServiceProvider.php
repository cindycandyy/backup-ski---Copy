<?php

namespace App\Providers;

use App\Models\Setting;
use App\Services\TugasPendingCalculator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Badge notifikasi global (bell icon) di layouts.app -- angka gabungan semua tugas
        // pending, dipakai di SEMUA halaman (bukan cuma dashboard). Reuse TugasPendingCalculator
        // yang sama dgn DashboardController, spy definisi "pending" cuma sekali didefinisikan.
        View::composer('layouts.app', function ($view) {
            $user = auth()->user();
            $jumlah = 0;

            if ($user) {
                $periode = (int) Setting::get('periode_aktif', (string) now()->year);
                $jumlah = app(TugasPendingCalculator::class)->totalPending($user, $periode);
            }

            $view->with('jumlahTugasPending', $jumlah);
        });
    }
}
