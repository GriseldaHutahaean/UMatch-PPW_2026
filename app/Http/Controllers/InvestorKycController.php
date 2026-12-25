<?php

namespace App\Http\Controllers;

use App\Models\InvestorProfile;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

/**
 * Alur KYC Investor (BPMN Gambar 3.7): investor mengirim data, status menjadi
 * Pending, Admin diberi tahu, dan data yang ditolak dapat diperbaiki.
 */
class InvestorKycController extends Controller
{
    public function show(Request $request): View
    {
        $profile = $request->user()->investorProfile()->with('documents')->first();

        return view('investor.kyc', [
            'profile' => $profile,
            'canSubmit' => $this->canSubmit($profile),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($this->canSubmit($user->investorProfile), 403);

        $validated = $request->validate([
            'nik' => ['required', 'digits:16'],
            'pekerjaan' => ['required', 'string', 'max:255'],
            'penghasilan' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'jenis_investor' => ['required', 'string', Rule::in(['Individu', 'Institusi'])],
            'tingkat_risiko' => ['required', 'string', Rule::in(['Konservatif', 'Moderat', 'Agresif'])],
            'tujuan_investasi' => ['required', 'string', 'max:5000'],
            'ktp' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'selfie' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $storedPaths = [];
        $replacedPaths = [];

        try {
            DB::transaction(function () use ($user, $validated, &$storedPaths, &$replacedPaths): void {
                $profile = InvestorProfile::query()->updateOrCreate(
                    ['user_id' => $user->getKey()],
                    [
                        ...collect($validated)->except(['ktp', 'selfie'])->all(),
                        'status_verifikasi' => 'pending',
                        'submitted_at' => now(),
                        'reviewed_at' => null,
                        'reviewed_by' => null,
                        'catatan_verifikasi' => null,
                    ],
                );

                $replacedPaths = $profile->documents()->pluck('file_dokumen')->all();
                $profile->documents()->delete();

                foreach (['KTP' => 'ktp', 'Selfie' => 'selfie'] as $documentType => $inputName) {
                    $path = $validated[$inputName]->store("documents/investor/{$user->getKey()}", 'local');

                    if (! is_string($path)) {
                        throw new RuntimeException('Dokumen KYC gagal disimpan.');
                    }

                    $storedPaths[] = $path;

                    $profile->documents()->create([
                        'jenis_dokumen' => $documentType,
                        'file_dokumen' => $path,
                        'tanggal_unggah' => now(),
                    ]);
                }

                $this->notifyAdmins($user);
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);

            throw $exception;
        }

        Storage::disk('local')->delete($replacedPaths);

        return redirect()->route('investor.kyc')->with('status', 'Data KYC terkirim dan menunggu pemeriksaan Admin.');
    }

    /**
     * Data hanya dapat dikirim jika belum ada pengajuan, ditolak, atau diminta perbaikan.
     */
    private function canSubmit(?InvestorProfile $profile): bool
    {
        return $profile === null || in_array($profile->status_verifikasi, ['rejected', 'revision_required'], true);
    }

    private function notifyAdmins(User $investor): void
    {
        User::query()
            ->whereHas('roles', fn (Builder $query) => $query->where('nama_role', 'admin'))
            ->get()
            ->each(fn (User $admin) => UserNotification::query()->create([
                'user_id' => $admin->getKey(),
                'jenis' => 'kyc',
                'judul' => 'Antrean verifikasi KYC',
                'isi' => "{$investor->nama} mengirim data KYC untuk diperiksa.",
                'status_baca' => false,
                'waktu' => now(),
            ]));
    }
}
