@extends('layouts.app')

@section('title', 'Verifikasi Penilaian SoftComp - PAK Laravel')

@section('page-title', 'Verifikasi Penilaian SoftComp')
@section('page-actions')
    <a href="{{ route('dashboard') }}" class="btn-secondary btn-sm">Kembali ke Dashboard</a>
@endsection

@section('content')
<div class="card mb-6">
    <div class="card-body">
        <div class="flex flex-wrap items-end gap-3 mb-5">
            <div>
                <label class="form-label">Periode</label>
                <input class="form-input w-32" id="cariPeriode" type="number" value="{{ now()->year }}">
            </div>
            <div class="relative" x-data="pakDropdown('cariQuarter')" @click.outside="open = false">
                <label class="form-label">Kuartal</label>
                <select class="sr-only" id="cariQuarter">
                    <option value="Q1">Q1</option>
                    <option value="Q2">Q2</option>
                    <option value="Q3">Q3</option>
                    <option value="Q4">Q4</option>
                </select>
                <button type="button" class="form-select flex items-center justify-between" @click="toggle()">
                    <span x-text="label"></span>
                </button>
                <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                    <template x-for="opt in options" :key="opt.value">
                        <li class="dropdown-option" :class="{ active: opt.value === value }" @click="pilih(opt.value)" x-text="opt.text"></li>
                    </template>
                </ul>
            </div>
            <div>
                <button type="button" class="btn-primary" onclick="loadKaryawan();">Cari</button>
            </div>
        </div>
        <div id="pesanDaftar" class="mb-3"></div>
        <div id="kontrolKaryawan"></div>
        <div class="overflow-x-auto">
        <table class="table-modern" style="width:100%">
            <thead><tr><th>NIK</th><th>Nama</th><th>Penilai</th><th>Status</th><th class="w-36">Aksi</th></tr></thead>
            <tbody id="bodyKaryawan"></tbody>
        </table>
        </div>
        <div id="navKaryawan"></div>
    </div>
</div>

<div class="card" id="panelSoal" style="display:none;">
    <div class="card-header flex items-center justify-between">
        <span>Detail Penilaian</span>
        <button type="button" class="btn-secondary btn-sm" onclick="tutupPanel();">Tutup</button>
    </div>
    <div class="card-body">
        <div id="pesanSoal" class="mb-3"></div>
        <div id="infoVerifikasi" class="mb-3 text-sm text-muted"></div>
        <ul class="flex gap-1 border-b border-slate-200" id="navTipe" role="tablist"></ul>
        <div class="tab-content mt-4" id="tabContentTipe"></div>
        <hr class="my-5 border-slate-200">
        <div class="flex items-center gap-2.5 mb-4">
            <input class="h-4 w-4 accent-teal-600" type="checkbox" id="ceklisTerverifikasi">
            <label class="text-sm font-medium text-slate-700" for="ceklisTerverifikasi">Terverifikasi</label>
        </div>
        <button type="button" class="btn-success" onclick="simpanVerifikasi();">Simpan Verifikasi</button>
        <button type="button" class="btn-danger ml-2" onclick="bukaKembalikan();" id="btnKembalikan">Kembalikan</button>
        <span class="text-muted text-sm ml-2">Anda dapat mengoreksi jawaban penilai sebelum menyimpan verifikasi, atau kembalikan ke penilai bila dianggap perlu revisi.</span>
    </div>
</div>

<!-- Modal Kembalikan ke Penilai -->
<div class="modal" id="modalKembalikan" x-data="{ open: false }" x-show="open" x-transition.opacity x-cloak>
  <div class="modal-dialog">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900">Kembalikan ke Penilai</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <p class="text-sm text-slate-600 mb-3">Penilaian akan dikembalikan ke penilai untuk direvisi. Status verifikasi akan diminta ulang setelah penilai menyimpan final kembali.</p>
        <label class="form-label">Catatan</label>
        <textarea class="form-input" id="kembalikan_catatan" rows="3" placeholder="Jelaskan alasan pengembalian" required></textarea>
        <div id="pesanKembalikan" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-danger" onclick="konfirmasiKembalikan();">Kembalikan</button>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const ROUTE = {
    data: "{{ route('ski.verifikasi.data') }}",
    soalBase: "{{ url('/ski/verifikasi') }}",
};
let idpenilaianAktif = null;

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

function slugTipe(tipe){
    return tipe.toLowerCase().replace(/[^a-z0-9]+/g, '-');
}

function aktifkanTabVerifikasi(slug, linkEl){
    document.querySelectorAll('#navTipe .nav-tab-link').forEach(function(el){ el.classList.remove('active'); });
    document.querySelectorAll('#tabContentTipe .tab-pane-js').forEach(function(el){ el.classList.remove('active'); });
    linkEl.classList.add('active');
    document.getElementById('tab-'+slug).classList.add('active');
}

function renderStatus(t){
    if(t.verifikasi === 'y'){
        return '<span class="badge-success">Terverifikasi</span>';
    }
    if(t.tersimpan === 'y'){
        return '<span class="badge-warning">Siap Diverifikasi</span>';
    }
    if(t.idpenilaian){
        return '<span class="badge-info">Penilai Masih Proses</span>';
    }
    return '<span class="badge-secondary">Penilai Belum Mulai</span>';
}

const tabelKaryawan = pakTabel({
    body: 'bodyKaryawan',
    kontrol: 'kontrolKaryawan',
    navigasi: 'navKaryawan',
    kolom: 5,
    kosong: 'Tidak ada karyawan yang perlu Anda verifikasi',
    baris: function(t){
        var tr = document.createElement('tr');
        tr.innerHTML =
            '<td>'+t.nik+'</td>' +
            '<td>'+escapeHtml(t.nama)+'</td>' +
            '<td>'+escapeHtml(t.nama_penilai)+'</td>' +
            '<td>'+renderStatus(t)+'</td>' +
            '<td></td>';
        var aksi = tr.querySelector('td:last-child');
        if(t.idpenilaian && t.tersimpan === 'y'){
            var btn = document.createElement('button');
            btn.className = 'btn-primary btn-aksi';
            var sudahVerifikasi = t.verifikasi === 'y';
            btn.innerHTML = pakIcon(sudahVerifikasi ? LucideIcons.Eye : LucideIcons.SquarePen) + ' ' + (sudahVerifikasi ? 'Lihat Detail' : 'Verifikasi');
            btn.onclick = function(){ bukaPanel(t.idpenilaian); };
            aksi.appendChild(btn);
        }else{
            var info = document.createElement('span');
            info.className = 'text-muted text-sm'; info.textContent = 'Belum bisa diverifikasi';
            aksi.appendChild(info);
        }
        return tr;
    },
});

function loadKaryawan(){
    kosongkanPesan('pesanDaftar');
    tutupPanel();
    var periode = document.getElementById('cariPeriode').value;
    var quarter = document.getElementById('cariQuarter').value;
    fetch(ROUTE.data + '?periode=' + periode + '&quarter=' + quarter, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            tabelKaryawan.set(res.pesan === 'berhasil' ? res.data : []);
        });
}

function tutupPanel(){
    idpenilaianAktif = null;
    document.getElementById('panelSoal').style.display = 'none';
}

function bukaPanel(idpenilaian){
    idpenilaianAktif = idpenilaian;
    document.getElementById('panelSoal').style.display = '';
    kosongkanPesan('pesanSoal');
    loadSoal();
}

function loadSoal(){
    fetch(ROUTE.soalBase + '/' + idpenilaianAktif + '/soal', { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.pesan !== 'berhasil'){
                tampilkanError('pesanSoal', res.error || 'Gagal memuat data.');
                return;
            }

            var info = document.getElementById('infoVerifikasi');
            if(res.verifikasi === 'y'){
                info.innerHTML = '<b>Terverifikasi</b> oleh '+escapeHtml(res.verifikator)+' pada '+escapeHtml(res.tgl_verifikasi);
            }else{
                info.innerHTML = 'Belum diverifikasi.';
            }

            var nav = document.getElementById('navTipe');
            var content = document.getElementById('tabContentTipe');
            nav.innerHTML = '';
            content.innerHTML = '';

            var tipeList = Object.keys(res.data);
            tipeList.forEach(function(tipe, i){
                var slug = slugTipe(tipe);
                var navItem = document.createElement('li');
                navItem.className = 'nav-item';
                var link = document.createElement('a');
                link.className = 'nav-tab-link' + (i===0 ? ' active' : '');
                link.textContent = tipe;
                link.href = '#';
                link.onclick = function(e){ e.preventDefault(); aktifkanTabVerifikasi(slug, this); };
                navItem.appendChild(link);
                nav.appendChild(navItem);

                var pane = document.createElement('div');
                pane.className = 'tab-pane-js' + (i===0 ? ' active' : '');
                pane.id = 'tab-'+slug;

                res.data[tipe].forEach(function(soal){
                    var soalDiv = document.createElement('div');
                    soalDiv.className = 'mb-4 p-4 border border-slate-200 rounded-lg space-y-2.5';
                    var html = '<p class="font-semibold text-slate-900 mb-2">'+escapeHtml(soal.soal)+'</p>';
                    soal.opsi.forEach(function(o){
                        var checked = (soal.jawaban_terpilih && soal.jawaban_terpilih === o.id) ? 'checked' : '';
                        html += '<div class="flex items-center gap-2.5">' +
                            '<input class="h-4 w-4 accent-teal-600" type="radio" name="soal_'+soal.soal_ski_id+'" ' +
                            'id="opsi_'+o.id+'" value="'+o.id+'" '+checked+' ' +
                            (res.verifikasi === 'y' ? 'disabled' : '') +
                            ' onchange="simpanKoreksi('+soal.soal_ski_id+','+o.id+')">' +
                            '<label class="text-sm text-slate-700" for="opsi_'+o.id+'">'+escapeHtml(o.jawaban)+' (bobot '+o.bobot+')</label>' +
                            '</div>';
                    });
                    if(soal.penjelasan){
                        html += '<p class="text-muted text-sm mt-2 mb-0">Penjelasan: '+escapeHtml(soal.penjelasan)+'</p>';
                    }
                    soalDiv.innerHTML = html;
                    pane.appendChild(soalDiv);
                });

                content.appendChild(pane);
            });

            var ceklis = document.getElementById('ceklisTerverifikasi');
            ceklis.checked = res.verifikasi === 'y';
            ceklis.disabled = res.verifikasi === 'y';
            document.getElementById('btnKembalikan').disabled = res.verifikasi === 'y';
        });
}

function bukaKembalikan(){
    document.getElementById('kembalikan_catatan').value = '';
    document.getElementById('pesanKembalikan').innerHTML = '';
    pakModalOpen('modalKembalikan');
}

function konfirmasiKembalikan(){
    kosongkanPesan('pesanKembalikan');
    var body = new URLSearchParams();
    body.append('catatan_pengembalian', document.getElementById('kembalikan_catatan').value);

    tanganiResponse(
        fetch(ROUTE.soalBase + '/' + idpenilaianAktif + '/kembalikan', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanKembalikan',
        function(res){
            pakModalClose('modalKembalikan');
            tutupPanel();
            loadKaryawan();
        }
    );
}

function simpanKoreksi(soalId, jawabanId){
    kosongkanPesan('pesanSoal');
    var body = new URLSearchParams();
    body.append('soal_ski_id', soalId);
    body.append('jawaban_ski_id', jawabanId);

    tanganiResponse(
        fetch(ROUTE.soalBase + '/' + idpenilaianAktif + '/koreksi', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanSoal',
        function(res){
            tampilkanSukses('pesanSoal', 'Koreksi tersimpan.');
        }
    );
}

function simpanVerifikasi(){
    kosongkanPesan('pesanSoal');
    var body = new URLSearchParams();
    body.append('terverifikasi', document.getElementById('ceklisTerverifikasi').checked ? '1' : '0');

    tanganiResponse(
        fetch(ROUTE.soalBase + '/' + idpenilaianAktif + '/verifikasi', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanSoal',
        function(res){
            tampilkanSukses('pesanSoal', 'Verifikasi berhasil disimpan.');
            setTimeout(function(){ loadSoal(); loadKaryawan(); }, 800);
        }
    );
}

document.addEventListener('DOMContentLoaded', loadKaryawan);
</script>
@endsection
