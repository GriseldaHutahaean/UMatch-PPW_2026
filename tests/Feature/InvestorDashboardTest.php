<?php

use App\Models\Faq;
use App\Models\FinancialCategory;
use App\Models\InvestmentOffer;
use App\Models\InvestorProfile;
use App\Models\Role;
use App\Models\UmkmProfile;
use App\Models\User;
use Database\Seeders\FaqSeeder;
use Database\Seeders\InvestmentOfferSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
    $this->withoutVite();
});

function createUserWithRole(string $roleName, string $email): User
{
    $user = User::query()->create([
        'nama' => 'Pak Investor',
        'email' => $email,
        'password' => 'secret-password',
        'status_akun' => 'aktif',
    ]);
    $role = Role::query()->firstOrCreate(['nama_role' => $roleName]);
    $user->roles()->attach($role->getKey(), ['tanggal_aktif' => now()]);

    return $user;
}

it('shows the investor dashboard with the risk profile of the investor', function (): void {
    $user = createUserWithRole('investor', 'investor@example.test');
    InvestorProfile::query()->create([
        'user_id' => $user->getKey(),
        'nik' => '1234567890123456',
        'pekerjaan' => 'Wiraswasta',
        'penghasilan' => 10000000,
        'jenis_investor' => 'Individu',
        'tingkat_risiko' => 'Moderat',
        'tujuan_investasi' => 'Pertumbuhan modal',
        'status_verifikasi' => 'verified',
    ]);

    $this->actingAs($user)
        ->get(route('investor.dashboard'))
        ->assertOk()
        ->assertSee('Dashboard Investor')
        ->assertSee('Profil Risiko: Moderat')
        ->assertDontSee('Total Investasi')
        ->assertDontSee('Alokasi Investasi')
        ->assertSeeInOrder(['Tawaran Investasi Terbaru', 'Menu'])
        ->assertSeeInOrder(['Jelajahi UMKM', 'Portofolio', 'Tawaran Saya', 'Bantuan']);
});

it('searches UMKM from the header search box', function (): void {
    $user = createUserWithRole('investor', 'header-search@example.test');

    $this->actingAs($user)
        ->get(route('investor.dashboard'))
        ->assertSee('action="'.route('investor.explore').'" role="search"', false);
});

it('shows the current month revenue of a verified UMKM', function (): void {
    $user = createUserWithRole('investor', 'revenue@example.test');
    $umkm = createUmkmProfile('Dapur Batak', 'Makanan', 'verified');
    $category = FinancialCategory::query()->create(['nama_kategori' => 'Penjualan', 'jenis' => 'pemasukan']);

    foreach ([
        ['pemasukan', 1500000, now()],
        ['pemasukan', 500000, now()->startOfMonth()],
        ['pengeluaran', 900000, now()],
        ['pemasukan', 7000000, now()->subMonthsNoOverflow()],
    ] as [$type, $amount, $date]) {
        $umkm->financialTransactions()->create([
            'fin_category_id' => $category->getKey(),
            'jenis' => $type,
            'nominal' => $amount,
            'tanggal' => $date->toDateString(),
        ]);
    }

    $this->actingAs($user)
        ->get(route('investor.explore'))
        ->assertSee('Rp 2.000.000');
});

it('tells the investor when a UMKM has no transaction data', function (): void {
    $user = createUserWithRole('investor', 'no-revenue@example.test');
    createUmkmProfile('Toko Baru', 'Makanan', 'verified');

    $this->actingAs($user)
        ->get(route('investor.explore'))
        ->assertSee('Belum ada data transaksi');
});

it('does not show any KYC status on the dashboard', function (): void {
    $user = createUserWithRole('investor', 'pending-investor@example.test');
    InvestorProfile::query()->create([
        'user_id' => $user->getKey(),
        'nik' => '1234567890123456',
        'pekerjaan' => 'Wiraswasta',
        'penghasilan' => 10000000,
        'jenis_investor' => 'Individu',
        'tingkat_risiko' => 'Agresif',
        'tujuan_investasi' => 'Pertumbuhan modal',
        'status_verifikasi' => 'pending',
    ]);

    $this->actingAs($user)
        ->get(route('investor.dashboard'))
        ->assertOk()
        ->assertDontSee('KYC');
});

it('forbids users without the investor role from the investor dashboard', function (): void {
    $customer = createUserWithRole('customer', 'customer@example.test');

    $this->actingAs($customer)
        ->get(route('investor.dashboard'))
        ->assertForbidden();
});

it('redirects guests away from the investor dashboard', function (): void {
    $this->get(route('investor.dashboard'))
        ->assertRedirect();
});

it('sends an investor to the investor dashboard after login', function (): void {
    $user = createUserWithRole('investor', 'login-investor@example.test');

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('investor.dashboard'));
});

function createUmkmProfile(string $businessName, string $category, string $status, bool $acceptsInvestment = true, string $address = 'Balige'): UmkmProfile
{
    $owner = createUserWithRole('umkm', Str::slug($businessName).'@example.test');

    return UmkmProfile::query()->create([
        'user_id' => $owner->getKey(),
        'nama_usaha' => $businessName,
        'kategori_usaha' => $category,
        'alamat_usaha' => $address,
        'status_verifikasi' => $status,
        'terima_investasi' => $acceptsInvestment,
    ]);
}

it('links the Jelajah UMKM quick action on the dashboard to the explore page', function (): void {
    $user = createUserWithRole('investor', 'quick-action@example.test');

    $this->actingAs($user)
        ->get(route('investor.dashboard'))
        ->assertOk()
        ->assertSee('href="'.route('investor.explore').'"', false);
});

it('lists UMKM regardless of legacy verification status on the explore page', function (): void {
    $user = createUserWithRole('investor', 'explorer@example.test');
    createUmkmProfile('Dapur Batak', 'Makanan', 'verified');
    createUmkmProfile('Toko Pending', 'Makanan', 'pending');
    createUmkmProfile('Toko Ditolak', 'Makanan', 'rejected');

    $this->actingAs($user)
        ->get(route('investor.explore'))
        ->assertOk()
        ->assertSee('Dapur Batak')
        ->assertSee('Toko Pending')
        ->assertSee('Toko Ditolak')
        ->assertSee('3 UMKM ditemukan');
});

it('shows whether a verified UMKM is open for funding', function (): void {
    $user = createUserWithRole('investor', 'funding@example.test');
    createUmkmProfile('Kopi Terbuka', 'Minuman', 'verified', true);
    createUmkmProfile('Kopi Tertutup', 'Minuman', 'verified', false);

    $this->actingAs($user)
        ->get(route('investor.explore'))
        ->assertSee('Pendanaan terbuka')
        ->assertSee('Pendanaan tertutup');
});

it('filters the explore page by search keyword and category', function (): void {
    $user = createUserWithRole('investor', 'filter@example.test');
    createUmkmProfile('Dapur Batak', 'Makanan', 'verified', true, 'Balige');
    $publicStore = createUmkmProfile('Tenun Ulos', 'Kerajinan', 'verified', true, 'Alamat privat');
    $publicStore->store_settings = ['alamat' => ['kota' => 'Sibolga', 'lokasi_publik' => '1']];
    $publicStore->save();

    $this->actingAs($user)
        ->get(route('investor.explore', ['q' => 'Sibolga']))
        ->assertSee('Tenun Ulos')
        ->assertDontSee('Dapur Batak');

    $this->actingAs($user)
        ->get(route('investor.explore', ['kategori' => 'Makanan']))
        ->assertSee('Dapur Batak')
        ->assertDontSee('Tenun Ulos');
});

it('shows an empty state when no verified UMKM matches', function (): void {
    $user = createUserWithRole('investor', 'empty@example.test');

    $this->actingAs($user)
        ->get(route('investor.explore', ['q' => 'tidak-ada']))
        ->assertOk()
        ->assertSee('Belum ada UMKM yang cocok');
});

it('forbids users without the investor role from the explore page', function (): void {
    $customer = createUserWithRole('customer', 'customer-explore@example.test');

    $this->actingAs($customer)
        ->get(route('investor.explore'))
        ->assertForbidden();
});

function createInvestorProfile(User $user): InvestorProfile
{
    return InvestorProfile::query()->create([
        'user_id' => $user->getKey(),
        'nik' => '1234567890123456',
        'pekerjaan' => 'Wiraswasta',
        'penghasilan' => 10000000,
        'jenis_investor' => 'Individu',
        'tingkat_risiko' => 'Moderat',
        'tujuan_investasi' => 'Pertumbuhan modal',
        'status_verifikasi' => 'verified',
    ]);
}

it('links the Tawaran Saya quick action and Tawaran menu to the offers page', function (): void {
    $user = createUserWithRole('investor', 'offer-links@example.test');

    $this->actingAs($user)
        ->get(route('investor.dashboard'))
        ->assertOk()
        ->assertSee('href="'.route('investor.offers').'"', false);
});

it('lists only the offers that belong to the logged in investor', function (): void {
    $user = createUserWithRole('investor', 'my-offers@example.test');
    $otherUser = createUserWithRole('investor', 'other-offers@example.test');
    InvestmentOffer::factory()->create([
        'investor_profile_id' => createInvestorProfile($user)->getKey(),
        'umkm_profile_id' => createUmkmProfile('Dapur Batak', 'Makanan', 'verified')->getKey(),
        'jumlah_penawaran' => 50000000,
        'skema_investasi' => '15% ekuitas',
    ]);
    InvestmentOffer::factory()->create([
        'investor_profile_id' => createInvestorProfile($otherUser)->getKey(),
        'umkm_profile_id' => createUmkmProfile('Toko Orang Lain', 'Makanan', 'verified')->getKey(),
    ]);

    $this->actingAs($user)
        ->get(route('investor.offers'))
        ->assertOk()
        ->assertSee('Dapur Batak')
        ->assertSee('Rp 50.000.000')
        ->assertSee('15% ekuitas')
        ->assertSee('1 tawaran investasi dikirim ke UMKM')
        ->assertDontSee('Toko Orang Lain');
});

it('filters offers by status', function (): void {
    $user = createUserWithRole('investor', 'status-offers@example.test');
    $profile = createInvestorProfile($user);
    InvestmentOffer::factory()->create([
        'investor_profile_id' => $profile->getKey(),
        'umkm_profile_id' => createUmkmProfile('Kopi Menunggu', 'Minuman', 'verified')->getKey(),
    ]);
    InvestmentOffer::factory()->accepted()->create([
        'investor_profile_id' => $profile->getKey(),
        'umkm_profile_id' => createUmkmProfile('Tenun Diterima', 'Kerajinan', 'verified')->getKey(),
    ]);

    $this->actingAs($user)
        ->get(route('investor.offers', ['status' => 'diterima']))
        ->assertSee('Tenun Diterima')
        ->assertDontSee('Kopi Menunggu')
        ->assertSee('Semua (2)')
        ->assertSee('Menunggu (1)');
});

it('rejects an unknown offer status filter', function (): void {
    $user = createUserWithRole('investor', 'bad-status@example.test');

    $this->actingAs($user)
        ->get(route('investor.offers', ['status' => 'ngawur']))
        ->assertSessionHasErrors('status');
});

it('shows an empty state when the investor has no offers', function (): void {
    $user = createUserWithRole('investor', 'no-offers@example.test');

    $this->actingAs($user)
        ->get(route('investor.offers'))
        ->assertOk()
        ->assertSee('Kamu belum mengirim tawaran');
});

it('forbids users without the investor role from the offers page', function (): void {
    $customer = createUserWithRole('customer', 'customer-offers@example.test');

    $this->actingAs($customer)
        ->get(route('investor.offers'))
        ->assertForbidden();
});

it('seeds sample offers without creating duplicates', function (): void {
    createInvestorProfile(createUserWithRole('investor', 'seeded@example.test'));
    createUmkmProfile('Dapur Batak', 'Makanan', 'verified');

    $this->seed(InvestmentOfferSeeder::class);
    $this->seed(InvestmentOfferSeeder::class);

    expect(InvestmentOffer::query()->count())->toBe(1);
});

function createAdminFaq(string $question, ?string $targetRole = null, string $category = 'Akun'): Faq
{
    $admin = User::query()->firstWhere('email', 'faq-admin@example.test')
        ?? createUserWithRole('admin', 'faq-admin@example.test');

    return Faq::factory()->create([
        'user_id' => $admin->getKey(),
        'pertanyaan' => $question,
        'kategori' => $category,
        'target_role' => $targetRole,
    ]);
}

it('links the Bantuan menu to the help center', function (): void {
    $user = createUserWithRole('investor', 'help-links@example.test');

    $this->actingAs($user)
        ->get(route('investor.dashboard'))
        ->assertSee('href="'.route('investor.help').'"', false);
});

it('shows general and investor FAQ grouped by category', function (): void {
    $user = createUserWithRole('investor', 'help@example.test');
    createAdminFaq('Pertanyaan umum?');
    createAdminFaq('Pertanyaan investor?', 'investor', 'Investasi');
    createAdminFaq('Pertanyaan khusus UMKM?', 'umkm');

    $this->actingAs($user)
        ->get(route('investor.help'))
        ->assertOk()
        ->assertSeeInOrder(['Akun', 'Pertanyaan umum?', 'Investasi', 'Pertanyaan investor?'])
        ->assertDontSee('Pertanyaan khusus UMKM?');
});

it('shows the official contact even when there is no FAQ yet', function (): void {
    config(['umatch.support_email' => 'kontak@example.test']);
    $user = createUserWithRole('investor', 'help-empty@example.test');

    $this->actingAs($user)
        ->get(route('investor.help'))
        ->assertOk()
        ->assertSee('Belum ada FAQ')
        ->assertSee('mailto:kontak@example.test', false);
});

it('forbids users without the investor role from the investor help center', function (): void {
    $customer = createUserWithRole('customer', 'customer-help@example.test');

    $this->actingAs($customer)
        ->get(route('investor.help'))
        ->assertForbidden();
});

it('seeds the FAQ once under an admin account', function (): void {
    createUserWithRole('admin', 'seed-admin@example.test');

    $this->seed(FaqSeeder::class);
    $total = Faq::query()->count();
    $this->seed(FaqSeeder::class);

    expect($total)->toBeGreaterThan(0)
        ->and(Faq::query()->count())->toBe($total);
});

it('does not seed the FAQ when there is no admin account', function (): void {
    $this->seed(FaqSeeder::class);

    expect(Faq::query()->count())->toBe(0);
});

it('shows the three latest real offers of the investor on the dashboard', function (): void {
    $user = createUserWithRole('investor', 'dash-offers@example.test');
    $other = createUserWithRole('investor', 'dash-other@example.test');
    $profileId = createInvestorProfile($user)->getKey();

    foreach ([
        ['Usaha Terlama', 'menunggu', '-4 days', 10000000, '5% ekuitas'],
        ['Dapur Batak', 'menunggu', '-3 days', 50000000, '15% ekuitas'],
        ['Batik Toba', 'diterima', '-2 days', 30000000, '10% ekuitas'],
        ['Kerajinan Nusantara', 'ditolak', '-1 day', 15000000, '8% ekuitas'],
    ] as [$name, $status, $when, $amount, $scheme]) {
        InvestmentOffer::factory()->create([
            'investor_profile_id' => $profileId,
            'umkm_profile_id' => createUmkmProfile($name, 'Makanan', 'verified')->getKey(),
            'status_penawaran' => $status,
            'tanggal_pengajuan' => now()->modify($when),
            'jumlah_penawaran' => $amount,
            'skema_investasi' => $scheme,
        ]);
    }
    InvestmentOffer::factory()->create([
        'investor_profile_id' => createInvestorProfile($other)->getKey(),
        'umkm_profile_id' => createUmkmProfile('Toko Orang Lain', 'Makanan', 'verified')->getKey(),
        'tanggal_pengajuan' => now(),
    ]);

    $this->actingAs($user)
        ->get(route('investor.dashboard'))
        ->assertOk()
        ->assertSeeInOrder(['Kerajinan Nusantara', 'Rp 15.000.000', '8% ekuitas', 'Ditolak', 'Batik Toba', 'Rp 30.000.000', '10% ekuitas', 'Diterima', 'Dapur Batak', 'Rp 50.000.000', '15% ekuitas', 'Menunggu'])
        ->assertDontSee('Usaha Terlama')
        ->assertDontSee('Toko Orang Lain')
        ->assertDontSee('Belum ada tawaran investasi');
});

it('shows an empty state instead of sample offers when the investor has no offers', function (): void {
    $user = createUserWithRole('investor', 'dash-empty@example.test');
    createInvestorProfile($user);

    $this->actingAs($user)
        ->get(route('investor.dashboard'))
        ->assertOk()
        ->assertSee('Belum ada tawaran investasi')
        ->assertSee('href="'.route('investor.explore').'"', false)
        ->assertDontSee('Dapur Batak')
        ->assertDontSee('Batik Toba')
        ->assertDontSee('Kerajinan Nusantara');
});
