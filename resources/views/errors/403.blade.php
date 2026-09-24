@extends('layouts.app')

@section('title', 'Akses Ditolak - PAK Laravel')

@section('content')
@include('errors._konten', [
    'kode' => '403',
    'ikon' => 'Lock',
    'kelasIkon' => 'bg-rose-50 text-rose-500',
    'kelasLabel' => 'text-rose-500',
    'judul' => 'Akses ditolak',
    'pesan' => 'Anda tidak memiliki akses ke halaman ini.',
])
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-ikon]').forEach(function (el) {
        var node = LucideIcons[el.getAttribute('data-ikon')];
        if (!node) return;
        el.innerHTML = pakIcon(node, 28);
    });
});
</script>
@endsection
