<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\CustomerProfile;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('customer.profile.edit', [
            'user' => $user,
            'profile' => $user->customerProfile,
            'activeRoles' => $this->activeRoles($user),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->getKey(), 'user_id')],
            'no_hp' => [
                'nullable', 'string', 'max:20',
                'regex:/^\\+?(?=(?:[^0-9]*[0-9]){8,15}[^0-9]*$)[0-9][0-9\\s().-]*[0-9]$/',
            ],
            'alamat' => ['nullable', 'string', 'max:2000'],
            'kota' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($user, $validated): void {
            $user->update([
                'nama' => $validated['nama'],
                'email' => $validated['email'],
                'no_hp' => $validated['no_hp'] ?? null,
            ]);

            CustomerProfile::query()->updateOrCreate(
                ['user_id' => $user->getKey()],
                ['alamat' => $validated['alamat'] ?? null, 'kota' => $validated['kota'] ?? null],
            );
        });

        return back()->with('status', 'Profil berhasil diperbarui.');
    }

    /** @return Collection<int, Role> */
    private function activeRoles(User $user): Collection
    {
        return $user->roles()->whereIn('nama_role', array_keys(config('umatch.roles', [])))->get();
    }
}
