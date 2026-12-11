@extends('layouts.pdf')

@section('judul', 'Laporan Penilaian Gabungan (PAK)')
@section('sub', 'Periode '.$periode.($departemen ? ' — '.(str_starts_with($departemen, 'Departemen') ? '' : 'Departemen ').$departemen : ' — Semua Departemen'))

@section('tabel')
<table>
    <thead>
        <tr>
            <th>No</th>
            <th>NIK</th>
            <th>Nama</th>
            <th>Jabatan</th>
            <th>Departemen</th>
            <th class="center">KPI (70%)</th>
            <th class="center">Soft Comp (20%)</th>
            <th class="center">Hard Comp (10%)</th>
            <th class="center">Nilai PAK</th>
            <th class="center">Penyesuaian</th>
            <th class="center">Nilai Akhir</th>
            <th>Justifikasi</th>
            <th class="center">Kategori</th>
        </tr>
    </thead>
    <tbody>
        @forelse($data as $i => $r)
        @php
            $peny = (float) ($r['penyesuaian'] ?? 0);
            $nilaiAkhir = array_key_exists('nilai_akhir', $r) ? $r['nilai_akhir'] : $r['nilai_pak'];
            $kategoriAkhir = $r['kategori_akhir'] ?? $r['kategori'];
        @endphp
        <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $r['nik'] }}</td>
            <td>{{ $r['nama'] }}</td>
            <td>{{ $r['jabatan'] }}</td>
            <td>{{ $r['departemen'] }}</td>
            <td class="center">{{ $r['kpi_kontribusi'] !== null ? number_format($r['kpi_kontribusi'], 2) : '-' }}</td>
            <td class="center">{{ number_format($r['soft_kontribusi'], 2) }}</td>
            <td class="center">{{ number_format($r['hard_kontribusi'], 2) }}</td>
            <td class="center">{{ $r['nilai_pak'] !== null ? number_format($r['nilai_pak'], 2) : 'Belum Final' }}</td>
            <td class="center">{{ $r['nilai_pak'] === null ? '-' : ($peny > 0 ? '+'.number_format($peny, 2) : number_format($peny, 2)) }}</td>
            <td class="center"><b>{{ $nilaiAkhir !== null ? number_format($nilaiAkhir, 2) : 'Belum Final' }}</b></td>
            <td>{{ $r['justifikasi'] ?? '-' }}</td>
            <td class="center">{{ $kategoriAkhir['huruf'] }} ({{ $kategoriAkhir['label'] }})</td>
        </tr>
        @empty
        <tr><td colspan="13" class="center">Tidak ada data karyawan.</td></tr>
        @endforelse
    </tbody>
</table>
@endsection
