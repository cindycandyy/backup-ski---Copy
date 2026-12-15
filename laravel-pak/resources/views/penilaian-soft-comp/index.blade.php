@extends('layouts.app')

@section('title', 'Status Tugas Penilaian Soft Comp - PAK Laravel')

@section('page-title', 'Soft Comp')
@section('page-subtitle', 'Daftar rekan kerja yang harus Anda nilai untuk penilaian Soft Competency periode ini. Klik "Lakukan Penilaian" untuk mengisi atau melanjutkan.')
@section('page-actions')
    <a href="{{ route('dashboard') }}" class="btn-secondary btn-sm">Kembali ke Dashboard</a>
@endsection

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-md p-5">
    <div class="flex flex-wrap items-end gap-3 mb-5">
        <div>
            <label class="form-label">Periode</label>
            <input class="form-input w-32" id="cariPeriode" type="number" value="{{ \App\Models\Setting::get('periode_aktif', (string) now()->year) }}">
        </div>
        <div>
            <button type="button" class="btn-primary" onclick="loadTugas();">Cari</button>
        </div>
    </div>
    <div id="pesanHalaman" class="mb-3"></div>
    <h2 class="font-semibold text-slate-900 mb-3">Wajib Dinilai <span class="font-normal text-sm text-slate-500">(anggota tim dan rekan satu unit)</span> <span id="jmlUnit" class="badge-secondary"></span></h2>
    <div id="bodyUnit" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4"></div>

    <h2 class="font-semibold text-slate-900 mt-8 pt-6 mb-3 border-t border-slate-200">Pilihan Lintas Departemen <span id="jmlPilihan" class="badge-secondary"></span></h2>
    <div id="bodyPilihan" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4"></div>

    <div id="kotakKandidat" class="mt-5" hidden>
        <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
            <p id="infoSisa" class="text-sm text-slate-600"></p>
            <button type="button" class="btn-secondary btn-sm" onclick="acakKandidat()">Acak Lagi</button>
        </div>
        <div id="bodyKandidat" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4"></div>

        <div id="blokSesamaLevel" class="mt-6 pt-5 border-t border-slate-200" hidden>
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <h3 class="font-semibold text-slate-900">
                    Satu Level Jabatan
                    <span class="font-normal text-sm text-slate-500">(<span id="judulLevel"></span><span id="ketDirektorat">, satu direktorat</span>)</span>
                    <span id="jmlSesamaLevel" class="badge-secondary"></span>
                </h3>
            </div>
            <div id="bodySesamaLevel" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 max-h-96 overflow-y-auto pr-1"></div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const ROUTE = {
    data: "{{ route('soft-comp.penilaian.data') }}",
    kandidat: "{{ route('soft-comp.penilaian.kandidat') }}",
    pilih: "{{ route('soft-comp.penilaian.pilih') }}",
    mulai: "{{ route('soft-comp.penilaian.mulai') }}",
    showBase: "{{ url('/penilaian-soft-comp') }}",
};

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

function inisial(nama){
    return (nama || '?').trim().charAt(0).toUpperCase();
}

function statusBadge(t){
    if(t.tersimpan === 'y') return '<span class="badge-success">Selesai Dinilai</span>';
    if(t.idpenilaian) return '<span class="badge-warning">Proses Dinilai</span>';
    return '<span class="badge-info">Siap Dinilai</span>';
}

/* Tepi kiri kartu tugas -- amber utk yang sedang dikerjakan (butuh dilanjutkan),
   selebihnya netral. Konsisten dgn pola tepi status di halaman KPI/dashboard. */
function warnaTepiTugas(t){
    if(t.tersimpan !== 'y' && t.idpenilaian) return 'border-l-amber-400';
    return 'border-l-transparent';
}

function kartu(t){
    var div = document.createElement('div');
    div.className = 'bg-white rounded-2xl border border-slate-200 shadow-md border-l-4 ' + warnaTepiTugas(t) + ' p-5 flex flex-col gap-3 transition-all duration-200 hover:shadow-lg';

    var aksiHtml = '';
    if(t.tersimpan === 'y'){
        aksiHtml = '<span class="text-muted text-sm">Penilaian sudah selesai</span>';
    } else if(t.idpenilaian){
        aksiHtml = '<a href="' + ROUTE.showBase + '/' + t.idpenilaian + '" class="btn-warning btn-aksi">' +
            pakIcon(LucideIcons.SquarePen) + ' Lanjutkan Penilaian</a>';
    } else {
        aksiHtml = '<button type="button" class="btn-success btn-aksi" onclick="mulai(\'' + t.nik + '\')">' +
            pakIcon(LucideIcons.SquarePen) + ' Lakukan Penilaian</button>';
    }

    div.innerHTML =
        '<div class="flex items-start justify-between gap-3">' +
            '<div class="flex items-center gap-3 min-w-0">' +
                '<span class="employee-avatar-fallback !w-11 !h-11 !text-base shrink-0">' + inisial(t.nama) + '</span>' +
                '<div class="min-w-0">' +
                    '<p class="font-semibold text-slate-900 truncate">' + escapeHtml(t.nama) + '</p>' +
                    '<p class="text-xs text-slate-500">' + t.nik + '</p>' +
                '</div>' +
            '</div>' +
        '</div>' +
        '<p class="text-sm text-slate-600">' + escapeHtml(t.jabatan) + '</p>' +
        '<div>' + statusBadge(t) + '</div>' +
        '<div class="mt-1">' + aksiHtml + '</div>';

    return div;
}

function isi(id, nodes, kosong){
    var el = document.getElementById(id);
    el.replaceChildren(...nodes);
    if(!nodes.length) el.innerHTML = '<p class="col-span-full text-muted text-sm py-4">' + kosong + '</p>';
}

function loadTugas(){
    fetch(ROUTE.data + '?periode=' + document.getElementById('cariPeriode').value, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            var data = res.pesan === 'berhasil' ? res.data : [];
            [['unit', 'Unit'], ['pilihan', 'Pilihan']].forEach(function(g){
                var list = data.filter(t => t.kelompok === g[0]);
                isi('body' + g[1], list.map(kartu), g[0] === 'unit' ? 'Tidak ada rekan kerja yang perlu dinilai' : 'Belum ada pilihan');
                var selesai = list.filter(t => t.tersimpan === 'y').length;
                document.getElementById('jml' + g[1]).textContent = g[0] === 'unit' ? selesai + '/' + list.length + ' selesai' : list.length + ' dipilih · ' + selesai + ' selesai dinilai';
            });
            var sisa = res.sisa_pilihan || 0;
            document.getElementById('kotakKandidat').hidden = sisa === 0;
            if(sisa){
                document.getElementById('infoSisa').textContent = 'Pilih ' + sisa + ' orang lagi yang Anda kenal, maksimal 2 orang dari departemen yang sama. Tidak kenal semua? Klik Acak Lagi.';
                muatKandidat(false);
            } else {
                document.getElementById('blokSesamaLevel').hidden = true;
            }
        });
}

function kartuKandidat(k){
    var div = document.createElement('div');
    div.className = 'rounded-2xl border border-dashed border-slate-300 p-4 flex items-center justify-between gap-3';
    var info = [k.departemen, k.jabatan].filter(Boolean).map(escapeHtml).join(' · ');
    div.innerHTML = '<div class="min-w-0"><p class="font-semibold text-slate-900 truncate">' + escapeHtml(k.nama) + '</p>' +
        '<p class="text-xs text-slate-500">' + info + '</p></div>' +
        '<button type="button" class="btn-success btn-sm shrink-0">Pilih</button>';
    div.querySelector('button').onclick = () => pilih(k);
    return div;
}

function muatKandidat(hanyaAcak){
    fetch(ROUTE.kandidat, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            isi('bodyKandidat', (res.data || []).map(kartuKandidat), 'Tidak ada kandidat tersisa');
            if(!hanyaAcak){
                var sesama = res.sesama_level || [];
                var blok = document.getElementById('blokSesamaLevel');
                blok.hidden = !res.label_level || !sesama.length;
                if(!blok.hidden){
                    document.getElementById('judulLevel').textContent = res.label_setara || res.label_level;
                    document.getElementById('ketDirektorat').textContent = ['SVP', 'VP'].includes(res.label_level) ? ', semua direktorat' : ', satu direktorat';
                    document.getElementById('jmlSesamaLevel').textContent = sesama.length + ' kandidat';
                    isi('bodySesamaLevel', sesama.map(kartuKandidat), '');
                }
            }
        });
}

function acakKandidat(){
    muatKandidat(true);
}

function pilih(k){
    pakKonfirmasi('Pilih ' + k.nama + ' untuk Anda nilai? Pilihan tidak bisa diubah.', function(){
        kosongkanPesan('pesanHalaman');
        tanganiResponse(
            fetch(ROUTE.pilih, { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' }, body: new URLSearchParams({ nik: k.nik }) }),
            'pesanHalaman', loadTugas, function(){ muatKandidat(false); }
        );
    }, { judul: 'Konfirmasi Pilihan', labelSetuju: 'Ya, Pilih', gaya: 'btn-success' });
}

function mulai(nik){
    var body = new URLSearchParams();
    body.append('nik', nik);
    body.append('periode', document.getElementById('cariPeriode').value);

    tanganiResponse(
        fetch(ROUTE.mulai, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanHalaman',
        function(res){
            window.location.href = ROUTE.showBase + '/' + res.idpenilaian;
        }
    );
}

document.addEventListener('DOMContentLoaded', loadTugas);
</script>
@endsection
