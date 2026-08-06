{{--
    Modal konfirmasi bersama -- menggantikan confirm() bawaan browser di seluruh
    aplikasi. Di-include sekali di layouts/app.blade.php, lalu dipanggil dari mana
    saja lewat pakKonfirmasi(pesan, callback) di public/js/error-helper.js.

    z-[60] (di atas .modal yang z-50) supaya tetap terlihat saat dipanggil dari
    dalam modal lain, mis. tombol hapus evidence di modal Upload Evidence.
--}}
<div class="modal !z-[60] flex items-center" id="modalKonfirmasi" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog !max-w-md">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-body !p-6">
        <div class="flex gap-4">
            <div class="shrink-0 w-11 h-11 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/>
                    <path d="M12 9v4"/><path d="M12 17h.01"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h5 class="font-semibold text-slate-900" id="judulKonfirmasi">Konfirmasi</h5>
                <p class="text-sm text-slate-600 mt-1" id="pesanKonfirmasi"></p>
            </div>
        </div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-6 !py-4">
        <button type="button" class="btn-secondary" id="btnKonfirmasiBatal" @click="open = false">Batal</button>
        <button type="button" class="btn-danger" id="btnKonfirmasiSetuju">Ya, Hapus</button>
      </div>
    </div>
  </div>
</div>
