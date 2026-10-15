@extends('layouts.app')

@section('title', 'Perkembangan KPI per Departemen - PAK Laravel')

@section('page-title', 'Perkembangan KPI per Departemen')
@section('page-subtitle', 'Pantau progres capaian KPI tiap departemen, lalu lihat rincian per individu di dalamnya. Periode ' . $periode . '.')
@section('page-actions')
    <a href="{{ route('dashboard') }}" class="btn-secondary btn-sm">Kembali ke Dashboard</a>
@endsection

@section('content')
<div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-6">
    <div class="bg-white border border-slate-200 rounded-lg p-4">
        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Rata-rata Capaian Perusahaan</p>
        <p class="text-2xl font-bold text-slate-900 mt-1" id="ringkasanRataPerusahaan">0%</p>
    </div>
    <div class="bg-white border border-slate-200 rounded-lg p-4">
        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Departemen Tercapai (&ge;80%)</p>
        <p class="text-2xl font-bold text-emerald-600 mt-1" id="ringkasanDeptTercapai">0 / 0</p>
    </div>
    <div class="bg-white border border-slate-200 rounded-lg p-4">
        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Departemen Perlu Perhatian (&lt;60%)</p>
        <p class="text-2xl font-bold text-rose-600 mt-1" id="ringkasanDeptRendah">0</p>
    </div>
    <div class="bg-white border border-slate-200 rounded-lg p-4">
        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Jumlah Departemen</p>
        <p class="text-2xl font-bold text-slate-900 mt-1" id="ringkasanJumlahDept">0</p>
    </div>
</div>

<div class="card mb-6">
    <div class="card-header flex items-center justify-between">
        <h2 class="text-sm font-semibold text-slate-900">Capaian KPI per Departemen</h2>
        <span class="text-xs text-slate-500">klik satu batang untuk lihat rincian individu</span>
    </div>
    <div class="card-body">
        <div class="relative" style="height:380px">
            <canvas id="chartDept" width="800" height="380"></canvas>
        </div>
        <div class="flex gap-4 mt-3 text-xs text-slate-500 flex-wrap">
            <span class="inline-flex items-center gap-1.5"><span class="inline-block w-2 h-2 rounded-full" style="background:#1f9d55"></span> &ge; 80% tercapai</span>
            <span class="inline-flex items-center gap-1.5"><span class="inline-block w-2 h-2 rounded-full" style="background:#d97706"></span> 60&ndash;79%</span>
            <span class="inline-flex items-center gap-1.5"><span class="inline-block w-2 h-2 rounded-full" style="background:#dc2626"></span> &lt; 60%</span>
        </div>

        <div class="hidden border-t border-dashed border-slate-200 mt-4 pt-4" id="drillPanel">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-sm font-semibold text-slate-900" id="drillTitle">Rincian Departemen</h3>
                <button type="button" class="btn-secondary btn-sm" onclick="tutupDrill()">Tutup</button>
            </div>
            <p id="drillPesan" class="text-sm text-slate-500"></p>
            <table class="table-modern" id="drillTable">
                <thead>
                    <tr>
                        <th></th>
                        <th>Nama</th>
                        <th>NIK</th>
                        <th>Jabatan</th>
                        <th class="text-right">Bobot</th>
                        <th class="text-right">Capaian</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="drillBody"></tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<script>
const ROUTE = {
    data: "{{ route('direktur.dashboard.data') }}",
    detailDepartemen: "{{ route('direktur.dashboard.detail-departemen') }}",
};

function warnaCapaian(persen) {
    if (persen < 60) return '#dc2626';
    if (persen < 80) return '#d97706';
    return '#1f9d55';
}

let chartDept;

const labelValuePlugin = {
    id: 'labelValue',
    afterDatasetsDraw(chart) {
        const { ctx } = chart;
        const dataset = chart.data.datasets[0];
        chart.getDatasetMeta(0).data.forEach((bar, i) => {
            ctx.save();
            ctx.font = '600 11px ui-monospace, monospace';
            ctx.fillStyle = '#1c2733';
            ctx.textBaseline = 'middle';
            ctx.fillText(dataset.data[i] + '%', bar.x + 8, bar.y);
            ctx.restore();
        });
    },
};

function muatDashboard() {
    fetch(ROUTE.data, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if (res.pesan !== 'berhasil') return;
            renderRingkasan(res.departemen);
            renderChartDept(res.departemen);
        });
}

function renderRingkasan(departemen) {
    const jumlah = departemen.length;
    const rataPerusahaan = jumlah > 0
        ? (departemen.reduce((sum, d) => sum + d.rata_pencapaian, 0) / jumlah)
        : 0;
    const tercapai = departemen.filter(d => d.rata_pencapaian >= 80).length;
    const rendah = departemen.filter(d => d.rata_pencapaian < 60).length;

    document.getElementById('ringkasanRataPerusahaan').textContent = rataPerusahaan.toFixed(1) + '%';
    document.getElementById('ringkasanDeptTercapai').textContent = tercapai + ' / ' + jumlah;
    document.getElementById('ringkasanDeptRendah').textContent = rendah;
    document.getElementById('ringkasanJumlahDept').textContent = jumlah;
}

function renderChartDept(departemen) {
    const ctx = document.getElementById('chartDept').getContext('2d');
    if (chartDept) chartDept.destroy();

    chartDept = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: departemen.map(d => d.departemen),
            datasets: [{
                data: departemen.map(d => d.rata_pencapaian),
                backgroundColor: departemen.map(d => d.warna),
                borderRadius: { topLeft: 0, bottomLeft: 0, topRight: 5, bottomRight: 5 },
                borderSkipped: false,
                barPercentage: 0.7,
                categoryPercentage: 0.75,
            }],
        },
        plugins: [labelValuePlugin],
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: 'y',
            layout: { padding: { right: 36, top: 4 } },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (c) => `Capaian: ${c.raw}% · ${departemen[c.dataIndex].jumlah_karyawan} karyawan`,
                    },
                },
            },
            scales: {
                x: { min: 0, max: 100, ticks: { callback: v => v + '%' }, grid: { color: 'rgba(148,163,184,.15)' } },
                y: { grid: { display: false } },
            },
            onClick: (evt, elements) => {
                if (!elements.length) return;
                bukaDrill(departemen[elements[0].index].departemen);
            },
            onHover: (evt, elements) => {
                evt.native.target.style.cursor = elements.length ? 'pointer' : 'default';
            },
        },
    });
}

function bukaDrill(departemen) {
    document.getElementById('drillTitle').textContent = 'Rincian Individu: ' + departemen;
    document.getElementById('drillPanel').classList.remove('hidden');
    document.getElementById('drillPesan').textContent = 'Memuat...';
    document.getElementById('drillBody').innerHTML = '';

    fetch(ROUTE.detailDepartemen + '?departemen=' + encodeURIComponent(departemen), { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if (res.pesan !== 'berhasil') return;
            document.getElementById('drillPesan').textContent = '';
            document.getElementById('drillBody').innerHTML = res.data.map(r => {
                const persen = r.total_bobot > 0 ? (r.total_pencapaian / r.total_bobot) * 100 : 0;
                const status = persen < 60 ? ['Rendah', 'badge-danger'] : persen < 80 ? ['Cukup', 'badge-warning'] : ['Baik', 'badge-success'];
                const foto = r.foto
                    ? `<img src="/storage/fotoProfil/${r.foto}" class="w-9 h-9 rounded-full object-cover" alt="Foto ${escapeHtml(r.nama)}">`
                    : `<div class="employee-avatar-fallback" style="width:2.25rem;height:2.25rem;font-size:0.9rem;">${escapeHtml(r.nama.charAt(0).toUpperCase())}</div>`;
                return `<tr>
                    <td>${foto}</td>
                    <td>${escapeHtml(r.nama)}</td>
                    <td>${escapeHtml(r.nik)}</td>
                    <td>${escapeHtml(r.jabatan)}</td>
                    <td class="text-right">${r.total_bobot.toFixed(0)}</td>
                    <td class="text-right">${persen.toFixed(1)}%</td>
                    <td><span class="${status[1]}">${status[0]}</span></td>
                </tr>`;
            }).join('');
        });
}

function tutupDrill() {
    document.getElementById('drillPanel').classList.add('hidden');
}

function escapeHtml(s) {
    const div = document.createElement('div');
    div.textContent = s ?? '';
    return div.innerHTML;
}

document.addEventListener('DOMContentLoaded', muatDashboard);
</script>
@endsection
