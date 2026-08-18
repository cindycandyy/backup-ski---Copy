@extends('layouts.pdf')

@section('judul', 'Hasil Penilaian Soft Competency (KKJ)')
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
            <th class="center">Rata-rata</th>
            <th class="center">Nilai KKJ</th>
            <th class="center">PAK 20%</th>
            <th class="center">Grade</th>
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
            <td class="center">{{ number_format($r['rata_total'], 2) }}</td>
            <td class="center"><b>{{ number_format($r['nilai_kkj'], 2) }}</b></td>
            <td class="center">{{ number_format($r['pak_20'], 2) }}</td>
            <td class="center">{{ $r['grade'] }}</td>
        </tr>
        @empty
        <tr><td colspan="9" class="center">Tidak ada data hasil penilaian.</td></tr>
        @endforelse
    </tbody>
</table>
@endsection
