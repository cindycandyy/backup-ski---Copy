@extends('layouts.app')

@section('title', 'Dashboard - PAK Laravel')

@section('content')
<div class="card">
    <div class="card-body">
        <h4>Selamat datang, {{ auth()->user()->nama }}</h4>
        <p class="text-muted">{{ auth()->user()->jabatan }} &mdash; {{ auth()->user()->departemen }}</p>
        <hr>
        <a href="{{ route('kpi.index') }}" class="btn btn-primary">Buka SKI Karyawan</a>
        @if(auth()->user()->hasRole('admin'))
            <a href="{{ route('ski.master-soal.index') }}" class="btn btn-outline-secondary">Master Soal SKI</a>
            <a href="{{ route('ski.standar.index') }}" class="btn btn-outline-secondary">Standar SKI</a>
            <a href="{{ route('ski.menilai.index') }}" class="btn btn-outline-secondary">Assignment Penilai SKI</a>
        @endif
    </div>
</div>
@endsection
