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

<div class="bg-white rounded-2xl border border-slate-200 shadow-md">
    <div class="flex items-center justify-between px-5 py-4 border-b border-slate-200">
        <span class="font-semibold text-slate-900">Tidak Bisa Ujian di Jam Normal?</span>
        <button type="button" class="btn-secondary btn-sm" onclick="bukaAjukan();">+ Ajukan Jam Khusus</button>
    </div>
    <div class="p-5">
        <p class="text-sm text-slate-500 mb-3">
            Ajukan tanggal dan jam yang Anda inginkan, admin akan meninjau permintaan ini.
            Kalau disetujui, Anda bisa mengerjakan ujian di luar jadwal normal khusus pada
            tanggal dan jam yang disetujui.
        </p>
        <div id="pesanPermintaan" class="mb-3"></div>
        <div id="daftarPermintaanSaya" class="space-y-2"></div>
    </div>
</div>

<!-- Modal Ajukan Jam Khusus -->
<div class="modal" id="modalAjukan" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Ajukan Jam Ujian Khusus</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <form id="formAjukan" class="space-y-4">
            <div>
                <label class="form-label">Tanggal</label>
                <input class="form-input" id="f_tanggal" type="text" autocomplete="off" placeholder="Pilih tanggal" required>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="form-label">Jam Mulai</label>
                    <input class="form-input" id="f_jam_mulai" type="time" required>
                </div>
                <div>
                    <label class="form-label">Jam Selesai</label>
                    <input class="form-input" id="f_jam_selesai" type="time" required>
                </div>
            </div>
            <div>
                <label class="form-label">Alasan</label>
                <textarea class="form-input" id="f_alasan" rows="3" required placeholder="Mis. sedang dinas luar kota pada jam normal"></textarea>
            </div>
        </form>
        <div id="pesanAjukan" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-success" onclick="kirimAjukan();">Kirim Pengajuan</button>
      </div>
    </div>
  </div>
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
    ajukan: "{{ route('hard-comp.kerjakan.permintaan-waktu.ajukan') }}",
    punyaSaya: "{{ route('hard-comp.kerjakan.permintaan-waktu.punya-saya') }}",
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

function statusBadgePermintaan(status){
    if(status === 'disetujui') return '<span class="badge-success">Disetujui</span>';
    if(status === 'ditolak') return '<span class="badge-danger">Ditolak</span>';
    return '<span class="badge-warning">Menunggu</span>';
}

function loadPermintaanSaya(){
    fetch(ROUTE.punyaSaya, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            var wadah = document.getElementById('daftarPermintaanSaya');
            var list = res.pesan === 'berhasil' ? res.data : [];

            if(list.length === 0){
                wadah.innerHTML = '<p class="text-sm text-muted">Belum ada pengajuan.</p>';
                return;
            }

            wadah.innerHTML = list.map(function(p){
                var catatan = p.catatan_admin
                    ? '<p class="text-xs text-slate-500 mt-1">Catatan admin: '+escapeHtml(p.catatan_admin)+'</p>'
                    : '';
                return '<div class="border border-slate-200 rounded-lg p-3">' +
                    '<div class="flex items-center justify-between gap-3">' +
                        '<span class="text-sm font-medium text-slate-800">'+p.tanggal+', '+p.jam_mulai+' - '+p.jam_selesai+'</span>' +
                        statusBadgePermintaan(p.status) +
                    '</div>' +
                    '<p class="text-xs text-slate-500 mt-1">'+escapeHtml(p.alasan)+'</p>' +
                    catatan +
                '</div>';
            }).join('');
        });
}

function bukaAjukan(){
    kosongkanPesan('pesanAjukan');
    document.getElementById('formAjukan').reset();
    pakModalOpen('modalAjukan');
    pakTanggal('#f_tanggal');
}

function kirimAjukan(){
    kosongkanPesan('pesanAjukan');
    var body = new URLSearchParams();
    body.append('tanggal', document.getElementById('f_tanggal').value);
    body.append('jam_mulai', document.getElementById('f_jam_mulai').value);
    body.append('jam_selesai', document.getElementById('f_jam_selesai').value);
    body.append('alasan', document.getElementById('f_alasan').value);

    tanganiResponse(
        fetch(ROUTE.ajukan, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanAjukan',
        function(res){
            pakModalClose('modalAjukan');
            tampilkanSukses('pesanPermintaan', 'Pengajuan berhasil dikirim, menunggu persetujuan admin.');
            loadPermintaanSaya();
        }
    );
}

document.addEventListener('DOMContentLoaded', function(){
    loadTugas();
    loadPermintaanSaya();
});
</script>
@endsection
