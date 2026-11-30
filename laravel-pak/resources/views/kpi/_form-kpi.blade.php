{{-- Isi form Tambah/Edit KPI, dipakai karyawan & admin. Urutan mengikuti formulir KPI Excel. --}}
@php
    $dropdown = [
        'tipe_kpi' => ['Tipe KPI', ['' => '-- Pilih Tipe KPI --', 'Teknis Unit Kerja' => 'Teknis Unit Kerja', 'Teknis Individu' => 'Teknis Individu', 'Kepemimpinan' => 'Kepemimpinan']],
        'polaritas' => ['Polaritas', ['Maximize' => 'Maximize — makin tinggi makin baik', 'Minimize' => 'Minimize — makin rendah makin baik']],
        'frekuensi' => ['Periode Penilaian', ['Quarterly' => 'Quarterly — Dinilai tiap kuartal (Q1-Q4)', 'Yearly' => 'Yearly — Dinilai 1x setahun (Q4 saja)', 'Semesteran' => 'Semesteran — Dinilai 2x setahun']],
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
            <div>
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
            <div>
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
