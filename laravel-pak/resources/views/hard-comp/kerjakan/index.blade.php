@extends('layouts.app')

@section('title', 'Ujian Hard Competency - PAK Laravel')

@section('page-title', 'Hard Competency')
@section('page-subtitle', 'Kerjakan soal penilaian dalam batas waktu yang ditentukan.')
@section('page-actions')
    <a href="{{ route('dashboard') }}" class="btn-secondary btn-sm">Kembali ke Dashboard</a>
@endsection

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-md p-5 mb-6">
    @unless($terbuka)
    <div class="alert bg-amber-50 border-amber-200 text-amber-800 mb-4">{{ $alasan }}</div>
    @endunless

    <div id="pesanHalaman" class="mb-3"></div>
    <div id="kontrolTugas"></div>
    <div id="bodyTugas" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4"></div>
    <div id="navTugas"></div>
</div>

@endsection

@section('scripts')
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const UJIAN_TERBUKA = @json($terbuka);
const ROUTE = {
    data: "{{ route('hard-comp.kerjakan.data') }}",
    mulai: "{{ route('hard-comp.kerjakan.mulai') }}",
    showBase: "{{ url('/ujian-hard-comp') }}",
};

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

function statusBadge(t){
    if(t.status === 'disimpan') return '<span class="badge-success">Selesai</span>';
    if(t.status === 'proses') return '<span class="badge-warning">Sedang Dikerjakan</span>';
    return '<span class="badge-info">Belum Dikerjakan</span>';
}

/* Tepi kiri kartu ujian -- amber utk yang sedang dikerjakan (butuh dilanjutkan sebelum
   waktu habis), selebihnya netral. Konsisten dgn pola tepi status di halaman lain. */
function warnaTepiUjian(t){
    if(t.status === 'proses') return 'border-l-amber-400';
    return 'border-l-transparent';
}

const tabelTugas = pakTabel({
    body: 'bodyTugas',
    kontrol: 'kontrolTugas',
    navigasi: 'navTugas',
    kolom: 1,
    kosong: 'Belum ada set soal Hard Competency',
    kosongBaris: function(pesan){
        return '<div class="col-span-full text-center text-muted py-10">' + pesan + '</div>';
    },
    baris: function(t){
        var div = document.createElement('div');
        div.className = 'bg-white rounded-2xl border border-slate-200 shadow-md border-l-4 ' + warnaTepiUjian(t) + ' p-5 flex flex-col gap-3 transition-all duration-200 hover:shadow-lg';

        var aksiHtml = '';
        if(t.status === 'disimpan'){
            aksiHtml = '<span class="text-muted text-sm">Ujian sudah selesai</span>';
        } else if(!UJIAN_TERBUKA){
            aksiHtml = '<span class="text-muted text-sm">Jadwal ujian sedang tertutup</span>';
        } else if(t.status === 'proses'){
            aksiHtml = '<a href="' + ROUTE.showBase + '/' + t.sesi_id + '" class="btn-warning btn-aksi">' +
                pakIcon(LucideIcons.SquarePen) + ' Lanjutkan Ujian</a>';
        } else if(t.jumlah_soal === 0){
            aksiHtml = '<span class="text-muted text-sm">Belum ada soal aktif</span>';
        } else {
            aksiHtml = '<button type="button" class="btn-success btn-aksi" onclick="mulai(' + t.tipe_hard_comp_id + ')">' +
                pakIcon(LucideIcons.SquarePen) + ' Mulai Ujian</button>';
        }

        div.innerHTML =
            '<div class="flex items-start justify-between gap-3">' +
                '<p class="font-semibold text-slate-900">' + escapeHtml(t.nama) + '</p>' +
            '</div>' +
            '<p class="text-sm text-slate-600">' + t.jumlah_soal + ' soal &middot; ' + {{ \App\Models\SesiUjianHard::durasiMenit() }} + ' menit</p>' +
            '<div>' + statusBadge(t) + '</div>' +
            '<div class="mt-1">' + aksiHtml + '</div>';

        return div;
    },
});

function loadTugas(){
    fetch(ROUTE.data, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            tabelTugas.set(res.pesan === 'berhasil' ? res.data : []);
        });
}

function mulai(tipeId){
    kosongkanPesan('pesanHalaman');
    pakKonfirmasi(
        'Waktu pengerjaan {{ \App\Models\SesiUjianHard::durasiMenit() }} menit akan mulai berjalan begitu Anda klik Mulai. Yakin ingin memulai sekarang?',
        function(){
            var body = new URLSearchParams();
            body.append('tipe_hard_comp_id', tipeId);

            tanganiResponse(
                fetch(ROUTE.mulai, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                    body: body
                }),
                'pesanHalaman',
                function(res){
                    window.location.href = ROUTE.showBase + '/' + res.sesi_id;
                }
            );
        },
        { judul: 'Mulai Ujian', labelSetuju: 'Ya, Mulai', gaya: 'btn-success' }
    );
}

document.addEventListener('DOMContentLoaded', function(){
    loadTugas();
});
</script>
@endsection
