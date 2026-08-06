@extends('layouts.app')

@section('title', 'Setting - PAK Laravel')

@section('page-title', 'Setting')
@section('page-subtitle', 'Periode dan kuartal aktif berlaku untuk seluruh sistem (KPI Individu, Upload Evidence, Dashboard).')
@section('page-actions')
    <a href="{{ route('master-data.index') }}" class="btn-secondary btn-sm">Kembali ke Master Data</a>
@endsection

@section('content')
<div class="card">
    <div class="card-header">Pengaturan Umum</div>
    <div class="card-body">
        <div id="pesanHalaman" class="mb-3"></div>
        <div class="overflow-x-auto">
        <table class="table-modern" style="width:100%">
            <thead><tr><th>No</th><th>Keterangan</th><th>Value</th><th class="w-24">Aksi</th></tr></thead>
            <tbody id="bodySetting"></tbody>
        </table>
        </div>
    </div>
</div>

<!-- Modal Edit -->
<div class="modal" id="modalSetting" x-data="{ open: false }" x-show="open" x-transition.opacity>
  <div class="modal-dialog">
    <div class="modal-content !rounded-xl !border-0 !shadow-xl">
      <div class="modal-header !border-b !border-slate-200 !px-5 !py-4">
        <h5 class="modal-title !font-semibold !text-slate-900" id="judulModalSetting">Ubah Setting</h5>
        <button type="button" class="btn-close" @click="open = false"></button>
      </div>
      <div class="modal-body !p-5">
        <form id="formSetting" class="space-y-4">
            <input type="hidden" id="setting_id" value="">
            <div>
                <label class="form-label" id="labelValue">Value</label>
                <input class="form-input" id="f_value" type="text" required>
            </div>
        </form>
        <div id="pesanSetting" class="mt-3"></div>
      </div>
      <div class="modal-footer !border-t !border-slate-200 !px-5 !py-4">
        <button type="button" class="btn-secondary" @click="open = false">Batal</button>
        <button type="button" class="btn-success" onclick="simpanSetting();">Simpan</button>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const ROUTE = {
    data: "{{ route('master-data.setting.data') }}",
    base: "{{ url('/master-data/setting') }}",
};

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

function loadSetting(){
    fetch(ROUTE.data, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            var body = document.getElementById('bodySetting');
            body.innerHTML = '';
            if(res.pesan !== 'berhasil' || res.data.length === 0){
                body.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-6">Belum ada pengaturan</td></tr>';
                return;
            }
            res.data.forEach(function(s, i){
                var tr = document.createElement('tr');
                tr.innerHTML =
                    '<td>'+(i+1)+'</td>' +
                    '<td>'+escapeHtml(s.keterangan)+'</td>' +
                    '<td>'+escapeHtml(s.value)+'</td>' +
                    '<td></td>';
                var btnEdit = document.createElement('button');
                btnEdit.className = 'btn-warning btn-sm'; btnEdit.innerHTML = pakIcon(LucideIcons.Pencil) + ' Edit';
                btnEdit.onclick = function(){ bukaEdit(s); };
                tr.querySelector('td:last-child').appendChild(btnEdit);
                body.appendChild(tr);
            });
        });
}

function bukaEdit(s){
    document.getElementById('setting_id').value = s.id;
    document.getElementById('judulModalSetting').textContent = 'Ubah ' + s.keterangan;
    document.getElementById('labelValue').textContent = s.keterangan;
    document.getElementById('f_value').value = s.value;
    document.getElementById('pesanSetting').innerHTML = '';
    pakModalOpen('modalSetting');
}

function simpanSetting(){
    kosongkanPesan('pesanSetting');
    var id = document.getElementById('setting_id').value;
    var body = new URLSearchParams();
    body.append('_method', 'PUT');
    body.append('value', document.getElementById('f_value').value);

    tanganiResponse(
        fetch(ROUTE.base + '/' + id, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: body
        }),
        'pesanSetting',
        function(res){
            pakModalClose('modalSetting');
            loadSetting();
        }
    );
}

document.addEventListener('DOMContentLoaded', loadSetting);
</script>
@endsection
