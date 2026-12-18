@extends('layouts.app')

@section('title', 'Role')
@section('page_title', 'Role')
@section('page_subtitle', 'Daftar role dan akses utama yang tersedia di aplikasi')

@section('content')
<section class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm">
    <div class="mb-5">
        <h3 class="text-base font-bold text-slate-900">Role Pengguna</h3>
        <p class="mt-1 text-xs text-slate-500">Daftar berikut bersifat informasi. Role dan hak aksesnya ditentukan oleh aplikasi.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach($roles as $role => $label)
            <article class="rounded-xl border border-slate-200 p-4">
                <div class="flex items-start justify-between gap-3">
                    <h4 class="font-semibold text-slate-900">{{ $label }}</h4>
                    <span class="shrink-0 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-medium text-emerald-800">
                        {{ $role }}
                    </span>
                </div>
                <p class="mt-2 text-sm text-slate-600">{{ $roleDescriptions[$role] }}</p>
            </article>
        @endforeach
    </div>
</section>
@endsection
