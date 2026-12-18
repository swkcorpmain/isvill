@extends('layouts.app')

@section('title', 'User Baru')
@section('page_title', 'User Baru')
@section('page_subtitle', 'Buat akun baru untuk role yang tersedia')

@section('content')
<section class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm">
        <h3 class="text-base font-bold text-slate-900">Buat User Baru</h3>
        <p class="mt-1 text-xs text-slate-500">Akun santri ditautkan langsung ke profil santri yang dipilih.</p>
        <form action="{{ route('website.users.store') }}" method="POST" class="mt-4 space-y-3">
            @csrf
            <div>
                <label for="user-name" class="block text-xs font-medium text-slate-600 mb-1">Nama lengkap</label>
                <input id="user-name" type="text" name="name" value="{{ old('name') }}" required maxlength="120"
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="user-email" class="block text-xs font-medium text-slate-600 mb-1">Email</label>
                <input id="user-email" type="email" name="email" value="{{ old('email') }}" required maxlength="120"
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="user-phone" class="block text-xs font-medium text-slate-600 mb-1">No. HP (opsional)</label>
                <input id="user-phone" type="text" name="phone" value="{{ old('phone') }}" maxlength="30"
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="user-role" class="block text-xs font-medium text-slate-600 mb-1">Role</label>
                <select id="user-role" name="role" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <option value="">-- Pilih Role --</option>
                    @foreach(\App\Models\User::ROLES as $role => $label)
                        <option value="{{ $role }}" @selected(old('role') === $role)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div id="santri-profile-field" class="{{ old('role') === \App\Models\User::ROLE_SANTRI ? '' : 'hidden' }}">
                <label for="santri-profile-id" class="block text-xs font-medium text-slate-600 mb-1">Profil Santri</label>
                <select id="santri-profile-id" name="santri_profile_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <option value="">-- Pilih Profil Santri --</option>
                    @foreach($unlinkedSantriProfiles as $profile)
                        <option value="{{ $profile->id }}" @selected(old('santri_profile_id') == $profile->id)>
                            {{ $profile->full_name }} ({{ $profile->nis }})
                        </option>
                    @endforeach
                </select>
                @if($unlinkedSantriProfiles->isEmpty())
                    <p class="mt-1 text-[11px] text-amber-700">Tidak ada profil santri aktif yang belum memiliki akun.</p>
                @endif
            </div>
            <div>
                <label for="user-password" class="block text-xs font-medium text-slate-600 mb-1">Kata sandi (minimal 8 karakter)</label>
                <input id="user-password" type="password" name="password" required minlength="8" autocomplete="new-password"
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="user-password-confirmation" class="block text-xs font-medium text-slate-600 mb-1">Konfirmasi kata sandi</label>
                <input id="user-password-confirmation" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="w-full rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">
                Buat Akun
            </button>
        </form>
    </div>

    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm">
        <h3 class="text-base font-bold text-slate-900 mb-4">Akun Terbaru</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2 pr-3">Nama / Email</th>
                        <th class="py-2 pr-3">Role</th>
                        <th class="py-2">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($users as $account)
                        <tr>
                            <td class="py-2.5 pr-3">
                                <div class="font-semibold text-slate-900">{{ $account->name }}</div>
                                <div class="text-xs text-slate-500">{{ $account->email }}</div>
                            </td>
                            <td class="py-2.5 pr-3 text-xs">{{ $account->rolesLabel() }}</td>
                            <td class="py-2.5">
                                <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $account->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $account->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="py-5 text-center text-xs text-slate-400">Belum ada akun.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
    (function () {
        const roleSelect = document.getElementById('user-role');
        const profileField = document.getElementById('santri-profile-field');
        const profileSelect = document.getElementById('santri-profile-id');

        function toggleSantriProfile() {
            const isSantri = roleSelect.value === @json(\App\Models\User::ROLE_SANTRI);
            profileField.classList.toggle('hidden', !isSantri);
            profileSelect.required = isSantri;
        }

        roleSelect.addEventListener('change', toggleSantriProfile);
        toggleSantriProfile();
    })();
</script>
@endpush
