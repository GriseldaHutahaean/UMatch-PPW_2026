<?php

use App\Models\InvestorDocument;
use App\Models\InvestorProfile;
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
});

function makeAdmin(string $username = 'griselda', ?string $displayName = null): User
{
    $role = Role::query()->firstOrCreate(['nama_role' => 'admin']);
    $user = User::query()->create([
        'nama' => $displayName ?? ucfirst($username),
        'email' => "{$username}@admin.umatch.internal",
        'username_admin' => $username,
        'password' => Hash::make('Test-Only-Admin-Password-123'),
        'status_akun' => 'aktif',
    ]);
    $user->roles()->attach($role->getKey(), ['tanggal_aktif' => now()]);

    return $user;
}

function makeUmkmSubmission(array $overrides = []): array
{
    $role = Role::query()->firstOrCreate(['nama_role' => 'umkm']);
    $user = User::query()->create([
        'nama' => $overrides['owner_name'] ?? 'Ratna Permadi',
        'email' => $overrides['email'] ?? uniqid('umkm-').'@example.test',
        'no_hp' => $overrides['no_hp'] ?? '081234567890',
        'password' => 'password123',
        'status_akun' => 'aktif',
    ]);
    $user->roles()->attach($role->getKey(), ['tanggal_aktif' => now()]);

    $profile = UmkmProfile::query()->create([
        'user_id' => $user->getKey(),
        'nama_usaha' => $overrides['nama_usaha'] ?? 'Kopi Lereng Arjuna',
        'kategori_usaha' => $overrides['kategori_usaha'] ?? 'Kuliner',
        'deskripsi' => 'Kopi arabika pegunungan.',
        'alamat_usaha' => 'Jl. Arjuna No. 12',
        'kontak_usaha' => '081234567890',
        'status_verifikasi' => $overrides['status_verifikasi'] ?? 'pending',
        'terima_investasi' => $overrides['terima_investasi'] ?? true,
        'submitted_at' => $overrides['submitted_at'] ?? now()->subHours(4),
        'reviewed_at' => $overrides['reviewed_at'] ?? null,
    ]);

    Storage::disk('local')->put("documents/umkm/{$user->getKey()}/nib.pdf", 'fake-pdf-content');
    $document = UmkmDocument::query()->create([
        'umkm_profile_id' => $profile->getKey(),
        'jenis_dokumen' => 'NIB',
        'file_dokumen' => "documents/umkm/{$user->getKey()}/nib.pdf",
        'tanggal_unggah' => $overrides['submitted_at'] ?? now()->subHours(4),
    ]);

    return compact('user', 'profile', 'document');
}

function makeInvestorSubmission(array $overrides = []): array
{
    $role = Role::query()->firstOrCreate(['nama_role' => 'investor']);
    $user = User::query()->create([
        'nama' => $overrides['nama'] ?? 'Arif Mahendra',
        'email' => $overrides['email'] ?? uniqid('inv-').'@example.test',
        'no_hp' => $overrides['no_hp'] ?? '081299998888',
        'password' => 'password123',
        'status_akun' => 'aktif',
    ]);
    $user->roles()->attach($role->getKey(), ['tanggal_aktif' => now()]);

    $profile = InvestorProfile::query()->create([
        'user_id' => $user->getKey(),
        'nik' => $overrides['nik'] ?? '3201010101900001',
        'pekerjaan' => 'Analis Investasi',
        'penghasilan' => 25000000,
        'jenis_investor' => 'Individu',
        'tingkat_risiko' => $overrides['tingkat_risiko'] ?? 'Moderat',
        'tujuan_investasi' => 'Mendukung pertumbuhan UMKM lokal',
        'status_verifikasi' => $overrides['status_verifikasi'] ?? 'pending',
        'submitted_at' => $overrides['submitted_at'] ?? now()->subHours(3),
        'reviewed_at' => $overrides['reviewed_at'] ?? null,
    ]);

    Storage::disk('local')->put("documents/investor/{$user->getKey()}/ktp.jpg", 'fake-ktp');
    Storage::disk('local')->put("documents/investor/{$user->getKey()}/selfie.jpg", 'fake-selfie');

    $ktp = InvestorDocument::query()->create([
        'investor_profile_id' => $profile->getKey(),
        'jenis_dokumen' => 'KTP',
        'file_dokumen' => "documents/investor/{$user->getKey()}/ktp.jpg",
        'tanggal_unggah' => $overrides['submitted_at'] ?? now()->subHours(3),
    ]);
    $selfie = InvestorDocument::query()->create([
        'investor_profile_id' => $profile->getKey(),
        'jenis_dokumen' => 'Selfie',
        'file_dokumen' => "documents/investor/{$user->getKey()}/selfie.jpg",
        'tanggal_unggah' => $overrides['submitted_at'] ?? now()->subHours(3),
    ]);

    return compact('user', 'profile', 'ktp', 'selfie');
}

// ─────────────────────────────────────────────────────────────────────────────
// Security & Authorization
// ─────────────────────────────────────────────────────────────────────────────

it('blocks unauthenticated and non-admin access to verification pages, details, documents, and decisions', function (): void {
    Storage::fake('local');
    ['profile' => $umkm, 'document' => $umkmDoc] = makeUmkmSubmission();
    ['profile' => $investor, 'ktp' => $invDoc] = makeInvestorSubmission();

    $this->get(route('admin.umkm-verification'))->assertRedirect(route('admin.login'));
    $this->get(route('admin.investor-kyc'))->assertRedirect(route('admin.login'));
    $this->getJson(route('admin.umkm-verification.show', $umkm))->assertUnauthorized();
    $this->getJson(route('admin.investor-kyc.show', $investor))->assertUnauthorized();
    $this->get(route('admin.umkm-verification.document', $umkmDoc))->assertRedirect(route('admin.login'));
    $this->get(route('admin.investor-kyc.document', $invDoc))->assertRedirect(route('admin.login'));
    $this->postJson(route('admin.umkm-verification.decide', $umkm), ['decision' => 'approve'])->assertUnauthorized();
    $this->postJson(route('admin.investor-kyc.decide', $investor), ['decision' => 'approve'])->assertUnauthorized();

    $customerRole = Role::query()->firstOrCreate(['nama_role' => 'customer']);
    $customer = User::query()->create([
        'nama' => 'Pelanggan Biasa',
        'email' => 'customer-unauth@example.test',
        'password' => 'password123',
        'status_akun' => 'aktif',
    ]);
    $customer->roles()->attach($customerRole->getKey(), ['tanggal_aktif' => now()]);

    $this->actingAs($customer)->get(route('admin.umkm-verification'))->assertRedirect(route('admin.login'));
    $this->actingAs($customer)->get(route('admin.investor-kyc'))->assertRedirect(route('admin.login'));
});

// ─────────────────────────────────────────────────────────────────────────────
// Dynamic Admin Identity Integration
// ─────────────────────────────────────────────────────────────────────────────

it('displays the logged-in admin name and initials across verification pages without hardcoding Admin UMatch', function (): void {
    $admin = makeAdmin('swasti', 'Muhammad Rizky');

    $this->actingAs($admin)
        ->get(route('admin.umkm-verification'))
        ->assertOk()
        ->assertSee('Muhammad Rizky')
        ->assertSee('MR')
        ->assertDontSee('Admin UMatch');

    $this->actingAs($admin)
        ->get(route('admin.investor-kyc'))
        ->assertOk()
        ->assertSee('Muhammad Rizky')
        ->assertSee('MR')
        ->assertDontSee('Admin UMatch');
});

// ─────────────────────────────────────────────────────────────────────────────
// UMKM Verification Flow
// ─────────────────────────────────────────────────────────────────────────────

it('lists real UMKM submissions, computes real-time stats, and filters by search and status', function (): void {
    Storage::fake('local');
    $admin = makeAdmin('griselda');
    makeUmkmSubmission(['nama_usaha' => 'Kopi Lereng Arjuna', 'owner_name' => 'Ratna Permadi', 'status_verifikasi' => 'pending']);
    makeUmkmSubmission(['nama_usaha' => 'Batik Giri Kencana', 'owner_name' => 'Budi Santoso', 'status_verifikasi' => 'verified']);

    $this->actingAs($admin)
        ->get(route('admin.umkm-verification'))
        ->assertOk()
        ->assertSee('Kopi Lereng Arjuna')
        ->assertSee('Ratna Permadi')
        ->assertSee('1 dokumen')
        ->assertSee('Batik Giri Kencana');

    $this->actingAs($admin)
        ->getJson(route('admin.umkm-verification', ['q' => 'Arjuna', 'status' => 'pending']))
        ->assertOk()
        ->assertJsonPath('stats.pending_count', 1)
        ->assertJsonCount(1, 'rows')
        ->assertJsonPath('rows.0.nama_usaha', 'Kopi Lereng Arjuna');
});

it('allows an admin to view UMKM details, stream private document, and approve UMKM with audit log & investor sync', function (): void {
    Storage::fake('local');
    $admin = makeAdmin('laura');
    ['user' => $umkmUser, 'profile' => $umkm, 'document' => $doc] = makeUmkmSubmission([
        'nama_usaha' => 'Tenun Svara Timur',
        'owner_name' => 'Maria Neno',
    ]);

    $this->actingAs($admin)
        ->getJson(route('admin.umkm-verification.show', $umkm))
        ->assertOk()
        ->assertJsonPath('nama_usaha', 'Tenun Svara Timur')
        ->assertJsonPath('owner.nama', 'Maria Neno')
        ->assertJsonCount(1, 'documents');

    $this->actingAs($admin)
        ->get(route('admin.umkm-verification.document', $doc))
        ->assertOk();

    $this->actingAs($admin)
        ->postJson(route('admin.umkm-verification.decide', $umkm), [
            'decision' => 'approve',
            'expected_status' => 'pending',
        ])
        ->assertOk()
        ->assertJsonPath('status.key', 'verified');

    expect($umkm->refresh()->status_verifikasi)->toBe('verified')
        ->and((int) $umkm->reviewed_by)->toBe((int) $admin->getKey())
        ->and($umkm->reviewed_at)->not->toBeNull();

    $log = VerificationLog::query()->where('verifiable_type', 'umkm')->where('verifiable_id', $umkm->getKey())->first();
    expect($log)->not->toBeNull()
        ->and($log->admin_name)->toBe('Laura')
        ->and($log->action)->toBe('approved')
        ->and($log->previous_status)->toBe('pending')
        ->and($log->new_status)->toBe('verified');

    $notif = UserNotification::query()->where('user_id', $umkmUser->getKey())->where('jenis', 'kyb')->first();
    expect($notif)->not->toBeNull();

    // Appears on Investor Explore automatically once verified
    $investorRole = Role::query()->firstOrCreate(['nama_role' => 'investor']);
    $investorUser = User::query()->create(['nama' => 'Inv', 'email' => 'inv-see@example.test', 'password' => 'secret', 'status_akun' => 'aktif']);
    $investorUser->roles()->attach($investorRole->getKey(), ['tanggal_aktif' => now()]);

    $this->actingAs($investorUser)
        ->get(route('investor.explore'))
        ->assertOk()
        ->assertSee('Tenun Svara Timur');

    // History appears on UMKM Verification page
    $this->actingAs($admin)
        ->get(route('admin.umkm-verification'))
        ->assertOk()
        ->assertSee('Tenun Svara Timur · Disetujui')
        ->assertSee('oleh Laura');
});

it('requires a reason when rejecting or requesting UMKM revision and persists it for the owner', function (): void {
    Storage::fake('local');
    $admin = makeAdmin('nicolas');
    ['user' => $umkmUser, 'profile' => $umkm] = makeUmkmSubmission(['nama_usaha' => 'Kayu Kata Studio']);

    $this->actingAs($admin)
        ->postJson(route('admin.umkm-verification.decide', $umkm), [
            'decision' => 'reject',
            'reason' => '',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('reason');

    $this->actingAs($admin)
        ->postJson(route('admin.umkm-verification.decide', $umkm), [
            'decision' => 'revision',
            'reason' => 'Foto dokumen NIB buram, mohon unggah ulang scan yang jelas.',
            'expected_status' => 'pending',
        ])
        ->assertOk()
        ->assertJsonPath('status.key', 'revision_required');

    expect($umkm->refresh()->status_verifikasi)->toBe('revision_required')
        ->and($umkm->catatan_verifikasi)->toBe('Foto dokumen NIB buram, mohon unggah ulang scan yang jelas.');

    $this->actingAs($umkmUser)
        ->get(route('umkm.store'))
        ->assertOk()
        ->assertSee('Foto dokumen NIB buram, mohon unggah ulang scan yang jelas.');

    // Concurrency guard prevents double-processing with stale expected_status
    $this->actingAs($admin)
        ->postJson(route('admin.umkm-verification.decide', $umkm), [
            'decision' => 'approve',
            'expected_status' => 'pending',
        ])
        ->assertStatus(409);
});

// ─────────────────────────────────────────────────────────────────────────────
// Investor KYC Verification Flow
// ─────────────────────────────────────────────────────────────────────────────

it('lists real investor KYC submissions with honest face verification status and filters', function (): void {
    Storage::fake('local');
    $admin = makeAdmin('griselda');
    makeInvestorSubmission(['nama' => 'Arif Mahendra', 'email' => 'arif@investor.test', 'tingkat_risiko' => 'Moderat']);
    makeInvestorSubmission(['nama' => 'Dimas Santoso', 'email' => 'dimas@investor.test', 'tingkat_risiko' => 'Konservatif', 'status_verifikasi' => 'verified']);

    $this->actingAs($admin)
        ->get(route('admin.investor-kyc'))
        ->assertOk()
        ->assertSee('Arif Mahendra')
        ->assertSee('arif@investor.test')
        ->assertSee('Profil risiko: Moderat')
        ->assertSee('Belum diproses')
        ->assertDontSee('98.7%');

    $this->actingAs($admin)
        ->getJson(route('admin.investor-kyc', ['q' => 'Arif', 'status' => 'pending']))
        ->assertOk()
        ->assertJsonPath('stats.pending_count', 1)
        ->assertJsonCount(1, 'rows')
        ->assertJsonPath('rows.0.nama', 'Arif Mahendra');
});

it('approves, rejects, and supports investor KYC resubmission with full audit trail', function (): void {
    Storage::fake('local');
    $admin = makeAdmin('swasti');
    ['user' => $invUser, 'profile' => $investor, 'ktp' => $ktp] = makeInvestorSubmission([
        'nama' => 'Keisha Adjani',
        'email' => 'keisha@investor.test',
    ]);

    $this->actingAs($admin)
        ->getJson(route('admin.investor-kyc.show', $investor))
        ->assertOk()
        ->assertJsonPath('nama', 'Keisha Adjani')
        ->assertJsonPath('nik', '3201010101900001')
        ->assertJsonCount(2, 'documents');

    $this->actingAs($admin)
        ->get(route('admin.investor-kyc.document', $ktp))
        ->assertOk();

    // Request revision with mandatory reason
    $this->actingAs($admin)
        ->postJson(route('admin.investor-kyc.decide', $investor), [
            'decision' => 'revision',
            'reason' => 'Foto selfie kurang terang, silakan ulangi dengan pencahayaan cukup.',
            'expected_status' => 'pending',
        ])
        ->assertOk()
        ->assertJsonPath('status.key', 'revision_required');

    expect($investor->refresh()->status_verifikasi)->toBe('revision_required');

    // Investor sees reason & can resubmit KYC
    $this->actingAs($invUser)
        ->get(route('investor.kyc'))
        ->assertOk()
        ->assertSee('Status: Perlu Perbaikan')
        ->assertSee('Foto selfie kurang terang, silakan ulangi dengan pencahayaan cukup.')
        ->assertSee('Kirim Data KYC');

    $this->actingAs($invUser)
        ->post(route('investor.kyc.store'), [
            'nik' => '3201010101900001',
            'pekerjaan' => 'Analis Investasi',
            'penghasilan' => 25000000,
            'jenis_investor' => 'Individu',
            'tingkat_risiko' => 'Moderat',
            'tujuan_investasi' => 'Mendukung UMKM lokal',
            'ktp' => UploadedFile::fake()->create('ktp-new.jpg', 100, 'image/jpeg'),
            'selfie' => UploadedFile::fake()->create('selfie-new.jpg', 100, 'image/jpeg'),
        ])
        ->assertRedirect(route('investor.kyc'));

    expect($investor->refresh()->status_verifikasi)->toBe('pending');

    // Admin approves resubmitted KYC
    $this->actingAs($admin)
        ->postJson(route('admin.investor-kyc.decide', $investor), [
            'decision' => 'approve',
            'expected_status' => 'pending',
        ])
        ->assertOk()
        ->assertJsonPath('status.key', 'verified');

    expect(VerificationLog::query()->where('verifiable_type', 'investor')->where('verifiable_id', $investor->getKey())->count())->toBe(2);

    $this->actingAs($invUser)
        ->get(route('investor.kyc'))
        ->assertOk()
        ->assertSee('Status: Terverifikasi');
});

it('handles missing local document gracefully with 404', function (): void {
    Storage::fake('local');
    $admin = makeAdmin('griselda');
    ['document' => $doc] = makeUmkmSubmission();

    Storage::disk('local')->delete($doc->file_dokumen);

    $this->actingAs($admin)
        ->get(route('admin.umkm-verification.document', $doc))
        ->assertNotFound();
});
