@extends('layouts.app')

@section('title', 'Dashboard Atasan - PAK Laravel')

@section('page-title', 'Dashboard Atasan')
@section('page-subtitle', 'Approve/tolak usulan KPI karyawan bawahan, pantau progres, dan lihat riwayat.')
@section('page-actions')
    <a href="{{ route('dashboard') }}" class="btn-secondary btn-sm">Kembali ke Dashboard</a>
@endsection

@section('content')
<div class="card">
    <div class="card-body" x-data="{ tab: 'pending' }">
        <div class="flex flex-wrap items-end gap-3 mb-5">
            <div>
                <label class="form-label">Periode</label>
                <input class="form-input w-32" id="cariPeriode" type="number" value="{{ $periodeAktif }}" onchange="muatSemua();">
            </div>
        </div>

        <ul class="flex gap-1 border-b border-slate-200 mb-4" role="tablist">
            <li class="nav-item">
                <a href="#" @click.prevent="tab = 'pending'"
                   :class="tab === 'pending' ? 'border-teal-600 text-teal-600' : 'border-transparent text-slate-500 hover:text-slate-700'"
                   class="inline-block px-4 py-2.5 text-sm font-semibold border-b-2 cursor-pointer">Menunggu Approval Saya <span class="badge-warning ml-1" id="badgeJumlahPending">0</span></a>
            </li>
            <li class="nav-item">
                <a href="#" @click.prevent="tab = 'rekap'"
                   :class="tab === 'rekap' ? 'border-teal-600 text-teal-600' : 'border-transparent text-slate-500 hover:text-slate-700'"
                   class="inline-block px-4 py-2.5 text-sm font-semibold border-b-2 cursor-pointer">Progress Bawahan</a>
            </li>
            <li class="nav-item">
                <a href="#" @click.prevent="tab = 'riwayat'"
                   :class="tab === 'riwayat' ? 'border-teal-600 text-teal-600' : 'border-transparent text-slate-500 hover:text-slate-700'"
                   class="inline-block px-4 py-2.5 text-sm font-semibold border-b-2 cursor-pointer">Riwayat</a>
            </li>
        </ul>

        <div x-show="tab === 'pending'">
            <div id="pesanPending" class="mb-3"></div>
            <div id="isiPending"><p class="text-muted">Memuat...</p></div>
        </div>

        <div x-show="tab === 'rekap'" x-cloak>
            <div class="overflow-x-auto">
            <table class="table-modern" style="width:100%">
                <thead><tr><th>NIK</th><th>Nama</th><th>Jabatan</th><th>Departemen</th><th>Total Bobot</th><th>Total Pencapaian</th></tr></thead>
                <tbody id="bodyRekap"></tbody>
            </table>
            </div>
        </div>

        <div x-show="tab === 'riwayat'" x-cloak>
            <div class="overflow-x-auto">
            <table class="table-modern" style="width:100%">
                <thead><tr><th>Karyawan</th><th>KPI</th><th>Skor</th><th>Status</th><th>Catatan</th></tr></thead>
                <tbody id="bodyRiwayat"></tbody>
            </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Approve (input skor 1-4) -->
<div class="modal" id="modalApprove" x-data="{ open: false }" x-show="open" x-transition.opacity>
  <div class="modal-dialog">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Approve Usulan KPI</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <input type="hidden" id="approve_kpi_id" value="">
        <label class="form-label">Skor Kelayakan Target (1-4)</label>
        <div class="relative" x-data="pakDropdown('approve_skor', '-- Pilih Skor --')" @click.outside="open = false">
            <select class="sr-only" id="approve_skor" required>
                <option value="">-- Pilih Skor --</option>
                <option value="1">1 - Kurang</option>
                <option value="2">2 - Cukup</option>
                <option value="3">3 - Baik</option>
                <option value="4">4 - Sangat Baik</option>
            </select>
            <button type="button" class="form-select flex items-center justify-between" @click="toggle()">
                <span :class="{ 'form-select-placeholder': !label }" x-text="label || placeholder"></span>
            </button>
            <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                <template x-for="opt in options.filter(o => o.value !== '')" :key="opt.value">
                    <li class="dropdown-option" :class="{ active: opt.value === value }" @click="pilih(opt.value)" x-text="opt.text"></li>
                </template>
            </ul>
        </div>
        <div id="pesanApprove" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-success" onclick="konfirmasiApprove();">Approve</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Reject (skor + catatan) -->
<div class="modal" id="modalReject" x-data="{ open: false }" x-show="open" x-transition.opacity>
  <div class="modal-dialog">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Tolak Usulan KPI</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <input type="hidden" id="reject_kpi_id" value="">
        <label class="form-label">Skor Kelayakan Target (1-4)</label>
        <div class="relative" x-data="pakDropdown('reject_skor', '-- Pilih Skor --')" @click.outside="open = false">
            <select class="sr-only" id="reject_skor" required>
                <option value="">-- Pilih Skor --</option>
                <option value="1">1 - Kurang</option>
                <option value="2">2 - Cukup</option>
                <option value="3">3 - Baik</option>
                <option value="4">4 - Sangat Baik</option>
            </select>
            <button type="button" class="form-select flex items-center justify-between" @click="toggle()">
                <span :class="{ 'form-select-placeholder': !label }" x-text="label || placeholder"></span>
            </button>
            <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                <template x-for="opt in options.filter(o => o.value !== '')" :key="opt.value">
                    <li class="dropdown-option" :class="{ active: opt.value === value }" @click="pilih(opt.value)" x-text="opt.text"></li>
                </template>
            </ul>
        </div>
        <label class="form-label mt-3">Catatan Penolakan</label>
        <textarea class="form-input" id="reject_catatan" rows="3" placeholder="Jelaskan alasan penolakan supaya karyawan bisa revisi" required></textarea>
        <div id="pesanReject" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-danger" onclick="konfirmasiReject();">Tolak</button>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const ROUTE = {
    pending: "{{ route('atasan.kpi.pending') }}",
    riwayat: "{{ route('atasan.kpi.riwayat') }}",
    rekap: "{{ route('atasan.kpi.rekap') }}",
    base: "{{ url('/atasan/kpi') }}",
};

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

function periodeAktif(){
    return document.getElementById('cariPeriode').value;
}

function badgeStatus(status){
    var peta = {
        menunggu_atasan: ['badge-warning', 'Menunggu Atasan'],
        menunggu_admin: ['badge-info', 'Menunggu Admin'],
        aktif: ['badge-success', 'Aktif'],
        ditolak: ['badge-danger', 'Ditolak'],
        draft: ['badge-secondary', 'Draft'],
    };
    var b = peta[status] || ['badge-secondary', status];
    return '<span class="'+b[0]+'">'+b[1]+'</span>';
}

/* ---------------- Tab: Menunggu Approval Saya ---------------- */

function loadPending(){
    fetch(ROUTE.pending + '?periode=' + periodeAktif(), { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            var data = res.pesan === 'berhasil' ? res.data : [];
            document.getElementById('badgeJumlahPending').textContent = data.length;

            if(data.length === 0){
                document.getElementById('isiPending').innerHTML = '<p class="text-muted">Tidak ada usulan KPI yang menunggu approval Anda.</p>';
                return;
            }

            var html = '';
            data.forEach(function(k){
                html += '<div class="border border-slate-200 rounded-lg p-4 mb-3">';
                html += '<div class="flex items-start justify-between gap-3">';
                html += '<div>';
                html += '<strong class="text-slate-900">'+escapeHtml(k.nama)+'</strong>';
                html += '<div class="text-sm text-muted mt-0.5">'+escapeHtml(k.karyawan_nama)+' ('+escapeHtml(k.karyawan_nik)+')</div>';
                html += '<div class="text-sm text-muted mt-0.5">Target : '+escapeHtml(k.target||'Belum diatur')+' &middot; Bobot : '+parseFloat(k.bobot).toFixed(0)+'%</div>';
                if(k.definisi){ html += '<div class="text-sm text-muted mt-0.5">Definisi : '+escapeHtml(k.definisi)+'</div>'; }
                html += '</div>';
                html += '<div class="flex gap-2 shrink-0">';
                html += '<button type="button" class="btn-success btn-sm" onclick="bukaApprove('+k.id+');">Approve</button>';
                html += '<button type="button" class="btn-danger btn-sm" onclick="bukaReject('+k.id+');">Tolak</button>';
                html += '</div>';
                html += '</div></div>';
            });
            document.getElementById('isiPending').innerHTML = html;
        });
}

function bukaApprove(id){
    document.getElementById('approve_kpi_id').value = id;
    document.getElementById('approve_skor').value = '';
    pakDropdownSync('approve_skor');
    document.getElementById('pesanApprove').innerHTML = '';
    pakModalOpen('modalApprove');
}

function konfirmasiApprove(){
    kosongkanPesan('pesanApprove');
    var id = document.getElementById('approve_kpi_id').value;
    var body = new URLSearchParams();
    body.append('skor_atasan', document.getElementById('approve_skor').value);

    tanganiResponse(
        fetch(ROUTE.base + '/' + id + '/approve', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanApprove',
        function(res){
            pakModalClose('modalApprove');
            loadPending();
            loadRiwayat();
        }
    );
}

function bukaReject(id){
    document.getElementById('reject_kpi_id').value = id;
    document.getElementById('reject_skor').value = '';
    pakDropdownSync('reject_skor');
    document.getElementById('reject_catatan').value = '';
    document.getElementById('pesanReject').innerHTML = '';
    pakModalOpen('modalReject');
}

function konfirmasiReject(){
    kosongkanPesan('pesanReject');
    var id = document.getElementById('reject_kpi_id').value;
    var body = new URLSearchParams();
    body.append('skor_atasan', document.getElementById('reject_skor').value);
    body.append('catatan_penolakan', document.getElementById('reject_catatan').value);

    tanganiResponse(
        fetch(ROUTE.base + '/' + id + '/reject', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanReject',
        function(res){
            pakModalClose('modalReject');
            loadPending();
            loadRiwayat();
        }
    );
}

/* ---------------- Tab: Progress Bawahan (read-only) ---------------- */

function loadRekap(){
    fetch(ROUTE.rekap + '?periode=' + periodeAktif(), { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            var data = res.pesan === 'berhasil' ? res.data : [];
            var body = document.getElementById('bodyRekap');
            body.innerHTML = '';
            if(data.length === 0){
                body.innerHTML = '<tr><td colspan="6" class="text-center text-muted">Belum ada data KPI bawahan pada periode ini</td></tr>';
                return;
            }
            data.forEach(function(r){
                var tr = document.createElement('tr');
                tr.innerHTML =
                    '<td>'+escapeHtml(r.nik)+'</td>' +
                    '<td>'+escapeHtml(r.nama)+'</td>' +
                    '<td>'+escapeHtml(r.jabatan)+'</td>' +
                    '<td>'+escapeHtml(r.departemen)+'</td>' +
                    '<td>'+parseFloat(r.total_bobot).toFixed(2)+'%</td>' +
                    '<td>'+parseFloat(r.total_pencapaian).toFixed(2)+'%</td>';
                body.appendChild(tr);
            });
        });
}

/* ---------------- Tab: Riwayat ---------------- */

function loadRiwayat(){
    fetch(ROUTE.riwayat + '?periode=' + periodeAktif(), { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            var data = res.pesan === 'berhasil' ? res.data : [];
            var body = document.getElementById('bodyRiwayat');
            body.innerHTML = '';
            if(data.length === 0){
                body.innerHTML = '<tr><td colspan="5" class="text-center text-muted">Belum ada riwayat</td></tr>';
                return;
            }
            data.forEach(function(k){
                var tr = document.createElement('tr');
                tr.innerHTML =
                    '<td>'+escapeHtml(k.karyawan_nama)+' ('+escapeHtml(k.karyawan_nik)+')</td>' +
                    '<td>'+escapeHtml(k.nama)+'</td>' +
                    '<td>'+(k.skor_atasan ?? '-')+' / 4</td>' +
                    '<td>'+badgeStatus(k.status_approval)+'</td>' +
                    '<td>'+escapeHtml(k.catatan_penolakan || '-')+'</td>';
                body.appendChild(tr);
            });
        });
}

function muatSemua(){
    loadPending();
    loadRekap();
    loadRiwayat();
}

document.addEventListener('DOMContentLoaded', muatSemua);
</script>
@endsection
