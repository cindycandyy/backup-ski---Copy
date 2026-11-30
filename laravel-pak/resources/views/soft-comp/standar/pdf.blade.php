@extends('layouts.pdf')

@section('judul', 'Standar Soft Comp')
@section('sub', $departemen ? 'Departemen '.$departemen : 'Semua Departemen')

@section('tabel')
{{-- Dipecah per 100 baris: 1 tabel panjang membuat dompdf boros memori. --}}
@forelse(collect($data)->values()->chunk(100) as $baris)
<table>
    <thead>
        <tr>
            <th>No</th>
            <th>Departemen</th>
            <th>Jabatan</th>
            <th>Kategori</th>
            <th>Kompetensi</th>
            <th class="center">Std</th>
        </tr>
    </thead>
    <tbody>
        @foreach($baris as $i => $r)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $r['departemen'] }}</td>
            <td>{{ $r['jabatan'] }}</td>
            <td>{{ $r['tipe'] }}</td>
            <td>{{ $r['kompetensi'] }}</td>
            <td class="center"><b>{{ $r['std'] }}</b></td>
        </tr>
        @endforeach
    </tbody>
</table>
@empty
<p>Belum ada standar Soft Comp yang tersimpan.</p>
@endforelse
@endsection
