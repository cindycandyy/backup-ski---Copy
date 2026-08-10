@extends('layouts.pdf')

@section('judul', 'Hasil Penilaian KPI SoftComp')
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
            <th class="center">Q1</th>
            <th class="center">Q2</th>
            <th class="center">Q3</th>
            <th class="center">Q4</th>
            <th class="center">Rata-rata</th>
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
            <td class="center">{{ number_format($r['q1'], 2) }}</td>
            <td class="center">{{ number_format($r['q2'], 2) }}</td>
            <td class="center">{{ number_format($r['q3'], 2) }}</td>
            <td class="center">{{ number_format($r['q4'], 2) }}</td>
            <td class="center"><b>{{ number_format($r['rata2'], 2) }}</b></td>
        </tr>
        @empty
        <tr><td colspan="10" class="center">Tidak ada data hasil penilaian.</td></tr>
        @endforelse
    </tbody>
</table>
@endsection
