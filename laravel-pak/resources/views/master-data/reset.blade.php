@extends('layouts.app')

@section('title', 'Reset Penilaian - PAK Laravel')

@section('page-title', 'Reset Penilaian')
@section('page-subtitle', 'Hapus data penilaian secara massal untuk periode/departemen/pegawai tertentu. Aksi ini tidak dapat dibatalkan.')
@section('page-actions')
    <a href="{{ route('master-data.index') }}" class="btn-secondary btn-sm">Kembali ke Master Data</a>
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-5 gap-4 items-start">
    {{-- Form parameter --}}
    <div class="card lg:col-span-3">
        <div class="card-header">Parameter Reset Penilaian</div>
        <div class="card-body">
            <div id="pesanHalaman" class="mb-4"></div>
            <form id="formReset" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Periode</label>
                        <input class="form-input" id="f_periode" type="number" value="{{ now()->year }}" required
                               oninput="muatPratinjau();">
                    </div>
                    <div class="relative" x-data="pakDropdown('f_departemen_id', '-- Semua Departemen --')" @click.outside="open = false">
                        <label class="form-label">Departemen</label>
                        <select class="sr-only" id="f_departemen_id" onchange="muatPratinjau();">
                            <option value="">-- Semua Departemen --</option>
                            @foreach($departemenList as $dep)
                                <option value="{{ $dep->id }}">{{ $dep->nama }}</option>
                            @endforeach
                        </select>
                        <button type="button" class="form-select flex items-center justify-between" @click="toggle()">
                            <span :class="{ 'form-select-placeholder': !label }" x-text="label || placeholder"></span>
                        </button>
                        <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                            <template x-for="opt in options" :key="opt.value">
                                <li class="dropdown-option" :class="{ active: opt.value === value }"
                                    @click="pilih(opt.value); muatPratinjau();" x-text="opt.text"></li>
                            </template>
                        </ul>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">NIK Pegawai <span class="font-normal text-slate-500">(opsional)</span></label>
                        <input class="form-input" id="f_nik" type="text" placeholder="Kosongkan = semua pegawai"
                               oninput="muatPratinjau();">
                    </div>
                    <div class="relative" x-data="pakDropdown('f_soal')" @click.outside="open = false">
                        <label class="form-label">Jenis Penilaian</label>
                        <select class="sr-only" id="f_soal">
                            <option value="softcomp">SoftComp</option>
                        </select>
                        <button type="button" class="form-select flex items-center justify-between" @click="toggle()">
                            <span x-text="label"></span>
                        </button>
                        <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                            <template x-for="opt in options" :key="opt.value">
                                <li class="dropdown-option" :class="{ active: opt.value === value }" @click="pilih(opt.value)" x-text="opt.text"></li>
                            </template>
                        </ul>
                    </div>
                </div>

                <div class="border border-rose-200 bg-rose-50 rounded-lg p-4">
                    <label class="flex items-start gap-2.5">
                        <input class="h-4 w-4 accent-rose-600 mt-0.5" type="checkbox" id="f_konfirmasi">
                        <span class="text-sm text-rose-800">Saya yakin ingin menghapus data penilaian sesuai parameter di atas. Tindakan ini <strong>tidak dapat dibatalkan</strong>.</span>
                    </label>
                </div>

                <div class="flex justify-end">
                    <button type="button" class="btn-danger" onclick="lakukanReset();">Lakukan Reset</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Pratinjau dampak: angka dihitung server dgn query yang sama persis dgn aksi reset. --}}
    <div class="card lg:col-span-2">
        <div class="card-header">Data yang Akan Terhapus</div>
        <div class="card-body space-y-4">
            <div class="rounded-lg border p-4" id="kotakPratinjau">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Cocok dengan filter saat ini</p>
                <p class="text-3xl font-bold mt-1" id="jumlahPratinjau">&mdash;</p>
                <p class="text-sm mt-1" id="ketPratinjau">data penilaian</p>
            </div>

            <div>
                <p class="text-sm font-semibold text-slate-700 mb-2">Yang ikut terhapus:</p>
                <ul class="space-y-1.5 text-sm text-slate-600">
                    <li class="flex gap-2"><span class="text-rose-500">&bull;</span> Sesi penilaian beserta seluruh jawabannya</li>
                    <li class="flex gap-2"><span class="text-rose-500">&bull;</span> Hasil akhir penilaian pada periode tersebut</li>
                </ul>
            </div>

            <p class="rounded-lg border border-rose-200 bg-rose-50 text-rose-800 px-4 py-3 text-xs">
                Data yang sudah dihapus <strong>tidak dapat dikembalikan</strong>. Pastikan angka di atas sesuai dengan yang Anda maksud sebelum menekan Lakukan Reset.
            </p>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const ROUTE = {
    reset: "{{ route('master-data.reset.reset') }}",
    pratinjau: "{{ route('master-data.reset.pratinjau') }}",
};

let timerPratinjau = null;

function muatPratinjau(){
    // Ditunda sebentar supaya mengetik NIK/periode tidak memicu request tiap huruf.
    clearTimeout(timerPratinjau);
    timerPratinjau = setTimeout(jalankanPratinjau, 300);
}

function jalankanPratinjau(){
    var periode = document.getElementById('f_periode').value;
    if(!periode){ tampilkanPratinjau(null); return; }

    var params = new URLSearchParams();
    params.append('periode', periode);
    params.append('departemen_id', document.getElementById('f_departemen_id').value);
    params.append('nik', document.getElementById('f_nik').value);

    fetch(ROUTE.pratinjau + '?' + params.toString(), { headers: { 'Accept': 'application/json' } })
        .then(function(r){ return r.ok ? r.json() : null; })
        .then(function(res){
            tampilkanPratinjau(res && res.pesan === 'berhasil' ? res.jumlah : null);
        })
        .catch(function(){ tampilkanPratinjau(null); });
}

function tampilkanPratinjau(jumlah){
    var kotak = document.getElementById('kotakPratinjau');
    var angka = document.getElementById('jumlahPratinjau');
    var ket = document.getElementById('ketPratinjau');

    if(jumlah === null){
        kotak.className = 'rounded-lg border border-slate-200 bg-slate-50 p-4';
        angka.className = 'text-3xl font-bold mt-1 text-slate-400';
        angka.textContent = '—';
        ket.className = 'text-sm mt-1 text-slate-500';
        ket.textContent = 'Lengkapi periode terlebih dahulu';
        return;
    }

    if(jumlah === 0){
        kotak.className = 'rounded-lg border border-slate-200 bg-slate-50 p-4';
        angka.className = 'text-3xl font-bold mt-1 text-slate-400';
        angka.textContent = '0';
        ket.className = 'text-sm mt-1 text-slate-500';
        ket.textContent = 'Tidak ada data yang cocok dengan filter ini';
        return;
    }

    kotak.className = 'rounded-lg border border-rose-200 bg-rose-50 p-4';
    angka.className = 'text-3xl font-bold mt-1 text-rose-700';
    angka.textContent = jumlah;
    ket.className = 'text-sm mt-1 text-rose-700';
    ket.textContent = 'data penilaian akan dihapus permanen';
}

function lakukanReset(){
    kosongkanPesan('pesanHalaman');

    if(!document.getElementById('f_konfirmasi').checked){
        tampilkanError('pesanHalaman', 'Centang dulu kotak persetujuan sebelum menghapus.');
        return;
    }

    var jumlah = document.getElementById('jumlahPratinjau').textContent;
    pakKonfirmasi(
        'Anda akan menghapus ' + jumlah + ' data penilaian secara PERMANEN. Data yang sudah dihapus tidak bisa dikembalikan. Lanjutkan?',
        eksekusiReset,
        { judul: 'Konfirmasi Reset Penilaian', labelSetuju: 'Ya, Hapus Permanen', gaya: 'btn-danger' }
    );
}

function eksekusiReset(){
    var body = new URLSearchParams();
    body.append('periode', document.getElementById('f_periode').value);
    body.append('departemen_id', document.getElementById('f_departemen_id').value);
    body.append('nik', document.getElementById('f_nik').value);
    body.append('dikonfirmasi', document.getElementById('f_konfirmasi').checked ? '1' : '0');

    tanganiResponse(
        fetch(ROUTE.reset, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanHalaman',
        function(res){
            tampilkanSukses('pesanHalaman', res.jumlah_terhapus + ' data penilaian berhasil dihapus.');
            document.getElementById('f_konfirmasi').checked = false;
            jalankanPratinjau();
        }
    );
}

document.addEventListener('DOMContentLoaded', jalankanPratinjau);
</script>
@endsection
