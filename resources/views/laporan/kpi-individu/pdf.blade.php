@extends('layouts.pdf')

@section('judul', 'Laporan KPI Individu')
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
            <th class="center">Total Bobot</th>
            <th class="center">Total Pencapaian</th>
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
            <td class="center">{{ number_format($r['total_bobot'], 2) }}%</td>
            <td class="center"><b>{{ number_format($r['total_pencapaian'], 2) }}%</b></td>
        </tr>
        @empty
        <tr><td colspan="7" class="center">Tidak ada data KPI Individu.</td></tr>
        @endforelse
    </tbody>
</table>
@endsection
