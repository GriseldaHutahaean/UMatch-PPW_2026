<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AdminProfilePhotoController extends Controller
{
    /**
     * Update the authenticated administrator's profile photo.
     */
    public function update(Request $request): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();
        abort_unless($admin !== null && $admin->hasRole('admin'), 403);

        $avatarIds = collect(config('umatch.admin_avatars', []))->pluck('id')->all();

        $validated = $request->validate([
            'mode' => ['required', 'string', Rule::in(['upload', 'avatar', 'google', 'remove'])],
            'photo' => [
                Rule::requiredIf($request->input('mode') === 'upload'),
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
            'avatar_id' => [
                Rule::requiredIf($request->input('mode') === 'avatar'),
                'nullable',
                'string',
                Rule::in($avatarIds),
            ],
        ], [
            'photo.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
            'avatar_id.in' => 'Pilihan avatar tidak valid.',
        ]);

        $disk = (string) config('umatch.admin_avatar_disk', 'public');
        $mode = $validated['mode'];
        $googleAvatarUrl = $admin->google_avatar ?: (
            str_starts_with((string) $admin->foto_profil, 'http') ? $admin->foto_profil : null
        );

        if ($mode === 'google' && blank($googleAvatarUrl)) {
            return response()->json([
                'message' => 'Akun Google belum terhubung atau tidak memiliki foto profil.',
            ], 422);
        }

        $previousCustomPath = str_starts_with((string) $admin->foto_profil, 'admin-avatars/')
            ? $admin->foto_profil
            : null;
        $newUploadedPath = null;

        try {
            $hasSourceColumn = Schema::hasColumn('users', 'foto_profil_source');
            $attributes = ['updated_at' => now()];

            if ($mode === 'upload') {
                $file = $request->file('photo');
                $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'png');
                $newUploadedPath = sprintf('admin-avatars/%d_%s.%s', $admin->getKey(), Str::random(16), $extension);
                Storage::disk($disk)->putFileAs('admin-avatars', $file, basename($newUploadedPath), 'public');

                $attributes['foto_profil'] = $newUploadedPath;
                if ($hasSourceColumn) {
                    $attributes['foto_profil_source'] = 'uploaded';
                }
            } elseif ($mode === 'avatar') {
                $selectedAvatar = collect(config('umatch.admin_avatars', []))
                    ->firstWhere('id', $validated['avatar_id']);

                $attributes['foto_profil'] = $selectedAvatar['path'];
                if ($hasSourceColumn) {
                    $attributes['foto_profil_source'] = 'avatar';
                }
            } elseif ($mode === 'google') {
                $attributes['foto_profil'] = $googleAvatarUrl;
                if ($hasSourceColumn) {
                    $attributes['foto_profil_source'] = 'google';
                }
            } else {
                $attributes['foto_profil'] = null;
                if ($hasSourceColumn) {
                    $attributes['foto_profil_source'] = 'default';
                }
            }

            $admin->forceFill($attributes)->save();
        } catch (Throwable $exception) {
            if ($newUploadedPath !== null) {
                Storage::disk($disk)->delete($newUploadedPath);
            }

            Log::error('Gagal memperbarui foto profil admin.', [
                'user_id' => $admin->getKey(),
                'mode' => $mode,
                'error' => $exception->getMessage(),
            ]);

            return response()->json([
                'message' => 'Foto profil gagal disimpan. Silakan coba kembali.',
            ], 500);
        }

        if (filled($previousCustomPath) && $previousCustomPath !== $admin->foto_profil) {
            Storage::disk($disk)->delete((string) $previousCustomPath);
        }

        $admin->refresh();

        $message = match ($mode) {
            'upload' => 'Foto profil berhasil diunggah dan disimpan.',
            'avatar' => 'Avatar profil berhasil diperbarui.',
            'google' => 'Foto profil Google berhasil diterapkan.',
            default => 'Foto profil dikembalikan ke avatar default.',
        };

        return response()->json([
            'message' => $message,
            'photo_url' => $admin->getAdminProfilePhotoUrl(),
            'source' => $admin->getAdminProfilePhotoSource(),
            'source_label' => $admin->getAdminProfilePhotoSourceLabel(),
            'initials' => $admin->getAdminInitials(),
        ]);
    }

    /**
     * Serve the stored custom admin profile photo from Laravel Storage.
     */
    public function show(User $user): StreamedResponse
    {
        abort_unless($user->hasRole('admin'), 404);
        abort_if(blank($user->foto_profil) || ! str_starts_with((string) $user->foto_profil, 'admin-avatars/'), 404);

        $disk = (string) config('umatch.admin_avatar_disk', 'public');
        $path = (string) $user->foto_profil;

        abort_unless(Storage::disk($disk)->exists($path), 404);

        return Storage::disk($disk)->response($path, null, [
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]);
    }

    /**
     * Redirect an authenticated admin to Google OAuth to link their Google profile photo.
     */
    public function connectGoogle(Request $request): RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();
        abort_unless($admin !== null && $admin->hasRole('admin'), 403);

        abort_unless(
            filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect')),
            503,
            'Login Google belum dikonfigurasi. Isi GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, dan GOOGLE_REDIRECT_URI di file .env.'
        );

        $request->session()->put('admin_google_connect_id', $admin->getKey());
        $request->session()->put('admin_google_return_url', url()->previous() ?: route('admin.dashboard'));

        return Socialite::driver('google')->redirect();
    }
}
