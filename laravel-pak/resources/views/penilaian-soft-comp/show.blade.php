@extends('layouts.app')

@section('title', 'Isi Penilaian Soft Comp - PAK Laravel')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-md">
    <div class="flex items-center justify-between px-5 py-4 border-b border-slate-200">
        <span class="font-semibold text-slate-900">Isi Penilaian Soft Comp</span>
        <a href="{{ route('soft-comp.penilaian.index') }}" class="btn-secondary btn-sm">Kembali ke Daftar Tugas</a>
    </div>
    <div class="p-5">
        <div id="pesanHalaman" class="mb-3"></div>

        {{-- Header wizard: progress bar + "Soal N dari Total" + badge kategori aktif --}}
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
    soal: "{{ route('soft-comp.penilaian.soal', $penilaian->idpenilaian) }}",
    jawabanStore: "{{ route('soft-comp.penilaian.jawaban.store', $penilaian->idpenilaian) }}",
    submit: "{{ route('soft-comp.penilaian.submit', $penilaian->idpenilaian) }}",
    index: "{{ route('soft-comp.penilaian.index') }}",
};

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

// Daftar soal DIRATAKAN jadi 1 list linear (dari data grouped-by-kategori yang dikirim
// backend) supaya wizard punya satu urutan maju/mundur yang konsisten -- kategori tetap
// ditampilkan sbg badge per soal, bukan tab terpisah spt versi tabel lama.
var daftarSoal = [];
var langkahAktif = 0; // index di daftarSoal, atau daftarSoal.length = layar review
var sudahFinal = false;

function loadSoal(){
    fetch(ROUTE.soal, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.pesan !== 'berhasil') return;

            sudahFinal = res.tersimpan === 'y';
            daftarSoal = [];
            Object.keys(res.data).forEach(function(kategori){
                res.data[kategori].forEach(function(soal){
                    soal.kategori = kategori;
                    acak(soal.opsi);
                    daftarSoal.push(soal);
                });
            });

            // Mulai dari soal pertama yang belum dijawab (kalau lanjut sesi lama), atau soal 1.
            var belumDijawab = daftarSoal.findIndex(function(s){ return !s.jawaban_terpilih; });
            langkahAktif = belumDijawab === -1 ? 0 : belumDijawab;

            render();

            if(sudahFinal){
                tampilkanSukses('pesanHalaman', 'Penilaian ini sudah final dan tidak dapat diedit lagi.');
            }
        });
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
    var soalSekarang = diReview ? null : daftarSoal[langkahAktif];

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
            (soalSekarang ? '<span class="badge-info">' + escapeHtml(soalSekarang.kategori) + '</span>' : '') +
        '</div>' +
        '<div class="wizard-progress-track mb-3"><div class="wizard-progress-fill" style="width:' + persen + '%"></div></div>' +
        '<div class="flex flex-wrap gap-1.5">' + dots + '</div>' +
        '<p class="text-xs text-slate-500 mt-2">' + terjawab + ' dari ' + total + ' soal terjawab</p>';
}

/* Seperti sistem lama: pilihan berupa kalimat pendek berhuruf A-F sesuai urutan tampil (diacak
   sekali tiap halaman dibuka), penjelasan panjangnya baru muncul saat diklik. */
var penjelasanTerbuka = new Set();

function hurufOpsi(soal, opsiId){
    return 'ABCDEF'.charAt(soal.opsi.findIndex(function(o){ return o.id === opsiId; }));
}

function acak(daftar){
    for(var i = daftar.length - 1; i > 0; i--){
        var j = Math.floor(Math.random() * (i + 1)), t = daftar[i];
        daftar[i] = daftar[j]; daftar[j] = t;
    }
}

function bukaPenjelasan(opsiId){
    if(penjelasanTerbuka.has(opsiId)){ penjelasanTerbuka.delete(opsiId); } else { penjelasanTerbuka.add(opsiId); }
    renderSoal();
}

function renderSoal(){
    var soal = daftarSoal[langkahAktif];
    var html = '<div class="py-2">' +
        '<p class="font-semibold text-lg text-slate-900 mb-2">' + escapeHtml(soal.kompetensi) + '</p>';
    if(soal.deskripsi){
        html += '<p class="text-sm text-slate-500 mb-5">' + escapeHtml(soal.deskripsi) + '</p>';
    }
    html += '<div class="space-y-2.5">';
    soal.opsi.forEach(function(o){
        var terpilih = soal.jawaban_terpilih === o.id;
        var terbuka = penjelasanTerbuka.has(o.id);
        html += '<div>' +
            '<button type="button" class="wizard-opsi' + (terpilih ? ' terpilih' : '') + '"' +
                (sudahFinal ? ' disabled' : '') +
                ' onclick="pilihJawaban(' + soal.soal_soft_comp_id + ',' + o.id + ')">' +
                '<span class="wizard-opsi-bobot">' + hurufOpsi(soal, o.id) + '</span>' +
                '<span class="text-sm text-slate-700">' + escapeHtml(o.jawaban) + '</span>' +
            '</button>';
        if(o.keterangan){
            html += '<button type="button" class="text-sm text-teal-700 hover:underline mt-1 ml-1" aria-expanded="' + terbuka + '" onclick="bukaPenjelasan(' + o.id + ')">' +
                (terbuka ? 'Tutup penjelasan' : 'Lihat penjelasan') + '</button>';
            if(terbuka){
                html += '<div class="text-sm text-slate-700 whitespace-pre-line bg-amber-50 border border-amber-200 rounded-lg p-3 mt-1">' + escapeHtml(o.keterangan) + '</div>';
            }
        }
        html += '</div>';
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
                '<span class="text-xs text-slate-400">Soal ' + (i+1) + ' &middot; ' + escapeHtml(s.kategori) + '</span>' +
                '<span class="block text-sm font-medium text-slate-800 truncate">' + escapeHtml(s.kompetensi) + '</span>' +
            '</span>' +
            (opsi
                ? '<span class="badge-success shrink-0">Jawaban ' + hurufOpsi(s, opsi.id) + '</span>'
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
        html += '<span class="text-muted text-sm">Penilaian sudah final, tidak bisa diedit.</span>';
    } else if(diReview){
        html += '<button type="button" class="btn-success" onclick="submitFinal();">' +
            pakIcon(LucideIcons.CircleCheck) + ' Simpan Penilaian (Final)</button>';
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
    var soal = daftarSoal.find(function(s){ return s.soal_soft_comp_id === soalId; });
    var sebelumnya = soal ? soal.jawaban_terpilih : null;
    // tandai terpilih SEKARANG, jangan tunggu server -- kalau gagal disimpan, dikembalikan lagi
    if(soal) soal.jawaban_terpilih = jawabanId;
    render();

    var body = new URLSearchParams();
    body.append('soal_soft_comp_id', soalId);
    body.append('jawaban_soft_comp_id', jawabanId);

    tanganiResponse(
        fetch(ROUTE.jawabanStore, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanHalaman',
        function(){},
        function(){ if(soal){ soal.jawaban_terpilih = sebelumnya; render(); } }
    );
}

function submitFinal(){
    kosongkanPesan('pesanHalaman');
    pakKonfirmasi(
        'Yakin ingin menyimpan penilaian ini secara final? Setelah disimpan, jawaban tidak bisa diubah lagi.',
        function(){
            tanganiResponse(
                fetch(ROUTE.submit, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                    body: new URLSearchParams()
                }),
                'pesanHalaman',
                function(res){
                    tampilkanSukses('pesanHalaman', 'Penilaian berhasil disimpan final.');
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
