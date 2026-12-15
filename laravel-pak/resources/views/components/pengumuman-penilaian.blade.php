{{--
    Pop up pengumuman batas akhir penilaian (sekali jalan, 15 Des 2026). Tampil otomatis untuk semua
    pengguna yang login sampai batas waktunya lewat (WIB; zona waktu aplikasi UTC jadi ditulis eksplisit),
    dan hanya sekali per sesi browser (sessionStorage). Hapus @include-nya di layouts/app.blade.php
    bersama file ini kalau sudah tidak dipakai.
--}}
@if (now()->lte(\Carbon\Carbon::create(2026, 12, 15, 23, 59, 59, 'Asia/Jakarta')))
<div class="modal !z-[60] flex items-center" id="modalPengumumanPenilaian"
     x-data="{ open: !sessionStorage.getItem('pengumumanPenilaian20261215') }"
     x-show="open" x-transition.opacity x-cloak
     @keydown.escape.window="open = false; sessionStorage.setItem('pengumumanPenilaian20261215', '1')">
  <div class="modal-dialog !max-w-md">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-body !p-6">
        <div class="flex gap-4">
            <div class="shrink-0 w-11 h-11 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h5 class="font-semibold text-slate-900">Batas Akhir Demo Sistem</h5>
                <p class="text-sm text-slate-600 mt-1">
                    Penilaian demo sistem akan <strong class="text-slate-900">ditutup hari ini, Selasa 15 Desember 2026 pukul 23.59 WIB</strong>.
                </p>
            </div>
        </div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-6 !py-4">
        <button type="button" class="btn-secondary" id="btnTutupPengumumanPenilaian"
                @click="open = false; sessionStorage.setItem('pengumumanPenilaian20261215', '1')">Mengerti</button>
      </div>
    </div>
  </div>
</div>
@endif
