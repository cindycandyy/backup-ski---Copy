@extends('layouts.app')

@section('title', 'Login - PAK Laravel')

@section('content')
<div class="min-h-[70vh] flex items-center justify-center">
    <div class="w-full max-w-sm">
        <div class="text-center mb-6">
            <span class="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-teal-600 text-white font-bold text-lg">PAK</span>
            <h1 class="mt-3 text-xl font-bold text-slate-900">Masuk ke Aplikasi PAK</h1>
            <p class="text-sm text-slate-500 mt-1">Penilaian Akhir Karyawan</p>
        </div>

        <div class="card">
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger mb-4">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="form-label">Nomor Induk Karyawan (NIK)</label>
                        <input type="text" name="nik" class="form-input" value="{{ old('nik') }}" placeholder="Contoh: TP18366" required autofocus>
                    </div>
                    <div>
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-input" required>
                    </div>
                    <button type="submit" class="btn-primary w-full justify-center">Masuk</button>
                </form>

                @if(config('app.env') === 'local')
                <div class="mt-5 pt-5 border-t border-slate-200">
                    <p class="text-xs text-slate-500 mb-2.5">Login cepat (khusus dev, hanya tampil saat APP_ENV=local):</p>
                    <div class="flex flex-col sm:flex-row gap-2">
                        <button type="button" class="btn-secondary btn-sm flex-1" onclick="quickLogin('TP18366','password')">Login sebagai User</button>
                        <button type="button" class="btn-secondary btn-sm flex-1" onclick="quickLogin('TP19003','password')">Login sebagai Atasan</button>
                        <button type="button" class="btn-secondary btn-sm flex-1" onclick="quickLogin('TP19004','password')">Login sebagai Atasan Level 2</button>
                        <button type="button" class="btn-secondary btn-sm flex-1" onclick="quickLogin('TP19001','password')">Login sebagai Admin</button>
                    </div>
                </div>
                <script>
                function quickLogin(nik, password){
                    document.querySelector('input[name=nik]').value = nik;
                    document.querySelector('input[name=password]').value = password;
                    document.querySelector('form').submit();
                }
                </script>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
