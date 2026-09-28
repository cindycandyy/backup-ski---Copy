@extends('layouts.app')

@section('title', 'Status Pengisian KPI - PAK Laravel')

@section('page-title', 'Status Pengisian KPI')
@section('page-subtitle', 'Rekap karyawan yang sudah dan belum input KPI, per departemen.')
@section('page-actions')
    <a href="{{ route('laporan.kpi.index') }}" class="btn-secondary btn-sm">Kembali ke Laporan KPI</a>
@endsection

@section('content')
<div class="card mb-6">
    <div class="card-body">
        <form method="GET" class="flex flex-wrap items-end gap-3 mb-5 pb-5 border-b border-slate-100">
            <div>
                <label class="form-label">Periode</label>
                <select name="periode" class="form-select w-28" onchange="this.form.submit()">
                    @foreach($opsiPeriode as $p)
                        <option value="{{ $p }}" @selected($p === $periodeAktif)>{{ $p }}</option>
                    @endforeach
                </select>
            </div>
            <a href="{{ route('laporan.kpi.status-pengisian.export.excel', ['periode' => $periodeAktif]) }}" class="btn-outline-success">Export Excel</a>
        </form>

        @foreach($data as $grup)
            <div class="mb-6">
                <div class="flex items-center justify-between mb-2">
                    <h3 class="font-semibold text-slate-800">{{ $grup['departemen'] }}</h3>
                    <div class="text-sm text-slate-500">
                        Sudah input: <span class="font-semibold text-emerald-600">{{ $grup['sudah_isi'] }}</span>
                        &middot; Belum input: <span class="font-semibold text-rose-600">{{ $grup['belum_isi'] }}</span>
                    </div>
                </div>
                <div class="overflow-x-auto">
                <table class="table-modern">
                    <thead><tr><th>NIK</th><th>Nama</th><th>Jabatan</th><th>Status KPI</th></tr></thead>
                    <tbody>
                        @foreach($grup['karyawan'] as $k)
                            <tr>
                                <td>{{ $k['nik'] }}</td>
                                <td>{{ $k['nama'] }}</td>
                                <td>{{ $k['jabatan'] }}</td>
                                <td>
                                    @if($k['sudah_isi'])
                                        <span class="badge-success">Sudah Input</span>
                                    @else
                                        <span class="badge-danger">Belum Input</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
