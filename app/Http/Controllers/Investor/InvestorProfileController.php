<?php

namespace App\Http\Controllers\Investor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Investor\UpdateInvestorInvestmentProfileRequest;
use App\Http\Requests\Investor\UpdateInvestorPasswordRequest;
use App\Http\Requests\Investor\UpdateInvestorPersonalRequest;
use App\Http\Requests\Investor\UpdateInvestorPhotoRequest;
use App\Services\Investor\InvestorProfileService;
use App\Services\Investor\ProfilePhotoService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/**
 * Profil Investor: data pribadi, profil investasi, keamanan akun, dan foto.
 * Semua aksi hanya berlaku untuk akun yang sedang login (tanpa ID pada rute),
 * sehingga investor tidak dapat membuka atau mengubah profil investor lain.
 */
class InvestorProfileController extends Controller
{
    /** @var list<string> */
    private const TABS = ['data', 'investasi', 'keamanan', 'aktivitas'];

    /** @var list<string> */
    private const PERSONAL_FIELDS = [
        'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'kewarganegaraan',
        'provinsi', 'kota', 'kecamatan', 'kelurahan', 'kode_pos', 'alamat_lengkap',
    ];

    public function __construct(
        private InvestorProfileService $profiles,
        private ProfilePhotoService $photos,
    ) {}

    public function edit(Request $request): View
    {
        $validated = $request->validate(['tab' => ['nullable', Rule::in(self::TABS)]]);
        $user = $request->user();
        $profile = $user->investorProfile;

        return view('investor.profile', [
            'user' => $user,
            'profile' => $profile,
            'tab' => $validated['tab'] ?? 'data',
            'completion' => $this->profiles->completion($user, $profile),
            'stats' => $this->profiles->stats($user),
            'activity' => $this->profiles->activity($user),
            'maskedPhone' => $this->profiles->maskPhone($user->no_hp),
            'photoUrl' => $user->investorPhotoUrl(),
            'hasUploadedPhoto' => $user->foto_profil_source === 'uploaded',
            'usesGoogle' => filled($user->google_id),
        ]);
    }

    /**
     * Memperbarui data pribadi. Email akun Google tidak dapat diubah, sedangkan
     * perubahan email akun biasa harus dikonfirmasi dengan password. NIK yang
     * dikosongkan pada form berarti tidak diubah.
     */
    public function update(UpdateInvestorPersonalRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        DB::transaction(function () use ($user, $validated): void {
            $user->update(Arr::only($validated, ['nama', 'email', 'no_hp']));

            $profile = $user->investorProfile;
            if ($profile === null) {
                return;
            }

            $attributes = Arr::only($validated, self::PERSONAL_FIELDS);
            if (filled($validated['nik'] ?? null)) {
                $attributes['nik'] = $validated['nik'];
            }

            $profile->update($attributes);
        });

        return redirect()->route('investor.profile')->with('status', 'Profil berhasil diperbarui.');
    }

    public function updateInvestment(UpdateInvestorInvestmentProfileRequest $request): RedirectResponse
    {
        $request->user()->investorProfile->update($request->validated());

        return redirect()->route('investor.profile', ['tab' => 'investasi'])->with('status', 'Profil investasi berhasil diperbarui.');
    }

    public function updatePassword(UpdateInvestorPasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $redirect = redirect()->route('investor.profile', ['tab' => 'keamanan']);

        if (filled($user->google_id)) {
            return $redirect->with('error', 'Akun ini masuk dengan Google. Kelola password melalui akun Google kamu.');
        }

        $user->update(['password' => $request->validated('password')]);

        return $redirect->with('status', 'Password berhasil diubah.');
    }

    public function updatePhoto(UpdateInvestorPhotoRequest $request): RedirectResponse
    {
        $user = $request->user();
        $previous = $user->foto_profil_source === 'uploaded' ? $user->foto_profil : null;
        $path = $this->photos->store($user, $request->file('foto'));

        $user->forceFill(['foto_profil' => $path, 'foto_profil_source' => 'uploaded'])->save();
        $this->photos->delete($previous);

        return redirect()->route('investor.profile')->with('status', 'Foto profil berhasil diperbarui.');
    }

    /**
     * Menghapus foto unggahan. Bila akun terhubung ke Google, foto Google dipakai
     * kembali; selain itu tampil inisial nama.
     */
    public function destroyPhoto(Request $request): RedirectResponse
    {
        $user = $request->user();
        $previous = $user->foto_profil_source === 'uploaded' ? $user->foto_profil : null;
        $googleAvatar = $previous !== null ? $user->google_avatar : null;

        $user->forceFill(filled($googleAvatar)
            ? ['foto_profil' => $googleAvatar, 'foto_profil_source' => 'google']
            : ['foto_profil' => null, 'foto_profil_source' => 'default'])->save();
        $this->photos->delete($previous);

        return redirect()->route('investor.profile')->with('status', 'Foto profil dihapus.');
    }

    /**
     * Menampilkan foto unggahan milik akun yang sedang login.
     */
    public function photo(Request $request): Response
    {
        $user = $request->user();
        $path = (string) $user->foto_profil;

        abort_unless(
            $user->foto_profil_source === 'uploaded'
            && str_starts_with($path, ProfilePhotoService::DIRECTORY.'/')
            && Storage::disk($this->photos->disk())->exists($path),
            404,
        );

        return Storage::disk($this->photos->disk())->response($path, null, ['Cache-Control' => 'private, max-age=86400']);
    }
}
