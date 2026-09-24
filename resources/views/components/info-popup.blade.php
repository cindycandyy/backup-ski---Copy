{{--
    Modal info bersama -- utk notifikasi 1 arah (tidak ada aksi utk dikonfirmasi), beda dari
    modalKonfirmasi (komponen konfirmasi-hapus.blade.php) yang selalu render 2 tombol Batal +
    aksi berbahaya. Di-include sekali di layouts/app.blade.php, dipanggil lewat
    pakInfo(judul, pesan) di public/js/error-helper.js.
--}}
<div class="modal !z-[60] flex items-center" id="modalInfo" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog !max-w-md">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-body !p-6">
        <div class="flex gap-4">
            <div class="shrink-0 w-11 h-11 rounded-full bg-sky-100 text-sky-600 flex items-center justify-center">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h5 class="font-semibold text-slate-900" id="judulInfo">Informasi</h5>
                <p class="text-sm text-slate-600 mt-1" id="pesanInfo"></p>
            </div>
        </div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-6 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Mengerti</button>
      </div>
    </div>
  </div>
</div>
