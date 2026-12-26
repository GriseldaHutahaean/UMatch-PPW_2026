<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
    $this->withoutVite();
    Storage::fake('public');
});

function makeAdminForPhotoTest(string $username = 'griselda', array $overrides = []): User
{
    $adminRole = Role::query()->firstOrCreate(['nama_role' => 'admin']);

    $user = User::query()->create(array_merge([
        'nama' => ucfirst($username),
        'email' => "{$username}@admin.umatch.internal",
        'username_admin' => $username,
        'password' => Hash::make('Test-Only-Admin-Password-123'),
        'status_akun' => 'aktif',
    ], $overrides));

    $user->roles()->attach($adminRole->getKey(), ['tanggal_aktif' => now()]);

    return $user;
}

function mockGoogleUser(string $id, string $email, string $name, ?string $avatar): void
{
    $socialiteUser = Mockery::mock(SocialiteUser::class);
    $socialiteUser->shouldReceive('getId')->andReturn($id);
    $socialiteUser->shouldReceive('getEmail')->andReturn($email);
    $socialiteUser->shouldReceive('getName')->andReturn($name);
    $socialiteUser->shouldReceive('getAvatar')->andReturn($avatar);

    $driver = Mockery::mock();
    $driver->shouldReceive('user')->once()->andReturn($socialiteUser);
    Socialite::shouldReceive('driver')->with('google')->once()->andReturn($driver);
}

it('blocks unauthenticated and non-admin users from updating admin profile photo', function (): void {
    $this->postJson(route('admin.profile.photo.update'), ['mode' => 'remove'])
        ->assertUnauthorized();

    $customerRole = Role::query()->firstOrCreate(['nama_role' => 'customer']);
    $customer = User::query()->create([
        'nama' => 'Customer Biasa',
        'email' => 'customer-photo@example.test',
        'password' => 'password123',
        'status_akun' => 'aktif',
    ]);
    $customer->roles()->attach($customerRole->getKey(), ['tanggal_aktif' => now()]);

    $this->actingAs($customer)
        ->post(route('admin.profile.photo.update'), ['mode' => 'remove'])
        ->assertRedirect(route('admin.login'));
});

it('allows an admin to upload a valid profile photo and serves it from storage', function (): void {
    $admin = makeAdminForPhotoTest('griselda');
    $file = UploadedFile::fake()->image('avatar.png', 256, 256);

    $response = $this->actingAs($admin)
        ->postJson(route('admin.profile.photo.update'), [
            'mode' => 'upload',
            'photo' => $file,
        ])
        ->assertOk()
        ->assertJsonPath('source', 'uploaded');

    $admin->refresh();

    expect($admin->foto_profil)->toStartWith('admin-avatars/')
        ->and($admin->foto_profil_source)->toBe('uploaded')
        ->and(Storage::disk('public')->exists($admin->foto_profil))->toBeTrue()
        ->and($response->json('photo_url'))->toContain('/admin/profile/photo/'.$admin->getKey());

    $this->actingAs($admin)
        ->get(route('admin.profile.photo.show', ['user' => $admin->getKey()]))
        ->assertOk();
});

it('rejects unsupported file formats and files larger than 2 MB', function (): void {
    $admin = makeAdminForPhotoTest('swasti');

    $invalidFile = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');
    $this->actingAs($admin)
        ->postJson(route('admin.profile.photo.update'), [
            'mode' => 'upload',
            'photo' => $invalidFile,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['photo']);

    $oversizedFile = UploadedFile::fake()->image('huge.jpg')->size(2500);
    $this->actingAs($admin)
        ->postJson(route('admin.profile.photo.update'), [
            'mode' => 'upload',
            'photo' => $oversizedFile,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['photo']);
});

it('allows an admin to choose a built-in avatar and cleans up previous custom file', function (): void {
    $admin = makeAdminForPhotoTest('laura');
    $oldFile = UploadedFile::fake()->image('old.webp', 128, 128);

    $this->actingAs($admin)->postJson(route('admin.profile.photo.update'), [
        'mode' => 'upload',
        'photo' => $oldFile,
    ])->assertOk();

    $oldPath = $admin->fresh()->foto_profil;
    expect(Storage::disk('public')->exists($oldPath))->toBeTrue();

    $this->actingAs($admin)
        ->postJson(route('admin.profile.photo.update'), [
            'mode' => 'avatar',
            'avatar_id' => 'emerald-lead',
        ])
        ->assertOk()
        ->assertJsonPath('source', 'avatar');

    $admin->refresh();

    expect($admin->foto_profil)->toBe('images/avatars/admin/avatar-1.svg')
        ->and($admin->foto_profil_source)->toBe('avatar')
        ->and(Storage::disk('public')->exists($oldPath))->toBeFalse();
});

it('allows an admin to remove their photo and fall back to default initials', function (): void {
    $admin = makeAdminForPhotoTest('nicolas', [
        'foto_profil' => 'images/avatars/admin/avatar-2.svg',
        'foto_profil_source' => 'avatar',
        'google_avatar' => 'https://lh3.googleusercontent.com/a/nicolas-avatar',
    ]);

    $this->actingAs($admin)
        ->postJson(route('admin.profile.photo.update'), ['mode' => 'remove'])
        ->assertOk()
        ->assertJsonPath('source', 'default')
        ->assertJsonPath('photo_url', null)
        ->assertJsonPath('initials', 'NI');

    $admin->refresh();

    expect($admin->foto_profil)->toBeNull()
        ->and($admin->foto_profil_source)->toBe('default')
        ->and($admin->getAdminProfilePhotoUrl())->toBeNull();
});

it('automatically syncs Google photo on admin Google login without overwriting manual photos', function (): void {
    $admin = makeAdminForPhotoTest('griselda');
    $googleUrl = 'https://lh3.googleusercontent.com/a/griselda-photo=s96-c';

    // First Google login sets Google photo automatically
    mockGoogleUser('google-admin-1', $admin->email, 'Griselda', $googleUrl);
    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('admin.dashboard'));

    $admin->refresh();
    expect($admin->google_id)->toBe('google-admin-1')
        ->and($admin->google_avatar)->toBe($googleUrl)
        ->and($admin->foto_profil)->toBe($googleUrl)
        ->and($admin->foto_profil_source)->toBe('google');

    // Admin manually switches to a built-in avatar
    $this->actingAs($admin)->postJson(route('admin.profile.photo.update'), [
        'mode' => 'avatar',
        'avatar_id' => 'teal-guardian',
    ])->assertOk();

    // Admin logs in with Google again -> manual avatar must NOT be overwritten
    $newGoogleUrl = 'https://lh3.googleusercontent.com/a/griselda-photo-v2=s96-c';
    mockGoogleUser('google-admin-1', $admin->email, 'Griselda', $newGoogleUrl);
    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('admin.dashboard'));

    $admin->refresh();
    expect($admin->google_avatar)->toBe($newGoogleUrl)
        ->and($admin->foto_profil)->toBe('images/avatars/admin/avatar-3.svg')
        ->and($admin->foto_profil_source)->toBe('avatar');

    // Admin can explicitly choose to use Google photo again
    $this->actingAs($admin)->postJson(route('admin.profile.photo.update'), [
        'mode' => 'google',
    ])->assertOk()->assertJsonPath('source', 'google');

    expect($admin->fresh()->getAdminProfilePhotoUrl())->toBe($newGoogleUrl);
});

it('falls back gracefully when a custom local file is missing on another device', function (): void {
    $admin = makeAdminForPhotoTest('laura', [
        'foto_profil' => 'admin-avatars/missing-from-other-device.png',
        'foto_profil_source' => 'uploaded',
        'google_avatar' => 'https://lh3.googleusercontent.com/a/laura-google',
    ]);

    expect($admin->getAdminProfilePhotoUrl())->toBe('https://lh3.googleusercontent.com/a/laura-google');

    $admin->forceFill(['google_avatar' => null])->save();

    expect($admin->getAdminProfilePhotoUrl())->toBeNull();
});

it('renders the profile photo modal and synchronized avatars on admin dashboard and management pages', function (): void {
    $admin = makeAdminForPhotoTest('griselda', [
        'foto_profil' => 'images/avatars/admin/avatar-1.svg',
        'foto_profil_source' => 'avatar',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('adm-account-trigger')
        ->assertSee('adm-account-dropdown')
        ->assertSee('adm-dd-logout-btn')
        ->assertDontSee('id="logout-trigger"', false)
        ->assertSee('Ubah Foto Profil')
        ->assertSee('Keluar dari Admin')
        ->assertSee('adm-pm-avatar-grid')
        ->assertSee('Simpan Perubahan')
        ->assertSee('images/avatars/admin/avatar-1.svg');

    $this->actingAs($admin)
        ->get(route('admin.users'))
        ->assertOk()
        ->assertSee('adm-account-trigger')
        ->assertSee('adm-dd-logout-btn')
        ->assertDontSee('id="logout-trigger"', false)
        ->assertSee('Ubah Foto Profil')
        ->assertSee('adm-pm-avatar-grid')
        ->assertSee('images/avatars/admin/avatar-1.svg');
});
