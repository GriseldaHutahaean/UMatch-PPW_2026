<?php

use App\Models\InvestorProfile;
use App\Models\Role;
use App\Models\User;
use App\Models\UserNotification;
use Database\Seeders\UserNotificationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
    $this->withoutVite();
});

function accountUser(string $email, string $roleName = 'investor', array $attributes = []): User
{
    $user = User::query()->create([
        'nama' => 'Investor Uji',
        'email' => $email,
        'no_hp' => '081234567890',
        'password' => 'secret-password',
        'status_akun' => 'aktif',
        ...$attributes,
    ]);
    $role = Role::query()->firstOrCreate(['nama_role' => $roleName]);
    $user->roles()->attach($role->getKey(), ['tanggal_aktif' => now()]);

    return $user;
}

function accountProfile(User $user, string $status): InvestorProfile
{
    return InvestorProfile::query()->create([
        'user_id' => $user->getKey(),
        'nik' => '1234567890123456',
        'pekerjaan' => 'Wiraswasta',
        'penghasilan' => 10000000,
        'jenis_investor' => 'Individu',
        'tingkat_risiko' => 'Moderat',
        'tujuan_investasi' => 'Pertumbuhan modal',
        'status_verifikasi' => $status,
    ]);
}

function kycPayload(array $overrides = []): array
{
    return [
        'nik' => '6543210987654321',
        'pekerjaan' => 'Dosen',
        'penghasilan' => 15000000,
        'jenis_investor' => 'Individu',
        'tingkat_risiko' => 'Agresif',
        'tujuan_investasi' => 'Mendukung UMKM lokal',
        'ktp' => UploadedFile::fake()->create('ktp.pdf', 100, 'application/pdf'),
        'selfie' => UploadedFile::fake()->create('selfie.jpg', 100, 'image/jpeg'),
        ...$overrides,
    ];
}

it('links the notification, KYC, and profile menus to their pages', function (): void {
    $user = accountUser('menu@example.test');

    $this->actingAs($user)
        ->get(route('investor.dashboard'))
        ->assertOk()
        ->assertSee('href="'.route('investor.notifications').'"', false)
        ->assertSee('href="'.route('investor.kyc').'"', false)
        ->assertSee('href="'.route('investor.profile').'"', false);
});

it('lists only the notifications of the logged in user', function (): void {
    $user = accountUser('inbox@example.test');
    $other = accountUser('other-inbox@example.test');
    UserNotification::factory()->create(['user_id' => $user->getKey(), 'judul' => 'Kabar untukku']);
    UserNotification::factory()->create(['user_id' => $other->getKey(), 'judul' => 'Kabar orang lain']);

    $this->actingAs($user)
        ->get(route('investor.notifications'))
        ->assertOk()
        ->assertSee('Kabar untukku')
        ->assertSee('1 belum dibaca')
        ->assertDontSee('Kabar orang lain');
});

it('shows the unread indicator only while there are unread notifications', function (): void {
    $user = accountUser('indicator@example.test');
    $notification = UserNotification::factory()->create(['user_id' => $user->getKey()]);

    $this->actingAs($user)->get(route('investor.dashboard'))->assertSee('data-unread-indicator', false);

    $this->actingAs($user)
        ->patch(route('investor.notifications.read', $notification))
        ->assertRedirect();

    expect($notification->refresh()->status_baca)->toBeTrue();
    $this->actingAs($user)->get(route('investor.dashboard'))->assertDontSee('data-unread-indicator', false);
});

it('marks all own notifications as read without touching others', function (): void {
    $user = accountUser('read-all@example.test');
    $other = accountUser('read-all-other@example.test');
    UserNotification::factory()->count(2)->create(['user_id' => $user->getKey()]);
    $otherNotification = UserNotification::factory()->create(['user_id' => $other->getKey()]);

    $this->actingAs($user)->patch(route('investor.notifications.read-all'))->assertRedirect();

    expect(UserNotification::query()->where('user_id', $user->getKey())->where('status_baca', false)->count())->toBe(0)
        ->and($otherNotification->refresh()->status_baca)->toBeFalse();
});

it('does not allow marking the notification of another user', function (): void {
    $user = accountUser('intruder@example.test');
    $notification = UserNotification::factory()->create(['user_id' => accountUser('owner@example.test')->getKey()]);

    $this->actingAs($user)
        ->patch(route('investor.notifications.read', $notification))
        ->assertNotFound();

    expect($notification->refresh()->status_baca)->toBeFalse();
});

it('shows submitted KYC data read only with a masked NIK', function (string $status, string $label): void {
    $user = accountUser("{$status}@example.test");
    accountProfile($user, $status);

    $this->actingAs($user)
        ->get(route('investor.kyc'))
        ->assertOk()
        ->assertSee("Status: {$label}")
        ->assertSee('••••••••••••3456')
        ->assertDontSee('1234567890123456')
        ->assertDontSee('Kirim Data KYC');
})->with([
    'pending' => ['pending', 'Menunggu Verifikasi'],
    'verified' => ['verified', 'Terverifikasi'],
]);

it('blocks resubmission while KYC is pending or verified', function (string $status): void {
    Storage::fake('local');
    $user = accountUser("locked-{$status}@example.test");
    $profile = accountProfile($user, $status);

    $this->actingAs($user)->post(route('investor.kyc.store'), kycPayload())->assertForbidden();

    expect($profile->refresh()->pekerjaan)->toBe('Wiraswasta');
})->with(['pending', 'verified']);

it('resubmits rejected KYC as pending, replaces documents, and notifies the admin', function (): void {
    Storage::fake('local');
    $admin = accountUser('admin@example.test', 'admin');
    $user = accountUser('rejected@example.test');
    $profile = accountProfile($user, 'rejected');
    Storage::disk('local')->put('documents/investor/old-ktp.pdf', 'lama');
    $profile->documents()->create(['jenis_dokumen' => 'KTP', 'file_dokumen' => 'documents/investor/old-ktp.pdf', 'tanggal_unggah' => now()]);

    $this->actingAs($user)
        ->post(route('investor.kyc.store'), kycPayload())
        ->assertRedirect(route('investor.kyc'));

    expect($profile->refresh()->status_verifikasi)->toBe('pending')
        ->and($profile->pekerjaan)->toBe('Dosen')
        ->and($profile->documents()->pluck('jenis_dokumen')->all())->toEqualCanonicalizing(['KTP', 'Selfie'])
        ->and(UserNotification::query()->where('user_id', $admin->getKey())->where('jenis', 'kyc')->count())->toBe(1);
    Storage::disk('local')->assertMissing('documents/investor/old-ktp.pdf');
    $profile->documents->each(fn ($document) => Storage::disk('local')->assertExists($document->file_dokumen));
});

it('lets an investor without a profile submit KYC for the first time', function (): void {
    Storage::fake('local');
    $user = accountUser('new-investor@example.test');

    $this->actingAs($user)->post(route('investor.kyc.store'), kycPayload())->assertRedirect(route('investor.kyc'));

    expect($user->investorProfile()->value('status_verifikasi'))->toBe('pending');
});

it('validates the KYC submission', function (): void {
    $user = accountUser('invalid-kyc@example.test');
    accountProfile($user, 'rejected');

    $this->actingAs($user)
        ->post(route('investor.kyc.store'), kycPayload(['nik' => '123', 'ktp' => null, 'tingkat_risiko' => 'Nekat']))
        ->assertSessionHasErrors(['nik', 'ktp', 'tingkat_risiko']);
});

it('updates the account name and phone number without asking for a password', function (): void {
    $user = accountUser('profile@example.test');

    $this->actingAs($user)
        ->put(route('investor.profile.update'), ['nama' => 'Nama Baru', 'email' => 'profile@example.test', 'no_hp' => '089999999999'])
        ->assertRedirect(route('investor.profile'))
        ->assertSessionHasNoErrors();

    expect($user->refresh()->nama)->toBe('Nama Baru')->and($user->no_hp)->toBe('089999999999');
});

it('requires the current password to change the email', function (): void {
    $user = accountUser('old@example.test');
    $payload = ['nama' => 'Investor Uji', 'email' => 'new@example.test', 'no_hp' => '081234567890'];

    $this->actingAs($user)
        ->put(route('investor.profile.update'), [...$payload, 'current_password' => 'salah'])
        ->assertSessionHasErrors('current_password');
    expect($user->refresh()->email)->toBe('old@example.test');

    $this->actingAs($user)
        ->put(route('investor.profile.update'), [...$payload, 'current_password' => 'secret-password'])
        ->assertSessionHasNoErrors();
    expect($user->refresh()->email)->toBe('new@example.test');
});

it('rejects an email that belongs to another account', function (): void {
    accountUser('taken@example.test');
    $user = accountUser('mine@example.test');

    $this->actingAs($user)
        ->put(route('investor.profile.update'), ['nama' => 'Investor Uji', 'email' => 'taken@example.test', 'no_hp' => '081234567890', 'current_password' => 'secret-password'])
        ->assertSessionHasErrors('email');
});

it('keeps the email of a Google account unchanged', function (): void {
    $user = accountUser('google@example.test', 'investor', ['google_id' => 'google-123']);

    $this->actingAs($user)
        ->put(route('investor.profile.update'), ['nama' => 'Nama Google', 'email' => 'lain@example.test', 'no_hp' => '081234567890'])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->email)->toBe('google@example.test')->and($user->nama)->toBe('Nama Google');
});

it('forbids users without the investor role', function (string $routeName): void {
    $customer = accountUser('customer@example.test', 'customer');

    $this->actingAs($customer)->get(route($routeName))->assertForbidden();
})->with(['investor.notifications', 'investor.kyc', 'investor.profile']);

it('seeds one KYC notification per investor without duplicates', function (): void {
    accountProfile(accountUser('seed@example.test'), 'pending');

    $this->seed(UserNotificationSeeder::class);
    $this->seed(UserNotificationSeeder::class);

    expect(UserNotification::query()->count())->toBe(1);
});

it('shows the profile form filled with the account data', function (): void {
    $user = accountUser('view-profile@example.test');
    accountProfile($user, 'verified');

    $this->actingAs($user)
        ->get(route('investor.profile'))
        ->assertOk()
        ->assertSee('view-profile@example.test')
        ->assertSee('081234567890')
        ->assertSee('Moderat');
});

it('shows the KYC form again after a rejection', function (): void {
    $user = accountUser('rejected-form@example.test');
    accountProfile($user, 'rejected');

    $this->actingAs($user)
        ->get(route('investor.kyc'))
        ->assertOk()
        ->assertSee('Status: Ditolak')
        ->assertSee('Kirim Data KYC');
});
