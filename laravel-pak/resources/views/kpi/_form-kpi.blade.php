{{-- Isi form Tambah/Edit KPI, dipakai karyawan & admin. Urutan mengikuti formulir KPI Excel. --}}
@php
    $hanyaQ4 = (int) \App\Models\Setting::get('periode_aktif', (string) now()->year) <= config('app.tahun_hanya_q4');
    $dropdown = [
        'tipe_kpi' => ['Tipe KPI', ['' => '-- Pilih Tipe KPI --', 'Teknis Unit Kerja' => 'Teknis Unit Kerja', 'Teknis Individu' => 'Teknis Individu', 'Kepemimpinan' => 'Kepemimpinan']],
        'polaritas' => ['Polaritas', ['Maximize' => 'Maximize — makin tinggi makin baik', 'Minimize' => 'Minimize — makin rendah makin baik']],
        'frekuensi' => ['Periode Penilaian', [
            'Quarterly' => $hanyaQ4 ? 'Quarterly — Dinilai di TW 4' : 'Quarterly — Dinilai tiap triwulan (TW 1-4)',
            'Yearly' => 'Yearly — Tahunan (dinilai 1x setahun)',
            'Semesteran' => $hanyaQ4 ? 'Semesteran — Dinilai di TW 4' : 'Semesteran — Dinilai 2x setahun',
        ]],
        'tipe_validitas' => ['Tipe Validitas', ['' => '-- Pilih Tipe Validitas --', 'ACTIVITY' => 'ACTIVITY — dinilai dari aktivitas yang dilakukan', 'DOKUMEN' => 'DOKUMEN — dinilai dari dokumen bukti pendukung', 'KEDUANYA' => 'KEDUANYA — dinilai dari aktivitas dan dokumen']],
    ];
    $urutan = ['nama', 'tipe_kpi', 'definisi', 'tujuan_kpi', 'formula_penilaian', 'kriteria_penilaian', 'kriteria_skor', 'satuan', 'bobot', 'polaritas', 'frekuensi', 'data_konsolidasi', 'data_producer', 'target', 'tipe_validitas'];
    $teks = [
        'nama' => ['Nama KPI', 'Contoh: Peningkatan Kualitas Layanan Unit Kerja'],
        'satuan' => ['Satuan', 'mis. %, kali, Rp Milyar'],
        'data_konsolidasi' => ['Data Konsolidasi', 'mis. Nilai Akhir'],
        'data_producer' => ['Data Producer', 'mis. Dep. Administrasi Keuangan'],
        'target' => ['Target', 'mis. 95%'],
    ];
    $area = [
        'definisi' => ['Definisi', 'Jelaskan secara singkat apa yang diukur oleh KPI ini'],
        'tujuan_kpi' => ['Tujuan KPI', 'Hasil apa yang ingin dicapai dengan KPI ini'],
        'formula_penilaian' => ['Formulasi', 'Cara menghitung capaian'],
        'kriteria_penilaian' => ['Kriteria Penilaian', 'Syarat capaian dianggap berhasil/selesai'],
    ];
    $saran = [
        'satuan' => ['%', 'kali', 'poin', 'Kejadian', 'Rp Milyar', 'Rp Juta/ton'],
        'data_konsolidasi' => ['Nilai Akhir', 'Nilai Rata-Rata Akhir'],
    ];
@endphp
<input type="hidden" id="kpi_id" name="id" value="">
<div class="space-y-4">
    @foreach ($urutan as $f)
        @if (isset($teks[$f]))
            <div @if ($f === 'target') data-tanpa-sub @endif>
                <label class="form-label">{{ $teks[$f][0] }}</label>
                <input class="form-input" id="f_{{ $f }}" name="{{ $f }}" type="text" placeholder="{{ $teks[$f][1] }}" @isset($saran[$f]) list="saran_{{ $f }}" @endisset>
                @isset($saran[$f])
                    <datalist id="saran_{{ $f }}">
                        @foreach ($saran[$f] as $s)
                            <option value="{{ $s }}"></option>
                        @endforeach
                    </datalist>
                @endisset
            </div>
            @if ($f === 'nama')
                <div id="bagianSubKpi">
                    <div id="daftarSubKpi" class="space-y-2 mb-2"></div>
                    <button type="button" class="btn-secondary btn-sm" id="tombolTambahSub" onclick="tambahSubKpi();">+ Tambah sub KPI</button>
                    <p class="text-xs text-slate-500 mt-1">Opsional. Isi kalau KPI ini punya sub (a, b, c, …). Target dan bobot diisi per sub.</p>
                </div>
            @endif
        @elseif (isset($area[$f]))
            <div>
                <label class="form-label">{{ $area[$f][0] }}</label>
                <textarea class="form-input" id="f_{{ $f }}" name="{{ $f }}" rows="2" placeholder="{{ $area[$f][1] }}"></textarea>
            </div>
        @elseif (isset($dropdown[$f]))
            <div class="relative" x-data="pakDropdown('f_{{ $f }}', '{{ $dropdown[$f][1][''] ?? '' }}')" @click.outside="open = false">
                <label class="form-label">{{ $dropdown[$f][0] }}</label>
                <select class="sr-only" id="f_{{ $f }}" name="{{ $f }}" required>
                    @foreach ($dropdown[$f][1] as $nilai => $label)
                        <option value="{{ $nilai }}">{{ $label }}</option>
                    @endforeach
                </select>
                <button type="button" class="form-select flex items-center justify-between" @click="toggle()">
                    <span :class="{ 'form-select-placeholder': !label }" x-text="label || placeholder"></span>
                </button>
                <ul class="dropdown-panel" x-show="open" x-transition x-cloak>
                    <template x-for="opt in options" :key="opt.value">
                        <li class="dropdown-option" :class="{ active: opt.value === value }" @click="pilih(opt.value)" x-text="opt.text"></li>
                    </template>
                </ul>
            </div>
        @elseif ($f === 'bobot')
            <div data-tanpa-sub>
                <label class="form-label">Bobot (%)</label>
                <input class="form-input" id="f_bobot" name="bobot" type="number" min="0" max="100" step="0.01" placeholder="Contoh: 25" required>
            </div>
        @else
            <div>
                <label class="form-label">Kriteria Penilaian per Skor</label>
                <p class="text-xs text-slate-500 mb-2">Rentang capaian untuk tiap skor 4-1. Ditampilkan sbg acuan saat atasan menilai.</p>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                    @foreach ([4, 3, 2, 1] as $skor)
                        <div>
                            <label class="text-xs text-slate-500">Skor {{ $skor }}</label>
                            <input class="form-input" id="f_kriteria_skor_{{ $skor }}" name="kriteria_skor_{{ $skor }}" type="text">
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    @endforeach
</div>
<script>
// Sub KPI (a, b, c, ...) hanya untuk KPI baru; halaman memanggil siapkanSubKpi() tiap form dibuka.
function siapkanSubKpi(sedangEdit){
    document.getElementById('daftarSubKpi').innerHTML = '';
    document.getElementById('bagianSubKpi').classList.toggle('hidden', sedangEdit);
    aturSubKpi();
}

function tambahSubKpi(){
    var baris = document.createElement('div');
    baris.className = 'space-y-2 rounded-lg border border-slate-200 p-2';
    baris.innerHTML = '<div class="flex items-center gap-2">'
        +   '<span class="huruf-sub w-5 shrink-0 font-semibold text-slate-600"></span>'
        +   '<input class="form-input flex-1 min-w-0" data-kolom="nama" type="text" maxlength="250" placeholder="Nama sub KPI">'
        +   '<button type="button" class="btn-close shrink-0" aria-label="Hapus sub KPI"></button>'
        + '</div>'
        + '<div class="flex gap-2 px-7">'
        +   '<input class="form-input flex-1 min-w-0" data-kolom="target" type="text" maxlength="255" placeholder="Target">'
        +   '<input class="form-input !w-28" data-kolom="bobot" type="number" min="0" max="100" step="0.01" placeholder="Bobot %">'
        + '</div>';
    baris.querySelector('button').onclick = function(){ baris.remove(); aturSubKpi(); };
    document.getElementById('daftarSubKpi').appendChild(baris);
    aturSubKpi();
    baris.querySelector('input').focus();
}

// Huruf & nama field diurutkan ulang tiap tambah/hapus; bobot & target utama disembunyikan selama ada sub.
function aturSubKpi(){
    var baris = document.getElementById('daftarSubKpi').children;
    Array.prototype.forEach.call(baris, function(b, i){
        var huruf = String.fromCharCode(97 + i);
        b.querySelector('.huruf-sub').textContent = huruf + '.';
        b.querySelectorAll('input').forEach(function(el){
            el.name = 'sub_kpi[' + i + '][' + el.dataset.kolom + ']';
            el.setAttribute('aria-label', el.placeholder + ' ' + huruf);
        });
    });
    document.querySelectorAll('#formIsiKpi [data-tanpa-sub]').forEach(function(w){
        w.classList.toggle('hidden', baris.length > 0);
        w.querySelector('input').disabled = baris.length > 0;
    });
    document.getElementById('tombolTambahSub').classList.toggle('hidden', baris.length >= 8);
}
</script>
