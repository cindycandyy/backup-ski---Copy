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
            <input class="form-input w-32" id="cariPeriode" type="number" value="{{ now()->year }}">
        </div>
        <div>
            <button type="button" class="btn-primary" onclick="loadTugas();">Cari</button>
        </div>
    </div>
    <div id="pesanHalaman" class="mb-3"></div>
    <div id="kontrolTugas"></div>
    <div id="bodyTugas" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4"></div>
    <div id="navTugas"></div>
</div>
@endsection

@section('scripts')
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const ROUTE = {
    data: "{{ route('soft-comp.penilaian.data') }}",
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

const tabelTugas = pakTabel({
    body: 'bodyTugas',
    kontrol: 'kontrolTugas',
    navigasi: 'navTugas',
    kolom: 1,
    kosong: 'Tidak ada yang perlu dinilai',
    kosongBaris: function(pesan){
        return '<div class="col-span-full text-center text-muted py-10">' + pesan + '</div>';
    },
    baris: function(t){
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
    },
});

function loadTugas(){
    kosongkanPesan('pesanHalaman');
    var periode = document.getElementById('cariPeriode').value;
    fetch(ROUTE.data + '?periode=' + periode, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            tabelTugas.set(res.pesan === 'berhasil' ? res.data : []);
        });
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
