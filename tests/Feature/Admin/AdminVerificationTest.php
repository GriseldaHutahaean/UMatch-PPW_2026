<?php

use App\Models\Role;
use App\Models\UmkmDocument;
use App\Models\UmkmProfile;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\VerificationLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
    $this->withoutVite();
    Storage::fake('local');
});

function createVerifAdmin(string $username = 'griselda'): User
{
    $role = Role::query()->firstOrCreate(['nama_role' => 'admin']);
    $user = User::query()->create([
        'nama' => ucfirst($username),
        'email' => "{$username}@admin.umatch.internal",
        'username_admin' => $username,
        'password' => Hash::make('Admin-Pass-123'),
        'status_akun' => 'aktif',
    ]);
    $user->roles()->attach($role->getKey(), ['tanggal_aktif' => now()]);

    return $user;
}

function createUmkmSubmission(string $namaUsaha = 'Kopi Lereng Arjuna', string $status = 'pending'): UmkmProfile
{
    $role = Role::query()->firstOrCreate(['nama_role' => 'umkm']);
    $owner = User::query()->create([
        'nama' => 'Ratna Permadi',
        'email' => 'ratna-'.uniqid().'@example.test',
        'no_hp' => '081234567890',
        'password' => Hash::make('Umkm-Pass-123'),
        'status_akun' => 'aktif',
    ]);
    $owner->roles()->attach($role->getKey(), ['tanggal_aktif' => now()]);

    $profile = UmkmProfile::query()->create([
        'user_id' => $owner->getKey(),
        'nama_usaha' => $namaUsaha,
        'kategori_usaha' => 'Kuliner',
        'deskripsi' => 'Kopi arabika lokal.',
        'alamat_usaha' => 'Jl. Merdeka No. 10',
        'kontak_usaha' => '081234567890',
        'status_verifikasi' => $status,
        'submitted_at' => now()->subDay(),
    ]);

    $path = UploadedFile::fake()->create('nib.pdf', 100, 'application/pdf')->store("documents/umkm/{$owner->getKey()}", 'local');
    UmkmDocument::query()->create([
        'umkm_profile_id' => $profile->getKey(),
        'jenis_dokumen' => 'NIB',
        'file_dokumen' => $path,
        'tanggal_unggah' => now(),
    ]);

    return $profile;
}

it('keeps retired investor KYC endpoints inaccessible and removes KYC Investor from admin sidebar', function (string $role): void {
    $user = makeUmatchUser($role, $role.'-kyc-check@example.test');
    $this->actingAs($user);

    foreach (['/investor/kyc', '/admin/investor-kyc', '/admin/investor-kyc/documents/1'] as $url) {
        $this->get($url)->assertNotFound();
    }
    foreach (['/investor/kyc', '/admin/investor-kyc/1/decide'] as $url) {
        $this->post($url)->assertNotFound();
    }

    if ($role === 'admin') {
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Verifikasi UMKM')
            ->assertDontSee('KYC Investor');
    }
})->with(['admin', 'customer', 'umkm', 'investor']);

it('blocks non-admin access to UMKM verification endpoints', function (): void {
    $this->get(route('admin.umkm-verification'))->assertRedirect(route('admin.login'));

    $customer = makeUmatchUser('customer', 'cust-kyb-guard@example.test');
    $this->actingAs($customer)
        ->get(route('admin.umkm-verification'))
        ->assertRedirect(route('admin.login'));
});

it('lists real UMKM submissions, supports search and filter, and serves details and documents', function (): void {
    $admin = createVerifAdmin('griselda');
    $pending = createUmkmSubmission('Kopi Lereng Arjuna', 'pending');
    $approved = createUmkmSubmission('Batik Giri Kencana', 'verified');

    $this->actingAs($admin)
        ->get(route('admin.umkm-verification'))
        ->assertOk()
        ->assertSee('Verifikasi Bisnis UMKM')
        ->assertSee('Kopi Lereng Arjuna')
        ->assertSee('Batik Giri Kencana');

    $this->actingAs($admin)
        ->getJson(route('admin.umkm-verification', ['status' => 'pending', 'q' => 'Arjuna', 'partial' => 1]))
        ->assertOk()
        ->assertJsonCount(1, 'rows')
        ->assertJsonPath('rows.0.nama_usaha', 'Kopi Lereng Arjuna');

    $this->actingAs($admin)
        ->getJson(route('admin.umkm-verification.show', $pending))
        ->assertOk()
        ->assertJsonPath('umkm.nama_usaha', 'Kopi Lereng Arjuna')
        ->assertJsonPath('owner.nama', 'Ratna Permadi')
        ->assertJsonCount(1, 'documents');

    $doc = $pending->documents()->firstOrFail();
    $this->actingAs($admin)
        ->get(route('admin.umkm-verification.document', $doc))
        ->assertOk();
});

it('approves, rejects, and requests revision on UMKM submissions with audit logs and owner resubmission', function (): void {
    $admin = createVerifAdmin('nicolas');
    $profileA = createUmkmSubmission('Tenun Svara Timur', 'pending');
    $profileB = createUmkmSubmission('Kayu Kata Studio', 'pending');

    // Approve
    $this->actingAs($admin)
        ->postJson(route('admin.umkm-verification.decide', $profileA), [
            'action' => 'approve',
        ])
        ->assertOk();

    expect($profileA->fresh()->status_verifikasi)->toBe('verified')
        ->and($profileA->fresh()->reviewed_by)->toBe($admin->getKey())
        ->and(VerificationLog::query()->where('verifiable_type', 'umkm')->where('verifiable_id', $profileA->getKey())->where('action', 'approve')->exists())->toBeTrue()
        ->and(UserNotification::query()->where('user_id', $profileA->user_id)->where('jenis', 'verifikasi_umkm')->exists())->toBeTrue();

    // Reject requires reason
    $this->actingAs($admin)
        ->postJson(route('admin.umkm-verification.decide', $profileB), [
            'action' => 'reject',
            'reason' => '',
        ])
        ->assertStatus(422);

    // Request revision
    $this->actingAs($admin)
        ->postJson(route('admin.umkm-verification.decide', $profileB), [
            'action' => 'revision_required',
            'reason' => 'Mohon unggah ulang NIB yang lebih jelas.',
        ])
        ->assertOk();

    expect($profileB->fresh()->status_verifikasi)->toBe('revision_required')
        ->and($profileB->fresh()->catatan_verifikasi)->toBe('Mohon unggah ulang NIB yang lebih jelas.');

    // UMKM owner sees revision note and resubmits document
    $owner = $profileB->user;
    $this->actingAs($owner)
        ->get(route('umkm.store'))
        ->assertOk()
        ->assertSee('Revision Required')
        ->assertSee('Mohon unggah ulang NIB yang lebih jelas.');

    $this->actingAs($owner)
        ->post(route('umkm.store.verification.resubmit'), [
            'jenis_dokumen' => 'NIB Baru',
            'dokumen_usaha' => UploadedFile::fake()->create('nib-baru.pdf', 120, 'application/pdf'),
        ])
        ->assertRedirect();

    expect($profileB->fresh()->status_verifikasi)->toBe('pending')
        ->and($profileB->fresh()->catatan_verifikasi)->toBeNull()
        ->and($profileB->documents()->count())->toBe(2);
});
