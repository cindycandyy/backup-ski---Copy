@extends('layouts.app')

@section('title', 'Profil Saya - PAK Laravel')

@section('page-title', 'Profil Saya')
@section('page-actions')
    <a href="{{ route('dashboard') }}" class="btn-secondary btn-sm">Kembali ke Dashboard</a>
@endsection

@section('content')
@if(session('status'))
<div class="alert alert-success mb-6">{{ session('status') }}</div>
@endif

@if($errors->any() && !$errors->has('password_lama'))
<div class="alert alert-danger mb-6">{{ $errors->first() }}</div>
@endif

<!-- Kartu ringkasan identitas -- avatar besar + nama/jabatan sekilas, sblm masuk ke form detail -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-md p-5 mb-6 flex items-center gap-5">
    @if($user->foto)
    <img src="{{ asset('storage/fotoProfil/'.$user->foto) }}" alt="Foto profil {{ $user->nama }}" class="w-20 h-20 rounded-full object-cover shrink-0 ring-4 ring-teal-50">
    @else
    <div class="employee-avatar-fallback !w-20 !h-20 !text-3xl ring-4 ring-teal-50">{{ strtoupper(substr($user->nama, 0, 1)) }}</div>
    @endif
    <div class="min-w-0">
        <h2 class="text-xl font-bold text-slate-900 truncate">{{ $user->nama }}</h2>
        <p class="text-sm text-slate-500 mt-0.5">{{ $user->nik }} &middot; {{ $user->jabatan ?? 'Jabatan belum diatur' }}</p>
        <p class="text-sm text-slate-500">{{ $user->departemen ?? 'Departemen belum diatur' }}</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-md">
        <div class="flex items-center gap-2 px-5 py-4 border-b border-slate-200 font-semibold text-slate-900">
            <span class="menu-icon !h-8 !w-8" data-ikon="User"></span>
            Informasi Akun
        </div>
        <div class="p-5">
            <form method="POST" action="{{ route('profile.update') }}" class="space-y-4" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div>
                    <label class="form-label">Foto Profil</label>
                    <input class="form-input" id="foto_input" name="foto" type="file" accept="image/png,image/jpeg">
                    <p class="text-xs text-slate-500 mt-1">Format JPG/PNG, maksimum 5MB. Bisa diatur posisi &amp; potongannya setelah dipilih.</p>
                    <div id="foto_preview_wrap" class="hidden mt-2 flex items-center gap-3">
                        <img id="foto_preview" class="w-14 h-14 rounded-full object-cover ring-2 ring-teal-50" alt="Pratinjau foto terpilih">
                        <button type="button" class="btn-secondary btn-sm" onclick="bukaEditFoto();">Atur Foto</button>
                    </div>
                </div>
                <div>
                    <label class="form-label">Nama</label>
                    <input class="form-input" id="nama" name="nama" type="text" value="{{ old('nama', $user->nama) }}" required>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">NIK</label>
                        <div class="form-input bg-slate-50 text-slate-500 cursor-not-allowed">{{ $user->nik }}</div>
                    </div>
                    <div>
                        <label class="form-label">Jabatan</label>
                        <div class="form-input bg-slate-50 text-slate-500 cursor-not-allowed">{{ $user->jabatan ?? 'Belum diatur' }}</div>
                    </div>
                </div>
                <div>
                    <label class="form-label">Departemen</label>
                    <div class="form-input bg-slate-50 text-slate-500 cursor-not-allowed">{{ $user->departemen ?? 'Belum diatur' }}</div>
                </div>
                <div class="pt-2 border-t border-slate-100">
                    <button type="submit" class="btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="flex flex-col gap-6">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-md">
            <div class="flex items-center gap-2 px-5 py-4 border-b border-slate-200 font-semibold text-slate-900">
                <span class="menu-icon !h-8 !w-8" data-ikon="Lock"></span>
                Ganti Password
            </div>
            <div class="p-5">
                <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="nama" value="{{ $user->nama }}">
                    @if($errors->has('password_lama'))
                    <div class="alert alert-danger">{{ $errors->first('password_lama') }}</div>
                    @endif
                    <div>
                        <label class="form-label">Password Lama</label>
                        <input class="form-input" name="password_lama" type="password" autocomplete="current-password">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="form-label">Password Baru</label>
                            <input class="form-input" name="password_baru" type="password" autocomplete="new-password">
                        </div>
                        <div>
                            <label class="form-label">Konfirmasi</label>
                            <input class="form-input" name="password_baru_confirmation" type="password" autocomplete="new-password">
                        </div>
                    </div>
                    <div class="pt-2 border-t border-slate-100">
                        <button type="submit" class="btn-primary">Ganti Password</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-rose-200 shadow-md">
            <div class="flex items-center gap-2 px-5 py-4 border-b border-rose-200 font-semibold text-rose-700">
                <span class="menu-icon !h-8 !w-8 !bg-rose-50 !text-rose-600" data-ikon="LogOut"></span>
                Keluar dari Akun
            </div>
            <div class="p-5">
                <p class="text-sm text-slate-500 mb-3">Anda akan keluar dari sesi saat ini di perangkat ini.</p>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn-danger">Logout</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Atur Foto (crop + zoom + putar) -->
<div class="modal" id="modalEditFoto" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog modal-lg">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Atur Foto Profil</h5>
        <button type="button" class="btn-close" @click="open = false; batalEditFoto();"></button>
      </div>
      <div class="modal-body !p-5">
        <div class="rounded-lg overflow-hidden bg-slate-100" style="height:420px;">
            <img id="foto_crop_target" class="block max-w-full" style="max-height:420px;" alt="Editor crop foto profil">
        </div>
        <div class="mt-4 space-y-3">
            <div>
                <label class="form-label">Perbesar</label>
                <input type="range" id="foto_zoom" min="0" max="100" value="0" class="w-full" oninput="fotoCropper && fotoCropper.atur(this.value);">
            </div>
            <button type="button" class="btn-secondary btn-sm" onclick="fotoCropper && fotoCropper.putar(-90);">Putar</button>
        </div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false; batalEditFoto();">Batal</button>
        <button type="button" class="btn-primary" onclick="simpanEditFoto();">Pakai Foto Ini</button>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-ikon]').forEach(function (el) {
        var node = LucideIcons[el.getAttribute('data-ikon')];
        if (!node) return;
        el.innerHTML = pakIcon(node, 16);
    });
});

/**
 * Alur atur foto profil: pilih file -> preview + buka modal crop otomatis -> user atur
 * posisi/zoom/putar -> "Pakai Foto Ini" ambil hasil crop sbg Blob & suntik balik ke
 * #foto_input (lewat DataTransfer) supaya form <form enctype="multipart/form-data"> submit
 * apa adanya tanpa perlu ubah endpoint/JS submit -- backend tetap terima file JPG biasa.
 */
var fotoObjectUrl = null; // dibuang via revokeObjectURL supaya tidak bocor memori antar pilihan file
var fotoCropper = null;

document.getElementById('foto_input').addEventListener('change', function () {
    var file = this.files && this.files[0];
    if (!file) return;

    if (fotoObjectUrl) URL.revokeObjectURL(fotoObjectUrl);
    fotoObjectUrl = URL.createObjectURL(file);

    document.getElementById('foto_preview').src = fotoObjectUrl;
    document.getElementById('foto_preview_wrap').classList.remove('hidden');

    bukaEditFoto();
});

function bukaEditFoto(){
    var target = document.getElementById('foto_crop_target');
    target.src = fotoObjectUrl;
    pakModalOpen('modalEditFoto');
    // Cropper butuh gambar sudah ke-render sblm di-init, tunggu 1 frame.
    requestAnimationFrame(function () {
        document.getElementById('foto_zoom').value = 0;
        fotoCropper = pakCropperFoto(target);
    });
}

function simpanEditFoto(){
    if (!fotoCropper) return;
    fotoCropper.ambilHasil(function (blob) {
        var fileHasil = new File([blob], 'foto-profil.jpg', { type: 'image/jpeg' });
        var dt = new DataTransfer();
        dt.items.add(fileHasil);
        document.getElementById('foto_input').files = dt.files;

        document.getElementById('foto_preview').src = URL.createObjectURL(blob);

        tutupEditFoto();
    });
}

function batalEditFoto(){
    tutupEditFoto();
}

function tutupEditFoto(){
    pakModalClose('modalEditFoto');
    if (fotoCropper) {
        fotoCropper.hancurkan();
        fotoCropper = null;
    }
}
</script>
@endsection
