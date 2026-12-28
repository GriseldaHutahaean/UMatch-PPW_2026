<?php

use App\Models\InvestmentOffer;
use App\Models\InvestorProfile;
use App\Models\Role;
use App\Models\UmkmProfile;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32)), 'services.midtrans.server_key' => null]);
    $this->withoutVite();
});

function manageInvestor(string $email = 'manage-investor@example.test'): User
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
        'status_verifikasi' => 'verified',
    ]);

    return $user;
}

function manageOffer(User $investor, string $status = 'menunggu', string $businessName = 'Dapur Batak'): InvestmentOffer
{
    $owner = User::query()->firstOrCreate(
        ['email' => str($businessName)->slug().'-manage@example.test'],
        ['nama' => "Pemilik {$businessName}", 'password' => 'secret-password', 'status_akun' => 'aktif'],
    );
    $owner->roles()->syncWithoutDetaching([Role::query()->firstOrCreate(['nama_role' => 'umkm'])->getKey() => ['tanggal_aktif' => now()]]);
    $umkm = UmkmProfile::query()->firstOrCreate(
        ['user_id' => $owner->getKey()],
        ['nama_usaha' => $businessName, 'kategori_usaha' => 'Makanan', 'status_verifikasi' => 'verified', 'terima_investasi' => true, 'target_pendanaan' => 100000000],
    );

    return InvestmentOffer::factory()->create([
        'investor_profile_id' => $investor->investorProfile->getKey(),
        'umkm_profile_id' => $umkm->getKey(),
        'jumlah_penawaran' => 50000000,
        'skema_investasi' => '15% ekuitas',
        'status_penawaran' => $status,
    ]);
}

it('changes the amount and equity of a waiting offer and notifies the UMKM', function (): void {
    $investor = manageInvestor();
    $offer = manageOffer($investor);

    test()->actingAs($investor)
        ->patch(route('investor.offers.update', $offer), ['jumlah_penawaran' => 70000000, 'persentase_ekuitas' => 20])
        ->assertRedirect(route('investor.offers'))
        ->assertSessionHas('status');

    expect((float) $offer->refresh()->jumlah_penawaran)->toBe(70000000.0)
        ->and($offer->skema_investasi)->toBe('20% ekuitas')
        ->and($offer->status_penawaran)->toBe('menunggu');

    $notification = UserNotification::query()->where('user_id', $offer->umkmProfile->user_id)->sole();
    expect($notification->judul)->toBe('Tawaran investasi diperbarui')
        ->and($notification->isi)->toContain('Budi Investor', 'Rp 70.000.000', '20% ekuitas');
});

it('does not notify the UMKM when nothing was changed', function (): void {
    $investor = manageInvestor();
    $offer = manageOffer($investor);

    test()->actingAs($investor)
        ->patch(route('investor.offers.update', $offer), ['jumlah_penawaran' => 50000000, 'persentase_ekuitas' => 15])
        ->assertRedirect(route('investor.offers'))
        ->assertSessionHas('status', 'Tidak ada perubahan pada tawaran.');

    expect(UserNotification::query()->count())->toBe(0);
});

it('cancels a waiting offer, keeps it as cancelled and notifies the UMKM', function (): void {
    $investor = manageInvestor();
    $offer = manageOffer($investor);

    test()->actingAs($investor)
        ->patch(route('investor.offers.cancel', $offer))
        ->assertRedirect(route('investor.offers'))
        ->assertSessionHas('status');

    expect($offer->refresh()->status_penawaran)->toBe('dibatalkan')
        ->and(InvestmentOffer::query()->count())->toBe(1);

    $notification = UserNotification::query()->where('user_id', $offer->umkmProfile->user_id)->sole();
    expect($notification->judul)->toBe('Tawaran investasi dibatalkan')
        ->and($notification->isi)->toContain('Budi Investor', 'Rp 50.000.000', '15% ekuitas');
});

it('does not change or cancel an offer the UMKM already answered', function (string $status): void {
    $investor = manageInvestor();
    $offer = manageOffer($investor, $status);

    test()->actingAs($investor)
        ->patch(route('investor.offers.update', $offer), ['jumlah_penawaran' => 70000000, 'persentase_ekuitas' => 20])
        ->assertRedirect(route('investor.offers'))
        ->assertSessionHas('error');
    test()->actingAs($investor)
        ->patch(route('investor.offers.cancel', $offer))
        ->assertRedirect(route('investor.offers'))
        ->assertSessionHas('error');

    expect($offer->refresh()->status_penawaran)->toBe($status)
        ->and((float) $offer->jumlah_penawaran)->toBe(50000000.0)
        ->and(UserNotification::query()->count())->toBe(0);
})->with(['diterima', 'ditolak', 'dibatalkan']);

it('does not let an investor change or cancel the offer of another investor', function (): void {
    $owner = manageInvestor();
    $intruder = manageInvestor('intruder-manage@example.test');
    $offer = manageOffer($owner);

    test()->actingAs($intruder)->patch(route('investor.offers.update', $offer), ['jumlah_penawaran' => 70000000, 'persentase_ekuitas' => 20])->assertNotFound();
    test()->actingAs($intruder)->patch(route('investor.offers.cancel', $offer))->assertNotFound();

    expect($offer->refresh()->status_penawaran)->toBe('menunggu')->and((float) $offer->jumlah_penawaran)->toBe(50000000.0);
});

it('validates the changed offer like a new offer', function (array $input, string $field): void {
    $investor = manageInvestor();
    $offer = manageOffer($investor);

    test()->actingAs($investor)
        ->patch(route('investor.offers.update', $offer), $input + ['jumlah_penawaran' => 70000000, 'persentase_ekuitas' => 20])
        ->assertRedirect(route('investor.offers'))
        ->assertSessionHasErrors($field);

    expect((float) $offer->refresh()->jumlah_penawaran)->toBe(50000000.0);
})->with([
    'amount below minimum' => [['jumlah_penawaran' => 999999], 'jumlah_penawaran'],
    'amount above maximum' => [['jumlah_penawaran' => 10_000_000_001], 'jumlah_penawaran'],
    'amount not a number' => [['jumlah_penawaran' => 'banyak'], 'jumlah_penawaran'],
    'equity zero' => [['persentase_ekuitas' => 0], 'persentase_ekuitas'],
    'equity of one hundred' => [['persentase_ekuitas' => 100], 'persentase_ekuitas'],
]);

it('shows the change and cancel controls only on waiting offers', function (): void {
    $investor = manageInvestor();
    $waiting = manageOffer($investor, 'menunggu', 'Dapur Menunggu');
    $accepted = manageOffer($investor, 'diterima', 'Toko Diterima');
    $cancelled = manageOffer($investor, 'dibatalkan', 'Toko Batal');

    test()->actingAs($investor)->get(route('investor.offers'))
        ->assertOk()
        ->assertSee('action="'.route('investor.offers.update', $waiting).'"', false)
        ->assertSee('action="'.route('investor.offers.cancel', $waiting).'"', false)
        ->assertDontSee('action="'.route('investor.offers.update', $accepted).'"', false)
        ->assertDontSee('action="'.route('investor.offers.cancel', $cancelled).'"', false);
});

it('prefills the change form with the current offer', function (): void {
    $investor = manageInvestor();
    manageOffer($investor);

    test()->actingAs($investor)->get(route('investor.offers'))
        ->assertOk()
        ->assertSee('value="50000000"', false)
        ->assertSee('value="15"', false);
});

it('lists cancelled offers with their own badge and filter', function (): void {
    $investor = manageInvestor();
    manageOffer($investor, 'dibatalkan', 'Toko Batal');
    manageOffer($investor, 'menunggu', 'Dapur Menunggu');

    test()->actingAs($investor)->get(route('investor.offers', ['status' => 'dibatalkan']))
        ->assertOk()
        ->assertSee('Toko Batal')
        ->assertSee('Dibatalkan')
        ->assertDontSee('Dapur Menunggu');

    test()->actingAs($investor)->get(route('investor.dashboard'))->assertOk()->assertSee('Dibatalkan');
});

it('allows a new offer to the same UMKM after cancelling', function (): void {
    $investor = manageInvestor();
    $offer = manageOffer($investor);

    test()->actingAs($investor)->patch(route('investor.offers.cancel', $offer));
    test()->actingAs($investor)
        ->post(route('investor.umkms.offers.store', $offer->umkmProfile), ['jumlah_penawaran' => 20000000, 'persentase_ekuitas' => 10])
        ->assertRedirect(route('investor.offers'))
        ->assertSessionHas('status');

    expect(InvestmentOffer::query()->where('status_penawaran', 'menunggu')->count())->toBe(1);
});

it('keeps the UMKM from accepting an offer that was cancelled', function (): void {
    $investor = manageInvestor();
    $offer = manageOffer($investor);
    test()->actingAs($investor)->patch(route('investor.offers.cancel', $offer));

    test()->actingAs($offer->umkmProfile->user)
        ->patch(route('umkm.investors.update', $offer), ['status_penawaran' => 'diterima'])
        ->assertStatus(422);

    expect($offer->refresh()->status_penawaran)->toBe('dibatalkan');
});

it('only lets investors change or cancel offers', function (): void {
    $investor = manageInvestor();
    $offer = manageOffer($investor);
    $customer = User::query()->create(['nama' => 'Customer', 'email' => 'customer-manage@example.test', 'password' => 'secret-password', 'status_akun' => 'aktif']);
    $customer->roles()->attach(Role::query()->firstOrCreate(['nama_role' => 'customer'])->getKey(), ['tanggal_aktif' => now()]);

    test()->actingAs($customer)->patch(route('investor.offers.update', $offer), ['jumlah_penawaran' => 70000000, 'persentase_ekuitas' => 20])->assertForbidden();
    test()->actingAs($customer)->patch(route('investor.offers.cancel', $offer))->assertForbidden();

    expect($offer->refresh()->status_penawaran)->toBe('menunggu');
});
