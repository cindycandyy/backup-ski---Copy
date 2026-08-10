@extends('layouts.pdf')

@section('judul', 'Status Penilaian Soft Competency')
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
            <th class="center">Jumlah Penilai</th>
            <th class="center">Sudah Menilai</th>
            <th>Status</th>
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
            <td class="center">{{ $r['jumlah_penilai'] }}</td>
            <td class="center">{{ $r['sudah_menilai'] }}</td>
            <td>{{ $r['status'] === 'siap' ? 'Siap dinilai' : 'Belum ada penilai' }}</td>
        </tr>
        @empty
        <tr><td colspan="8" class="center">Tidak ada pegawai pada filter ini.</td></tr>
        @endforelse
    </tbody>
</table>
@endsection
