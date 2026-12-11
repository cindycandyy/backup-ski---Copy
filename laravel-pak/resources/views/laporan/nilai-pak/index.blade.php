@extends('layouts.app')

@section('title', 'Laporan Penilaian Gabungan - PAK Laravel')

@section('page-title', 'Laporan Penilaian Gabungan (PAK)')
@section('page-subtitle', 'Nilai akhir kinerja tiap karyawan: KPI Individu (70%) + Soft Comp (20%) + Hard Comp (10%), skala 0-4.')
@section('page-actions')
    <a href="{{ route('dashboard') }}" class="btn-secondary btn-sm">Kembali ke Dashboard</a>
@endsection

@section('content')
<div class="card mb-6">
    <div class="card-body">
        <div class="flex flex-wrap items-end gap-3 mb-5">
            <div>
                <label class="form-label">Periode</label>
                <input class="form-input w-32" id="cariPeriode" type="number" value="{{ $periodeAktif }}" oninput="updateLinkExport();">
            </div>
            <div class="relative" x-data="pakDropdown('cariDepartemen', 'Semua Departemen')" @click.outside="open = false">
                <label class="form-label">Departemen</label>
                <select class="sr-only" id="cariDepartemen" onchange="updateLinkExport();">
                    <option value="">Semua Departemen</option>
                    @foreach($opsiDepartemen as $dep)
                        <option value="{{ $dep }}">{{ $dep }}</option>
                    @endforeach
                </select>
                <button type="button" class="form-select w-64 flex items-center justify-between" @click="toggle()">
                    <span :class="{ 'form-select-placeholder': !label }" x-text="label || placeholder"></span>
                </button>
                <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                    <template x-for="opt in options" :key="opt.value">
                        <li class="dropdown-option" :class="{ active: opt.value === value }" @click="pilih(opt.value)" x-text="opt.text"></li>
                    </template>
                </ul>
            </div>
            <div>
                <button type="button" class="btn-primary" onclick="loadRekap();">Cari</button>
            </div>
            <div class="ml-auto flex gap-2">
                <a id="linkExportPdf" href="#" class="btn-outline-danger" target="_blank">Export PDF</a>
                <a id="linkExportExcel" href="#" class="btn-outline-success">Export Excel</a>
            </div>
        </div>
        <div id="pesanRekap" class="mb-3"></div>
        <div id="kontrolRekap"></div>
        <div class="overflow-x-auto">
        <table class="table-modern">
            <thead><tr>
                <th>NIK</th><th>Nama</th><th>Jabatan</th><th>Departemen</th>
                <th>KPI</th><th>Soft Comp</th><th>Hard Comp</th><th>Nilai PAK</th><th>Justifikasi</th><th>Kategori</th>
            </tr></thead>
            <tbody id="bodyRekap"></tbody>
        </table>
        </div>
        <div id="navRekap"></div>
        <p class="text-xs text-slate-500 mt-3">
            Nilai PAK = (KPI &times; 70%) + (Soft Comp &times; 20%) + (Hard Comp &times; 10%), skala akhir 0-4.
            KPI diskalakan dari persentase pencapaian (0-100%) ke 0-4. Soft Comp diskalakan dari 0-5 ke 0-4
            sebelum dikali bobot. Klik Nilai PAK untuk lihat rincian kontribusi tiap komponen.
        </p>
    </div>
</div>

<div class="card" id="panelDetail" style="display:none;">
    <div class="card-header flex items-center justify-between">
        <span id="judulDetail">Rincian Nilai PAK</span>
        <button type="button" class="btn-secondary btn-sm" onclick="tutupPanel();">Tutup</button>
    </div>
    <div class="card-body">
        <div id="isiDetail"></div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const BATAS_PENYESUAIAN = {{ \App\Services\NilaiPakCalculator::BATAS_PENYESUAIAN }};
const ROUTE = {
    rekap: "{{ route('laporan.nilai-pak.data') }}",
    detail: "{{ route('laporan.nilai-pak.detail') }}",
    penyesuaian: "{{ route('laporan.nilai-pak.penyesuaian') }}",
    exportPdf: "{{ route('laporan.nilai-pak.export.pdf') }}",
    exportExcel: "{{ route('laporan.nilai-pak.export.excel') }}",
};

const LABEL_KATEGORI = { A: 'Sangat Baik', B: 'Baik', C: 'Sedang', D: 'Kurang' };
const URUT_KATEGORI = { D: 1, C: 2, B: 3, A: 4 };

function escapeHtml(text){
    var div = document.createElement('div');
    div.innerText = text || '';
    return div.innerHTML;
}

function escapeAttr(text){
    return String(text || '')
        .replace(/&/g, '&amp;')
        .replace(/"/g, '&quot;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

function filterSekarang(){
    return '?periode=' + document.getElementById('cariPeriode').value +
           '&departemen=' + encodeURIComponent(document.getElementById('cariDepartemen').value);
}

function updateLinkExport(){
    var qs = filterSekarang();
    document.getElementById('linkExportPdf').href = ROUTE.exportPdf + qs;
    document.getElementById('linkExportExcel').href = ROUTE.exportExcel + qs;
}

function tutupPanel(){
    document.getElementById('panelDetail').style.display = 'none';
}

function badgeKategori(k){
    var warna = { success: 'badge-success', primary: 'badge-primary', warning: 'badge-warning', danger: 'badge-danger' };
    return '<span class="' + (warna[k.warna] || 'badge-secondary') + '">' + k.huruf + ' (' + k.label + ')</span>';
}

function hitungKategori(nilai){
    if(nilai === null || isNaN(nilai)) return { huruf: '-', label: 'Belum Final', warna: 'secondary' };
    if(nilai > 3.6) return { huruf: 'A', label: 'Sangat Baik', warna: 'success' };
    if(nilai > 3.2) return { huruf: 'B', label: 'Baik', warna: 'primary' };
    if(nilai > 2.8) return { huruf: 'C', label: 'Sedang', warna: 'warning' };
    return { huruf: 'D', label: 'Kurang', warna: 'danger' };
}

function hitungNilaiAkhir(asli, penyesuaian){
    if(asli === null) return null;
    var v = Math.max(0, Math.min(4, asli + penyesuaian));
    return Math.round(v * 100) / 100;
}

function normalisasiStep(v){
    var n = parseFloat(v);
    if(isNaN(n)) return 0;
    n = Math.max(-BATAS_PENYESUAIAN, Math.min(BATAS_PENYESUAIAN, n));
    n = Math.round(n * 20) / 20;
    n = Math.round(n * 100) / 100;
    return Math.abs(n) < 1e-9 ? 0 : n;
}

function formatTanda(v){
    var n = Math.abs(v) < 1e-9 ? 0 : v;
    return (n > 0 ? '+' : '') + n.toFixed(2);
}

const tabelRekap = pakTabel({
    body: 'bodyRekap',
    kontrol: 'kontrolRekap',
    navigasi: 'navRekap',
    kolom: 10,
    kosong: 'Belum ada karyawan pada periode/departemen ini',
    baris: function(r){
        var tr = document.createElement('tr');
        var katAkhir = r.kategori_akhir || r.kategori;
        var disesuaikan = r.penyesuaian && Math.abs(r.penyesuaian) > 1e-9;
        tr.innerHTML =
            '<td>'+r.nik+'</td>' +
            '<td>'+escapeHtml(r.nama)+'</td>' +
            '<td>'+escapeHtml(r.jabatan || '-')+'</td>' +
            '<td>'+escapeHtml(r.departemen || '-')+'</td>' +
            '<td>'+(r.kpi_persen !== null ? r.kpi_persen.toFixed(1)+'%' : '-')+'</td>' +
            '<td>'+(r.soft_nilai_kkj !== null ? r.soft_nilai_kkj.toFixed(2) : '-')+'</td>' +
            '<td>'+(r.hard_nilai_kkj !== null ? r.hard_nilai_kkj.toFixed(2) : '-')+'</td>' +
            '<td><span class="text-teal-700 font-bold cursor-pointer hover:underline" onclick="bukaDetail(\''+r.nik+'\')">'+(r.nilai_pak !== null ? r.nilai_pak.toFixed(2) : 'Belum Final')+'</span></td>' +
            '<td>'+tombolJustifikasi(r)+'</td>' +
            '<td>'+badgeKategori(katAkhir)+(disesuaikan ? '<div class="text-[11px] text-slate-500 mt-0.5">disesuaikan</div>' : '')+'</td>';
        return tr;
    },
});

var dataRekap = [];
var justifikasiState = null;

function adalahSvp(r){ return /^(Pjs?\.\s*)?SVP\b/i.test(r.jabatan || ''); }

function punyaData(r){ return r.kpi_persen !== null || r.soft_nilai_kkj !== null || r.hard_nilai_kkj !== null; }

/* Sebaran kategori A-D bawahan 1 departemen (tanpa SVP-nya sendiri) berdasarkan NILAI AKHIR.
   Hanya yang sudah punya nilai final dihitung; yang belum final / belum ada data dipisah. */
function hitungSebaran(departemen){
    var s = { A: [], B: [], C: [], D: [], belumFinal: 0, belumData: 0 };
    dataRekap.forEach(function(r){
        if(r.departemen !== departemen || adalahSvp(r)) return;
        if(!punyaData(r)){ s.belumData++; return; }
        var nilaiAkhir = r.nilai_akhir !== undefined ? r.nilai_akhir : r.nilai_pak;
        if(nilaiAkhir === null){ s.belumFinal++; return; }
        var katAkhir = r.kategori_akhir || r.kategori;
        s[katAkhir.huruf].push(r.nama);
    });
    return s;
}

function kategoriKosong(s){ return ['A','B','C','D'].filter(function(h){ return s[h].length === 0; }); }

function tombolJustifikasi(r){
    if(!adalahSvp(r)) return '<span class="text-slate-400">-</span>';
    var sebaran = hitungSebaran(r.departemen);
    var total = sebaran.A.length + sebaran.B.length + sebaran.C.length + sebaran.D.length;
    var kosong = total === 0 ? [] : kategoriKosong(sebaran);
    var kelas = total === 0 ? 'btn-secondary' : (kosong.length === 0 ? 'btn-outline-success' : 'btn-outline-warning');
    return '<button type="button" class="' + kelas + ' btn-sm whitespace-nowrap" onclick="bukaJustifikasi(\''+r.nik+'\')">Justifikasi' + (kosong.length ? ' !' : '') + '</button>';
}

function ikonPeringatanKecil(){
    return '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="inline-block shrink-0"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>';
}

function renderBannerDanGrafikJustifikasi(){
    if(!justifikasiState) return;
    var rows = justifikasiState.rows;
    var asli = { A: 0, B: 0, C: 0, D: 0 };
    var akhir = { A: 0, B: 0, C: 0, D: 0 };

    rows.forEach(function(r){
        asli[r.kategoriAsli.huruf]++;
        var kAkhir = hitungKategori(hitungNilaiAkhir(r.nilaiPak, r.nilai));
        akhir[kAkhir.huruf]++;
    });

    var total = rows.length;
    var kosong = ['A','B','C','D'].filter(function(h){ return akhir[h] === 0; });
    var adaBeda = ['A','B','C','D'].some(function(h){ return asli[h] !== akhir[h]; });

    var bannerEl = document.getElementById('bannerJustifikasi');
    if(bannerEl){
        if(total === 0){
            bannerEl.innerHTML =
                '<div class="rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-700 flex items-center gap-2">' +
                    ikonPeringatanKecil() +
                    '<span>Belum ada karyawan di departemen ini yang nilainya sudah final.</span>' +
                '</div>';
        } else if(kosong.length === 0){
            bannerEl.innerHTML =
                '<div class="rounded-lg border border-teal-200 bg-teal-50 px-3.5 py-2.5 text-sm text-teal-800 flex items-center gap-2">' +
                    pakIcon(LucideIcons.CircleCheck, 16) +
                    '<span>Sebaran lengkap</span>' +
                '</div>';
        } else {
            bannerEl.innerHTML =
                '<div class="rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-sm text-amber-800 flex items-center gap-2">' +
                    ikonPeringatanKecil() +
                    '<span>Belum ada karyawan di kategori <strong>' + kosong.join(', ') + '</strong></span>' +
                '</div>';
        }
    }

    var grafikEl = document.getElementById('grafikJustifikasi');
    if(grafikEl){
        var maks = Math.max(1, asli.A, asli.B, asli.C, asli.D, akhir.A, akhir.B, akhir.C, akhir.D);
        var tinggiMaks = 112;
        var html = '<div class="grid grid-cols-4 gap-4 items-end">';
        ['A','B','C','D'].forEach(function(h){
            var nAkhir = akhir[h];
            var nAsli = asli[h];
            var berbeda = nAsli !== nAkhir;
            var tinggiAkhir = nAkhir === 0 ? 0 : Math.max(12, Math.round((nAkhir / maks) * tinggiMaks));
            var tinggiAsli = nAsli === 0 ? 0 : Math.max(8, Math.round((nAsli / maks) * tinggiMaks));

            var batangPembanding = '';
            if(berbeda){
                if(nAsli > 0){
                    batangPembanding = '<div class="w-2.5 rounded-t bg-slate-300 transition-all duration-150 shrink-0" style="height:' + tinggiAsli + 'px;" title="Sebelum: ' + nAsli + '"></div>';
                } else {
                    batangPembanding = '<div class="w-2.5 rounded-t border border-dashed border-slate-300 bg-slate-100 shrink-0" style="height:6px;" title="Sebelum: 0"></div>';
                }
            }

            var batangUtama = nAkhir === 0
                ? '<div class="w-3/5 max-w-[7rem] rounded-t border border-dashed border-slate-300 bg-slate-50/70 flex items-center justify-center px-1" style="height:28px;"><span class="text-[11px] font-medium text-amber-700 leading-none whitespace-nowrap">belum ada</span></div>'
                : '<div class="w-3/5 max-w-[7rem] rounded-t bg-teal-600 transition-all duration-150" style="height:' + tinggiAkhir + 'px;" title="Sesudah: ' + nAkhir + '"></div>';

            html +=
                '<div class="text-center">' +
                    '<div class="flex flex-col justify-end items-center" style="height:146px;">' +
                        '<div class="text-sm font-semibold text-slate-700 tabular-nums mb-1.5">' + nAkhir + '</div>' +
                        '<div class="w-full flex items-end justify-center gap-1.5">' +
                            batangPembanding +
                            batangUtama +
                        '</div>' +
                    '</div>' +
                    '<div class="border-t border-slate-200 pt-2">' +
                        '<div class="text-sm font-bold text-slate-800">' + h + '</div>' +
                        '<div class="text-xs text-slate-500">' + LABEL_KATEGORI[h] + '</div>' +
                    '</div>' +
                '</div>';
        });
        html += '</div>';

        if(adaBeda){
            html +=
                '<div class="flex items-center justify-end gap-4 mt-2.5 text-xs text-slate-500">' +
                    '<span class="inline-flex items-center gap-1.5"><span class="inline-block w-2.5 h-2.5 rounded-xs bg-slate-300"></span>Sebelum</span>' +
                    '<span class="inline-flex items-center gap-1.5"><span class="inline-block w-2.5 h-2.5 rounded-xs bg-teal-600"></span>Sesudah</span>' +
                '</div>';
        }
        grafikEl.innerHTML = html;
    }
}

function renderSelNilaiAkhir(row){
    var nilaiAkhir = hitungNilaiAkhir(row.nilaiPak, row.nilai);
    var katAkhir = hitungKategori(nilaiAkhir);
    var perubahan = '';
    if(katAkhir.huruf !== row.kategoriAsli.huruf && URUT_KATEGORI[katAkhir.huruf] && URUT_KATEGORI[row.kategoriAsli.huruf]){
        var arah = URUT_KATEGORI[katAkhir.huruf] > URUT_KATEGORI[row.kategoriAsli.huruf] ? 'naik' : 'turun';
        perubahan = '<span class="text-[11px] font-medium text-slate-500 ml-1">' + arah + '</span>';
    }
    return '<div class="flex items-center gap-2 whitespace-nowrap">' +
        '<span class="font-bold text-slate-900 tabular-nums">' + nilaiAkhir.toFixed(2) + '</span>' +
        badgeKategori(katAkhir) +
        perubahan +
    '</div>';
}

function sinkronBarisJustifikasi(idx, perbaruiInput){
    if(!justifikasiState || !justifikasiState.rows[idx]) return;
    var row = justifikasiState.rows[idx];
    var tr = document.getElementById('justRow-' + idx);
    if(!tr) return;

    var aktif = Math.abs(row.nilai) > 1e-9;
    var tandaPlus = tr.querySelector('.just-tanda-plus');
    if(tandaPlus) tandaPlus.classList.toggle('hidden', !(row.nilai > 1e-9));

    var inputNilai = tr.querySelector('.just-input-nilai');
    if(inputNilai && perbaruiInput){
        inputNilai.value = (Math.abs(row.nilai) < 1e-9 ? 0 : row.nilai).toFixed(2);
    }

    var btnKurang = tr.querySelector('.just-btn-kurang');
    var btnTambah = tr.querySelector('.just-btn-tambah');
    if(btnKurang) btnKurang.disabled = row.nilai <= -BATAS_PENYESUAIAN + 1e-9;
    if(btnTambah) btnTambah.disabled = row.nilai >= BATAS_PENYESUAIAN - 1e-9;

    var inputAlasan = tr.querySelector('.just-input-alasan');
    if(inputAlasan){
        inputAlasan.disabled = !aktif;
        inputAlasan.required = aktif;
        inputAlasan.classList.toggle('bg-slate-50', !aktif);
        inputAlasan.classList.toggle('text-slate-400', !aktif);
        if(!aktif){
            inputAlasan.classList.remove('border-rose-400', 'ring-1', 'ring-rose-300');
        }
    }

    var selAkhir = tr.querySelector('.just-nilai-akhir');
    if(selAkhir) selAkhir.innerHTML = renderSelNilaiAkhir(row);

    renderBannerDanGrafikJustifikasi();
}

function ubahStepJustifikasi(idx, delta){
    if(!justifikasiState || !justifikasiState.rows[idx]) return;
    var row = justifikasiState.rows[idx];
    row.nilai = normalisasiStep(row.nilai + delta);
    sinkronBarisJustifikasi(idx, true);
}

function onInputNilaiJustifikasi(idx, el){
    if(!justifikasiState || !justifikasiState.rows[idx]) return;
    var row = justifikasiState.rows[idx];
    var parsed = parseFloat(el.value);
    if(isNaN(parsed)){
        row.nilai = 0;
    } else {
        var clamped = Math.max(-BATAS_PENYESUAIAN, Math.min(BATAS_PENYESUAIAN, parsed));
        row.nilai = Math.abs(clamped) < 1e-9 ? 0 : Math.round(clamped * 100) / 100;
    }
    sinkronBarisJustifikasi(idx, false);
}

function onBlurNilaiJustifikasi(idx, el){
    if(!justifikasiState || !justifikasiState.rows[idx]) return;
    var row = justifikasiState.rows[idx];
    row.nilai = normalisasiStep(el.value);
    sinkronBarisJustifikasi(idx, true);
}

function onInputAlasanJustifikasi(idx, el){
    if(!justifikasiState || !justifikasiState.rows[idx]) return;
    justifikasiState.rows[idx].alasan = el.value;
    if(el.value.trim().length >= 5){
        el.classList.remove('border-rose-400', 'ring-1', 'ring-rose-300');
    }
}

function resetJustifikasi(){
    if(!justifikasiState) return;
    kosongkanPesan('pesanJustifikasi');
    justifikasiState.rows.forEach(function(row, idx){
        row.nilai = row.savedNilai;
        row.alasan = row.savedAlasan;
        var tr = document.getElementById('justRow-' + idx);
        if(tr){
            var inputAlasan = tr.querySelector('.just-input-alasan');
            if(inputAlasan){
                inputAlasan.value = row.alasan;
                inputAlasan.classList.remove('border-rose-400', 'ring-1', 'ring-rose-300');
            }
        }
        sinkronBarisJustifikasi(idx, true);
    });
}

function simpanJustifikasi(btnEl){
    if(!justifikasiState) return;
    kosongkanPesan('pesanJustifikasi');

    var rows = justifikasiState.rows;
    var firstInvalidInput = null;
    var errorMsg = null;

    rows.forEach(function(row, idx){
        var tr = document.getElementById('justRow-' + idx);
        var inputNilai = tr ? tr.querySelector('.just-input-nilai') : null;
        var inputAlasan = tr ? tr.querySelector('.just-input-alasan') : null;
        if(inputAlasan) inputAlasan.classList.remove('border-rose-400', 'ring-1', 'ring-rose-300');

        if(inputNilai){
            var raw = parseFloat(inputNilai.value);
            if(isNaN(raw) || raw < -BATAS_PENYESUAIAN - 1e-9 || raw > BATAS_PENYESUAIAN + 1e-9){
                if(!errorMsg) errorMsg = 'Nilai penyesuaian untuk ' + escapeHtml(row.nama) + ' harus antara -0,30 dan +0,30.';
                if(!firstInvalidInput) firstInvalidInput = inputNilai;
                return;
            }
            var kelipatan = raw / 0.05;
            if(Math.abs(kelipatan - Math.round(kelipatan)) > 1e-6){
                if(!errorMsg) errorMsg = 'Nilai penyesuaian untuk ' + escapeHtml(row.nama) + ' harus kelipatan 0,05.';
                if(!firstInvalidInput) firstInvalidInput = inputNilai;
                return;
            }
            row.nilai = normalisasiStep(raw);
            inputNilai.value = row.nilai.toFixed(2);
        }

        if(Math.abs(row.nilai) > 1e-9){
            var teksAlasan = (row.alasan || '').trim();
            if(teksAlasan.length < 5){
                if(inputAlasan) inputAlasan.classList.add('border-rose-400', 'ring-1', 'ring-rose-300');
                if(!firstInvalidInput) firstInvalidInput = inputAlasan;
                if(!errorMsg){
                    errorMsg = teksAlasan.length === 0
                        ? 'Alasan wajib diisi untuk setiap karyawan yang nilainya disesuaikan.'
                        : 'Alasan penyesuaian minimal 5 karakter.';
                }
            }
        }
    });

    if(errorMsg){
        tampilkanError('pesanJustifikasi', errorMsg);
        if(firstInvalidInput) firstInvalidInput.focus();
        return;
    }

    var dataKirim = [];
    rows.forEach(function(row){
        if(Math.abs(row.nilai) > 1e-9 || Math.abs(row.savedNilai) > 1e-9){
            dataKirim.push({
                nik: row.nik,
                nilai: row.nilai,
                alasan: Math.abs(row.nilai) > 1e-9 ? row.alasan.trim() : null,
            });
        }
    });

    if(dataKirim.length === 0){
        tampilkanSukses('pesanJustifikasi', 'Tidak ada penyesuaian baru untuk disimpan.');
        return;
    }

    var periode = parseInt(document.getElementById('cariPeriode').value, 10);
    var svpNik = justifikasiState.svpNik;

    var req = fetch(ROUTE.penyesuaian, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': CSRF_TOKEN,
        },
        body: JSON.stringify({ periode: periode, data: dataKirim }),
    });

    tanganiResponse(req, 'pesanJustifikasi', function(){
        loadRekap(function(){
            bukaJustifikasi(svpNik, true);
            tampilkanSukses('pesanJustifikasi', 'Penyesuaian justifikasi berhasil disimpan.');
        });
    }, null, btnEl);
}

function bukaJustifikasi(nik, tanpaScroll){
    var svp = dataRekap.find(function(r){ return r.nik === nik; });
    if(!svp) return;

    var rows = [];
    var belumFinal = 0;
    var belumData = 0;

    dataRekap.forEach(function(r){
        if(r.departemen !== svp.departemen || adalahSvp(r)) return;
        if(!punyaData(r)){ belumData++; return; }
        if(r.nilai_pak === null){ belumFinal++; return; }
        var peny = r.penyesuaian ? normalisasiStep(r.penyesuaian) : 0;
        var alasan = r.alasan_penyesuaian || '';
        rows.push({
            nik: r.nik,
            nama: r.nama,
            jabatan: r.jabatan || '-',
            nilaiPak: r.nilai_pak,
            kategoriAsli: r.kategori,
            savedNilai: peny,
            savedAlasan: alasan,
            nilai: peny,
            alasan: alasan,
        });
    });

    rows.sort(function(a, b){
        if(b.nilaiPak !== a.nilaiPak) return b.nilaiPak - a.nilaiPak;
        return a.nama.localeCompare(b.nama);
    });

    justifikasiState = {
        svpNik: svp.nik,
        departemen: svp.departemen,
        rows: rows,
        belumFinal: belumFinal,
        belumData: belumData,
    };

    var html =
        '<p class="text-sm text-slate-600 mb-3"><strong class="text-slate-800">' + escapeHtml(svp.nama) + '</strong> &mdash; ' + escapeHtml(svp.jabatan) + '</p>' +
        '<div id="bannerJustifikasi" class="mb-4"></div>' +
        '<div id="grafikJustifikasi" class="rounded-xl border border-slate-200 bg-white p-4 mb-5"></div>';

    if(rows.length > 0){
        html +=
            '<div class="overflow-x-auto overflow-y-auto max-h-96 rounded-xl border border-slate-200">' +
                '<table class="table-modern">' +
                    '<thead class="sticky top-0 z-10 bg-slate-50 shadow-[0_1px_0_0_#e2e8f0]">' +
                        '<tr>' +
                            '<th class="w-10">No</th>' +
                            '<th>Nama</th>' +
                            '<th>NIK</th>' +
                            '<th>Jabatan</th>' +
                            '<th class="whitespace-nowrap">Nilai PAK</th>' +
                            '<th class="whitespace-nowrap">Justifikasi</th>' +
                            '<th class="min-w-[14rem]">Alasan</th>' +
                            '<th class="whitespace-nowrap">Nilai Akhir</th>' +
                        '</tr>' +
                    '</thead>' +
                    '<tbody>';

        rows.forEach(function(r, idx){
            var aktif = Math.abs(r.nilai) > 1e-9;
            html +=
                '<tr id="justRow-' + idx + '">' +
                    '<td class="text-slate-500 tabular-nums">' + (idx + 1) + '</td>' +
                    '<td class="font-medium text-slate-800">' + escapeHtml(r.nama) + '</td>' +
                    '<td class="text-slate-600 tabular-nums">' + escapeHtml(r.nik) + '</td>' +
                    '<td class="text-slate-600">' + escapeHtml(r.jabatan) + '</td>' +
                    '<td class="tabular-nums font-medium text-slate-700">' + r.nilaiPak.toFixed(2) + '</td>' +
                    '<td>' +
                        '<div class="inline-flex items-center rounded-lg border border-slate-300 bg-white overflow-hidden">' +
                            '<button type="button" class="just-btn-kurang px-2 py-1 text-sm font-semibold text-slate-600 hover:bg-slate-100 disabled:opacity-40 transition-colors" onclick="ubahStepJustifikasi(' + idx + ', -0.05)" ' + (r.nilai <= -BATAS_PENYESUAIAN + 1e-9 ? 'disabled' : '') + ' title="Kurangi 0,05">&minus;</button>' +
                            '<div class="flex items-center border-x border-slate-200 bg-white px-1">' +
                                '<span class="just-tanda-plus text-xs font-semibold text-teal-700 select-none' + (r.nilai > 1e-9 ? '' : ' hidden') + '">+</span>' +
                                '<input type="number" step="0.05" min="-0.30" max="0.30" class="just-input-nilai w-14 py-1 text-center text-sm font-medium text-slate-800 tabular-nums focus:outline-none [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none" value="' + (Math.abs(r.nilai) < 1e-9 ? 0 : r.nilai).toFixed(2) + '" oninput="onInputNilaiJustifikasi(' + idx + ', this)" onblur="onBlurNilaiJustifikasi(' + idx + ', this)">' +
                            '</div>' +
                            '<button type="button" class="just-btn-tambah px-2 py-1 text-sm font-semibold text-slate-600 hover:bg-slate-100 disabled:opacity-40 transition-colors" onclick="ubahStepJustifikasi(' + idx + ', 0.05)" ' + (r.nilai >= BATAS_PENYESUAIAN - 1e-9 ? 'disabled' : '') + ' title="Tambah 0,05">+</button>' +
                        '</div>' +
                    '</td>' +
                    '<td>' +
                        '<input type="text" class="just-input-alasan form-input !py-1.5 !text-sm' + (aktif ? '' : ' bg-slate-50 text-slate-400') + '" placeholder="Alasan penyesuaian" value="' + escapeAttr(r.alasan) + '" ' + (aktif ? 'required' : 'disabled') + ' oninput="onInputAlasanJustifikasi(' + idx + ', this)">' +
                    '</td>' +
                    '<td class="just-nilai-akhir">' + renderSelNilaiAkhir(r) + '</td>' +
                '</tr>';
        });

        html += '</tbody></table></div>';
    }

    if(belumFinal || belumData){
        var bagianCatatan = [];
        if(belumFinal) bagianCatatan.push(belumFinal + ' belum final');
        if(belumData) bagianCatatan.push(belumData + ' belum ada data nilai');
        html += '<p class="text-xs text-slate-500 mt-2.5">Tidak ditampilkan: ' + bagianCatatan.join(', ') + '.</p>';
    }

    html +=
        '<div id="pesanJustifikasi" class="mt-3"></div>' +
        '<div class="flex flex-wrap items-center justify-between gap-3 mt-4 pt-4 border-t border-slate-200">' +
            '<p class="text-xs text-slate-500">Batas penyesuaian &plusmn;0,30 per karyawan; nilai akhir dibatasi 0&ndash;4; alasan wajib bila ada penyesuaian</p>' +
            '<div class="flex items-center gap-2 shrink-0">' +
                '<button type="button" class="btn-secondary btn-sm" onclick="resetJustifikasi()"' + (rows.length === 0 ? ' disabled' : '') + '>Reset</button>' +
                '<button type="button" class="btn-primary btn-sm" onclick="simpanJustifikasi(this)"' + (rows.length === 0 ? ' disabled' : '') + '>Simpan Justifikasi</button>' +
            '</div>' +
        '</div>';

    document.getElementById('panelDetail').style.display = '';
    document.getElementById('judulDetail').textContent = 'Justifikasi Penilaian — ' + svp.departemen;
    document.getElementById('isiDetail').innerHTML = html;
    renderBannerDanGrafikJustifikasi();
    if(!tanpaScroll){
        document.getElementById('panelDetail').scrollIntoView({ behavior: 'smooth' });
    }
}

function loadRekap(setelahMuat){
    if(!setelahMuat){
        kosongkanPesan('pesanRekap');
        tutupPanel();
    }
    updateLinkExport();
    fetch(ROUTE.rekap + filterSekarang(), { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            dataRekap = res.pesan === 'berhasil' ? res.data : [];
            tabelRekap.set(dataRekap);
            if(typeof setelahMuat === 'function') setelahMuat();
        });
}

function bukaDetail(nik){
    var periode = document.getElementById('cariPeriode').value;
    document.getElementById('panelDetail').style.display = '';
    document.getElementById('judulDetail').textContent = 'Rincian Nilai PAK — ' + nik;

    fetch(ROUTE.detail + '?nik=' + nik + '&periode=' + periode, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => {
            if(res.pesan !== 'berhasil') return;
            var adaPenyesuaian = res.penyesuaian && Math.abs(res.penyesuaian) > 1e-9;
            var katTampil = res.kategori_akhir || res.kategori;
            var html = '<p class="text-sm text-slate-600 mb-3"><strong>'+escapeHtml(res.pegawai.nama)+'</strong> — '+escapeHtml(res.pegawai.jabatan)+' / '+escapeHtml(res.pegawai.departemen)+'</p>';
            html += '<div class="overflow-x-auto"><table class="table-modern"><thead><tr><th>Komponen</th><th>Bobot</th><th>Nilai Mentah</th><th>Skala 0-4</th><th>Kontribusi</th></tr></thead><tbody>';
            html += '<tr><td>KPI Individu</td><td>70%</td><td>'+(res.kpi_persen !== null ? res.kpi_persen.toFixed(1)+'%' : '-')+'</td><td>'+(res.kpi_skala4 !== null ? res.kpi_skala4.toFixed(2) : '-')+'</td><td>'+(res.kpi_kontribusi !== null ? res.kpi_kontribusi.toFixed(2) : '-')+'</td></tr>';
            html += '<tr><td>Soft Comp</td><td>20%</td><td>'+(res.soft_nilai_kkj !== null ? res.soft_nilai_kkj.toFixed(2)+' / 5' : '-')+'</td><td>'+res.soft_skala4.toFixed(2)+'</td><td>'+res.soft_kontribusi.toFixed(2)+'</td></tr>';
            html += '<tr><td>Hard Comp</td><td>10%</td><td>'+(res.hard_nilai_kkj !== null ? res.hard_nilai_kkj.toFixed(2)+' / 4' : '-')+'</td><td>'+(res.hard_nilai_kkj !== null ? res.hard_nilai_kkj.toFixed(2) : '-')+'</td><td>'+res.hard_kontribusi.toFixed(2)+'</td></tr>';
            html += '<tr class="font-bold bg-slate-50"><td colspan="4">NILAI PAK</td><td>'+(res.nilai_pak !== null ? res.nilai_pak.toFixed(2) : 'Belum Final')+'</td></tr>';
            if(adaPenyesuaian){
                html += '<tr><td colspan="4">Penyesuaian justifikasi' + (res.alasan_penyesuaian ? ' <span class="text-xs text-slate-500">(' + escapeHtml(res.alasan_penyesuaian) + ')</span>' : '') + '</td><td class="tabular-nums">' + formatTanda(res.penyesuaian) + '</td></tr>';
                html += '<tr class="font-bold bg-slate-50"><td colspan="4">NILAI AKHIR</td><td class="tabular-nums">' + (res.nilai_akhir !== null ? res.nilai_akhir.toFixed(2) : 'Belum Final') + '</td></tr>';
            }
            html += '</tbody></table></div>';
            if(res.kpi_belum_final){ html += '<p class="text-xs text-amber-600 mt-2">KPI karyawan ini sudah disubmit tapi belum selesai diproses approval -- Nilai PAK belum bisa difinalkan.</p>'; }
            html += '<p class="text-xs text-slate-500 mt-2">Kategori: '+badgeKategori(katTampil)+'</p>';
            document.getElementById('isiDetail').innerHTML = html;
        });
}

document.addEventListener('DOMContentLoaded', loadRekap);
</script>
@endsection
