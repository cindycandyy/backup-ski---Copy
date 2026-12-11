@php
    $cardClass = $cardClass ?? 'mb-6';
    $sebaranUrl = $sebaranUrl ?? route('justifikasi.direksi.sebaran');
@endphp
<div class="card {{ $cardClass }}" id="kartuSebaranKategori">
    <div class="card-header flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span>Sebaran Kategori</span>
                <span id="sebaranPeriodeBadge" class="badge-secondary hidden"></span>
            </div>
            <p class="text-xs font-normal text-slate-500 mt-0.5">
                Sebaran kategori A&ndash;D berdasarkan nilai akhir setelah penyesuaian.
            </p>
        </div>
        <div class="flex items-center gap-2 text-sm font-normal">
            <label for="pilihCakupanSebaran" class="text-xs font-medium text-slate-500 whitespace-nowrap">Cakupan</label>
            <div class="relative" x-data="pakDropdown('pilihCakupanSebaran', 'Seluruh perusahaan')" @click.outside="open = false">
                <select class="sr-only" id="pilihCakupanSebaran" onchange="PakSebaranKategori.pilihCakupan(this.value);">
                    <option value="">Seluruh perusahaan</option>
                </select>
                <button type="button" class="form-select !py-1.5 !text-sm w-56 sm:w-64 flex items-center justify-between" @click="toggle()">
                    <span class="truncate" x-text="label || placeholder"></span>
                </button>
                <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                    <template x-for="opt in options" :key="opt.value">
                        <li class="dropdown-option" :class="{ active: opt.value === value }" @click="pilih(opt.value)" x-text="opt.text"></li>
                    </template>
                </ul>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div id="pesanSebaranKategori" class="mb-3"></div>
        <div id="ringkasanSebaranKategori" class="mb-4"></div>
        <div id="grafikSebaranKategori">
            <p class="text-sm text-slate-400 py-6 text-center">Memuat sebaran kategori&hellip;</p>
        </div>
    </div>
</div>
<script>
window.PakSebaranKategori = (function () {
    const SEBARAN_URL = @json($sebaranUrl);
    const HURUF = ['A', 'B', 'C', 'D'];
    const LABEL_KATEGORI = { A: 'Sangat Baik', B: 'Baik', C: 'Sedang', D: 'Kurang' };

    var state = {
        periode: null,
        cakupan: '',
        perusahaan: kosongBucket(),
        departemen: {},
    };
    var requestSeq = 0;

    function kosongBucket() {
        return {
            asli: { A: 0, B: 0, C: 0, D: 0 },
            akhir: { A: 0, B: 0, C: 0, D: 0 },
            total: 0,
            belum_final: 0,
            belum_data: 0,
        };
    }

    function normalisasiBucket(b) {
        var hasil = kosongBucket();
        if (!b || typeof b !== 'object') return hasil;
        HURUF.forEach(function (h) {
            hasil.asli[h] = Number(b.asli && b.asli[h]) || 0;
            hasil.akhir[h] = Number(b.akhir && b.akhir[h]) || 0;
        });
        hasil.total = Number(b.total) || (hasil.akhir.A + hasil.akhir.B + hasil.akhir.C + hasil.akhir.D);
        hasil.belum_final = Number(b.belum_final) || 0;
        hasil.belum_data = Number(b.belum_data) || 0;
        return hasil;
    }

    function tambahBaris(bucket, r) {
        var nilaiAkhir = r.nilai_akhir !== undefined ? r.nilai_akhir : r.nilai_pak;
        if (r.nilai_pak === null || nilaiAkhir === null) {
            bucket.belum_final++;
            return;
        }
        var punyaData = r.kpi_persen !== null || r.soft_nilai_kkj !== null || r.hard_nilai_kkj !== null;
        if (!punyaData) {
            bucket.belum_data++;
            return;
        }
        var hAsli = r.kategori && r.kategori.huruf;
        var hAkhir = (r.kategori_akhir && r.kategori_akhir.huruf) || hAsli;
        if (!LABEL_KATEGORI[hAsli] || !LABEL_KATEGORI[hAkhir]) {
            bucket.belum_final++;
            return;
        }
        bucket.asli[hAsli]++;
        bucket.akhir[hAkhir]++;
        bucket.total++;
    }

    function agregasiDariRekap(rows) {
        var perusahaan = kosongBucket();
        var perDepartemen = {};
        (Array.isArray(rows) ? rows : []).forEach(function (r) {
            tambahBaris(perusahaan, r);
            var dep = String(r.departemen || '').trim();
            if (dep !== '') {
                if (!perDepartemen[dep]) perDepartemen[dep] = kosongBucket();
                tambahBaris(perDepartemen[dep], r);
            }
        });
        return { perusahaan: perusahaan, departemen: perDepartemen };
    }

    function formatPersen(n, total) {
        if (!total) return '0%';
        var p = Math.round((n / total) * 1000) / 10;
        return (p % 1 === 0 ? p.toFixed(0) : p.toFixed(1)) + '%';
    }

    function ikonPeringatanKecil() {
        return '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="inline-block shrink-0"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>';
    }

    function ikonCekKecil() {
        if (window.pakIcon && window.LucideIcons && window.LucideIcons.CircleCheck) {
            return window.pakIcon(window.LucideIcons.CircleCheck, 16);
        }
        return '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="inline-block shrink-0"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>';
    }

    function perbaruiOpsiDropdown() {
        var select = document.getElementById('pilihCakupanSebaran');
        if (!select) return;

        var daftarDep = Object.keys(state.departemen).sort(function (a, b) {
            return a.localeCompare(b, 'id');
        });

        select.innerHTML = '';
        var optSemua = document.createElement('option');
        optSemua.value = '';
        optSemua.textContent = 'Seluruh perusahaan';
        select.appendChild(optSemua);

        daftarDep.forEach(function (dep) {
            var opt = document.createElement('option');
            opt.value = dep;
            opt.textContent = dep;
            select.appendChild(opt);
        });

        select.value = state.cakupan;
        if (typeof window.pakDropdownSync === 'function') {
            window.pakDropdownSync('pilihCakupanSebaran');
        }
    }

    function render() {
        var bucket = (state.cakupan && state.departemen[state.cakupan])
            ? state.departemen[state.cakupan]
            : state.perusahaan;

        var asli = bucket.asli;
        var akhir = bucket.akhir;
        var total = bucket.total;
        var belumFinal = bucket.belum_final;
        var belumData = bucket.belum_data;

        var kosong = HURUF.filter(function (h) { return akhir[h] === 0; });
        var adaBeda = HURUF.some(function (h) { return asli[h] !== akhir[h]; });

        var badgePeriode = document.getElementById('sebaranPeriodeBadge');
        if (badgePeriode) {
            if (state.periode) {
                badgePeriode.textContent = 'Periode ' + state.periode;
                badgePeriode.classList.remove('hidden');
            } else {
                badgePeriode.classList.add('hidden');
            }
        }

        var ringkasanEl = document.getElementById('ringkasanSebaranKategori');
        if (ringkasanEl) {
            var catatan = [];
            if (belumFinal > 0) catatan.push(belumFinal + ' belum final');
            if (belumData > 0) catatan.push(belumData + ' belum ada data');
            var teksCatatan = catatan.length > 0
                ? '<span class="text-xs opacity-80">Tidak dihitung: ' + catatan.join(', ') + '</span>'
                : '';

            var kelasBanner, isiKiri;
            if (total === 0) {
                kelasBanner = 'border-slate-200 bg-slate-50 text-slate-700';
                isiKiri = ikonPeringatanKecil() + '<span>Belum ada karyawan dengan nilai final</span>';
            } else if (kosong.length === 0) {
                kelasBanner = 'border-teal-200 bg-teal-50 text-teal-800';
                isiKiri = ikonCekKecil() + '<span><strong>' + total + '</strong> karyawan terhitung &middot; Sebaran lengkap</span>';
            } else {
                kelasBanner = 'border-amber-200 bg-amber-50 text-amber-800';
                isiKiri = ikonPeringatanKecil() + '<span><strong>' + total + '</strong> karyawan terhitung &middot; Belum ada di kategori <strong>' + kosong.join(', ') + '</strong></span>';
            }

            ringkasanEl.innerHTML =
                '<div class="rounded-lg border px-3.5 py-2.5 text-sm flex flex-wrap items-center justify-between gap-x-3 gap-y-1 ' + kelasBanner + '">' +
                    '<div class="flex items-center gap-2">' + isiKiri + '</div>' +
                    teksCatatan +
                '</div>';
        }

        var grafikEl = document.getElementById('grafikSebaranKategori');
        if (grafikEl) {
            var maks = Math.max(1, asli.A, asli.B, asli.C, asli.D, akhir.A, akhir.B, akhir.C, akhir.D);
            var tinggiMaks = 112;
            var html = '<div class="grid grid-cols-4 gap-2 sm:gap-4 items-end">';

            HURUF.forEach(function (h) {
                var nAkhir = akhir[h];
                var nAsli = asli[h];
                var pAkhir = formatPersen(nAkhir, total);
                var pAsli = formatPersen(nAsli, total);
                var berbeda = nAsli !== nAkhir;
                var tinggiAkhir = nAkhir === 0 ? 0 : Math.max(12, Math.round((nAkhir / maks) * tinggiMaks));
                var tinggiAsli = nAsli === 0 ? 0 : Math.max(8, Math.round((nAsli / maks) * tinggiMaks));

                var batangPembanding = '';
                var kelasSebelum = (window.PAK_WARNA_GRAFIK_KATEGORI && window.PAK_WARNA_GRAFIK_KATEGORI.sebelum) || 'bg-slate-300';
                if (berbeda) {
                    if (nAsli > 0) {
                        batangPembanding = '<div class="w-2.5 rounded-t ' + kelasSebelum + ' transition-all duration-150 shrink-0" style="height:' + tinggiAsli + 'px;" title="Sebelum: ' + nAsli + ' (' + pAsli + ')"></div>';
                    } else {
                        batangPembanding = '<div class="w-2.5 rounded-t border border-dashed border-slate-300 bg-slate-100 shrink-0" style="height:6px;" title="Sebelum: 0 (0%)"></div>';
                    }
                }

                var kelasBatang = typeof window.pakWarnaBatangKategori === 'function' ? window.pakWarnaBatangKategori(h) : 'bg-teal-600';
                var batangUtama = nAkhir === 0
                    ? '<div class="w-4/5 sm:w-3/5 max-w-[7rem] rounded-t border border-dashed border-slate-300 bg-slate-50/70 flex items-center justify-center px-1" style="height:28px;" title="Sesudah: 0 (0%)"><span class="text-[11px] font-medium text-amber-700 leading-none whitespace-nowrap">belum ada</span></div>'
                    : '<div class="w-4/5 sm:w-3/5 max-w-[7rem] rounded-t ' + kelasBatang + ' transition-all duration-150" style="height:' + tinggiAkhir + 'px;" title="Sesudah: ' + nAkhir + ' (' + pAkhir + ')"></div>';

                html +=
                    '<div class="text-center">' +
                        '<div class="flex flex-col justify-end items-center" style="height:164px;">' +
                            '<div class="mb-1.5 leading-tight">' +
                                '<div class="text-sm font-semibold text-slate-700 tabular-nums">' + nAkhir + '</div>' +
                                '<div class="text-xs text-slate-500 tabular-nums">' + pAkhir + '</div>' +
                            '</div>' +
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

            if (adaBeda) {
                html += typeof window.pakLegendGrafikKategoriHtml === 'function'
                    ? window.pakLegendGrafikKategoriHtml()
                    : '<div class="flex items-center justify-end gap-4 mt-2.5 text-xs text-slate-500">' +
                          '<span class="inline-flex items-center gap-1.5"><span class="inline-block w-2.5 h-2.5 rounded-xs bg-slate-300"></span>Sebelum</span>' +
                          '<span class="inline-flex items-center gap-1.5"><span class="inline-block w-4 h-2.5 rounded-xs bg-teal-600"></span>Sesudah</span>' +
                      '</div>';
            }

            grafikEl.innerHTML = html;
        }
    }

    function setDariData(data, cakupanBaru) {
        if (typeof kosongkanPesan === 'function') kosongkanPesan('pesanSebaranKategori');

        var depMap = {};
        if (data && data.departemen && typeof data.departemen === 'object' && !Array.isArray(data.departemen)) {
            Object.keys(data.departemen).forEach(function (dep) {
                depMap[dep] = normalisasiBucket(data.departemen[dep]);
            });
        }

        state.periode = data && data.periode ? data.periode : state.periode;
        state.perusahaan = normalisasiBucket(data && data.perusahaan);
        state.departemen = depMap;

        var target = cakupanBaru !== undefined ? String(cakupanBaru || '') : state.cakupan;
        state.cakupan = (target && state.departemen[target]) ? target : '';

        perbaruiOpsiDropdown();
        render();
    }

    function setDariRekap(rows, periode, cakupanBaru) {
        requestSeq++;
        var hasil = agregasiDariRekap(rows);
        setDariData({
            periode: periode,
            perusahaan: hasil.perusahaan,
            departemen: hasil.departemen,
        }, cakupanBaru);
    }

    function muatDariServer(periode, cakupanBaru) {
        var seq = ++requestSeq;
        if (typeof kosongkanPesan === 'function') kosongkanPesan('pesanSebaranKategori');

        var qs = periode ? ('?periode=' + encodeURIComponent(periode)) : '';
        var req = fetch(SEBARAN_URL + qs, { headers: { 'Accept': 'application/json' } });

        tanganiResponse(req, 'pesanSebaranKategori', function (res) {
            if (seq !== requestSeq) return;
            setDariData(res, cakupanBaru);
        });
    }

    function pilihCakupan(nilai) {
        var target = String(nilai || '');
        state.cakupan = (target && state.departemen[target]) ? target : '';
        render();
    }

    return {
        setDariData: setDariData,
        setDariRekap: setDariRekap,
        muatDariServer: muatDariServer,
        pilihCakupan: pilihCakupan,
    };
})();
</script>
