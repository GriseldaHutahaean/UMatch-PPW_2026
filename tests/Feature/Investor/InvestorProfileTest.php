<?php

use App\Models\Investment;
use App\Models\InvestmentOffer;
use App\Models\InvestmentPayment;
use App\Models\InvestorProfile;
use App\Models\Role;
use App\Models\UmkmProfile;
use App\Models\User;
use App\Services\Investor\InvestorProfileService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32)), 'filesystems.store_media' => 'public']);
    Storage::fake('public');
    $this->withoutVite();
});

function profileUser(string $email, string $roleName = 'investor', array $attributes = []): User
{
    $user = User::query()->create(array_merge([
        'nama' => 'Investor Uji',
        'email' => $email,
        'no_hp' => '081234567890',
        'password' => 'secret-password',
        'status_akun' => 'aktif',
    ], $attributes));
    $user->roles()->attach(Role::query()->firstOrCreate(['nama_role' => $roleName])->getKey(), ['tanggal_aktif' => now()]);

    return $user;
}

function profileInvestor(string $email, array $profile = [], array $attributes = []): User
{
    $user = profileUser($email, 'investor', $attributes);
    InvestorProfile::query()->create(array_merge([
        'user_id' => $user->getKey(),
        'nik' => '3201012345678901',
        'pekerjaan' => 'Wiraswasta',
        'penghasilan' => 10000000,
        'jenis_investor' => 'Individu',
        'tingkat_risiko' => 'Moderat',
        'tujuan_investasi' => 'Pertumbuhan modal',
        'status_verifikasi' => 'tidak_diperlukan',
    ], $profile));

    return $user->refresh();
}

function profileAccountPayload(array $overrides = []): array
{
    return array_merge(['nama' => 'Investor Uji', 'email' => 'owner@example.test', 'no_hp' => '081234567890'], $overrides);
}

function profileInvestmentPayload(array $overrides = []): array
{
    return array_merge([
        'jenis_investor' => 'Institusi',
        'tingkat_risiko' => 'Agresif',
        'pekerjaan' => 'Pengusaha',
        'penghasilan' => 25000000,
        'sumber_dana' => 'Usaha',
        'tujuan_investasi' => 'Membantu UMKM tumbuh',
    ], $overrides);
}

function profileOffer(User $investor, string $status = 'menunggu'): InvestmentOffer
{
    $owner = profileUser('umkm-'.uniqid().'@example.test', 'umkm');
    $umkm = UmkmProfile::query()->create([
        'user_id' => $owner->getKey(),
        'nama_usaha' => 'Warung Contoh',
        'kategori_usaha' => 'Makanan & Minuman',
        'status_verifikasi' => 'tidak_diperlukan',
        'terima_investasi' => true,
    ]);

    return InvestmentOffer::factory()->create([
        'investor_profile_id' => $investor->investorProfile->getKey(),
        'umkm_profile_id' => $umkm->getKey(),
        'status_penawaran' => $status,
        'jumlah_penawaran' => 5_000_000,
    ]);
}

describe('tampilan profil', function (): void {
    it('shows the profile from the database with a masked NIK and zero stats', function (): void {
        $user = profileInvestor('owner@example.test', ['tempat_lahir' => 'Medan']);

        $this->actingAs($user)
            ->get(route('investor.profile'))
            ->assertOk()
            ->assertSee('Profil Saya')
            ->assertSee('Investor Uji')
            ->assertSee('0812*****890')
            ->assertSee('3201************', false)
            ->assertDontSee('3201012345678901')
            ->assertSee('Medan')
            ->assertSee('Total tawaran')
            ->assertSee('Rp 0');
    });

    it('opens the requested tab and rejects an unknown tab', function (): void {
        $user = profileInvestor('owner@example.test');

        $this->actingAs($user)->get(route('investor.profile', ['tab' => 'keamanan']))
            ->assertOk()
            ->assertSee('id="tab-keamanan" aria-controls="panel-keamanan" aria-selected="true"', false);
        $this->actingAs($user)->get(route('investor.profile', ['tab' => 'rahasia']))->assertSessionHasErrors('tab');
    });

    it('still renders for an account without an investor profile', function (): void {
        $user = profileUser('no-profile@example.test');

        $this->actingAs($user)->get(route('investor.profile'))
            ->assertOk()
            ->assertSee('Profil investor akun ini belum tersedia');
    });

    it('keeps the profile persisted after logging out and in again', function (): void {
        $user = profileInvestor('owner@example.test');
        $this->actingAs($user)->put(route('investor.profile.update'), profileAccountPayload(['tempat_lahir' => 'Bandung']))->assertSessionHasNoErrors();

        auth()->logout();
        $this->post(route('login'), ['email' => 'owner@example.test', 'password' => 'secret-password']);

        $this->get(route('investor.profile'))->assertOk()->assertSee('Bandung');
    });
});

describe('data pribadi', function (): void {
    it('saves personal data and encrypts the NIK at rest', function (): void {
        $user = profileInvestor('owner@example.test', ['nik' => '']);

        $this->actingAs($user)
            ->put(route('investor.profile.update'), profileAccountPayload([
                'nama' => 'Nama Baru',
                'nik' => '3174021203990004',
                'tempat_lahir' => 'Jakarta',
                'tanggal_lahir' => '1995-04-12',
                'jenis_kelamin' => 'Perempuan',
                'kewarganegaraan' => 'WNI',
                'provinsi' => 'DKI Jakarta',
                'kota' => 'Jakarta Selatan',
                'kecamatan' => 'Tebet',
                'kelurahan' => 'Tebet Barat',
                'kode_pos' => '12810',
                'alamat_lengkap' => 'Jl. Contoh No. 1',
            ]))
            ->assertRedirect(route('investor.profile'))
            ->assertSessionHasNoErrors();

        $profile = $user->refresh()->investorProfile;
        $raw = DB::table('investor_profiles')->where('investor_profile_id', $profile->getKey())->value('nik');

        expect($user->nama)->toBe('Nama Baru')
            ->and($profile->nik)->toBe('3174021203990004')
            ->and($raw)->not->toContain('3174021203990004')
            ->and(strlen($raw))->toBeLessThanOrEqual(255)
            ->and($profile->maskedNik())->toBe('3174************')
            ->and($profile->tanggal_lahir->toDateString())->toBe('1995-04-12')
            ->and($profile->kota)->toBe('Jakarta Selatan')
            ->and($profile->kode_pos)->toBe('12810');
    });

    it('reads a legacy plain-text NIK and keeps the stored NIK when the field is left blank', function (): void {
        $user = profileInvestor('owner@example.test');
        DB::table('investor_profiles')->where('user_id', $user->getKey())->update(['nik' => '1111222233334444']);

        expect($user->refresh()->investorProfile->nik)->toBe('1111222233334444');

        $this->actingAs($user)->put(route('investor.profile.update'), profileAccountPayload(['nik' => null, 'kota' => 'Medan']))->assertSessionHasNoErrors();

        expect($user->refresh()->investorProfile->nik)->toBe('1111222233334444')
            ->and($user->investorProfile->kota)->toBe('Medan');
    });

    it('validates every personal field with inline errors', function (): void {
        $user = profileInvestor('owner@example.test');

        $this->actingAs($user)
            ->from(route('investor.profile'))
            ->put(route('investor.profile.update'), profileAccountPayload([
                'nama' => '',
                'no_hp' => 'abc',
                'nik' => '123',
                'tanggal_lahir' => now()->subYears(10)->toDateString(),
                'jenis_kelamin' => 'Lainnya',
                'kewarganegaraan' => 'XX',
                'kode_pos' => '12',
                'alamat_lengkap' => str_repeat('a', 501),
            ]))
            ->assertRedirect(route('investor.profile'))
            ->assertSessionHasErrors(['nama', 'no_hp', 'nik', 'tanggal_lahir', 'jenis_kelamin', 'kewarganegaraan', 'kode_pos', 'alamat_lengkap']);
    });

    it('requires the current password to change the email of a regular account', function (): void {
        $user = profileInvestor('owner@example.test');

        $this->actingAs($user)->put(route('investor.profile.update'), profileAccountPayload(['email' => 'baru@example.test']))
            ->assertSessionHasErrors('current_password');
        expect($user->refresh()->email)->toBe('owner@example.test');

        $this->actingAs($user)->put(route('investor.profile.update'), profileAccountPayload(['email' => 'baru@example.test', 'current_password' => 'secret-password']))
            ->assertSessionHasNoErrors();
        expect($user->refresh()->email)->toBe('baru@example.test');
    });

    it('does not let a Google account change its email', function (): void {
        $user = profileInvestor('google@example.test', [], ['google_id' => 'g-123']);

        $this->actingAs($user)->put(route('investor.profile.update'), profileAccountPayload(['email' => 'lain@example.test']))->assertSessionHasNoErrors();

        expect($user->refresh()->email)->toBe('google@example.test');
    });

    it('ignores verification and review columns sent in the request', function (): void {
        $user = profileInvestor('owner@example.test');
        $admin = profileUser('admin@example.test', 'admin');

        $this->actingAs($user)->put(route('investor.profile.update'), profileAccountPayload([
            'status_verifikasi' => 'verified', 'reviewed_by' => $admin->getKey(), 'catatan_verifikasi' => 'x', 'status_akun' => 'diblokir',
        ]))->assertSessionHasNoErrors();
        $this->actingAs($user)->patch(route('investor.profile.investment'), profileInvestmentPayload([
            'status_verifikasi' => 'verified', 'reviewed_by' => $admin->getKey(),
        ]))->assertSessionHasNoErrors();

        $profile = $user->refresh()->investorProfile;
        expect($profile->status_verifikasi)->toBe('tidak_diperlukan')
            ->and($profile->reviewed_by)->toBeNull()
            ->and($profile->catatan_verifikasi)->toBeNull()
            ->and($user->status_akun)->toBe('aktif');
    });
});

describe('profil investasi', function (): void {
    it('updates the investment profile and keeps it after a refresh', function (): void {
        $user = profileInvestor('owner@example.test');

        $this->actingAs($user)->patch(route('investor.profile.investment'), profileInvestmentPayload())
            ->assertRedirect(route('investor.profile', ['tab' => 'investasi']))
            ->assertSessionHasNoErrors();

        $profile = $user->refresh()->investorProfile;
        expect($profile->jenis_investor)->toBe('Institusi')
            ->and($profile->tingkat_risiko)->toBe('Agresif')
            ->and((float) $profile->penghasilan)->toBe(25000000.0)
            ->and($profile->sumber_dana)->toBe('Usaha');

        $this->actingAs($user)->get(route('investor.dashboard'))->assertOk();
    });

    it('rejects invalid investment profile values', function (): void {
        $user = profileInvestor('owner@example.test');

        $this->actingAs($user)->patch(route('investor.profile.investment'), profileInvestmentPayload([
            'jenis_investor' => 'Robot', 'tingkat_risiko' => 'Nekat', 'penghasilan' => -1, 'sumber_dana' => 'Judi', 'tujuan_investasi' => '', 'pekerjaan' => '',
        ]))->assertSessionHasErrors(['jenis_investor', 'tingkat_risiko', 'penghasilan', 'sumber_dana', 'tujuan_investasi', 'pekerjaan']);

        expect($user->refresh()->investorProfile->jenis_investor)->toBe('Individu');
    });

    it('forbids the investment profile form when the account has no investor profile', function (): void {
        $this->actingAs(profileUser('no-profile@example.test'))
            ->patch(route('investor.profile.investment'), profileInvestmentPayload())
            ->assertForbidden();
    });
});

describe('keamanan akun', function (): void {
    it('changes the password with the current password and accepts the new one at login', function (): void {
        $user = profileInvestor('owner@example.test');

        $this->actingAs($user)->put(route('investor.profile.password'), ['current_password' => 'secret-password', 'password' => 'password-baru', 'password_confirmation' => 'password-baru'])
            ->assertRedirect(route('investor.profile', ['tab' => 'keamanan']))
            ->assertSessionHasNoErrors();

        auth()->logout();
        $this->post(route('login'), ['email' => 'owner@example.test', 'password' => 'password-baru'])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user->refresh());
    });

    it('rejects a wrong current password, a short, unconfirmed or unchanged password', function (): void {
        $user = profileInvestor('owner@example.test');
        $hash = $user->password;

        $this->actingAs($user)->put(route('investor.profile.password'), ['current_password' => 'salah', 'password' => 'password-baru', 'password_confirmation' => 'password-baru'])->assertSessionHasErrors('current_password');
        $this->actingAs($user)->put(route('investor.profile.password'), ['current_password' => 'secret-password', 'password' => '123', 'password_confirmation' => '123'])->assertSessionHasErrors('password');
        $this->actingAs($user)->put(route('investor.profile.password'), ['current_password' => 'secret-password', 'password' => 'password-baru', 'password_confirmation' => 'beda'])->assertSessionHasErrors('password');
        $this->actingAs($user)->put(route('investor.profile.password'), ['current_password' => 'secret-password', 'password' => 'secret-password', 'password_confirmation' => 'secret-password'])->assertSessionHasErrors('password');

        expect($user->refresh()->password)->toBe($hash);
    });

    it('does not change the password of a Google account', function (): void {
        $user = profileInvestor('google@example.test', [], ['google_id' => 'g-1', 'password' => null]);

        $this->actingAs($user)->put(route('investor.profile.password'), ['current_password' => 'x', 'password' => 'password-baru', 'password_confirmation' => 'password-baru'])
            ->assertSessionHasErrors('current_password');
        expect($user->refresh()->password)->toBeNull();
    });

    it('throttles repeated password change attempts', function (): void {
        $user = profileInvestor('owner@example.test');

        foreach (range(1, 6) as $attempt) {
            $this->actingAs($user)->put(route('investor.profile.password'), ['current_password' => 'salah', 'password' => 'password-baru', 'password_confirmation' => 'password-baru']);
        }

        $this->actingAs($user)->put(route('investor.profile.password'), ['current_password' => 'salah', 'password' => 'password-baru', 'password_confirmation' => 'password-baru'])
            ->assertStatus(429);
    });
});

describe('foto profil', function (): void {
    it('uploads a resized photo to the shared media disk and serves it without a storage symlink', function (): void {
        $user = profileInvestor('owner@example.test');

        $this->actingAs($user)->post(route('investor.profile.photo.update'), ['foto' => UploadedFile::fake()->image('saya.jpg', 1200, 800)])
            ->assertRedirect(route('investor.profile'))
            ->assertSessionHasNoErrors();

        $user->refresh();
        expect($user->foto_profil_source)->toBe('uploaded')
            ->and($user->foto_profil)->toStartWith('investor-avatars/'.$user->getKey().'/')
            ->and($user->foto_profil)->not->toContain(':\\');
        Storage::disk('public')->assertExists($user->foto_profil);

        $size = getimagesizefromstring(Storage::disk('public')->get($user->foto_profil));
        expect($size[0])->toBe($size[1])->and($size[0])->toBeLessThanOrEqual(512);

        $this->actingAs($user)->get($user->investorPhotoUrl())->assertOk();
        $this->actingAs($user)->get(route('investor.dashboard'))->assertOk()->assertSee(e($user->investorPhotoUrl()), false);
    });

    it('replaces the previous photo and removes the old file', function (): void {
        $user = profileInvestor('owner@example.test');
        $this->actingAs($user)->post(route('investor.profile.photo.update'), ['foto' => UploadedFile::fake()->image('a.png', 300, 300)]);
        $first = $user->refresh()->foto_profil;

        $this->actingAs($user)->post(route('investor.profile.photo.update'), ['foto' => UploadedFile::fake()->image('b.png', 300, 300)]);
        $second = $user->refresh()->foto_profil;

        expect($second)->not->toBe($first);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);
    });

    it('deletes the uploaded photo and falls back to initials', function (): void {
        $user = profileInvestor('owner@example.test');
        $this->actingAs($user)->post(route('investor.profile.photo.update'), ['foto' => UploadedFile::fake()->image('a.webp', 300, 300)]);
        $path = $user->refresh()->foto_profil;

        $this->actingAs($user)->delete(route('investor.profile.photo.destroy'))->assertRedirect(route('investor.profile'));

        $user->refresh();
        Storage::disk('public')->assertMissing($path);
        expect($user->foto_profil)->toBeNull()->and($user->foto_profil_source)->toBe('default')->and($user->investorPhotoUrl())->toBeNull();
        $this->actingAs($user)->get(route('investor.profile.photo'))->assertNotFound();
    });

    it('returns to the Google photo when the uploaded photo is deleted', function (): void {
        $user = profileInvestor('google@example.test', [], ['google_id' => 'g-1', 'google_avatar' => 'https://lh3.example.test/a.jpg', 'foto_profil' => 'https://lh3.example.test/a.jpg', 'foto_profil_source' => 'google']);
        $this->actingAs($user)->post(route('investor.profile.photo.update'), ['foto' => UploadedFile::fake()->image('a.jpg', 300, 300)]);

        $this->actingAs($user)->delete(route('investor.profile.photo.destroy'));

        expect($user->refresh()->investorPhotoUrl())->toBe('https://lh3.example.test/a.jpg')->and($user->foto_profil_source)->toBe('google');
    });

    it('rejects files with the wrong type, too large, or not an image', function (): void {
        $user = profileInvestor('owner@example.test');

        $this->actingAs($user)->post(route('investor.profile.photo.update'), ['foto' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf')])->assertSessionHasErrors('foto');
        $this->actingAs($user)->post(route('investor.profile.photo.update'), ['foto' => UploadedFile::fake()->image('besar.jpg')->size(2049)])->assertSessionHasErrors('foto');
        $this->actingAs($user)->post(route('investor.profile.photo.update'), ['foto' => UploadedFile::fake()->image('animasi.gif')])->assertSessionHasErrors('foto');
        $this->actingAs($user)->post(route('investor.profile.photo.update'), [])->assertSessionHasErrors('foto');

        expect($user->refresh()->foto_profil)->toBeNull();
    });

    it('serves the photo only to its owner', function (): void {
        $owner = profileInvestor('owner@example.test');
        $other = profileInvestor('other@example.test');
        $this->actingAs($owner)->post(route('investor.profile.photo.update'), ['foto' => UploadedFile::fake()->image('a.jpg', 300, 300)]);

        $this->actingAs($other)->get(route('investor.profile.photo'))->assertNotFound();
    });
});

describe('otorisasi', function (): void {
    it('requires a login and the investor role for every profile route', function (): void {
        $routes = [
            ['get', route('investor.profile')], ['put', route('investor.profile.update')], ['patch', route('investor.profile.investment')],
            ['put', route('investor.profile.password')], ['get', route('investor.profile.photo')],
            ['post', route('investor.profile.photo.update')], ['delete', route('investor.profile.photo.destroy')],
        ];

        foreach ($routes as [$method, $url]) {
            auth()->logout();
            $this->{$method}($url)->assertRedirect(route('login'));
            $this->actingAs(profileUser('cust-'.uniqid().'@example.test', 'customer'))->{$method}($url)->assertForbidden();
        }
    });

    it('only ever edits the profile of the signed-in investor', function (): void {
        $owner = profileInvestor('owner@example.test');
        $other = profileInvestor('other@example.test', ['tujuan_investasi' => 'Rahasia pihak lain']);

        $this->actingAs($owner)->get(route('investor.profile'))->assertDontSee('Rahasia pihak lain');
        $this->actingAs($owner)->patch(route('investor.profile.investment'), profileInvestmentPayload(['user_id' => $other->getKey(), 'investor_profile_id' => $other->investorProfile->getKey()]));

        expect($other->refresh()->investorProfile->tujuan_investasi)->toBe('Rahasia pihak lain')
            ->and($owner->refresh()->investorProfile->tujuan_investasi)->toBe('Membantu UMKM tumbuh');
    });
});

describe('kelengkapan dan statistik', function (): void {
    it('computes completion from the filled fields and recommends what is missing', function (): void {
        $user = profileInvestor('owner@example.test', ['nik' => '']);
        $service = app(InvestorProfileService::class);

        $partial = $service->completion($user, $user->investorProfile);
        expect($partial['percent'])->toBe(51)
            ->and($partial['sections']['data']['missing'])->toContain('NIK', 'Tanggal lahir')
            ->and($partial['sections']['investasi']['missing'])->toBe(['Sumber dana'])
            ->and($partial['tips'][0]['tab'])->toBe('data');

        $user->investorProfile->update(['nik' => '3201012345678901', 'tempat_lahir' => 'Medan', 'tanggal_lahir' => '1990-01-01', 'jenis_kelamin' => 'Laki-laki', 'provinsi' => 'Sumut', 'kota' => 'Medan', 'alamat_lengkap' => 'Jl. A', 'sumber_dana' => 'Gaji']);
        $user->forceFill(['foto_profil' => 'https://x.test/a.jpg', 'foto_profil_source' => 'google'])->save();

        $full = $service->completion($user->refresh(), $user->investorProfile);
        expect($full['percent'])->toBe(100)->and($full['tips'])->toBe([]);
    });

    it('does not count KYC or an optional bank account in the completion', function (): void {
        $user = profileInvestor('owner@example.test');
        $completion = app(InvestorProfileService::class)->completion($user, $user->investorProfile);

        expect(array_keys($completion['sections']))->toBe(['data', 'investasi', 'foto'])
            ->and(array_sum(array_column($completion['sections'], 'weight')))->toBe(100);
    });

    it('shows the completion progress bar from the database', function (): void {
        $user = profileInvestor('owner@example.test');

        $this->actingAs($user)->get(route('investor.profile'))
            ->assertOk()
            ->assertSee('Kelengkapan Profil 56%')
            ->assertSee('aria-valuenow="56"', false)
            ->assertSee('Lengkapi Sekarang');
    });

    it('summarises offers and investments of the investor only', function (): void {
        $user = profileInvestor('owner@example.test');
        $other = profileInvestor('other@example.test');
        $accepted = profileOffer($user, 'diterima');
        profileOffer($user, 'menunggu');
        Investment::factory()->create(['offer_id' => $accepted->getKey(), 'nominal' => 5_000_000]);
        $foreign = profileOffer($other, 'diterima');
        Investment::factory()->create(['offer_id' => $foreign->getKey(), 'nominal' => 99_000_000]);
        InvestmentPayment::factory()->create(['offer_id' => $accepted->getKey(), 'jumlah_bayar' => 5_000_000]);

        expect(app(InvestorProfileService::class)->stats($user))->toBe(['offers' => 2, 'accepted' => 1, 'invested' => 5000000.0, 'active' => 1]);

        $this->actingAs($user)->get(route('investor.profile', ['tab' => 'aktivitas']))
            ->assertOk()
            ->assertSee('Warung Contoh')
            ->assertSee('Rp 5.000.000')
            ->assertDontSee('Rp 99.000.000');
    });

    it('shows empty states when there are no offers or payments', function (): void {
        $this->actingAs(profileInvestor('owner@example.test'))->get(route('investor.profile', ['tab' => 'aktivitas']))
            ->assertOk()
            ->assertSee('Belum ada tawaran')
            ->assertSee('Belum ada pembayaran investasi');
    });
});
