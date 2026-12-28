<?php

use App\Models\InvestmentOffer;
use App\Models\InvestorProfile;
use App\Models\Role;
use App\Models\UmkmProfile;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
    $this->withoutVite();
});

function offerInvestor(string $verificationStatus = 'verified', string $email = 'investor-offer@example.test'): User
{
    $user = User::query()->create(['nama' => 'Budi Investor', 'email' => $email, 'password' => 'secret-password', 'status_akun' => 'aktif']);
    $user->roles()->attach(Role::query()->firstOrCreate(['nama_role' => 'investor'])->getKey(), ['tanggal_aktif' => now()]);
    InvestorProfile::query()->create([
        'user_id' => $user->getKey(),
        'nik' => '1234567890123456',
        'pekerjaan' => 'Wiraswasta',
        'penghasilan' => 10000000,
        'jenis_investor' => 'Individu',
        'tingkat_risiko' => 'Moderat',
        'tujuan_investasi' => 'Pertumbuhan modal',
        'status_verifikasi' => $verificationStatus,
    ]);

    return $user;
}

function offerUmkm(string $name = 'Dapur Batak', bool $acceptsFunding = true, string $status = 'verified'): UmkmProfile
{
    $owner = User::query()->create(['nama' => "Pemilik {$name}", 'email' => str($name)->slug().'@example.test', 'password' => 'secret-password', 'status_akun' => 'aktif']);
    $owner->roles()->attach(Role::query()->firstOrCreate(['nama_role' => 'umkm'])->getKey(), ['tanggal_aktif' => now()]);

    return UmkmProfile::query()->create([
        'user_id' => $owner->getKey(),
        'nama_usaha' => $name,
        'kategori_usaha' => 'Makanan',
        'status_verifikasi' => $status,
        'terima_investasi' => $acceptsFunding,
        'target_pendanaan' => 10_000_000_000,
    ]);
}

/**
 * @param  array<string, mixed>  $data
 */
function sendOffer(User $investor, UmkmProfile $umkm, array $data = []): TestResponse
{
    return test()->actingAs($investor)->post(route('investor.umkms.offers.store', $umkm), $data + [
        'jumlah_penawaran' => 50000000,
        'persentase_ekuitas' => 15,
    ]);
}

it('lets a verified investor send an offer to a verified UMKM that is open for funding', function (): void {
    $investor = offerInvestor();
    $umkm = offerUmkm();

    sendOffer($investor, $umkm)
        ->assertRedirect(route('investor.offers'))
        ->assertSessionHas('status');

    $offer = InvestmentOffer::query()->sole();
    expect($offer->investor_profile_id)->toBe($investor->investorProfile->getKey())
        ->and($offer->umkm_profile_id)->toBe($umkm->getKey())
        ->and((float) $offer->jumlah_penawaran)->toBe(50000000.0)
        ->and($offer->skema_investasi)->toBe('15% ekuitas')
        ->and($offer->status_penawaran)->toBe('menunggu');

    test()->actingAs($investor)->get(route('investor.offers'))
        ->assertOk()
        ->assertSee('Dapur Batak')
        ->assertSee('15% ekuitas');
});

it('notifies the UMKM owner about the new offer', function (): void {
    $umkm = offerUmkm();

    sendOffer(offerInvestor(), $umkm);

    $notification = UserNotification::query()->where('user_id', $umkm->user_id)->sole();
    expect($notification->judul)->toBe('Tawaran investasi baru')
        ->and($notification->isi)->toContain('Budi Investor', 'Rp 50.000.000', '15% ekuitas')
        ->and($notification->status_baca)->toBeFalse();
});

it('shows the offer form to a verified investor on an UMKM open for funding', function (): void {
    $umkm = offerUmkm();

    test()->actingAs(offerInvestor())->get(route('investor.umkms.show', $umkm))
        ->assertOk()
        ->assertSee('id="tawaran"', false)
        ->assertSee('action="'.route('investor.umkms.offers.store', $umkm).'"', false)
        ->assertSee('Kirim Tawaran');
});

it('allows offers irrespective of legacy verification', function (string $status): void {
    $shop = offerUmkm();
    $investor = offerInvestor($status);
    sendOffer($investor, $shop)->assertSessionHas('status');
    expect(InvestmentOffer::query()->count())->toBe(1);
})->with(['pending', 'rejected']);

it('blocks users that have no investor profile', function (): void {
    $umkm = offerUmkm();
    $user = User::query()->create(['nama' => 'Tanpa Profil', 'email' => 'no-profile@example.test', 'password' => 'secret-password', 'status_akun' => 'aktif']);
    $user->roles()->attach(Role::query()->firstOrCreate(['nama_role' => 'investor'])->getKey(), ['tanggal_aktif' => now()]);

    test()->actingAs($user)->get(route('investor.umkms.show', $umkm))
        ->assertOk()
        ->assertSee('Profil investor belum tersedia')
        ->assertDontSee('action="'.route('investor.umkms.offers.store', $umkm).'"', false);

    sendOffer($user, $umkm)->assertSessionHas('error');

    expect(InvestmentOffer::query()->count())->toBe(0);
});

it('does not accept offers for an UMKM that closed its funding', function (): void {
    $umkm = offerUmkm('Batik Toba', acceptsFunding: false);
    $investor = offerInvestor();

    test()->actingAs($investor)->get(route('investor.umkms.show', $umkm))
        ->assertNotFound()
        ->assertDontSee('action="'.route('investor.umkms.offers.store', $umkm).'"', false);

    sendOffer($investor, $umkm)->assertSessionHas('error');

    expect(InvestmentOffer::query()->count())->toBe(0);
});

it('blocks a second offer while the first one still waits for a response', function (): void {
    $investor = offerInvestor();
    $umkm = offerUmkm();

    sendOffer($investor, $umkm)->assertSessionHas('status');
    sendOffer($investor, $umkm, ['jumlah_penawaran' => 20000000])->assertSessionHas('error');

    expect(InvestmentOffer::query()->count())->toBe(1)
        ->and(UserNotification::query()->count())->toBe(1);

    test()->actingAs($investor)->get(route('investor.umkms.show', $umkm))
        ->assertOk()
        ->assertSee('masih menunggu tanggapan UMKM')
        ->assertDontSee('action="'.route('investor.umkms.offers.store', $umkm).'"', false);
});

it('allows a new offer after the previous one was answered or belongs to another UMKM', function (): void {
    $investor = offerInvestor();
    $umkm = offerUmkm();
    $otherUmkm = offerUmkm('Batik Toba');
    $profileId = $investor->investorProfile->getKey();

    InvestmentOffer::factory()->rejected()->create(['investor_profile_id' => $profileId, 'umkm_profile_id' => $umkm->getKey()]);
    InvestmentOffer::factory()->create(['investor_profile_id' => $profileId, 'umkm_profile_id' => $otherUmkm->getKey()]);

    sendOffer($investor, $umkm)->assertSessionHas('status');

    expect(InvestmentOffer::query()->where('umkm_profile_id', $umkm->getKey())->count())->toBe(2);
});

it('lets another investor offer to the same UMKM independently', function (): void {
    $umkm = offerUmkm();

    sendOffer(offerInvestor(email: 'first@example.test'), $umkm)->assertSessionHas('status');
    sendOffer(offerInvestor(email: 'second@example.test'), $umkm)->assertSessionHas('status');

    expect(InvestmentOffer::query()->count())->toBe(2);
});

it('validates the offer amount and equity percentage', function (array $input, string $field): void {
    $umkm = offerUmkm();

    sendOffer(offerInvestor(), $umkm, $input)
        ->assertRedirect(route('investor.umkms.show', $umkm).'#tawaran')
        ->assertSessionHasErrors($field);

    expect(InvestmentOffer::query()->count())->toBe(0);
})->with([
    'amount empty' => [['jumlah_penawaran' => ''], 'jumlah_penawaran'],
    'amount not a number' => [['jumlah_penawaran' => 'banyak'], 'jumlah_penawaran'],
    'amount below minimum' => [['jumlah_penawaran' => 999999], 'jumlah_penawaran'],
    'amount above maximum' => [['jumlah_penawaran' => 10_000_000_001], 'jumlah_penawaran'],
    'equity empty' => [['persentase_ekuitas' => ''], 'persentase_ekuitas'],
    'equity zero' => [['persentase_ekuitas' => 0], 'persentase_ekuitas'],
    'equity of one hundred' => [['persentase_ekuitas' => 100], 'persentase_ekuitas'],
    'equity with decimals' => [['persentase_ekuitas' => '7.5'], 'persentase_ekuitas'],
]);

it('accepts the boundary values of the offer form', function (int $amount, int $equity): void {
    sendOffer(offerInvestor(), offerUmkm(), ['jumlah_penawaran' => $amount, 'persentase_ekuitas' => $equity])->assertSessionHasNoErrors();

    expect(InvestmentOffer::query()->sole()->skema_investasi)->toBe("{$equity}% ekuitas");
})->with([
    'lowest' => [1_000_000, 1],
    'highest' => [10_000_000_000, 49],
]);

it('accepts offers for an open UMKM without KYC', function (): void {
    $umkm = offerUmkm('Usaha Baru', status: 'pending');

    sendOffer(offerInvestor(), $umkm)->assertSessionHas('status');

    expect(InvestmentOffer::query()->count())->toBe(1);
});

it('only lets users with the investor role send offers', function (): void {
    $umkm = offerUmkm();
    $customer = User::query()->create(['nama' => 'Customer', 'email' => 'customer-offer@example.test', 'password' => 'secret-password', 'status_akun' => 'aktif']);
    $customer->roles()->attach(Role::query()->firstOrCreate(['nama_role' => 'customer'])->getKey(), ['tanggal_aktif' => now()]);

    sendOffer($customer, $umkm)->assertForbidden();

    expect(InvestmentOffer::query()->count())->toBe(0);
});

it('redirects guests to login instead of creating offers', function (): void {
    $umkm = offerUmkm();

    test()->post(route('investor.umkms.offers.store', $umkm), ['jumlah_penawaran' => 50000000, 'persentase_ekuitas' => 15])->assertRedirect();

    expect(InvestmentOffer::query()->count())->toBe(0);
});

it('lets the accepted offer continue into the investment flow', function (): void {
    $investor = offerInvestor();
    $umkm = offerUmkm();

    sendOffer($investor, $umkm);
    InvestmentOffer::query()->sole()->update(['status_penawaran' => 'diterima']);

    test()->actingAs($investor)->get(route('investor.offers'))
        ->assertOk()
        ->assertSee('Investasikan sekarang');
});

it('negotiates on one offer and reserves the agreed amount and equity even before payment', function (): void {
    $investor = offerInvestor();
    $shop = offerUmkm();
    $shop->update(['target_pendanaan' => 12000000]);
    sendOffer($investor, $shop, ['jumlah_penawaran' => 9000000, 'expected_return' => 8])->assertSessionHasNoErrors();
    $offer = InvestmentOffer::query()->sole();
    $counter = ['status_penawaran' => 'negosiasi', 'jumlah_penawaran' => 10000000, 'persentase_ekuitas' => 45, 'expected_return' => 7];
    $this->actingAs($shop->user)->patch(route('umkm.investors.update', $offer), $counter)->assertSessionHasNoErrors();
    sendOffer($investor, $shop, ['jumlah_penawaran' => 1000000])->assertSessionHas('error');
    $this->actingAs($shop->user)->patch(route('umkm.store.funding'), ['terima_investasi' => 0])->assertSessionHasNoErrors();
    $this->actingAs($investor)->getJson(route('investor.umkms.show', $shop))->assertNotFound();
    $this->actingAs($investor)->patch(route('investor.offers.respond', $offer), ['status_penawaran' => 'diterima', 'revision' => 0])->assertStatus(409);
    $this->patch(route('investor.offers.respond', $offer), ['status_penawaran' => 'diterima', 'revision' => 1])->assertSessionHasNoErrors();
    expect($offer->refresh()->status_penawaran)->toBe('diterima');
    $this->assertDatabaseCount('investment_offer_history', 3);
    $this->actingAs($shop->user)->patch(route('umkm.store.funding'), ['terima_investasi' => 1, 'target_pendanaan' => 12000000])->assertSessionHasNoErrors();
    $this->actingAs($investor)->getJson(route('investor.umkms.show', $shop))->assertExactJson(['amount' => 2000000, 'equity' => 4]);
    sendOffer($investor, $shop, ['jumlah_penawaran' => 2000001, 'persentase_ekuitas' => 4])->assertSessionHasErrors('jumlah_penawaran');
    sendOffer($investor, $shop, ['jumlah_penawaran' => 2000000, 'persentase_ekuitas' => 5])->assertSessionHasErrors('persentase_ekuitas');
    sendOffer($investor, $shop, ['jumlah_penawaran' => 2000000, 'persentase_ekuitas' => 4])->assertSessionHasNoErrors();
    expect(InvestmentOffer::query()->count())->toBe(2);
});

it('alternates counteroffers and only lets the recipient agree to the latest terms', function (): void {
    $shop = offerUmkm();
    $investor = offerInvestor();
    sendOffer($investor, $shop)->assertSessionHasNoErrors();
    $offer = InvestmentOffer::query()->sole();
    $terms = ['status_penawaran' => 'negosiasi', 'jumlah_penawaran' => 40000000, 'persentase_ekuitas' => 12, 'expected_return' => 9];
    $this->actingAs($shop->user)->patch(route('umkm.investors.update', $offer), $terms)->assertSessionHasNoErrors();
    $this->patch(route('umkm.investors.update', $offer), ['revision' => 1, 'status_penawaran' => 'diterima'])->assertForbidden();
    $this->actingAs($investor)->patch(route('investor.offers.respond', $offer), ['revision' => 1, 'expected_return' => 8] + $terms)->assertSessionHasNoErrors();
    $this->actingAs($shop->user)->patch(route('umkm.investors.update', $offer), ['revision' => 2, 'status_penawaran' => 'diterima'])->assertSessionHasNoErrors();
    expect($offer->refresh()->status_penawaran)->toBe('diterima')
        ->and((float) $offer->expected_return)->toBe(8.0);
    $this->assertDatabaseCount('investment_offers', 1);
    $this->assertDatabaseCount('investment_offer_history', 4);
});
