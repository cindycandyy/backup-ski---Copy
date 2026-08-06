@extends('layouts.app')

@section('title', 'Reset Penilaian - PAK Laravel')

@section('page-title', 'Reset Penilaian')
@section('page-subtitle', 'Hapus data penilaian secara massal untuk periode/departemen/pegawai tertentu. Aksi ini tidak dapat dibatalkan.')
@section('page-actions')
    <a href="{{ route('master-data.index') }}" class="btn-secondary btn-sm">Kembali ke Master Data</a>
@endsection

@section('content')
<div class="card">
    <div class="card-header">Parameter Reset Penilaian</div>
    <div class="card-body">
        <div id="pesanHalaman" class="mb-4"></div>
        <form id="formReset" class="space-y-4 max-w-lg">
            <div>
                <label class="form-label">Periode</label>
                <input class="form-input" id="f_periode" type="number" value="{{ now()->year }}" required>
            </div>
            <div class="relative" x-data="pakDropdown('f_departemen_id', '-- Semua Departemen --')" @click.outside="open = false">
                <label class="form-label">Departemen</label>
                <select class="sr-only" id="f_departemen_id">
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
                        <li class="dropdown-option" :class="{ active: opt.value === value }" @click="pilih(opt.value)" x-text="opt.text"></li>
                    </template>
                </ul>
            </div>
            <div>
                <label class="form-label">NIK Pegawai (opsional, kosongkan untuk semua pegawai di departemen terpilih)</label>
                <input class="form-input" id="f_nik" type="text" placeholder="Kosongkan = semua pegawai">
            </div>
            <div class="relative" x-data="pakDropdown('f_soal')" @click.outside="open = false">
                <label class="form-label">Jenis Penilaian</label>
                <select class="sr-only" id="f_soal">
                    <option value="softcomp">KPI SoftComp</option>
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

            <div class="border border-rose-200 bg-rose-50 rounded-lg p-4">
                <label class="flex items-start gap-2.5">
                    <input class="h-4 w-4 accent-rose-600 mt-0.5" type="checkbox" id="f_konfirmasi">
                    <span class="text-sm text-rose-800">Saya yakin ingin menghapus data penilaian sesuai parameter di atas. Tindakan ini <strong>tidak dapat dibatalkan</strong>.</span>
                </label>
            </div>

            <button type="button" class="btn-danger" onclick="lakukanReset();">Lakukan Reset</button>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const ROUTE = {
    reset: "{{ route('master-data.reset.reset') }}",
};

function lakukanReset(){
    kosongkanPesan('pesanHalaman');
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
        }
    );
}
</script>
@endsection
