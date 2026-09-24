@extends('layouts.app')

@section('title', 'Profil Saya - PAK Laravel')

@section('page-title', 'Profil Saya')
@section('page-actions')
    <a href="{{ route('dashboard') }}" class="btn-secondary btn-sm">Kembali ke Dashboard</a>
@endsection

{{-- 1. TAMBAHAN CSS CROPPER.JS --}}
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css">
<style>
    .cropper-view-box,
    .cropper-face {
        border-radius: 50%;
    }
</style>

@section('content')
@if(session('status'))
<div class="alert alert-success mb-6">{{ session('status') }}</div>
@endif

@if($errors->any() && !$errors->has('password_lama'))
<div class="alert alert-danger mb-6">{{ $errors->first() }}</div>
@endif

<!-- Kartu ringkasan identitas -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-md p-5 mb-6 flex items-center gap-5">
    @if($user->foto)
    <img id="avatarPreview" src="{{ asset('storage/fotoProfil/'.$user->foto) }}" alt="Foto profil {{ $user->nama }}" class="w-20 h-20 rounded-full object-cover shrink-0 ring-4 ring-teal-50">
    @else
    <div id="avatarPreview" class="employee-avatar-fallback !w-20 !h-20 !text-3xl ring-4 ring-teal-50">{{ strtoupper(substr($user->nama, 0, 1)) }}</div>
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
                    <input class="form-input" id="inputFoto" name="foto" type="file" accept="image/png,image/jpeg">
                    <p class="text-xs text-slate-500 mt-1">Format JPG/PNG, maksimum 5MB.</p>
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

{{-- 2. TAMBAHAN MODAL CROPPER --}}
<div id="modalCrop" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl">
        <h3 class="text-lg font-bold text-slate-900 mb-4">Atur Posisi Foto</h3>
        <div class="max-h-[350px] overflow-hidden rounded-lg bg-slate-100 flex items-center justify-center">
            <img id="imageToCrop" src="" class="max-w-full block">
        </div>
        <div class="mt-6 flex justify-end gap-3">
            <button type="button" id="btnBatalCrop" class="btn-secondary">Batal</button>
            <button type="button" id="btnSimpanCrop" class="btn-primary">Gunakan Foto Ini</button>
        </div>
    </div>
</div>
@endsection

@section('scripts')
{{-- 3. TAMBAHAN SCRIPT CROPPER.JS --}}
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Render ikon Lucide
    document.querySelectorAll('[data-ikon]').forEach(function (el) {
        var node = LucideIcons[el.getAttribute('data-ikon')];
        if (!node) return;
        el.innerHTML = pakIcon(node, 16);
    });

    // Logika Cropper.js
    let cropper;
    const inputFoto = document.getElementById('inputFoto');
    const modalCrop = document.getElementById('modalCrop');
    const imageToCrop = document.getElementById('imageToCrop');
    const btnBatalCrop = document.getElementById('btnBatalCrop');
    const btnSimpanCrop = document.getElementById('btnSimpanCrop');

    inputFoto.addEventListener('change', function (e) {
        const files = e.target.files;
        if (files && files.length > 0) {
            const reader = new FileReader();
            reader.onload = function (event) {
                imageToCrop.src = event.target.result;
                modalCrop.classList.remove('hidden');

                if (cropper) {
                    cropper.destroy();
                }
                cropper = new Cropper(imageToCrop, {
                    aspectRatio: 1,
                    viewMode: 1,
                    dragMode: 'move',
                    autoCropArea: 1,
                    restore: false,
                    guides: false,
                    center: true,
                    highlight: false,
                    cropBoxMovable: false,
                    cropBoxResizable: false,
                    toggleDragModeOnDblclick: false,
                });
            };
            reader.readAsDataURL(files[0]);
        }
    });

    btnBatalCrop.addEventListener('click', function () {
        modalCrop.classList.add('hidden');
        inputFoto.value = '';
        if (cropper) {
            cropper.destroy();
        }
    });

    btnSimpanCrop.addEventListener('click', function () {
        if (!cropper) return;

        const canvas = cropper.getCroppedCanvas({
            width: 300,
            height: 300,
        });

        canvas.toBlob(function (blob) {
            const croppedFile = new File([blob], 'foto_profil.jpg', { type: 'image/jpeg' });
            const dataTransfer = new DataTransfer();
            dataTransfer.items.add(croppedFile);
            inputFoto.files = dataTransfer.files;

            modalCrop.classList.add('hidden');
            cropper.destroy();
        }, 'image/jpeg', 0.9);
    });
});
</script>
@endsection