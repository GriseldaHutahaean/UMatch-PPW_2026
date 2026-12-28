<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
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
            if (session()->has('admin_google_connect_id')) {
                $returnUrl = session()->pull('admin_google_return_url', route('admin.dashboard'));
                session()->forget('admin_google_connect_id');

                return redirect()->to($returnUrl)->with('admin_toast_error', 'Tidak dapat terhubung ke Google. Silakan coba kembali.');
            }

            return redirect()->route('login')->with('google_error', 'Tidak dapat terhubung ke Google. Silakan coba masuk kembali atau gunakan email dan password.');
        } catch (InvalidStateException $exception) {
            if (session()->has('admin_google_connect_id')) {
                $returnUrl = session()->pull('admin_google_return_url', route('admin.dashboard'));
                session()->forget('admin_google_connect_id');

                return redirect()->to($returnUrl)->with('admin_toast_error', 'Sesi otorisasi Google tidak valid atau sudah berakhir.');
            }

            return redirect()->route('login')->with('google_error', 'Sesi login Google tidak valid atau sudah berakhir. Silakan mulai kembali dari tombol Google.');
        }

        $connectAdminId = session()->pull('admin_google_connect_id');
        if ($connectAdminId !== null && Auth::check() && (int) Auth::id() === (int) $connectAdminId && Auth::user()?->hasRole('admin')) {
            /** @var User $admin */
            $admin = Auth::user();
            $returnUrl = session()->pull('admin_google_return_url', route('admin.dashboard'));

            $alreadyUsedByOther = User::query()
                ->where('google_id', $googleUser->getId())
                ->where('user_id', '!=', $admin->getKey())
                ->exists();

            if ($alreadyUsedByOther) {
                return redirect()->to($returnUrl)->with('admin_toast_error', 'Akun Google ini sudah terhubung dengan akun lain.');
            }

            $hasGoogleAvatarCol = Schema::hasColumn('users', 'google_avatar');
            $hasSourceCol = Schema::hasColumn('users', 'foto_profil_source');

            $updates = [
                'google_id' => $googleUser->getId(),
            ];

            if ($hasGoogleAvatarCol) {
                $updates['google_avatar'] = $googleUser->getAvatar();
            }

            if (! $this->hasManualProfilePhoto($admin)) {
                $updates['foto_profil'] = $googleUser->getAvatar();
                if ($hasSourceCol) {
                    $updates['foto_profil_source'] = 'google';
                }
            }

            $admin->forceFill($updates)->save();

            return redirect()->to($returnUrl)->with('admin_toast', 'Akun Google berhasil dihubungkan.');
        }

        $user = User::query()->where('google_id', $googleUser->getId())
            ->orWhere('email', $googleUser->getEmail())
            ->first();

        if ($user !== null && $user->hasRole('admin')) {
            if ($user->status_akun !== 'aktif') {
                return redirect()->route('admin.login')
                    ->withErrors(['username' => 'Access Denied. You are not authorized to access the UMatch Admin Portal.']);
            }

            $hasGoogleAvatarCol = Schema::hasColumn('users', 'google_avatar');
            $hasSourceCol = Schema::hasColumn('users', 'foto_profil_source');

            $updates = [
                'google_id' => $user->google_id ?: $googleUser->getId(),
            ];

            if ($hasGoogleAvatarCol) {
                $updates['google_avatar'] = $googleUser->getAvatar() ?: $user->google_avatar;
            }

            if (! $this->hasManualProfilePhoto($user) && filled($googleUser->getAvatar())) {
                $updates['foto_profil'] = $googleUser->getAvatar();
                if ($hasSourceCol) {
                    $updates['foto_profil_source'] = 'google';
                }
            }

            $user->forceFill($updates)->save();

            Auth::login($user);
            request()->session()->regenerate();
            request()->session()->put('admin_authenticated', true);

            return redirect()->intended(route('admin.dashboard'));
        }

        $selectedRole = session('selected_role', 'customer');
        $roleName = array_key_exists($selectedRole, config('umatch.roles', [])) ? $selectedRole : 'customer';
        session()->put('selected_role', $roleName);

        if ($user === null) {
            $newUserData = [
                'nama' => $googleUser->getName() ?: 'Pengguna Google',
                'email' => $googleUser->getEmail(),
                'password' => Hash::make(Str::random(64)),
                'google_id' => $googleUser->getId(),
                'foto_profil' => $googleUser->getAvatar(),
                'status_akun' => 'aktif',
            ];

            if (Schema::hasColumn('users', 'google_avatar')) {
                $newUserData['google_avatar'] = $googleUser->getAvatar();
            }

            if (Schema::hasColumn('users', 'foto_profil_source')) {
                $newUserData['foto_profil_source'] = $googleUser->getAvatar() ? 'google' : null;
            }

            $user = User::query()->create($newUserData);
        } elseif ($user->google_id !== $googleUser->getId()) {
            $updateData = [
                'google_id' => $googleUser->getId(),
                'foto_profil' => $this->hasManualProfilePhoto($user)
                    ? $user->foto_profil
                    : ($googleUser->getAvatar() ?: $user->foto_profil),
            ];

            if (Schema::hasColumn('users', 'google_avatar')) {
                $updateData['google_avatar'] = $googleUser->getAvatar() ?: $user->google_avatar;
            }

            $user->forceFill($updateData)->save();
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

    private function hasManualProfilePhoto(User $user): bool
    {
        if (in_array($user->foto_profil_source, ['uploaded', 'custom', 'avatar', 'default', 'none'], true)) {
            return true;
        }

        return filled($user->foto_profil)
            && $user->foto_profil_source === null
            && ! str_starts_with((string) $user->foto_profil, 'http://')
            && ! str_starts_with((string) $user->foto_profil, 'https://');
    }
}
