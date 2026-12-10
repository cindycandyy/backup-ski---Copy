@extends('layouts.app')

@section('title', 'Reset KPI - PAK Laravel')

@section('page-title', 'Reset KPI')
@section('page-subtitle', 'Hapus SELURUH data KPI Individu (semua periode, semua karyawan). Aksi ini tidak dapat dibatalkan.')
@section('page-actions')
    <a href="{{ route('master-data.index') }}" class="btn-secondary btn-sm">Kembali ke Master Data</a>
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-5 gap-4 items-start">
    <div class="card lg:col-span-3">
        <div class="card-header">Konfirmasi Reset KPI</div>
        <div class="card-body">
            <div id="pesanHalaman" class="mb-4"></div>

            <p class="text-sm text-slate-600 mb-4">
                Tindakan ini menghapus <strong>seluruh</strong> data KPI Individu di semua periode dan semua karyawan,
                termasuk pencapaian per kuartal, dokumen bukti pendukung (beserta file fisiknya), riwayat approval,
                dan data punishment/reward.
            </p>

            <div class="border border-rose-200 bg-rose-50 rounded-lg p-4">
                <label class="flex items-start gap-2.5">
                    <input class="h-4 w-4 accent-rose-600 mt-0.5" type="checkbox" id="f_konfirmasi">
                    <span class="text-sm text-rose-800">Saya yakin ingin menghapus SELURUH data KPI. Tindakan ini <strong>tidak dapat dibatalkan</strong>.</span>
                </label>
            </div>

            <div class="flex justify-end mt-4">
                <button type="button" class="btn-danger" onclick="lakukanReset();">Lakukan Reset</button>
            </div>
        </div>
    </div>

    <div class="card lg:col-span-2">
        <div class="card-header">Data yang Akan Terhapus</div>
        <div class="card-body space-y-3">
            <ul class="space-y-1.5 text-sm text-slate-600" id="daftarPratinjau">
                <li class="flex justify-between"><span>KPI Individu</span><span class="font-semibold text-rose-700">&mdash;</span></li>
                <li class="flex justify-between"><span>Capaian Triwulan</span><span class="font-semibold text-rose-700">&mdash;</span></li>
                <li class="flex justify-between"><span>Dokumen Bukti</span><span class="font-semibold text-rose-700">&mdash;</span></li>
                <li class="flex justify-between"><span>Punishment/Reward</span><span class="font-semibold text-rose-700">&mdash;</span></li>
            </ul>

            <p class="rounded-lg border border-rose-200 bg-rose-50 text-rose-800 px-4 py-3 text-xs">
                Data yang sudah dihapus <strong>tidak dapat dikembalikan</strong>, termasuk file bukti pendukung yang sudah diunggah.
            </p>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const ROUTE = {
    reset: "{{ route('master-data.kpi-reset.reset') }}",
    pratinjau: "{{ route('master-data.kpi-reset.pratinjau') }}",
};

const LABEL = {
    kpi_individu: 'KPI Individu',
    kpi_capaian_kuartal: 'Capaian Triwulan',
    kpi_capaian_dokumen: 'Dokumen Bukti',
    kpi_punishment_reward: 'Punishment/Reward',
};

function muatPratinjau(){
    fetch(ROUTE.pratinjau, { headers: { 'Accept': 'application/json' } })
        .then(function(r){ return r.ok ? r.json() : null; })
        .then(function(res){
            tampilkanPratinjau(res && res.pesan === 'berhasil' ? res.jumlah : null);
        })
        .catch(function(){ tampilkanPratinjau(null); });
}

function tampilkanPratinjau(jumlah){
    var daftar = document.getElementById('daftarPratinjau');
    var li = daftar.querySelectorAll('li');
    var keys = Object.keys(LABEL);

    li.forEach(function(el, i){
        var angka = el.querySelector('span:last-child');
        angka.textContent = jumlah ? jumlah[keys[i]] : '—';
    });
}

function lakukanReset(){
    kosongkanPesan('pesanHalaman');

    if(!document.getElementById('f_konfirmasi').checked){
        tampilkanError('pesanHalaman', 'Centang dulu kotak persetujuan sebelum menghapus.');
        return;
    }

    pakKonfirmasi(
        'Anda akan menghapus SELURUH data KPI secara PERMANEN, termasuk semua file bukti pendukung. Data yang sudah dihapus tidak bisa dikembalikan. Lanjutkan?',
        eksekusiReset,
        { judul: 'Konfirmasi Reset KPI', labelSetuju: 'Ya, Hapus Permanen', gaya: 'btn-danger' }
    );
}

function eksekusiReset(){
    var body = new URLSearchParams();
    body.append('dikonfirmasi', document.getElementById('f_konfirmasi').checked ? '1' : '0');

    tanganiResponse(
        fetch(ROUTE.reset, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanHalaman',
        function(res){
            tampilkanSukses('pesanHalaman', 'Seluruh data KPI berhasil dihapus.');
            document.getElementById('f_konfirmasi').checked = false;
            muatPratinjau();
        }
    );
}

document.addEventListener('DOMContentLoaded', muatPratinjau);
</script>
@endsection
