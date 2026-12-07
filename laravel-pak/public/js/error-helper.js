/**
 * Helper terpusat untuk menampilkan hasil aksi (sukses/gagal) secara konsisten
 * di semua halaman. Menangani 2 bentuk response Laravel:
 *  - Form Request validation gagal (HTTP 422): {message, errors: {field: ["pesan", ...]}}
 *  - Otorisasi gagal / abort() (HTTP 403/404/dst): {message}
 * serta bentuk lama controller custom: {pesan: 'gagal', error: '...'}
 */

/**
 * @param {Response} response - objek Response dari fetch(), BELUM di-.json()
 * @returns {Promise<string|null>} pesan HTML siap tampil, atau null kalau response.ok
 */
async function extractErrorMessage(response) {
    if (response.ok) {
        return null;
    }

    let data = {};
    try {
        data = await response.json();
    } catch (e) {
        return 'Terjadi kesalahan (' + response.status + ').';
    }

    if (data.errors) {
        var pesanList = Object.values(data.errors).flat();
        if (pesanList.length > 1) {
            return '<ul class="mb-0">' + pesanList.map(function (p) { return '<li>' + p + '</li>'; }).join('') + '</ul>';
        }
        if (pesanList.length === 1) {
            return pesanList[0];
        }
    }

    if (data.error) {
        return data.error;
    }

    if (data.message) {
        return data.message;
    }

    return 'Terjadi kesalahan (' + response.status + ').';
}

function tampilkanError(elementId, message) {
    var el = document.getElementById(elementId);
    if (!el) return;
    el.innerHTML = '<div class="alert alert-danger mb-0">' + message + '</div>';
}

function tampilkanSukses(elementId, message) {
    var el = document.getElementById(elementId);
    if (!el) return;
    el.innerHTML = '<div class="alert alert-success mb-0">' + message + '</div>';
}

function kosongkanPesan(elementId) {
    var el = document.getElementById(elementId);
    if (!el) return;
    el.innerHTML = '';
}

/**
 * Versi sinkron dari extractErrorMessage() untuk dipakai di XMLHttpRequest.onload
 * (dipakai saat butuh progress upload, mis. XHR upload file, dimana fetch() tidak
 * menyediakan progress event).
 * @param {XMLHttpRequest} xhr
 * @returns {string|null} pesan HTML, atau null kalau xhr.status 2xx
 */
function extractErrorMessageXhr(xhr) {
    if (xhr.status >= 200 && xhr.status < 300) {
        return null;
    }

    var data = {};
    try {
        data = JSON.parse(xhr.responseText);
    } catch (e) {
        return 'Terjadi kesalahan (' + xhr.status + ').';
    }

    if (data.errors) {
        var pesanList = Object.values(data.errors).flat();
        if (pesanList.length > 1) {
            return '<ul class="mb-0">' + pesanList.map(function (p) { return '<li>' + p + '</li>'; }).join('') + '</ul>';
        }
        if (pesanList.length === 1) {
            return pesanList[0];
        }
    }

    if (data.error) {
        return data.error;
    }

    if (data.message) {
        return data.message;
    }

    return 'Terjadi kesalahan (' + xhr.status + ').';
}

/**
 * Pola pemakaian seragam untuk semua fetch() aksi (store/update/destroy/approve/dst).
 * @param {Promise<Response>} fetchPromise
 * @param {string} pesanElementId - id elemen area pesan (alert box)
 * @param {function(object):void} onSukses - dipanggil dengan body JSON kalau sukses
 * @param {function(number):void} [saatGagal] - opsional, dipanggil dgn HTTP status kalau gagal.
 *        Berguna utk memuat ulang tabel saat baris yang dihapus ternyata sudah tidak ada
 *        (404) -- kalau tidak, baris "hantu" itu tetap terlihat di layar. Opsional supaya
 *        semua pemanggilan lama tetap jalan tanpa diubah.
 * @param {HTMLButtonElement} [btnEl] - opsional, tombol yang memicu aksi ini. Kalau diisi,
 *        di-disable selama request berjalan lalu di-enable lagi setelah selesai (sukses
 *        maupun gagal) -- cegah submit dobel krn user klik berkali-kali sebelum respons
 *        pertama selesai. Opsional supaya pemanggilan lama tetap jalan tanpa diubah.
 */
function tanganiResponse(fetchPromise, pesanElementId, onSukses, saatGagal, btnEl) {
    if (btnEl) btnEl.disabled = true;

    fetchPromise
        .then(async function (r) {
            if (!r.ok) {
                var msg = await extractErrorMessage(r);
                tampilkanError(pesanElementId, msg);
                if (typeof saatGagal === 'function') saatGagal(r.status);
                return null;
            }
            return r.json();
        })
        .then(function (res) {
            if (!res) return;
            onSukses(res);
        })
        .catch(function () {
            tampilkanError(pesanElementId, 'Tidak dapat terhubung ke server, silakan coba lagi.');
            if (typeof saatGagal === 'function') saatGagal(0);
        })
        .finally(function () {
            if (btnEl) btnEl.disabled = false;
        });
}


/**
 * Pagination + pencarian sisi klien untuk tabel yang datanya sudah diambil sekaligus
 * lewat fetch (pola seragam di seluruh app: fetch semua -> forEach bikin <tr>).
 *
 * Dipakai dengan MEMINDAHKAN blok pembuat baris yang sudah ada jadi callback `baris`,
 * sehingga logic render tiap halaman tidak perlu ditulis ulang:
 *
 *   var tabelPegawai = pakTabel({
 *       body: 'bodyPegawai',          // id <tbody>
 *       kontrol: 'kontrolPegawai',    // id wadah kontrol (atas tabel)
 *       navigasi: 'navPegawai',       // id wadah info+navigasi (bawah tabel)
 *       kolom: 8,                     // jumlah kolom, utk colspan baris kosong
 *       kosong: 'Belum ada data pegawai',
 *       baris: function (p, i) { ...bikin & kembalikan <tr>... },
 *   });
 *   tabelPegawai.set(res.data);       // panggil setelah fetch
 *
 * Pencarian mencocokkan kata kunci ke SEMUA nilai teks di objek baris (case-insensitive),
 * jadi otomatis relevan di semua tabel tanpa perlu konfigurasi kolom per halaman.
 */
window.pakTabel = function (config) {
    var PILIHAN_PER_HALAMAN = [10, 20, 30];

    var state = {
        semua: [],
        cari: '',
        perHalaman: config.perHalaman || 10,
        halaman: 1,
    };

    function elBody() { return document.getElementById(config.body); }
    function elKontrol() { return config.kontrol ? document.getElementById(config.kontrol) : null; }
    function elNavigasi() { return config.navigasi ? document.getElementById(config.navigasi) : null; }

    function cocok(item) {
        if (!state.cari) return true;
        var kunci = state.cari.toLowerCase();
        return Object.values(item).some(function (nilai) {
            if (nilai === null || nilai === undefined) return false;
            if (typeof nilai === 'object') return false;
            return String(nilai).toLowerCase().indexOf(kunci) !== -1;
        });
    }

    function terfilter() {
        return state.semua.filter(cocok);
    }

    function totalHalaman(jml) {
        return Math.max(1, Math.ceil(jml / state.perHalaman));
    }

    function renderKontrol() {
        var wadah = elKontrol();
        if (!wadah) return;

        // Dibangun sekali saja; render ulang berikutnya cukup sinkronkan nilainya
        // supaya fokus/kursor di kotak cari tidak hilang saat mengetik.
        if (!wadah.dataset.pakSiap) {
            var opsi = PILIHAN_PER_HALAMAN.map(function (n) {
                return '<option value="' + n + '">' + n + '</option>';
            }).join('');

            // ID unik per instance (dataset id counter) -- selectId dropdown custom harus unik
            // per elemen di DOM, tidak bisa dipakai ulang antar tabel di halaman yang sama.
            var idSelectPerHalaman = 'pakPerHalaman-' + (window.pakTabelUrutan = (window.pakTabelUrutan || 0) + 1);

            wadah.className = 'flex flex-wrap items-center gap-3 mb-4';
            wadah.innerHTML =
                '<label class="flex items-center gap-1.5 text-xs text-slate-600 shrink-0"><span>Tampilkan</span>' +
                '<div class="relative" x-data="pakDropdown(\'' + idSelectPerHalaman + '\')" @click.outside="open = false">' +
                    '<select class="sr-only" id="' + idSelectPerHalaman + '" data-pak-per-halaman>' + opsi + '</select>' +
                    '<button type="button" class="form-select w-20 !py-1 !text-xs flex items-center justify-between" @click="toggle()">' +
                        '<span x-text="label"></span>' +
                    '</button>' +
                    '<ul class="dropdown-panel" x-show="open" x-transition x-cloak>' +
                        '<template x-for="opt in options" :key="opt.value">' +
                            '<li class="dropdown-option" :class="{ active: opt.value === value }" @click="pilih(opt.value)" x-text="opt.text"></li>' +
                        '</template>' +
                    '</ul>' +
                '</div><span>entri</span></label>' +
                '<label class="flex items-center gap-1.5 text-xs text-slate-600 min-w-0 ml-auto"><span>Cari</span>' +
                '<input type="search" class="form-input w-40 min-w-0 !py-1 !text-xs" placeholder="Ketik untuk mencari..." data-pak-cari></label>';

            // HTML disuntik lewat innerHTML (bukan scan awal Alpine) -- perlu initTree manual
            // supaya x-data di atas benar-benar aktif, pola sama dgn komponen Alpine dinamis lain.
            window.Alpine.initTree(wadah);

            wadah.querySelector('[data-pak-per-halaman]').addEventListener('change', function (e) {
                state.perHalaman = parseInt(e.target.value, 10);
                state.halaman = 1;
                render();
            });
            wadah.querySelector('[data-pak-cari]').addEventListener('input', function (e) {
                state.cari = e.target.value;
                state.halaman = 1;
                render();
            });

            wadah.dataset.pakSiap = '1';
        }

        var selectPerHalaman = wadah.querySelector('[data-pak-per-halaman]');
        selectPerHalaman.value = String(state.perHalaman);
        window.pakDropdownSync(selectPerHalaman.id);
    }

    function renderNavigasi(jmlTerfilter, mulai, selesai) {
        var wadah = elNavigasi();
        if (!wadah) return;

        var total = totalHalaman(jmlTerfilter);
        wadah.className = 'flex flex-wrap items-center justify-between gap-3 mt-4';

        var info = jmlTerfilter === 0
            ? 'Tidak ada data untuk ditampilkan'
            : 'Menampilkan ' + (mulai + 1) + '–' + selesai + ' dari ' + jmlTerfilter + ' data';

        // Jendela nomor halaman (maks 5) supaya tidak meluber saat data banyak.
        var awal = Math.max(1, state.halaman - 2);
        var akhir = Math.min(total, awal + 4);
        awal = Math.max(1, akhir - 4);

        var tombol = '';
        for (var h = awal; h <= akhir; h++) {
            tombol += '<button type="button" class="' +
                (h === state.halaman ? 'btn-primary btn-sm' : 'btn-secondary btn-sm') +
                '" data-pak-halaman="' + h + '">' + h + '</button>';
        }

        wadah.innerHTML =
            '<span class="text-sm text-slate-500">' + info + '</span>' +
            '<div class="flex flex-wrap items-center gap-1.5">' +
                '<button type="button" class="btn-secondary btn-sm" data-pak-nav="prev"' +
                    (state.halaman <= 1 ? ' disabled' : '') + '>Sebelumnya</button>' +
                tombol +
                '<button type="button" class="btn-secondary btn-sm" data-pak-nav="next"' +
                    (state.halaman >= total ? ' disabled' : '') + '>Berikutnya</button>' +
            '</div>';

        wadah.querySelectorAll('[data-pak-halaman]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                state.halaman = parseInt(btn.dataset.pakHalaman, 10);
                render();
            });
        });
        var prev = wadah.querySelector('[data-pak-nav="prev"]');
        var next = wadah.querySelector('[data-pak-nav="next"]');
        if (prev) prev.addEventListener('click', function () {
            if (state.halaman > 1) { state.halaman--; render(); }
        });
        if (next) next.addEventListener('click', function () {
            if (state.halaman < totalHalaman(jmlTerfilter)) { state.halaman++; render(); }
        });
    }

    function render() {
        var body = elBody();
        if (!body) return;

        var data = terfilter();
        var total = totalHalaman(data.length);
        if (state.halaman > total) state.halaman = total;

        var mulai = (state.halaman - 1) * state.perHalaman;
        var potong = data.slice(mulai, mulai + state.perHalaman);

        body.innerHTML = '';
        if (potong.length === 0) {
            var pesan = state.cari
                ? 'Tidak ada data yang cocok dengan pencarian "' + state.cari + '"'
                : (config.kosong || 'Belum ada data');
            // config.kosongBaris: dipakai kalau config.body BUKAN <tbody> (mis. list kartu <div>),
            // supaya tidak menyisipkan <tr><td> yang tidak valid di luar <table>.
            body.innerHTML = config.kosongBaris
                ? config.kosongBaris(pesan)
                : '<tr><td colspan="' + (config.kolom || 1) + '" class="text-center text-muted py-6">' + pesan + '</td></tr>';
        } else {
            potong.forEach(function (item, i) {
                // indeks nomor urut mengikuti posisi asli di hasil filter (bukan per halaman)
                body.appendChild(config.baris(item, mulai + i));
            });
        }

        renderKontrol();
        renderNavigasi(data.length, mulai, Math.min(mulai + state.perHalaman, data.length));
    }

    return {
        set: function (data) {
            state.semua = Array.isArray(data) ? data : [];
            state.halaman = 1;
            render();
        },
        render: render,
    };
};

/**
 * Tombol aksi baris tabel berupa ikon polos + tooltip.
 *   jenis    : 'edit' | 'hapus' | 'lihat' | 'upload'
 *   judul    : teks tooltip & aria-label (mis. 'Edit', 'Lihat Detail')
 *   saatKlik : handler klik
 * Dipakai di semua tabel supaya kolom Aksi seragam & tidak memakan lebar.
 */
/**
 * @param {string} jenis - edit|hapus|lihat|upload
 * @param {string} judul - tooltip (title/aria-label), selalu dipasang apa pun nilai `teks`
 * @param {Function} saatKlik
 * @param {string} [teks] - kalau diisi, tampil sbg label singkat di samping ikon (bukan
 *   cuma tooltip) -- dipakai tempat yang butuh keterangan aksi terlihat langsung, mis.
 *   kartu KPI karyawan. Default kosong = ikon-only seperti sebelumnya (tidak mengubah
 *   pemanggilan lain yang sudah ada).
 */
window.pakTombolIkon = function (jenis, judul, saatKlik, teks) {
    var gaya = { edit: 'btn-ikon-edit', hapus: 'btn-ikon-hapus', lihat: 'btn-ikon-lihat', upload: 'btn-ikon-upload', kunci: 'btn-ikon-kunci' };
    var gayaTeks = { edit: 'btn-ikon-teks-edit', hapus: 'btn-ikon-teks-hapus', lihat: 'btn-ikon-teks-lihat', upload: 'btn-ikon-teks-upload' };
    var ikon = {
        edit: window.LucideIcons.Pencil,
        hapus: window.LucideIcons.Trash2,
        lihat: window.LucideIcons.Eye,
        upload: window.LucideIcons.Upload,
        kunci: window.LucideIcons.KeyRound,
    };
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = teks ? (gayaTeks[jenis] || 'btn-ikon-teks-edit') : (gaya[jenis] || 'btn-ikon-edit');
    btn.innerHTML = window.pakIcon(ikon[jenis] || window.LucideIcons.Pencil, teks ? 16 : 18) + (teks ? '<span>'+teks+'</span>' : '');
    btn.title = judul;
    btn.setAttribute('aria-label', judul);
    btn.onclick = saatKlik;
    return btn;
};

/**
 * Pengganti confirm() bawaan browser -- memakai modal bergaya aplikasi
 * (resources/views/components/konfirmasi-hapus.blade.php, di-include di layout).
 *
 * Beda penting dari confirm(): ini TIDAK memblokir, jadi kode lanjutan harus
 * ditaruh di dalam callback, bukan setelah pemanggilan.
 *
 *   pakKonfirmasi('Yakin hapus?', function () { ... });
 *   pakKonfirmasi(pesan, callback, { judul: '...', labelSetuju: 'Ya, Simpan', gaya: 'btn-success' });
 *
 * Kalau modalnya tidak ada (mis. halaman tanpa layout), jatuh kembali ke confirm()
 * supaya aksinya tetap bisa jalan dan tidak diam-diam gagal.
 */
window.pakKonfirmasi = function (pesan, saatSetuju, opsi) {
    opsi = opsi || {};
    var modal = document.getElementById('modalKonfirmasi');
    var elPesan = document.getElementById('pesanKonfirmasi');
    var elJudul = document.getElementById('judulKonfirmasi');
    var btnSetuju = document.getElementById('btnKonfirmasiSetuju');

    if (!modal || !btnSetuju || typeof window.pakModalOpen !== 'function') {
        if (window.confirm(pesan)) saatSetuju();
        return;
    }

    elJudul.textContent = opsi.judul || 'Konfirmasi Hapus';
    elPesan.textContent = pesan;
    btnSetuju.textContent = opsi.labelSetuju || 'Ya, Hapus';
    btnSetuju.className = opsi.gaya || 'btn-danger';

    // Ganti node tombol utk membuang listener dari pemanggilan sebelumnya --
    // tanpa ini, satu klik bisa menjalankan aksi hapus milik baris-baris lama.
    var btnBaru = btnSetuju.cloneNode(true);
    btnSetuju.parentNode.replaceChild(btnBaru, btnSetuju);
    btnBaru.addEventListener('click', function () {
        window.pakModalClose('modalKonfirmasi');
        saatSetuju();
    });

    window.pakModalOpen('modalKonfirmasi');
};

/**
 * Popup info 1 arah -- beda dari pakKonfirmasi() (selalu 2 tombol, utk aksi yang perlu
 * disetujui/dibatalkan). Dipakai utk notifikasi murni, mis. "belum waktunya", tanpa ada
 * aksi lanjutan yang perlu callback.
 *
 *   pakInfo('Judul', 'Isi pesan.');
 */
window.pakInfo = function (judul, pesan) {
    var modal = document.getElementById('modalInfo');
    var elPesan = document.getElementById('pesanInfo');
    var elJudul = document.getElementById('judulInfo');

    if (!modal || typeof window.pakModalOpen !== 'function') {
        window.alert(judul + '\n\n' + pesan);
        return;
    }

    elJudul.textContent = judul;
    elPesan.textContent = pesan;
    window.pakModalOpen('modalInfo');
};


/* ---- Daftar persetujuan dikelompokkan per karyawan: satu nama = satu kartu dropdown ---- */
window.pakKelompokKaryawan = function (daftar) {
    var peta = {};
    daftar.forEach(function (c) {
        var g = peta[c.karyawan_nik] || (peta[c.karyawan_nik] = { nik: c.karyawan_nik, nama: c.karyawan_nama, teks: c.karyawan_nama + ' ' + c.karyawan_nik, item: [] });
        g.item.push(c);
        g.teks += ' ' + c.kpi_nama; // kotak "Cari" hanya membaca teks di level baris
    });
    return Object.values(peta);
};

/* barisItem(c) = pembuat elemen 1 KPI milik halaman; hasilnya dipakai sbg config.baris pakTabel. */
window.pakKartuKaryawan = function (barisItem) {
    var terbuka = new Set(); // tetap terbuka setelah daftar dimuat ulang

    return function (g) {
        var kartu = document.createElement('div');
        kartu.className = 'border border-slate-200 rounded-lg p-4 mb-3';
        kartu.innerHTML =
            '<button type="button" class="flex items-center gap-3 w-full text-left">' +
                '<span class="text-slate-400 transition-transform inline-block">&#9656;</span>' +
                '<span class="min-w-0 flex-1"><strong class="block text-slate-900"></strong><span class="block text-sm text-muted mt-0.5"></span></span>' +
            '</button>' +
            '<div class="mt-4 border-t border-slate-200 divide-y divide-slate-100"></div>';
        var tombol = kartu.firstChild, isi = kartu.lastChild;
        tombol.querySelector('strong').textContent = g.nama;
        tombol.querySelector('.text-muted').textContent = g.nik + ' \u00b7 ' + g.item.length + ' capaian menunggu';
        g.item.forEach(function (c) { isi.appendChild(barisItem(c)); });

        function atur(buka) {
            isi.classList.toggle('hidden', !buka);
            tombol.firstChild.style.transform = buka ? 'rotate(90deg)' : '';
            tombol.setAttribute('aria-expanded', buka ? 'true' : 'false');
        }
        atur(terbuka.has(g.nik));
        tombol.addEventListener('click', function () {
            var buka = isi.classList.contains('hidden');
            if (buka) { terbuka.add(g.nik); } else { terbuka.delete(g.nik); }
            atur(buka);
        });
        return kartu;
    };
};

/* Tombol buka file evidence -- satu tampilan utk semua halaman (karyawan, atasan, admin). */
window.pakTombolEvidence = function (files) {
    if (!files || !files.length) return '<div class="text-sm text-amber-700">Tidak ada file evidence</div>';
    return '<div class="flex flex-wrap items-center gap-2">' + files.map(function (nama, i) {
        var tipe = String(nama).split('.').pop().toUpperCase().replace(/[^A-Z0-9]/g, '');
        return '<a href="/storage/fileKpiIndividu/' + encodeURIComponent(nama) + '" target="_blank" rel="noopener" onclick="event.stopPropagation();" class="btn-primary btn-sm">' +
            'Lihat Evidence' + (files.length > 1 ? ' ' + (i + 1) : '') + ' (' + tipe + ')</a>';
    }).join('') + '</div>';
};

/* Sub-KPI ("a. ...", "b. ...") dikumpulkan jadi 1 kartu di bawah judul induknya. Tiap sub tetap KPI
   sendiri (bobot, evidence, status). Tanpa judul induk, urutan huruf yang menentukan kelompoknya. */
window.pakKelompokSubKpi = function (daftar) {
    var hasil = [];
    daftar.forEach(function(k){
        var cocok = /^\s*([a-h])\s*[.)]/i.exec(k.nama);
        var huruf = cocok ? cocok[1].toLowerCase() : null;
        var g = hasil[hasil.length - 1];
        var teks = Object.values(k).filter(function(v){ return typeof v === 'string'; }).join(' ');
        var rapikan = function(s){ return String(s || '').replace(/\s+/g, ' ').trim().replace(/[: ]+$/, ''); };
        // Judulnya sendiri tercatat sebagai KPI (baris sebelumnya): jadikan kepala kartu, bukan kartu terpisah.
        if(huruf && g && !g.huruf && k.induk && rapikan(g.anak[0].nama) === rapikan(k.induk)){
            g.kepala = g.anak.shift();
            g.huruf = huruf;
            g.induk = k.induk;
            g.anak.push(k);
            g.teks += ' ' + teks;
        } else if(huruf && g && g.huruf && g.sub === k.sub && (g.induk && k.induk ? g.induk === k.induk : huruf > g.huruf)){
            g.anak.push(k);
            g.huruf = huruf;
            g.induk = g.induk || k.induk;
            g.teks += ' ' + teks;
        } else {
            hasil.push({ sub: k.sub, huruf: huruf, induk: k.induk, anak: [k], teks: teks });
        }
    });
    return hasil;
};

/**
 * Daftar KPI jadi HTML dengan sub-KPI menjorok di bawah induknya. item(k) = HTML 1 KPI.
 * Induk berbobot 0 hanya jadi judul (judul(teks, kpiInduk|undefined)); yang berbobot tampil seperti KPI biasa.
 */
window.pakSubKpiHtml = function (daftar, item, judul, bungkus) {
    judul = judul || function (teks) { return '<div class="font-semibold text-slate-900 py-2 break-words">' + escapeHtml(teks) + '</div>'; };
    bungkus = bungkus || function (isi) { return isi; };
    return window.pakKelompokSubKpi(daftar).map(function (g) {
        if (!g.huruf) return item(g.anak[0]);
        var kepala = g.kepala && parseFloat(g.kepala.bobot) > 0 ? item(g.kepala) : judul(g.induk || 'Sub KPI', g.kepala);
        return bungkus(kepala + '<div class="sm:pl-8">' + g.anak.map(item).join('') + '</div>');
    }).join('');
};
