@extends('layouts.pdf')

@section('judul', 'Standar KKJ Soft Competency')
@section('sub', $departemen ? 'Departemen '.$departemen : 'Semua Departemen')

@section('tabel')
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
        @forelse($data as $i => $r)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $r['departemen'] }}</td>
            <td>{{ $r['jabatan'] }}</td>
            <td>{{ $r['tipe'] }}</td>
            <td>{{ $r['kompetensi'] }}</td>
            <td class="center"><b>{{ $r['std'] }}</b></td>
        </tr>
        @empty
        <tr><td colspan="6" class="center">Belum ada standar KKJ yang tersimpan.</td></tr>
        @endforelse
    </tbody>
</table>
@endsection
