@php
    $isAdmin = (bool) ($isAdmin ?? false);
    $containerId = $containerId ?? 'isiDetail';
    $bukaUrl = $bukaUrl ?? null;
    $bukaKembaliUrl = $bukaKembaliUrl ?? null;
    $tutupUrl = $tutupUrl ?? null;
@endphp
<script>
window.PakJustifikasi = (function () {
    const CONFIG = {
        csrfToken: @json(csrf_token()),
        batas: {{ \App\Services\NilaiPakCalculator::BATAS_PENYESUAIAN }},
        containerId: @json($containerId),
        simpanUrl: @json($simpanUrl),
        isAdmin: @json($isAdmin),
        bukaUrl: @json($bukaUrl),
        bukaKembaliUrl: @json($bukaKembaliUrl),
        tutupUrl: @json($tutupUrl),
    };

    const LABEL_KATEGORI = { A: 'Sangat Baik', B: 'Baik', C: 'Sedang', D: 'Kurang' };
    const URUT_KATEGORI = { D: 1, C: 2, B: 3, A: 4 };

    var state = null;

    function escapeHtml(text) {
        var div = document.createElement('div');
        div.innerText = text || '';
        return div.innerHTML;
    }

    function escapeAttr(text) {
        return String(text || '')
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    function badgeKategori(k) {
        var warna = { success: 'badge-success', primary: 'badge-primary', warning: 'badge-warning', danger: 'badge-danger' };
        return '<span class="' + (warna[k.warna] || 'badge-secondary') + '">' + k.huruf + ' (' + k.label + ')</span>';
    }

    function hitungKategori(nilai) {
        if (nilai === null || isNaN(nilai)) return { huruf: '-', label: 'Belum Final', warna: 'secondary' };
        if (nilai > 3.6) return { huruf: 'A', label: 'Sangat Baik', warna: 'success' };
        if (nilai > 3.2) return { huruf: 'B', label: 'Baik', warna: 'primary' };
        if (nilai > 2.8) return { huruf: 'C', label: 'Sedang', warna: 'warning' };
        return { huruf: 'D', label: 'Kurang', warna: 'danger' };
    }

    function hitungNilaiAkhir(asli, penyesuaian) {
        if (asli === null) return null;
        var v = Math.max(0, Math.min(4, asli + penyesuaian));
        return Math.round(v * 100) / 100;
    }

    function normalisasiStep(v) {
        var n = parseFloat(v);
        if (isNaN(n)) return 0;
        n = Math.max(-CONFIG.batas, Math.min(CONFIG.batas, n));
        n = Math.round(n * 20) / 20;
        n = Math.round(n * 100) / 100;
        return Math.abs(n) < 1e-9 ? 0 : n;
    }

    function formatTanda(v) {
        var n = Math.abs(v) < 1e-9 ? 0 : v;
        return (n > 0 ? '+' : '') + n.toFixed(2);
    }

    function adalahSvp(r) {
        return /^(Pjs?\.\s*)?SVP\b/i.test((r && r.jabatan) || '');
    }

    function adalahPimpinan(r) {
        return /^(Pjs?\.\s*)?(SVP|VP)\b/i.test((r && r.jabatan) || '');
    }

    function punyaData(r) {
        return r.kpi_persen !== null || r.soft_nilai_kkj !== null || r.hard_nilai_kkj !== null;
    }

    function ikonPeringatanKecil() {
        return '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="inline-block shrink-0"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>';
    }

    function renderStatusAksesSvp() {
        if (!CONFIG.isAdmin || !state) return;
        var el = document.getElementById('statusAksesSvp');
        if (!el) return;

        var targetLabel = state.mode === 'pimpinan' ? 'Direksi' : 'SVP';
        if (state.dibukaUntukSvp && state.selesaiInfo) {
            var tanggal = state.selesaiInfo.selesai_tanggal || '';
            var oleh = state.selesaiInfo.selesai_oleh_nama || state.selesaiInfo.selesai_oleh || '';
            var detailTooltip = oleh ? ('Diselesaikan oleh ' + oleh + (tanggal ? ' pada ' + tanggal : '')) : '';
            el.innerHTML =
                '<span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-1 text-emerald-800 font-medium"' +
                    (detailTooltip ? ' title="' + escapeAttr(detailTooltip) + '"' : '') + '>' +
                    '<span class="inline-block w-1.5 h-1.5 rounded-full bg-emerald-600"></span>' +
                    targetLabel + ' sudah menyelesaikan justifikasi' + (tanggal ? ' (' + escapeHtml(tanggal) + ')' : '') +
                '</span>' +
                '<button type="button" class="btn-secondary !px-2.5 !py-1 !text-xs" onclick="PakJustifikasi.bukaKembali(this)">Buka kembali</button>' +
                '<button type="button" class="btn-secondary !px-2.5 !py-1 !text-xs" onclick="PakJustifikasi.ubahAkses(false, this)">Tutup akses ' + targetLabel + '</button>';
        } else if (state.dibukaUntukSvp) {
            el.innerHTML =
                '<span class="inline-flex items-center gap-1.5 rounded-full bg-teal-50 border border-teal-200 px-2.5 py-1 text-teal-800 font-medium">' +
                    '<span class="inline-block w-1.5 h-1.5 rounded-full bg-teal-600"></span>' +
                    'Sudah dibuka untuk ' + targetLabel +
                '</span>' +
                '<button type="button" class="btn-secondary !px-2.5 !py-1 !text-xs" onclick="PakJustifikasi.ubahAkses(false, this)">Tutup akses ' + targetLabel + '</button>';
        } else {
            el.innerHTML =
                '<span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 border border-slate-200 px-2.5 py-1 text-slate-600 font-medium">' +
                    'Akses ' + targetLabel + ' ditutup' +
                '</span>' +
                '<button type="button" class="btn-secondary !px-2.5 !py-1 !text-xs" onclick="PakJustifikasi.ubahAkses(true, this)">Buka akses ' + targetLabel + '</button>';
        }
    }

    function setStatusDibuka(dibuka, selesaiInfo) {
        if (!state) return;
        state.dibukaUntukSvp = !!dibuka;
        if (selesaiInfo !== undefined) {
            state.selesaiInfo = selesaiInfo || null;
        }
        renderStatusAksesSvp();
    }

    function ubahAkses(buka, btnEl) {
        if (!CONFIG.isAdmin || !state) return;
        var url = buka ? CONFIG.bukaUrl : CONFIG.tutupUrl;
        if (!url) return;

        var mode = state.mode;
        var svpNik = state.svpNik;
        var periode = state.periode;
        var payload = mode === 'pimpinan'
            ? { jenis: 'pimpinan', periode: periode }
            : { jenis: 'staf', nik_svp: svpNik, periode: periode };

        var req = fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CONFIG.csrfToken,
            },
            body: JSON.stringify(payload),
        });

        tanganiResponse(req, 'pesanJustifikasi', function (res) {
            var infoSelesai = buka ? (res.selesai_info || null) : null;
            if (state && state.mode === mode && state.svpNik === svpNik && state.periode === periode) {
                state.dibukaUntukSvp = !!buka;
                state.selesaiInfo = infoSelesai;
                renderStatusAksesSvp();
            }
            if (state && typeof state.setelahUbahStatus === 'function') {
                state.setelahUbahStatus(!!buka, svpNik, infoSelesai);
            }
        }, null, btnEl);
    }

    function bukaKembali(btnEl) {
        if (!CONFIG.isAdmin || !state || !CONFIG.bukaKembaliUrl) return;

        var mode = state.mode;
        var svpNik = state.svpNik;
        var periode = state.periode;
        var targetLabel = mode === 'pimpinan' ? 'Direksi' : 'SVP';
        var payload = mode === 'pimpinan'
            ? { jenis: 'pimpinan', periode: periode }
            : { jenis: 'staf', nik_svp: svpNik, periode: periode };

        var req = fetch(CONFIG.bukaKembaliUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CONFIG.csrfToken,
            },
            body: JSON.stringify(payload),
        });

        tanganiResponse(req, 'pesanJustifikasi', function () {
            if (state && state.mode === mode && state.svpNik === svpNik && state.periode === periode) {
                state.dibukaUntukSvp = true;
                state.selesaiInfo = null;
                renderStatusAksesSvp();
            }
            if (state && typeof state.setelahUbahStatus === 'function') {
                state.setelahUbahStatus(true, svpNik, null);
            }
            tampilkanSukses('pesanJustifikasi', 'Tugas justifikasi berhasil dibuka kembali untuk ' + targetLabel + '.');
        }, null, btnEl);
    }

    function renderBannerDanGrafik() {
        if (!state) return;
        var rows = state.rows;
        var asli = { A: 0, B: 0, C: 0, D: 0 };
        var akhir = { A: 0, B: 0, C: 0, D: 0 };

        rows.forEach(function (r) {
            asli[r.kategoriAsli.huruf]++;
            var kAkhir = hitungKategori(hitungNilaiAkhir(r.nilaiPak, r.nilai));
            akhir[kAkhir.huruf]++;
        });

        var total = rows.length;
        var kosong = ['A', 'B', 'C', 'D'].filter(function (h) { return akhir[h] === 0; });
        var adaBeda = ['A', 'B', 'C', 'D'].some(function (h) { return asli[h] !== akhir[h]; });

        var bannerEl = document.getElementById('bannerJustifikasi');
        if (bannerEl) {
            if (total === 0) {
                var pesanKosong = state.mode === 'pimpinan'
                    ? 'Belum ada SVP atau VP yang nilainya sudah final.'
                    : 'Belum ada karyawan di departemen ini yang nilainya sudah final.';
                bannerEl.innerHTML =
                    '<div class="rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-700 flex items-center gap-2">' +
                        ikonPeringatanKecil() +
                        '<span>' + pesanKosong + '</span>' +
                    '</div>';
            } else if (kosong.length === 0) {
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
        if (grafikEl) {
            var maks = Math.max(1, asli.A, asli.B, asli.C, asli.D, akhir.A, akhir.B, akhir.C, akhir.D);
            var tinggiMaks = 112;
            var html = '<div class="grid grid-cols-4 gap-4 items-end">';
            ['A', 'B', 'C', 'D'].forEach(function (h) {
                var nAkhir = akhir[h];
                var nAsli = asli[h];
                var berbeda = nAsli !== nAkhir;
                var tinggiAkhir = nAkhir === 0 ? 0 : Math.max(12, Math.round((nAkhir / maks) * tinggiMaks));
                var tinggiAsli = nAsli === 0 ? 0 : Math.max(8, Math.round((nAsli / maks) * tinggiMaks));

                var batangPembanding = '';
                var kelasSebelum = (window.PAK_WARNA_GRAFIK_KATEGORI && window.PAK_WARNA_GRAFIK_KATEGORI.sebelum) || 'bg-slate-300';
                if (berbeda) {
                    if (nAsli > 0) {
                        batangPembanding = '<div class="w-2.5 rounded-t ' + kelasSebelum + ' transition-all duration-150 shrink-0" style="height:' + tinggiAsli + 'px;" title="Sebelum: ' + nAsli + '"></div>';
                    } else {
                        batangPembanding = '<div class="w-2.5 rounded-t border border-dashed border-slate-300 bg-slate-100 shrink-0" style="height:6px;" title="Sebelum: 0"></div>';
                    }
                }

                var kelasBatang = typeof window.pakWarnaBatangKategori === 'function' ? window.pakWarnaBatangKategori(h) : 'bg-teal-600';
                var batangUtama = nAkhir === 0
                    ? '<div class="w-3/5 max-w-[7rem] rounded-t border border-dashed border-slate-300 bg-slate-50/70 flex items-center justify-center px-1" style="height:28px;"><span class="text-[11px] font-medium text-amber-700 leading-none whitespace-nowrap">belum ada</span></div>'
                    : '<div class="w-3/5 max-w-[7rem] rounded-t ' + kelasBatang + ' transition-all duration-150" style="height:' + tinggiAkhir + 'px;" title="Sesudah: ' + nAkhir + '"></div>';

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

    function renderSelNilaiAkhir(row) {
        var nilaiAkhir = hitungNilaiAkhir(row.nilaiPak, row.nilai);
        var katAkhir = hitungKategori(nilaiAkhir);
        var perubahan = '';
        if (katAkhir.huruf !== row.kategoriAsli.huruf && URUT_KATEGORI[katAkhir.huruf] && URUT_KATEGORI[row.kategoriAsli.huruf]) {
            var arah = URUT_KATEGORI[katAkhir.huruf] > URUT_KATEGORI[row.kategoriAsli.huruf] ? 'naik' : 'turun';
            perubahan = '<span class="text-[11px] font-medium text-slate-500 ml-1">' + arah + '</span>';
        }
        return '<div class="flex items-center gap-2 whitespace-nowrap">' +
            '<span class="font-bold text-slate-900 tabular-nums">' + nilaiAkhir.toFixed(2) + '</span>' +
            badgeKategori(katAkhir) +
            perubahan +
        '</div>';
    }

    function sinkronBaris(idx, perbaruiInput) {
        if (!state || !state.rows[idx]) return;
        var row = state.rows[idx];
        var tr = document.getElementById('justRow-' + idx);
        if (!tr) return;

        var aktif = Math.abs(row.nilai) > 1e-9;
        var tandaPlus = tr.querySelector('.just-tanda-plus');
        if (tandaPlus) tandaPlus.classList.toggle('hidden', !(row.nilai > 1e-9));

        var inputNilai = tr.querySelector('.just-input-nilai');
        if (inputNilai && perbaruiInput) {
            inputNilai.value = (Math.abs(row.nilai) < 1e-9 ? 0 : row.nilai).toFixed(2);
        }

        var btnKurang = tr.querySelector('.just-btn-kurang');
        var btnTambah = tr.querySelector('.just-btn-tambah');
        if (btnKurang) btnKurang.disabled = row.nilai <= -CONFIG.batas + 1e-9;
        if (btnTambah) btnTambah.disabled = row.nilai >= CONFIG.batas - 1e-9;

        var inputAlasan = tr.querySelector('.just-input-alasan');
        if (inputAlasan) {
            inputAlasan.disabled = !aktif;
            inputAlasan.required = aktif;
            inputAlasan.classList.toggle('bg-slate-50', !aktif);
            inputAlasan.classList.toggle('text-slate-400', !aktif);
            if (!aktif) {
                inputAlasan.classList.remove('border-rose-400', 'ring-1', 'ring-rose-300');
            }
        }

        var selAkhir = tr.querySelector('.just-nilai-akhir');
        if (selAkhir) selAkhir.innerHTML = renderSelNilaiAkhir(row);

        renderBannerDanGrafik();
    }

    function ubahStep(idx, delta) {
        if (!state || !state.rows[idx]) return;
        var row = state.rows[idx];
        row.nilai = normalisasiStep(row.nilai + delta);
        sinkronBaris(idx, true);
    }

    function onInputNilai(idx, el) {
        if (!state || !state.rows[idx]) return;
        var row = state.rows[idx];
        var parsed = parseFloat(el.value);
        if (isNaN(parsed)) {
            row.nilai = 0;
        } else {
            var clamped = Math.max(-CONFIG.batas, Math.min(CONFIG.batas, parsed));
            row.nilai = Math.abs(clamped) < 1e-9 ? 0 : Math.round(clamped * 100) / 100;
        }
        sinkronBaris(idx, false);
    }

    function onBlurNilai(idx, el) {
        if (!state || !state.rows[idx]) return;
        var row = state.rows[idx];
        row.nilai = normalisasiStep(el.value);
        sinkronBaris(idx, true);
    }

    function onInputAlasan(idx, el) {
        if (!state || !state.rows[idx]) return;
        state.rows[idx].alasan = el.value;
        if (el.value.trim().length >= 5) {
            el.classList.remove('border-rose-400', 'ring-1', 'ring-rose-300');
        }
    }

    function reset() {
        if (!state) return;
        kosongkanPesan('pesanJustifikasi');
        state.rows.forEach(function (row, idx) {
            row.nilai = row.savedNilai;
            row.alasan = row.savedAlasan;
            var tr = document.getElementById('justRow-' + idx);
            if (tr) {
                var inputAlasan = tr.querySelector('.just-input-alasan');
                if (inputAlasan) {
                    inputAlasan.value = row.alasan;
                    inputAlasan.classList.remove('border-rose-400', 'ring-1', 'ring-rose-300');
                }
            }
            sinkronBaris(idx, true);
        });
    }

    function simpan(btnEl) {
        if (!state || state.readOnly) return;
        kosongkanPesan('pesanJustifikasi');

        var rows = state.rows;
        var firstInvalidInput = null;
        var errorMsg = null;

        rows.forEach(function (row, idx) {
            var tr = document.getElementById('justRow-' + idx);
            var inputNilai = tr ? tr.querySelector('.just-input-nilai') : null;
            var inputAlasan = tr ? tr.querySelector('.just-input-alasan') : null;
            if (inputAlasan) inputAlasan.classList.remove('border-rose-400', 'ring-1', 'ring-rose-300');

            if (inputNilai) {
                var raw = parseFloat(inputNilai.value);
                if (isNaN(raw) || raw < -CONFIG.batas - 1e-9 || raw > CONFIG.batas + 1e-9) {
                    if (!errorMsg) errorMsg = 'Nilai penyesuaian untuk ' + escapeHtml(row.nama) + ' harus antara -0,30 dan +0,30.';
                    if (!firstInvalidInput) firstInvalidInput = inputNilai;
                    return;
                }
                var kelipatan = raw / 0.05;
                if (Math.abs(kelipatan - Math.round(kelipatan)) > 1e-6) {
                    if (!errorMsg) errorMsg = 'Nilai penyesuaian untuk ' + escapeHtml(row.nama) + ' harus kelipatan 0,05.';
                    if (!firstInvalidInput) firstInvalidInput = inputNilai;
                    return;
                }
                row.nilai = normalisasiStep(raw);
                inputNilai.value = row.nilai.toFixed(2);
            }

            if (Math.abs(row.nilai) > 1e-9) {
                var teksAlasan = (row.alasan || '').trim();
                if (teksAlasan.length < 5) {
                    if (inputAlasan) inputAlasan.classList.add('border-rose-400', 'ring-1', 'ring-rose-300');
                    if (!firstInvalidInput) firstInvalidInput = inputAlasan;
                    if (!errorMsg) {
                        errorMsg = teksAlasan.length === 0
                            ? 'Alasan wajib diisi untuk setiap karyawan yang nilainya disesuaikan.'
                            : 'Alasan penyesuaian minimal 5 karakter.';
                    }
                }
            }
        });

        if (errorMsg) {
            tampilkanError('pesanJustifikasi', errorMsg);
            if (firstInvalidInput) firstInvalidInput.focus();
            return;
        }

        var dataKirim = [];
        rows.forEach(function (row) {
            if (Math.abs(row.nilai) > 1e-9 || Math.abs(row.savedNilai) > 1e-9) {
                dataKirim.push({
                    nik: row.nik,
                    nilai: row.nilai,
                    alasan: Math.abs(row.nilai) > 1e-9 ? row.alasan.trim() : null,
                });
            }
        });

        if (dataKirim.length === 0 && CONFIG.isAdmin) {
            tampilkanSukses('pesanJustifikasi', 'Tidak ada penyesuaian baru untuk disimpan.');
            return;
        }

        var periode = state.periode;
        var svpNik = state.svpNik;
        var setelahSimpan = state.setelahSimpan;

        var req = fetch(CONFIG.simpanUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CONFIG.csrfToken,
            },
            body: JSON.stringify({ periode: periode, data: dataKirim }),
        });

        tanganiResponse(req, 'pesanJustifikasi', function (res) {
            if (typeof setelahSimpan === 'function') {
                setelahSimpan(svpNik, res);
            } else {
                tampilkanSukses('pesanJustifikasi', 'Penyesuaian justifikasi berhasil disimpan.');
            }
        }, null, btnEl);
    }

    function render(opsi) {
        var mode = opsi.mode === 'pimpinan' ? 'pimpinan' : 'staf';
        var svp = opsi.svp || null;
        var sumber = Array.isArray(opsi.data) ? opsi.data : [];
        var wadah = document.getElementById(CONFIG.containerId);
        if ((mode === 'staf' && !svp) || !wadah) return;

        var rows = [];
        var belumFinal = 0;
        var belumData = 0;

        sumber.forEach(function (r) {
            if (mode === 'pimpinan') {
                if (!adalahPimpinan(r)) return;
            } else {
                if (r.departemen !== svp.departemen || adalahPimpinan(r)) return;
            }
            if (!punyaData(r)) { belumData++; return; }
            if (r.nilai_pak === null) { belumFinal++; return; }
            var peny = r.penyesuaian ? normalisasiStep(r.penyesuaian) : 0;
            var alasan = r.alasan_penyesuaian || '';
            rows.push({
                nik: r.nik,
                nama: r.nama,
                jabatan: r.jabatan || '-',
                departemen: r.departemen || '',
                nilaiPak: r.nilai_pak,
                kategoriAsli: r.kategori,
                savedNilai: peny,
                savedAlasan: alasan,
                nilai: peny,
                alasan: alasan,
            });
        });

        rows.sort(function (a, b) {
            if (b.nilaiPak !== a.nilaiPak) return b.nilaiPak - a.nilaiPak;
            return a.nama.localeCompare(b.nama);
        });

        var readOnly = !CONFIG.isAdmin && !!opsi.readOnly;

        state = {
            mode: mode,
            svpNik: svp ? svp.nik : null,
            departemen: svp ? svp.departemen : null,
            periode: opsi.periode,
            rows: rows,
            belumFinal: belumFinal,
            belumData: belumData,
            readOnly: readOnly,
            dibukaUntukSvp: opsi.dibuka !== undefined ? !!opsi.dibuka : !!opsi.dibukaUntukSvp,
            selesaiInfo: opsi.selesaiInfo || null,
            setelahSimpan: opsi.setelahSimpan || null,
            setelahUbahStatus: opsi.setelahUbahStatus || null,
        };

        var keteranganHeader = mode === 'pimpinan'
            ? 'Justifikasi nilai akhir SVP &amp; VP seluruh perusahaan'
            : '<strong class="text-slate-800">' + escapeHtml(svp.nama) + '</strong> &mdash; ' + escapeHtml(svp.jabatan);

        var headerHtml = CONFIG.isAdmin
            ? '<div class="flex flex-wrap items-center justify-between gap-2 mb-3">' +
                  '<p class="text-sm text-slate-600">' + keteranganHeader + '</p>' +
                  '<div id="statusAksesSvp" class="flex flex-wrap items-center gap-2 text-xs"></div>' +
              '</div>'
            : '<p class="text-sm text-slate-600 mb-3">' + keteranganHeader + '</p>';

        var html =
            headerHtml +
            '<div id="bannerJustifikasi" class="mb-4"></div>' +
            '<div id="grafikJustifikasi" class="rounded-xl border border-slate-200 bg-white p-4 mb-5"></div>';

        if (rows.length > 0) {
            html +=
                '<div class="overflow-x-auto overflow-y-auto max-h-96 rounded-xl border border-slate-200">' +
                    '<table class="table-modern">' +
                        '<thead class="sticky top-0 z-10 bg-slate-50 shadow-[0_1px_0_0_#e2e8f0]">' +
                            '<tr>' +
                                '<th>Nama / NIK</th>' +
                                '<th>Jabatan</th>' +
                                '<th class="whitespace-nowrap">Nilai PAK</th>' +
                                '<th class="whitespace-nowrap">Justifikasi</th>' +
                                '<th class="min-w-[10rem]">Alasan</th>' +
                                '<th class="whitespace-nowrap">Nilai Akhir</th>' +
                            '</tr>' +
                        '</thead>' +
                        '<tbody>';

            rows.forEach(function (r, idx) {
                var aktif = Math.abs(r.nilai) > 1e-9;
                var teksJabatan = mode === 'pimpinan' && r.departemen
                    ? '<div>' + escapeHtml(r.jabatan) + '</div><div class="text-xs text-slate-500">' + escapeHtml(r.departemen) + '</div>'
                    : escapeHtml(r.jabatan);

                var selJustifikasi, selAlasan;
                if (readOnly) {
                    selJustifikasi = aktif
                        ? '<span class="tabular-nums font-medium ' + (r.nilai > 0 ? 'text-teal-700' : 'text-rose-700') + '">' + formatTanda(r.nilai) + '</span>'
                        : '<span class="text-slate-400 tabular-nums">0.00</span>';
                    selAlasan = r.alasan
                        ? '<span class="text-sm text-slate-700">' + escapeHtml(r.alasan) + '</span>'
                        : '<span class="text-slate-400">-</span>';
                } else {
                    selJustifikasi =
                        '<div class="inline-flex items-center rounded-lg border border-slate-300 bg-white overflow-hidden">' +
                            '<button type="button" class="just-btn-kurang px-2 py-1 text-sm font-semibold text-slate-600 hover:bg-slate-100 disabled:opacity-40 transition-colors" onclick="PakJustifikasi.ubahStep(' + idx + ', -0.05)" ' + (r.nilai <= -CONFIG.batas + 1e-9 ? 'disabled' : '') + ' title="Kurangi 0,05">&minus;</button>' +
                            '<div class="flex items-center border-x border-slate-200 bg-white px-1">' +
                                '<span class="just-tanda-plus text-xs font-semibold text-teal-700 select-none' + (r.nilai > 1e-9 ? '' : ' hidden') + '">+</span>' +
                                '<input type="number" step="0.05" min="-0.30" max="0.30" class="just-input-nilai w-14 py-1 text-center text-sm font-medium text-slate-800 tabular-nums focus:outline-none [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none" value="' + (Math.abs(r.nilai) < 1e-9 ? 0 : r.nilai).toFixed(2) + '" oninput="PakJustifikasi.onInputNilai(' + idx + ', this)" onblur="PakJustifikasi.onBlurNilai(' + idx + ', this)">' +
                            '</div>' +
                            '<button type="button" class="just-btn-tambah px-2 py-1 text-sm font-semibold text-slate-600 hover:bg-slate-100 disabled:opacity-40 transition-colors" onclick="PakJustifikasi.ubahStep(' + idx + ', 0.05)" ' + (r.nilai >= CONFIG.batas - 1e-9 ? 'disabled' : '') + ' title="Tambah 0,05">+</button>' +
                        '</div>';
                    selAlasan =
                        '<input type="text" class="just-input-alasan form-input !py-1.5 !text-sm' + (aktif ? '' : ' bg-slate-50 text-slate-400') + '" style="min-width:11rem" placeholder="Alasan penyesuaian" value="' + escapeAttr(r.alasan) + '" ' + (aktif ? 'required' : 'disabled') + ' oninput="PakJustifikasi.onInputAlasan(' + idx + ', this)">';
                }

                html +=
                    '<tr id="justRow-' + idx + '">' +
                        '<td><div class="font-medium text-slate-800">' + escapeHtml(r.nama) + '</div><div class="text-xs text-slate-500 tabular-nums">' + escapeHtml(r.nik) + '</div></td>' +
                        '<td class="text-slate-600 text-sm">' + teksJabatan + '</td>' +
                        '<td class="tabular-nums font-medium text-slate-700">' + r.nilaiPak.toFixed(2) + '</td>' +
                        '<td>' + selJustifikasi + '</td>' +
                        '<td>' + selAlasan + '</td>' +
                        '<td class="just-nilai-akhir">' + renderSelNilaiAkhir(r) + '</td>' +
                    '</tr>';
            });

            html += '</tbody></table></div>';
        }

        if (belumFinal || belumData) {
            var bagianCatatan = [];
            if (belumFinal) bagianCatatan.push(belumFinal + ' belum final');
            if (belumData) bagianCatatan.push(belumData + ' belum ada data nilai');
            html += '<p class="text-xs text-slate-500 mt-2.5">Tidak ditampilkan: ' + bagianCatatan.join(', ') + '.</p>';
        }

        html += '<div id="pesanJustifikasi" class="mt-3"></div>';
        if (!readOnly) {
            html +=
                '<div class="flex flex-wrap items-center justify-between gap-3 mt-4 pt-4 border-t border-slate-200">' +
                    '<p class="text-xs text-slate-500">Batas penyesuaian &plusmn;0,30 per karyawan; nilai akhir dibatasi 0&ndash;4; alasan wajib bila ada penyesuaian</p>' +
                    '<div class="flex items-center gap-2 shrink-0">' +
                        '<button type="button" class="btn-secondary btn-sm" onclick="PakJustifikasi.reset()"' + (rows.length === 0 ? ' disabled' : '') + '>Reset</button>' +
                        '<button type="button" class="btn-primary btn-sm" onclick="PakJustifikasi.simpan(this)"' + (rows.length === 0 ? ' disabled' : '') + '>Simpan Justifikasi</button>' +
                    '</div>' +
                '</div>';
        }

        wadah.innerHTML = html;
        renderStatusAksesSvp();
        renderBannerDanGrafik();
    }

    return {
        escapeHtml: escapeHtml,
        escapeAttr: escapeAttr,
        badgeKategori: badgeKategori,
        hitungKategori: hitungKategori,
        hitungNilaiAkhir: hitungNilaiAkhir,
        normalisasiStep: normalisasiStep,
        formatTanda: formatTanda,
        adalahSvp: adalahSvp,
        adalahPimpinan: adalahPimpinan,
        punyaData: punyaData,
        render: render,
        setStatusDibuka: setStatusDibuka,
        ubahAkses: ubahAkses,
        ubahAksesSvp: ubahAkses,
        bukaKembali: bukaKembali,
        ubahStep: ubahStep,
        onInputNilai: onInputNilai,
        onBlurNilai: onBlurNilai,
        onInputAlasan: onInputAlasan,
        reset: reset,
        simpan: simpan,
    };
})();
</script>
