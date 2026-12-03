@extends('layouts.app')

@section('title', 'Akun Santri Belum Terhubung')
@section('page_title', 'Profil Santri Belum Terhubung')

@section('content')
<div class="max-w-lg mx-auto bg-white rounded-2xl border border-slate-200 p-6 text-center space-y-3">
    <h3 class="text-lg font-bold text-slate-900">Halo, {{ $user->name }}</h3>
    <p class="text-sm text-slate-600">
        Akun Anda belum ditautkan ke data profil santri. Silakan hubungi <strong>Pengurus Santri</strong> agar akun ini dihubungkan ke NIS dan kartu barcode Anda.
    </p>
</div>
@endsection
