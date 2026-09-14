@extends('layouts.pdf')

@section('judul', 'Laporan Penilaian Gabungan (PAK)')
@section('sub', 'Periode '.$periode.($departemen ? ' — Departemen '.$departemen : ' — Semua Departemen'))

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
            <th class="center">Kategori</th>
        </tr>
    </thead>
    <tbody>
        @forelse($data as $i => $r)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $r['nik'] }}</td>
            <td>{{ $r['nama'] }}</td>
            <td>{{ $r['jabatan'] }}</td>
            <td>{{ $r['departemen'] }}</td>
            <td class="center">{{ $r['kpi_kontribusi'] !== null ? number_format($r['kpi_kontribusi'], 2) : '-' }}</td>
            <td class="center">{{ number_format($r['soft_kontribusi'], 2) }}</td>
            <td class="center">{{ number_format($r['hard_kontribusi'], 2) }}</td>
            <td class="center"><b>{{ $r['nilai_pak'] !== null ? number_format($r['nilai_pak'], 2) : 'Belum Final' }}</b></td>
            <td class="center">{{ $r['kategori']['huruf'] }} ({{ $r['kategori']['label'] }})</td>
        </tr>
        @empty
        <tr><td colspan="10" class="center">Tidak ada data karyawan.</td></tr>
        @endforelse
    </tbody>
</table>
@endsection
