@extends('layouts.app')

@section('title', 'Kerjakan Ujian Hard Competency - PAK Laravel')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-md">
    <div class="flex items-center justify-between px-5 py-4 border-b border-slate-200">
        <span class="font-semibold text-slate-900">Kerjakan Ujian Hard Competency</span>
        <span id="wizardTimer" class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 font-mono text-sm font-bold tabular-nums"></span>
    </div>
    <div class="p-5">
        <div id="pesanHalaman" class="mb-3"></div>

        {{-- Header wizard: progress bar + "Soal N dari Total" --}}
        <div id="wizardHeader" class="mb-6"></div>

        {{-- 1 soal per layar --}}
        <div id="wizardSoal"></div>

        {{-- Layar review (daftar semua jawaban terpilih, sebelum submit final) --}}
        <div id="wizardReview" style="display:none"></div>

        {{-- Navigasi Kembali / Lanjut --}}
        <div id="wizardNav" class="flex items-center justify-between mt-6 pt-5 border-t border-slate-200"></div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const ROUTE = {
    soal: "{{ route('hard-comp.kerjakan.soal', $sesi->id) }}",
    jawabanStore: "{{ route('hard-comp.kerjakan.jawaban.store', $sesi->id) }}",
    submit: "{{ route('hard-comp.kerjakan.submit', $sesi->id) }}",
    index: "{{ route('hard-comp.kerjakan.index') }}",
};

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

// Fisher-Yates -- soal ujian sengaja TIDAK ditampilkan urut no_soal, biar tiap kali
// karyawan membuka sesi (mis. reload halaman) urutan soalnya beda. Jawaban sudah
// tersimpan (kalau ada) tetap terikat ke soal_hard_comp_id, jadi acak ulang aman.
function acak(arr){
    var a = arr.slice();
    for(var i = a.length - 1; i > 0; i--){
        var j = Math.floor(Math.random() * (i + 1));
        var tmp = a[i]; a[i] = a[j]; a[j] = tmp;
    }
    return a;
}

var daftarSoal = [];
var langkahAktif = 0; // index di daftarSoal, atau daftarSoal.length = layar review
var sudahFinal = false;
var waktuAkhir = null; // Date
var timerHandle = null;
var sudahAutoSubmit = false;

function loadSoal(){
    fetch(ROUTE.soal, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.pesan !== 'berhasil') return;

            sudahFinal = res.status === 'disimpan';
            waktuAkhir = new Date(res.waktu_akhir);

            // Opsi jawaban tiap soal DIACAK sekali saat dimuat (bukan tiap render), supaya
            // urutan opsi tidak berubah-ubah sendiri tiap kali karyawan pilih jawaban.
            daftarSoal = res.data.map(function(s){
                s.opsi = acak(s.opsi);
                return s;
            });

            var belumDijawab = daftarSoal.findIndex(function(s){ return !s.jawaban_terpilih; });
            langkahAktif = belumDijawab === -1 ? 0 : belumDijawab;

            render();
            mulaiTimer();

            if(sudahFinal){
                tampilkanSukses('pesanHalaman', 'Ujian ini sudah final dan tidak dapat diedit lagi.');
            }
        });
}

function mulaiTimer(){
    if(timerHandle) clearInterval(timerHandle);
    renderTimer();
    if(sudahFinal) return;
    timerHandle = setInterval(renderTimer, 1000);
}

const KELAS_TIMER_DASAR = 'inline-flex items-center gap-1.5 rounded-full px-3 py-1 font-mono text-sm font-bold tabular-nums';

function renderTimer(){
    var el = document.getElementById('wizardTimer');
    var sisaMs = waktuAkhir.getTime() - Date.now();

    if(sudahFinal){
        el.innerHTML = '';
        el.className = KELAS_TIMER_DASAR;
        return;
    }

    if(sisaMs <= 0){
        el.innerHTML = pakIcon(LucideIcons.Clock, 14) + '<span>00:00</span>';
        el.className = KELAS_TIMER_DASAR + ' bg-rose-100 text-rose-700';
        clearInterval(timerHandle);
        if(!sudahAutoSubmit){
            sudahAutoSubmit = true;
            autoSubmitWaktuHabis();
        }
        return;
    }

    var totalDetik = Math.floor(sisaMs / 1000);
    var menit = String(Math.floor(totalDetik / 60)).padStart(2, '0');
    var detik = String(totalDetik % 60).padStart(2, '0');
    var kelasWarna = totalDetik <= 60 ? ' bg-rose-100 text-rose-700 animate-pulse' : (totalDetik <= 300 ? ' bg-amber-100 text-amber-700' : ' bg-slate-100 text-slate-700');
    el.innerHTML = pakIcon(LucideIcons.Clock, 14) + '<span>' + menit + ':' + detik + '</span>';
    el.className = KELAS_TIMER_DASAR + kelasWarna;
}

function autoSubmitWaktuHabis(){
    kosongkanPesan('pesanHalaman');
    tanganiResponse(
        fetch(ROUTE.submit, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: new URLSearchParams()
        }),
        'pesanHalaman',
        function(res){
            tampilkanSukses('pesanHalaman', 'Waktu pengerjaan habis. Ujian disimpan otomatis dengan jawaban yang sudah terisi.');
            sudahFinal = true;
            setTimeout(function(){ window.location.href = ROUTE.index; }, 1500);
        }
    );
}

function jumlahTerjawab(){
    return daftarSoal.filter(function(s){ return s.jawaban_terpilih; }).length;
}

function render(){
    renderHeader();
    if(langkahAktif >= daftarSoal.length){
        document.getElementById('wizardSoal').style.display = 'none';
        document.getElementById('wizardReview').style.display = '';
        renderReview();
    } else {
        document.getElementById('wizardSoal').style.display = '';
        document.getElementById('wizardReview').style.display = 'none';
        renderSoal();
    }
    renderNav();
}

function renderHeader(){
    var total = daftarSoal.length;
    var terjawab = jumlahTerjawab();
    var persen = total > 0 ? Math.round((terjawab / total) * 100) : 0;
    var diReview = langkahAktif >= total;

    var dots = daftarSoal.map(function(s, i){
        var kelas = 'wizard-step-dot';
        if(!diReview && i === langkahAktif) kelas += ' aktif';
        else if(s.jawaban_terpilih) kelas += ' terjawab';
        return '<span class="' + kelas + '" title="Soal ' + (i+1) + '" onclick="lompatKe(' + i + ')"></span>';
    }).join('');

    document.getElementById('wizardHeader').innerHTML =
        '<div class="flex items-center justify-between mb-2">' +
            '<span class="text-sm font-medium text-slate-700">' +
                (diReview ? 'Review Jawaban' : 'Soal ' + (langkahAktif + 1) + ' dari ' + total) +
            '</span>' +
        '</div>' +
        '<div class="wizard-progress-track mb-3"><div class="wizard-progress-fill" style="width:' + persen + '%"></div></div>' +
        '<div class="flex flex-wrap gap-1.5">' + dots + '</div>' +
        '<p class="text-xs text-slate-500 mt-2">' + terjawab + ' dari ' + total + ' soal terjawab</p>';
}

function renderSoal(){
    var soal = daftarSoal[langkahAktif];
    var html = '<div class="py-2">' +
        '<p class="font-semibold text-lg text-slate-900 mb-5">' + escapeHtml(soal.soal) + '</p>' +
        '<div class="space-y-2.5">';
    soal.opsi.forEach(function(o){
        var terpilih = soal.jawaban_terpilih === o.id;
        html += '<button type="button" class="wizard-opsi' + (terpilih ? ' terpilih' : '') + '"' +
            (sudahFinal ? ' disabled' : '') +
            ' onclick="pilihJawaban(' + soal.soal_hard_comp_id + ',' + o.id + ')">' +
            '<span class="text-sm text-slate-700">' + escapeHtml(o.jawaban) + '</span>' +
        '</button>';
    });
    html += '</div></div>';
    document.getElementById('wizardSoal').innerHTML = html;
}

function renderReview(){
    var html = '<div class="space-y-2">';
    daftarSoal.forEach(function(s, i){
        var opsi = s.jawaban_terpilih ? s.opsi.find(function(o){ return o.id === s.jawaban_terpilih; }) : null;
        html += '<button type="button" onclick="lompatKe(' + i + ')" ' +
            'class="w-full text-left flex items-center justify-between gap-3 p-3 rounded-lg border border-slate-200 hover:border-teal-300 hover:bg-teal-50/40">' +
            '<span class="min-w-0">' +
                '<span class="text-xs text-slate-400">Soal ' + (i+1) + '</span>' +
                '<span class="block text-sm font-medium text-slate-800 truncate">' + escapeHtml(s.soal) + '</span>' +
            '</span>' +
            (opsi
                ? '<span class="badge-success shrink-0">Terjawab</span>'
                : '<span class="badge-warning shrink-0">Belum dijawab</span>') +
        '</button>';
    });
    html += '</div>';
    document.getElementById('wizardReview').innerHTML = html;
}

function renderNav(){
    var total = daftarSoal.length;
    var diReview = langkahAktif >= total;
    var soalSekarang = diReview ? null : daftarSoal[langkahAktif];
    var sudahDijawab = soalSekarang && !!soalSekarang.jawaban_terpilih;

    var html = '<button type="button" class="btn-secondary" onclick="mundur()"' +
        (langkahAktif === 0 ? ' disabled' : '') + '>' +
        pakIcon(LucideIcons.ChevronLeft) + ' Kembali</button>';

    if(sudahFinal){
        html += '<span class="text-muted text-sm">Ujian sudah final, tidak bisa diedit.</span>';
    } else if(diReview){
        html += '<button type="button" class="btn-success" onclick="submitFinal();">' +
            pakIcon(LucideIcons.CircleCheck) + ' Simpan Ujian (Final)</button>';
    } else {
        html += '<button type="button" class="btn-primary" onclick="maju();"' +
            (sudahDijawab ? '' : ' disabled') + '>' +
            (langkahAktif === total - 1 ? 'Review Jawaban' : 'Lanjut') + ' ' + pakIcon(LucideIcons.ChevronRight) +
        '</button>';
    }

    document.getElementById('wizardNav').innerHTML = html;
}

function mundur(){
    if(langkahAktif > 0){ langkahAktif--; render(); }
}
function maju(){
    if(langkahAktif < daftarSoal.length){ langkahAktif++; render(); }
}
function lompatKe(i){
    langkahAktif = i;
    render();
}

function pilihJawaban(soalId, jawabanId){
    kosongkanPesan('pesanHalaman');
    var soal = daftarSoal.find(function(s){ return s.soal_hard_comp_id === soalId; });
    if(soal) soal.jawaban_terpilih = jawabanId; // optimistic, biar klik terasa instan

    var body = new URLSearchParams();
    body.append('soal_hard_comp_id', soalId);
    body.append('jawaban_hard_comp_id', jawabanId);

    tanganiResponse(
        fetch(ROUTE.jawabanStore, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanHalaman',
        function(res){ render(); }
    );
}

function submitFinal(){
    kosongkanPesan('pesanHalaman');
    pakKonfirmasi(
        'Yakin ingin menyimpan ujian ini secara final? Setelah disimpan, jawaban tidak bisa diubah lagi.',
        function(){
            tanganiResponse(
                fetch(ROUTE.submit, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                    body: new URLSearchParams()
                }),
                'pesanHalaman',
                function(res){
                    sudahFinal = true;
                    if(timerHandle) clearInterval(timerHandle);
                    tampilkanSukses('pesanHalaman', 'Ujian berhasil disimpan final.');
                    setTimeout(function(){ window.location.href = ROUTE.index; }, 1000);
                }
            );
        },
        { judul: 'Simpan Final', labelSetuju: 'Ya, Simpan Final', gaya: 'btn-success' }
    );
}

document.addEventListener('DOMContentLoaded', loadSoal);
</script>
@endsection
