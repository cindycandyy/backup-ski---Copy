@extends('layouts.pdf')

@section('judul', 'Hasil Penilaian Hard Competency')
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
            <th class="center">Set</th>
            <th class="center">Total Nilai</th>
            <th class="center">Nilai KKJ</th>
            <th class="center">PAK (10%)</th>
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
            <td class="center">{{ $r['jml_set'] }}</td>
            <td class="center">{{ number_format($r['total_nilai'], 2) }}</td>
            <td class="center"><b>{{ number_format($r['nilai_kkj'], 2) }}</b></td>
            <td class="center">{{ number_format($r['pak'], 2) }}</td>
            <td class="center">{{ $r['kategori']['huruf'] }} ({{ $r['kategori']['label'] }})</td>
        </tr>
        @empty
        <tr><td colspan="10" class="center">Tidak ada data hasil ujian.</td></tr>
        @endforelse
    </tbody>
</table>
@endsection
