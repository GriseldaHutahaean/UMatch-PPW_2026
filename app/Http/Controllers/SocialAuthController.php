<?php

namespace App\Http\Controllers;

use App\Models\User;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class SocialAuthController extends Controller
{
    public function redirectToGoogle(): RedirectResponse
    {
        abort_unless(
            filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect')),
            503,
            'Login Google belum dikonfigurasi. Isi GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, dan GOOGLE_REDIRECT_URI di file .env.'
        );

        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback(): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (GuzzleException $exception) {
            return redirect()->route('login')->with('google_error', 'Tidak dapat terhubung ke Google. Silakan coba masuk kembali atau gunakan email dan password.');
        } catch (InvalidStateException $exception) {
            return redirect()->route('login')->with('google_error', 'Sesi login Google tidak valid atau sudah berakhir. Silakan mulai kembali dari tombol Google.');
        }
        $user = User::query()->where('google_id', $googleUser->getId())
            ->orWhere('email', $googleUser->getEmail())
            ->first();
        $selectedRole = session('selected_role', 'customer');
        $roleName = array_key_exists($selectedRole, config('umatch.roles', [])) ? $selectedRole : 'customer';
        session()->put('selected_role', $roleName);

        if ($user === null) {
            $user = User::query()->create([
                'nama' => $googleUser->getName() ?: 'Pengguna Google',
                'email' => $googleUser->getEmail(),
                'password' => Hash::make(Str::random(64)),
                'google_id' => $googleUser->getId(),
                'foto_profil' => $googleUser->getAvatar(),
                'status_akun' => 'aktif',
            ]);
        } elseif ($user->google_id !== $googleUser->getId()) {
            $user->forceFill([
                'google_id' => $googleUser->getId(),
                'foto_profil' => $googleUser->getAvatar() ?: $user->foto_profil,
            ])->save();
        }

        if ($user->status_akun !== 'aktif') {
            $statusMessage = $user->status_akun === 'diblokir'
                ? 'Akun Anda diblokir oleh administrator.'
                : 'Akun Anda sedang dinonaktifkan.';

            return redirect()->route('login')->with('google_error', $statusMessage);
        }

        Auth::login($user);

        $profileExists = match ($roleName) {
            'customer' => $user->customerProfile()->exists(),
            'umkm' => $user->umkmProfile()->exists(),
            'investor' => $user->investorProfile()->exists(),
        };

        if (! $user->hasRole($roleName) || ! $profileExists) {
            return redirect()->route('register');
        }

        return redirect()->intended(route('dashboard'));
    }
}
