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

            $badgeKpi = 0;
            $badgeHardComp = 0;
            $adaTugasJustifikasiSvp = false;
            $adaTugasJustifikasiDireksi = false;

            if ($user) {
                $periode = (int) Setting::get('periode_aktif', (string) now()->year);
                $calculator = app(TugasPendingCalculator::class);
                $jumlah = $calculator->totalPending($user, $periode);

                // Badge per-menu sidebar admin -- reuse method yang sama dgn totalPending()
                // supaya definisi "pending" tetap satu sumber.
                $badgeKpi = $calculator->menungguApprovalKpiAdmin($user, $periode);
                $badgeHardComp = $calculator->menungguApprovalPermintaanWaktuHard($user);
                $adaTugasJustifikasiSvp = $calculator->menungguJustifikasiSvp($user) > 0;
                $adaTugasJustifikasiDireksi = $calculator->menungguJustifikasiDireksi($user) > 0;
            }

            $view->with('jumlahTugasPending', $jumlah);
            $view->with('sidebarBadgeKpi', $badgeKpi);
            $view->with('sidebarBadgeHardComp', $badgeHardComp);
            $view->with('adaTugasJustifikasiSvp', $adaTugasJustifikasiSvp);
            $view->with('adaTugasJustifikasiDireksi', $adaTugasJustifikasiDireksi);
        });
    }
}
