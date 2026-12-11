import './bootstrap';
import Alpine from 'alpinejs';
import { createElement as createIcon, Eye, Pencil, Upload, Trash2, FileText, SquarePen, Check, X, Bell, Search, ChevronLeft, ChevronRight, CircleCheck, ChartColumn, ChartLine, FilePen, Database, Trophy, ShieldCheck, Clock, Users, Calendar, ArrowRight, ArrowUpRight, User, Lock, LogOut, HelpCircle, UserCog, Handshake, RotateCcw, Settings, ClipboardList, PenLine, Timer, LayoutDashboard, Menu, KeyRound } from 'lucide';
import flatpickr from 'flatpickr';
import { Indonesian } from 'flatpickr/dist/l10n/id.js';

window.Alpine = Alpine;

/**
 * Ikon inline (Lucide) untuk tombol kolom Aksi -- dipakai lewat window.pakIcon(NamaIkon)
 * di renderBaris()/loadX() dst, mis. btn.innerHTML = pakIcon(Eye) + ' Lihat Detail'.
 * window.LucideIcons dipakai supaya nama ikon bisa dirujuk dari <script> halaman
 * tanpa perlu import ES module di tiap file Blade.
 */
window.LucideIcons = { Eye, Pencil, Upload, Trash2, FileText, SquarePen, Check, X, Bell, Search, ChevronLeft, ChevronRight, CircleCheck, ChartColumn, ChartLine, FilePen, Database, Trophy, ShieldCheck, Clock, Users, Calendar, ArrowRight, ArrowUpRight, User, Lock, LogOut, HelpCircle, UserCog, Handshake, RotateCcw, Settings, ClipboardList, PenLine, Timer, LayoutDashboard, Menu, KeyRound };

window.pakIcon = function (iconNode, ukuran) {
    var px = ukuran || 16;
    return createIcon(iconNode, { width: px, height: px, class: 'inline-block shrink-0' }).outerHTML;
};

/**
 * Komponen dropdown custom -- menggantikan tampilan panel <option> native (yang
 * tidak bisa di-style CSS sama sekali di semua browser) dengan panel Tailwind biasa.
 * Pola "progressive enhancement": <select> asli TETAP ADA di DOM (disembunyikan via
 * .sr-only) sebagai satu-satunya sumber kebenaran nilai/opsi -- semua kode JS existing
 * yang membaca document.getElementById(id).value, atau mengisi opsi via appendChild
 * (mis. muatOpsiPenilai()), tetap bekerja tanpa perubahan sama sekali.
 */
Alpine.data('pakDropdown', function (selectId, placeholder) {
    return {
        selectId: selectId,
        placeholder: placeholder || '-- Pilih --',
        open: false,
        value: '',
        label: '',
        options: [],
        cari: '',
        init() {
            this.baca();
            this.$el.setAttribute('data-pak-dropdown', selectId);
        },
        baca() {
            var select = document.getElementById(this.selectId);
            if (!select) return;
            this.options = Array.from(select.options).map(function (o) {
                return { value: o.value, text: o.textContent };
            });
            this.value = select.value;
            var selected = select.options[select.selectedIndex];
            this.label = (selected && selected.value !== '') ? selected.textContent : '';
        },
        // Filter opsi berdasarkan teks yang ditampilkan (nama duluan di sebagian besar
        // halaman) -- supaya daftar panjang (mis. 233 karyawan) tidak harus discroll manual.
        get opsiTersaring() {
            var q = this.cari.trim().toLowerCase();
            if (!q) return this.options;
            return this.options.filter(function (o) {
                return o.text.toLowerCase().indexOf(q) !== -1;
            });
        },
        toggle() {
            this.open = !this.open;
            if (this.open) {
                this.cari = '';
                this.$nextTick(() => {
                    var input = this.$el.querySelector('[data-pak-dropdown-cari]');
                    if (input) input.focus();
                });
            }
        },
        pilih(value) {
            var select = document.getElementById(this.selectId);
            if (!select) return;
            select.value = value;
            select.dispatchEvent(new Event('change'));
            this.baca();
            this.open = false;
        },
    };
});

/**
 * Store tab halaman Data Pegawai & Jabatan. Dipakai store (bukan x-data lokal)
 * karena tombol "+ Tambah" ada di @section('page-actions') -- di luar card-body,
 * jadi kedua tempat itu tidak bisa berbagi satu x-data.
 */
Alpine.store('tabPegawai', { aktif: 'pegawai' });

/** Store tab halaman Soal & Kategori Soft Competency -- alasan sama seperti tabPegawai. */
Alpine.store('tabSoftComp', { aktif: 'soal' });

/** Store tab halaman Soal & Set Soal Hard Competency -- alasan sama seperti tabPegawai. */
Alpine.store('tabHardComp', { aktif: 'soal' });

Alpine.start();

/**
 * Helper global pengganti new bootstrap.Modal(el).show()/.hide() (Bootstrap JS
 * sudah dilepas -- modal sekarang dikendalikan Alpine x-data="{ open: false }" x-show="open").
 * Dipanggil dari onclick inline & callback fetch sukses di berbagai halaman, tanpa
 * perlu mengubah logic bisnis yang sudah ada di masing-masing view.
 */
window.pakModalOpen = function (id) {
    var el = document.getElementById(id);
    if (!el) return;
    Alpine.$data(el).open = true;
};

window.pakModalClose = function (id) {
    var el = document.getElementById(id);
    if (!el) return;
    Alpine.$data(el).open = false;
};

/**
 * Dipanggil setelah kode existing men-set select.value atau select.options secara
 * programatik (mis. bukaIsiKpi() mengisi value edit, muatOpsiPenilai() mengisi ulang
 * opsi via appendChild) -- supaya tampilan dropdown custom ikut sinkron.
 */
window.pakDropdownSync = function (selectId) {
    var el = document.querySelector('[data-pak-dropdown="' + selectId + '"]');
    if (!el) return;
    Alpine.$data(el).baca();
};

/**
 * Ganti kalender bawaan browser (input type="date", format mm/dd/yyyy & tampilan tak bisa
 * di-style) dengan flatpickr -- format tanggal Indonesia (dd-mm-yyyy) & gaya visual sama
 * dgn dropdown custom aplikasi (lihat .flatpickr-calendar di app.css). Panggil sekali per
 * elemen setelah render, mis. window.pakTanggal('#jadwal_atasan1_mulai').
 */
window.pakTanggal = function (selector) {
    document.querySelectorAll(selector).forEach(function (el) {
        if (el._flatpickr) return;
        flatpickr(el, { locale: Indonesian, dateFormat: 'Y-m-d', altInput: true, altFormat: 'd-m-Y' });
    });
};

/**
 * Sumber tunggal definisi warna grafik batang sebaran kategori A-D (keluarga hijau/teal,
 * A paling gelap -> D paling terang) untuk panel justifikasi dan kartu Sebaran Kategori.
 */
window.PAK_WARNA_GRAFIK_KATEGORI = {
    batang: {
        A: 'bg-teal-800',
        B: 'bg-emerald-600',
        C: 'bg-emerald-400',
        D: 'bg-emerald-300',
    },
    sebelum: 'bg-slate-300',
    legendSesudah: 'bg-linear-to-r from-teal-800 via-emerald-500 to-emerald-300',
};

window.pakWarnaBatangKategori = function (huruf) {
    return window.PAK_WARNA_GRAFIK_KATEGORI.batang[huruf] || 'bg-teal-600';
};

window.pakLegendGrafikKategoriHtml = function () {
    var w = window.PAK_WARNA_GRAFIK_KATEGORI;
    return '<div class="flex items-center justify-end gap-4 mt-2.5 text-xs text-slate-500">' +
        '<span class="inline-flex items-center gap-1.5"><span class="inline-block w-2.5 h-2.5 rounded-xs ' + w.sebelum + '"></span>Sebelum</span>' +
        '<span class="inline-flex items-center gap-1.5"><span class="inline-block w-4 h-2.5 rounded-xs ' + w.legendSesudah + '"></span>Sesudah</span>' +
    '</div>';
};

