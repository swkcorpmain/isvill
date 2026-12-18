@extends('layouts.app')

@section('title', 'User Role')
@section('page_title', 'User Role')
@section('page_subtitle', 'Berikan satu atau beberapa role kepada user selain Santri')

@section('content')
<section class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm">
    <div class="mb-5">
        <h3 class="text-base font-bold text-slate-900">Delegasi Role User</h3>
        <p class="mt-1 text-xs text-slate-500">
            Pilih satu atau beberapa role untuk setiap user. Akun Santri dan akun yang terhubung ke profil santri tidak dapat diubah dari halaman ini.
        </p>
    </div>

    <div class="space-y-4">
        @forelse($users as $account)
            <form action="{{ route('website.users.roles.update', $account) }}" method="POST" class="rounded-xl border border-slate-200 p-4">
                @csrf
                @method('PUT')
                <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div class="min-w-0 lg:w-1/3">
                        <div class="font-semibold text-slate-900">{{ $account->name }}</div>
                        <div class="text-xs text-slate-500">{{ $account->email }}</div>
                        <div class="mt-1 text-xs text-emerald-700">Role saat ini: {{ $account->rolesLabel() }}</div>
                    </div>

                    <div class="grid flex-1 grid-cols-1 gap-2 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach($assignableRoles as $role => $label)
                            <label class="flex items-start gap-2 rounded-lg bg-slate-50 p-2.5 text-xs text-slate-700">
                                <input type="checkbox" name="roles[]" value="{{ $role }}"
                                    @checked(in_array($role, $account->roleKeys(), true))
                                    class="mt-0.5 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600">
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>

                    <button type="submit" class="shrink-0 rounded-lg bg-emerald-700 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-800">
                        Simpan Role
                    </button>
                </div>
            </form>
        @empty
            <p class="rounded-xl border border-slate-200 px-4 py-8 text-center text-sm text-slate-500">
                Belum ada user non-Santri yang dapat dikelola.
            </p>
        @endforelse
    </div>
</section>
@endsection
