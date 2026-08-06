<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Hasil Penilaian KPI SoftComp {{ $periode }}</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; color: #1e293b; }
        h1 { font-size: 16px; margin-bottom: 2px; }
        p.sub { margin-top: 0; color: #475569; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background-color: #1e293b; color: #fff; }
        tr:nth-child(even) { background-color: #f8fafc; }
        td.center, th.center { text-align: center; }
    </style>
</head>
<body>
    <h1>Hasil Penilaian KPI SoftComp</h1>
    <p class="sub">Periode {{ $periode }}{{ $departemen ? ' — Departemen '.$departemen : ' — Semua Departemen' }}</p>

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
</body>
</html>
