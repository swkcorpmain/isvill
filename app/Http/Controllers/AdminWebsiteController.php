<?php

namespace App\Http\Controllers;

use App\Models\CooperativeSetting;
use App\Models\SantriProfile;
use App\Models\TransactionChannelFee;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminWebsiteController extends Controller
{
    public function dashboard(): View
    {
        return view('website.dashboard', [
            'setting' => CooperativeSetting::current(),
            'channelFees' => TransactionChannelFee::query()
                ->orderBy('category')
                ->orderBy('channel_name')
                ->get(),
        ]);
    }

    public function users(): View
    {
        return view('website.users', [
            'users' => User::query()->latest()->limit(30)->get(),
            'unlinkedSantriProfiles' => SantriProfile::query()
                ->whereNull('user_id')
                ->where('is_active', true)
                ->orderBy('full_name')
                ->get(),
        ]);
    }

    public function roles(): View
    {
        return view('website.roles', [
            'roles' => User::ROLES,
            'roleDescriptions' => User::ROLE_DESCRIPTIONS,
        ]);
    }

    public function userRoles(): View
    {
        $assignableRoles = array_diff_key(User::ROLES, [User::ROLE_SANTRI => true]);
        $users = User::query()
            ->where('role', '!=', User::ROLE_SANTRI)
            ->whereDoesntHave('santriProfile')
            ->latest()
            ->limit(100)
            ->get();

        return view('website.user-roles', [
            'users' => $users,
            'assignableRoles' => $assignableRoles,
        ]);
    }

    public function updateUserRoles(Request $request, User $user): RedirectResponse
    {
        abort_if(
            $user->role === User::ROLE_SANTRI || $user->santriProfile()->exists(),
            403,
            'Role Santri tidak dapat diubah dari menu User Role.'
        );

        $assignableRoleKeys = array_keys(array_diff_key(User::ROLES, [User::ROLE_SANTRI => true]));
        $data = $request->validate([
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['required', 'string', 'distinct', Rule::in($assignableRoleKeys)],
        ]);

        if ($user->is($request->user()) && ! in_array(User::ROLE_ADMIN_WEBSITE, $data['roles'], true)) {
            throw ValidationException::withMessages([
                'roles' => 'Akun yang sedang digunakan harus tetap memiliki role Admin Website.',
            ]);
        }

        DB::transaction(fn () => $user->assignRoles($data['roles']));

        return back()->with('success', "Role untuk {$user->name} berhasil diperbarui.");
    }

    public function updateFees(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'platform_fee_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'admin_fee_bearer' => ['required', 'in:sender,deduct_from_amount'],
            'channels' => ['required', 'array'],
            'channels.*.fixed_amount' => ['required', 'integer', 'min:0', 'max:100000000'],
            'channels.*.percentage_rate' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $fees = TransactionChannelFee::query()->orderBy('id')->get();
        foreach ($fees as $fee) {
            if (! array_key_exists($fee->id, $data['channels'])) {
                throw ValidationException::withMessages([
                    'channels' => 'Parameter biaya tiap channel wajib dikirim lengkap.',
                ]);
            }
        }

        DB::transaction(function () use ($data, $fees): void {
            CooperativeSetting::current()->update([
                'platform_fee_percentage' => $data['platform_fee_percentage'],
                'admin_fee_bearer' => $data['admin_fee_bearer'],
            ]);

            foreach ($fees as $fee) {
                $fee->update($data['channels'][$fee->id]);
            }
        });

        return back()->with('success', 'Parameter biaya channel dan markup transaksi berhasil diperbarui.');
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'santri_profile_id' => [
                'exclude_unless:role,'.User::ROLE_SANTRI,
                'required',
                Rule::exists('santri_profiles', 'id')->whereNull('user_id'),
            ],
        ]);

        DB::transaction(function () use ($data): void {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'role' => $data['role'],
                'is_active' => true,
            ]);

            if ($data['role'] !== User::ROLE_SANTRI) {
                return;
            }

            $profile = SantriProfile::query()
                ->whereKey($data['santri_profile_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($profile->user_id !== null) {
                throw ValidationException::withMessages([
                    'santri_profile_id' => 'Profil santri sudah terhubung ke akun lain.',
                ]);
            }

            $profile->update(['user_id' => $user->id]);
        });

        return back()->with('success', "Akun {$data['name']} berhasil dibuat dengan role ".User::ROLES[$data['role']].'.');
    }
}
