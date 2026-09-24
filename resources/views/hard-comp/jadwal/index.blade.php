@extends('layouts.app')

@section('title', 'Jadwal Ujian Hard Competency - PAK Laravel')

@section('page-title', 'Jadwal Ujian Hard Competency')
@section('page-subtitle', 'Ujian hanya bisa dikerjakan pada rentang tanggal dan jam yang diatur di sini.')
@section('page-actions')
    <a href="{{ route('hard-comp.index') }}" class="btn-secondary btn-sm">Kembali ke Hard Competency</a>
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-5 gap-4 items-start">
    {{-- Form jadwal --}}
    <div class="card lg:col-span-3">
        <div class="card-header">Atur Jadwal</div>
        <div class="card-body">
            <div id="pesanHalaman" class="mb-3"></div>

            <form id="formJadwal" class="space-y-4" onsubmit="event.preventDefault(); simpanJadwal();">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Tanggal Mulai</label>
                        <input class="form-input" id="f_tgl_mulai" type="text" autocomplete="off" value="{{ $jadwal['tgl_mulai'] }}" placeholder="Pilih tanggal" required>
                    </div>
                    <div>
                        <label class="form-label">Tanggal Berakhir</label>
                        <input class="form-input" id="f_tgl_berakhir" type="text" autocomplete="off" value="{{ $jadwal['tgl_berakhir'] }}" placeholder="Pilih tanggal" required>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Jam Buka</label>
                        <input class="form-input" id="f_jam_awal" type="time" value="{{ $jadwal['jam_awal'] }}" required>
                    </div>
                    <div>
                        <label class="form-label">Jam Tutup</label>
                        <input class="form-input" id="f_jam_akhir" type="time" value="{{ $jadwal['jam_akhir'] }}" required>
                    </div>
                </div>

                <p class="text-xs text-slate-500">
                    Jam buka dan tutup berlaku <strong>setiap hari</strong> selama rentang tanggal di atas &mdash;
                    bukan sekali jalan dari tanggal mulai sampai tanggal berakhir.
                </p>

                <div>
                    <label class="form-label">Durasi per Set Soal (menit)</label>
                    <input class="form-input" id="f_durasi_menit" type="number" min="1" max="180" value="{{ $durasiMenit }}" required>
                    <p class="text-xs text-slate-500 mt-1">
                        Berlaku sama rata ke semua karyawan. Perubahan cuma berlaku utk sesi ujian yang BARU
                        dimulai setelah disimpan &mdash; sesi yang sedang berjalan tidak ikut berubah.
                    </p>
                </div>

                <div class="flex justify-end pt-2">
                    <button type="submit" class="btn-success" id="btnSimpanJadwal">Simpan Jadwal</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Panel status --}}
    <div class="card lg:col-span-2">
        <div class="card-header">Status Saat Ini</div>
        <div class="card-body space-y-4">
            <div id="panelStatus" class="rounded-lg p-4 {{ $terbuka ? 'bg-emerald-50 border border-emerald-200' : 'bg-slate-50 border border-slate-200' }}">
                <div class="flex items-center gap-2">
                    <span class="text-2xl">{{ $terbuka ? '🟢' : '🔴' }}</span>
                    <div>
                        <p class="font-semibold {{ $terbuka ? 'text-emerald-800' : 'text-slate-700' }}" id="labelStatus">
                            {{ $terbuka ? 'Ujian sedang dibuka' : 'Ujian sedang ditutup' }}
                        </p>
                        <p class="text-xs {{ $terbuka ? 'text-emerald-700' : 'text-slate-500' }}" id="alasanStatus">
                            {{ $alasan ?? 'Karyawan dapat mengerjakan ujian sekarang.' }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="text-sm text-slate-600 space-y-1">
                <div class="flex justify-between">
                    <span>Waktu server sekarang</span>
                    <span class="font-medium text-slate-900">{{ now()->translatedFormat('d F Y, H:i') }}</span>
                </div>
                <div class="flex justify-between">
                    <span>Durasi per set soal</span>
                    <span class="font-medium text-slate-900" id="statusDurasiMenit">{{ $durasiMenit }} menit</span>
                </div>
                <div class="flex justify-between">
                    <span>Sesi sedang berjalan</span>
                    <span class="font-medium text-slate-900">{{ $jumlahSesiAktif }}</span>
                </div>
            </div>

            <p class="text-xs text-slate-500 border-t border-slate-200 pt-3">
                Karyawan yang mengajukan jam khusus dan sudah disetujui admin bisa mengerjakan
                ujian di luar jadwal ini, khusus utk jendela tanggal+jam yang disetujui. Lihat
                <a href="{{ route('hard-comp.permintaan-waktu.index') }}" class="link">Permintaan Waktu Khusus</a>.
            </p>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const ROUTE_SIMPAN = "{{ route('hard-comp.jadwal.simpan') }}";

function simpanJadwal(){
    kosongkanPesan('pesanHalaman');

    if(!document.getElementById('f_tgl_mulai').value || !document.getElementById('f_tgl_berakhir').value){
        tampilkanError('pesanHalaman', 'Isi tanggal mulai dan tanggal berakhir dulu, ya.');
        return;
    }

    var body = new URLSearchParams();
    body.append('tgl_mulai', document.getElementById('f_tgl_mulai').value);
    body.append('tgl_berakhir', document.getElementById('f_tgl_berakhir').value);
    body.append('jam_awal', document.getElementById('f_jam_awal').value);
    body.append('jam_akhir', document.getElementById('f_jam_akhir').value);
    body.append('durasi_menit', document.getElementById('f_durasi_menit').value);

    tanganiResponse(
        fetch(ROUTE_SIMPAN, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanHalaman',
        function(res){
            tampilkanSukses('pesanHalaman', 'Jadwal ujian tersimpan.');
            perbaruiPanelStatus(res.terbuka, res.alasan);
            document.getElementById('statusDurasiMenit').textContent = res.durasiMenit + ' menit';
        }
    );
}

// Panel status ikut berubah setelah simpan, tanpa perlu reload halaman.
function perbaruiPanelStatus(terbuka, alasan){
    var panel = document.getElementById('panelStatus');
    panel.className = 'rounded-lg p-4 ' + (terbuka
        ? 'bg-emerald-50 border border-emerald-200'
        : 'bg-slate-50 border border-slate-200');
    panel.querySelector('span').textContent = terbuka ? '🟢' : '🔴';

    var label = document.getElementById('labelStatus');
    label.textContent = terbuka ? 'Ujian sedang dibuka' : 'Ujian sedang ditutup';
    label.className = 'font-semibold ' + (terbuka ? 'text-emerald-800' : 'text-slate-700');

    var alasanEl = document.getElementById('alasanStatus');
    alasanEl.textContent = alasan || 'Karyawan dapat mengerjakan ujian sekarang.';
    alasanEl.className = 'text-xs ' + (terbuka ? 'text-emerald-700' : 'text-slate-500');
}

document.addEventListener('DOMContentLoaded', function(){
    pakTanggal('#f_tgl_mulai, #f_tgl_berakhir');
});
</script>
@endsection
