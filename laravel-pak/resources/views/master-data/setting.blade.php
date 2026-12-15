@extends('layouts.app')

@section('title', 'Setting - PAK Laravel')

@section('page-title', 'Setting')
@section('page-subtitle', 'Periode dan triwulan aktif berlaku untuk seluruh sistem.')
@section('page-actions')
    <a href="{{ route('master-data.index') }}" class="btn-secondary btn-sm">Kembali ke Master Data</a>
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-5 gap-4 items-start">
    {{-- Form pengaturan --}}
    <div class="card lg:col-span-3">
        <div class="card-header">Pengaturan Umum</div>
        <div class="card-body">
            <div id="pesanHalaman" class="mb-3"></div>

            <form id="formSetting" class="space-y-4" onsubmit="event.preventDefault(); simpanSetting();">
                <div class="relative" x-data="pakDropdown('f_periode', '-- Pilih Periode --')" @click.outside="open = false">
                    <label class="form-label">Periode (tahun) penilaian aktif</label>
                    <select class="sr-only" id="f_periode">
                        @foreach($opsiPeriode as $tahun)
                            <option value="{{ $tahun }}" @selected($tahun === $periodeAktif)>{{ $tahun }}</option>
                        @endforeach
                    </select>
                    <button type="button" class="form-select flex items-center justify-between" @click="toggle()">
                        <span :class="{ 'form-select-placeholder': !label }" x-text="label || placeholder"></span>
                    </button>
                    <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                        <template x-for="opt in options" :key="opt.value">
                            <li class="dropdown-option" :class="{ active: opt.value === value }"
                                @click="pilih(opt.value)" x-text="opt.text"></li>
                        </template>
                    </ul>
                    <p class="text-xs text-slate-500 mt-1">Tahun yang dipakai sebagai default saat membuka Dashboard, KPI Individu, dan Upload Evidence.</p>
                </div>

                <div class="relative" x-data="pakDropdown('f_kuartal', '-- Pilih Triwulan --')" @click.outside="open = false">
                    <label class="form-label">Triwulan aktif</label>
                    <select class="sr-only" id="f_kuartal">
                        @foreach($opsiKuartal as $q)
                            <option value="{{ $q }}" @selected($q === $kuartalAktif)>{{ \App\Models\Setting::hanyaQ4() && $q === 'Q4' ? 'Tahunan' : 'TW '.substr($q, 1) }}</option>
                        @endforeach
                    </select>
                    <button type="button" class="form-select flex items-center justify-between" @click="toggle()">
                        <span :class="{ 'form-select-placeholder': !label }" x-text="label || placeholder"></span>
                    </button>
                    <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                        <template x-for="opt in options" :key="opt.value">
                            <li class="dropdown-option" :class="{ active: opt.value === value }"
                                @click="pilih(opt.value)" x-text="opt.text"></li>
                        </template>
                    </ul>
                    <p class="text-xs text-slate-500 mt-1">Triwulan berjalan dalam periode di atas (TW 1&ndash;4).</p>
                </div>

                <div class="flex justify-end pt-2">
                    <button type="submit" class="btn-success" id="btnSimpanSetting">Simpan Pengaturan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Musim approval target KPI: 3 rentang tanggal independen, gate tombol approve tiap tier. --}}
    <div class="card lg:col-span-3">
        <div class="card-header">Musim Approval Target KPI</div>
        <div class="card-body space-y-5">
            <p class="text-sm text-slate-500">
                Atur kapan tombol Approve/Tolak aktif untuk tiap tahap. Di luar rentang tanggal, tombol nonaktif dengan keterangan jadwal -- data yang belum diproses tetap menunggu, tidak otomatis berubah status.
            </p>
            <div id="pesanJadwalApproval"></div>

            @foreach(['atasan1' => 'Atasan (Tahap 1)', 'atasan2' => 'Atasan dari Atasan (Tahap 2)', 'admin' => 'Admin'] as $tier => $labelTier)
            <div class="border border-slate-200 rounded-lg p-4">
                <p class="text-sm font-semibold text-slate-700 mb-3">{{ $labelTier }}</p>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="form-label text-xs">Tanggal Mulai</label>
                        <input type="text" autocomplete="off" class="form-input" id="jadwal_{{ $tier }}_mulai" value="{{ $jadwalApproval[$tier]['tgl_mulai'] }}" placeholder="Pilih tanggal">
                    </div>
                    <div>
                        <label class="form-label text-xs">Tanggal Berakhir</label>
                        <input type="text" autocomplete="off" class="form-input" id="jadwal_{{ $tier }}_berakhir" value="{{ $jadwalApproval[$tier]['tgl_berakhir'] }}" placeholder="Pilih tanggal">
                    </div>
                </div>
                <div class="flex justify-end mt-3">
                    <button type="button" class="btn-secondary btn-sm" onclick="simpanJadwalApproval('{{ $tier }}')">Simpan {{ $labelTier }}</button>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    {{-- Penutupan sistem terjadwal: setelah waktunya, semua akun non-admin diblokir (lihat Middleware\TutupSistem). --}}
    <div class="card lg:col-span-3">
        <div class="card-header">Penutupan Sistem</div>
        <div class="card-body space-y-4">
            <p class="text-sm text-slate-500">
                Setelah waktu ini lewat (WIB), semua akun non-admin yang login langsung diblokir dengan halaman "Demo sistem ditutup". Admin tidak ikut dikunci. Kosongkan waktu lalu simpan untuk membuka kembali.
            </p>
            <div id="pesanPenutupan"></div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <label class="form-label text-xs">Ditutup pada (WIB)</label>
                    <input type="datetime-local" class="form-input" id="ditutup_pada" value="{{ $ditutupPada ? \Illuminate\Support\Carbon::parse($ditutupPada)->format('Y-m-d\TH:i') : '' }}">
                </div>
                <div>
                    <label class="form-label text-xs">Keterangan di halaman tutup (opsional)</label>
                    <input type="text" maxlength="255" class="form-input" id="ditutup_pesan" value="{{ $ditutupPesan }}" placeholder="mis. Sistem sedang dimigrasikan ke server perusahaan.">
                </div>
            </div>
            <div class="flex justify-end">
                <button type="button" class="btn-secondary btn-sm" onclick="simpanPenutupan()">Simpan Penutupan</button>
            </div>
        </div>
    </div>

    {{-- Ringkasan dampak: supaya jelas apa yang ikut berubah saat periode diganti. --}}
    <div class="card lg:col-span-2">
        <div class="card-header">Dampak Pengaturan Ini</div>
        <div class="card-body space-y-4">
            <div class="rounded-lg bg-slate-50 border border-slate-200 p-4">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Periode aktif sekarang</p>
                <p class="text-2xl font-bold text-slate-900 mt-1">{{ $periodeAktif }} &middot; {{ $kuartalAktif }}</p>
                <p class="text-sm text-slate-600 mt-2">
                    Ada <span class="font-semibold text-slate-900">{{ number_format($jumlahPenilaian) }}</span>
                    data penilaian tersimpan pada periode ini.
                </p>
            </div>

            <div>
                <p class="text-sm font-semibold text-slate-700 mb-2">Halaman yang mengikuti periode ini:</p>
                <ul class="space-y-1.5 text-sm text-slate-600">
                    <li class="flex gap-2"><span class="text-teal-600">&bull;</span> Dashboard &mdash; ringkasan &amp; progres penilaian</li>
                    <li class="flex gap-2"><span class="text-teal-600">&bull;</span> KPI Individu &mdash; target &amp; pencapaian karyawan</li>
                    <li class="flex gap-2"><span class="text-teal-600">&bull;</span> Upload Evidence &mdash; daftar soal &amp; bukti</li>
                </ul>
            </div>

            <p class="rounded-lg border border-amber-200 bg-amber-50 text-amber-800 px-4 py-3 text-xs">
                Mengganti periode tidak menghapus data apa pun &mdash; data periode lama tetap tersimpan dan akan muncul lagi jika periodenya dipilih kembali.
            </p>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const ROUTE_SIMPAN = "{{ route('master-data.setting.simpan') }}";
const ROUTE_JADWAL_APPROVAL = "{{ route('master-data.setting.jadwal-approval') }}";
const ROUTE_PENUTUPAN = "{{ route('master-data.setting.penutupan') }}";

function simpanSetting(){
    kosongkanPesan('pesanHalaman');
    var btn = document.getElementById('btnSimpanSetting');
    var sukses = false;
    btn.disabled = true;

    var body = new URLSearchParams();
    body.append('periode', document.getElementById('f_periode').value);
    body.append('kuartal', document.getElementById('f_kuartal').value);

    tanganiResponse(
        fetch(ROUTE_SIMPAN, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanHalaman',
        function(res){
            sukses = true;
            tampilkanSukses('pesanHalaman', 'Pengaturan tersimpan. Memuat ulang ringkasan...');
            // Reload supaya panel dampak (jumlah data periode baru) ikut diperbarui.
            setTimeout(function(){ window.location.reload(); }, 800);
        }
    );

    // tanganiResponse() tidak mengembalikan promise, jadi tombol dinyalakan lagi
    // lewat timer -- kecuali kalau sudah sukses (halaman keburu di-reload).
    setTimeout(function(){ if(!sukses) btn.disabled = false; }, 1500);
}

function simpanJadwalApproval(tier){
    kosongkanPesan('pesanJadwalApproval');
    var tglMulai = document.getElementById('jadwal_'+tier+'_mulai').value;
    var tglBerakhir = document.getElementById('jadwal_'+tier+'_berakhir').value;

    if(!tglMulai || !tglBerakhir){
        tampilkanError('pesanJadwalApproval', 'Isi tanggal mulai dan tanggal berakhir dulu, ya.');
        return;
    }

    var body = new URLSearchParams();
    body.append('tier', tier);
    body.append('tgl_mulai', tglMulai);
    body.append('tgl_berakhir', tglBerakhir);

    tanganiResponse(
        fetch(ROUTE_JADWAL_APPROVAL, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanJadwalApproval',
        function(res){ tampilkanSukses('pesanJadwalApproval', 'Jadwal tersimpan.'); }
    );
}

function simpanPenutupan(){
    kosongkanPesan('pesanPenutupan');
    var body = new URLSearchParams();
    body.append('ditutup_pada', document.getElementById('ditutup_pada').value);
    body.append('pesan', document.getElementById('ditutup_pesan').value);

    tanganiResponse(
        fetch(ROUTE_PENUTUPAN, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanPenutupan',
        function(res){ tampilkanSukses('pesanPenutupan', 'Pengaturan penutupan tersimpan.'); }
    );
}

document.addEventListener('DOMContentLoaded', function(){
    pakTanggal('#jadwal_atasan1_mulai, #jadwal_atasan1_berakhir, #jadwal_atasan2_mulai, #jadwal_atasan2_berakhir, #jadwal_admin_mulai, #jadwal_admin_berakhir');
});
</script>
@endsection
