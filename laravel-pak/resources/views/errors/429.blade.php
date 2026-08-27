@extends('layouts.app')

@section('title', 'Terlalu Banyak Permintaan - PAK Laravel')

@section('content')
@include('errors._konten', [
    'kode' => '429',
    'ikon' => 'Clock',
    'kelasIkon' => 'bg-amber-50 text-amber-600',
    'kelasLabel' => 'text-amber-600',
    'judul' => 'Terlalu banyak permintaan',
    'pesan' => 'Anda melakukan aksi ini terlalu cepat berulang kali. Tunggu sebentar lalu coba lagi.',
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
