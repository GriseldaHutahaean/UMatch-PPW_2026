<?php

namespace App\Http\Controllers\Investor;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InvestorProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('investor.profile', [
            'user' => $request->user(),
            'profile' => $request->user()->investorProfile,
        ]);
    }

    /**
     * Memperbarui data akun. Email akun Google tidak dapat diubah, sedangkan
     * perubahan email akun biasa harus dikonfirmasi dengan password.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $usesGoogle = filled($user->google_id);
        $changesEmail = ! $usesGoogle && $request->input('email') !== $user->email;

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => $usesGoogle
                ? ['exclude']
                : ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->getKey(), 'user_id')],
            'no_hp' => [
                'required',
                'string',
                'max:20',
                'regex:/^\\+?(?=(?:[^0-9]*[0-9]){8,15}[^0-9]*$)[0-9][0-9\\s().-]*[0-9]$/',
            ],
            'current_password' => $changesEmail ? ['required', 'current_password'] : ['exclude'],
        ]);

        $user->update(collect($validated)->except('current_password')->all());

        return redirect()->route('investor.profile')->with('status', 'Profil berhasil diperbarui.');
    }
}
