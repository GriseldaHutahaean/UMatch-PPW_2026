<?php

use App\Models\Investment;
use App\Models\InvestmentOffer;
use App\Models\InvestorProfile;
use App\Models\Role;
use App\Models\UmkmProfile;
use App\Models\User;
use App\Models\UserNotification;
use Database\Seeders\InvestmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32)), 'services.midtrans.server_key' => null]);
    $this->withoutVite();
});

function portfolioInvestor(string $email, string $roleName = 'investor'): User
{
    $user = User::query()->create(['nama' => 'Investor Uji', 'email' => $email, 'password' => 'secret-password', 'status_akun' => 'aktif']);
    $user->roles()->attach(Role::query()->firstOrCreate(['nama_role' => $roleName])->getKey(), ['tanggal_aktif' => now()]);

    if ($roleName === 'investor') {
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
    }

    return $user;
}

function portfolioOffer(User $investor, string $businessName, string $status = 'diterima', int $amount = 50000000): InvestmentOffer
{
    $owner = User::query()->create(['nama' => "Pemilik {$businessName}", 'email' => str($businessName)->slug().'@example.test', 'password' => 'secret-password', 'status_akun' => 'aktif']);
    $umkm = UmkmProfile::query()->create([
        'user_id' => $owner->getKey(),
        'nama_usaha' => $businessName,
        'kategori_usaha' => 'Makanan',
        'status_verifikasi' => 'verified',
        'terima_investasi' => true,
    ]);

    return InvestmentOffer::factory()->create([
        'investor_profile_id' => $investor->investorProfile->getKey(),
        'umkm_profile_id' => $umkm->getKey(),
        'jumlah_penawaran' => $amount,
        'skema_investasi' => '15% ekuitas',
        'status_penawaran' => $status,
    ]);
}

it('shows the Portofolio menu in the sidebar and on the dashboard', function (): void {
    $user = portfolioInvestor('menu@example.test');

    $this->actingAs($user)
        ->get(route('investor.dashboard'))
        ->assertOk()
        ->assertSee('href="'.route('investor.portfolio').'"', false);
});

it('shows an empty portfolio with a link to the offers', function (): void {
    $user = portfolioInvestor('empty@example.test');

    $this->actingAs($user)
        ->get(route('investor.portfolio'))
        ->assertOk()
        ->assertSee('Portofolio masih kosong')
        ->assertSee('Rp 0');
});

it('summarizes the investments and return of the logged in investor only', function (): void {
    $user = portfolioInvestor('summary@example.test');
    $other = portfolioInvestor('other-summary@example.test');
    Investment::factory()->create(['offer_id' => portfolioOffer($user, 'Dapur Batak', 'diterima', 60000000)->getKey(), 'nominal' => 60000000, 'return_diterima' => 6000000]);
    Investment::factory()->completed()->create(['offer_id' => portfolioOffer($user, 'Batik Toba', 'diterima', 40000000)->getKey(), 'nominal' => 40000000, 'return_diterima' => 6000000]);
    Investment::factory()->create(['offer_id' => portfolioOffer($other, 'Toko Orang Lain')->getKey()]);

    $this->actingAs($user)
        ->get(route('investor.portfolio'))
        ->assertOk()
        ->assertSee('Rp 100.000.000')
        ->assertSee('Rp 12.000.000')
        ->assertSee('12,0%')
        ->assertSee('2 UMKM')
        ->assertSeeInOrder(['Dapur Batak', '60%', 'Batik Toba', '40%'])
        ->assertDontSee('Toko Orang Lain');
});

it('filters the portfolio by status', function (): void {
    $user = portfolioInvestor('filter@example.test');
    Investment::factory()->create(['offer_id' => portfolioOffer($user, 'Dapur Aktif')->getKey()]);
    Investment::factory()->completed()->create(['offer_id' => portfolioOffer($user, 'Toko Selesai')->getKey()]);

    $response = $this->actingAs($user)
        ->get(route('investor.portfolio', ['status' => 'selesai']))
        ->assertSee('Toko Selesai')
        ->assertSee('Semua (2)')
        ->assertSee('Aktif (1)');

    expect(substr_count($response->getContent(), 'Nominal Investasi'))->toBe(1);

    $this->actingAs($user)
        ->get(route('investor.portfolio', ['status' => 'ngawur']))
        ->assertSessionHasErrors('status');
});

it('says when an investment has no return yet', function (): void {
    $user = portfolioInvestor('no-return@example.test');
    Investment::factory()->create(['offer_id' => portfolioOffer($user, 'Dapur Baru')->getKey()]);

    $this->actingAs($user)
        ->get(route('investor.portfolio'))
        ->assertSee('Belum ada return');
});

it('offers to invest only in accepted offers that are not invested yet', function (): void {
    $user = portfolioInvestor('invest-button@example.test');
    $accepted = portfolioOffer($user, 'Dapur Diterima');
    portfolioOffer($user, 'Toko Menunggu', 'menunggu');
    $invested = portfolioOffer($user, 'Toko Sudah');
    Investment::factory()->create(['offer_id' => $invested->getKey()]);

    $response = $this->actingAs($user)->get(route('investor.offers'))->assertOk();

    $response->assertSee(route('investor.offers.invest', $accepted), false)
        ->assertDontSee(route('investor.offers.invest', $invested), false)
        ->assertSee('Sudah diinvestasikan')
        ->assertSee('Pembayaran hanya simulasi');
    expect(substr_count($response->getContent(), 'Investasikan sekarang'))->toBe(1);
});

it('records the investment of an accepted offer, notifies the investor, and shows it in the portfolio', function (): void {
    $user = portfolioInvestor('invest@example.test');
    $offer = portfolioOffer($user, 'Dapur Batak', 'diterima', 75000000);

    $this->actingAs($user)
        ->post(route('investor.offers.invest', $offer))
        ->assertRedirect(route('investor.portfolio'))
        ->assertSessionHas('status');

    $investment = Investment::query()->firstWhere('offer_id', $offer->getKey());
    expect($investment)->not->toBeNull()
        ->and((float) $investment->nominal)->toBe(75000000.0)
        ->and($investment->status_investasi)->toBe('aktif')
        ->and($investment->return_diterima)->toBeNull();

    $notification = UserNotification::query()->firstWhere('user_id', $user->getKey());
    expect($notification->judul)->toBe('Investasi berhasil')
        ->and($notification->isi)->toContain('Rp 75.000.000')->toContain('Dapur Batak');

    $this->actingAs($user)->get(route('investor.portfolio'))->assertSee('Dapur Batak')->assertSee('Rp 75.000.000');
});

it('does not record the same offer twice', function (): void {
    $user = portfolioInvestor('twice@example.test');
    $offer = portfolioOffer($user, 'Dapur Batak');

    $this->actingAs($user)->post(route('investor.offers.invest', $offer));
    $this->actingAs($user)
        ->post(route('investor.offers.invest', $offer))
        ->assertRedirect(route('investor.offers'))
        ->assertSessionHas('error');

    expect(Investment::query()->count())->toBe(1)->and(UserNotification::query()->count())->toBe(1);
});

it('does not record offers that are waiting or rejected', function (string $status): void {
    $user = portfolioInvestor("status-{$status}@example.test");
    $offer = portfolioOffer($user, "Toko {$status}", $status);

    $this->actingAs($user)
        ->post(route('investor.offers.invest', $offer))
        ->assertRedirect(route('investor.offers'))
        ->assertSessionHas('error');

    expect(Investment::query()->count())->toBe(0);
})->with(['menunggu', 'ditolak']);

it('does not allow investing in the offer of another investor', function (): void {
    $owner = portfolioInvestor('owner@example.test');
    $intruder = portfolioInvestor('intruder@example.test');
    $offer = portfolioOffer($owner, 'Dapur Batak');

    $this->actingAs($intruder)->post(route('investor.offers.invest', $offer))->assertNotFound();

    expect(Investment::query()->count())->toBe(0);
});

it('forbids users without the investor role from the portfolio', function (): void {
    $customer = portfolioInvestor('customer@example.test', 'customer');

    $this->actingAs($customer)->get(route('investor.portfolio'))->assertForbidden();
});

it('seeds one active investment per accepted offer without duplicates', function (): void {
    $user = portfolioInvestor('seed@example.test');
    portfolioOffer($user, 'Dapur Diterima');
    portfolioOffer($user, 'Toko Menunggu', 'menunggu');

    $this->seed(InvestmentSeeder::class);
    $this->seed(InvestmentSeeder::class);

    expect(Investment::query()->count())->toBe(1)
        ->and(Investment::query()->first()->status_investasi)->toBe('aktif');
});

it('records the return received on an active investment and keeps it active', function (): void {
    $user = portfolioInvestor('record-return@example.test');
    $investment = Investment::factory()->create(['offer_id' => portfolioOffer($user, 'Dapur Batak', 'diterima', 50000000)->getKey(), 'nominal' => 50000000]);

    $this->actingAs($user)
        ->patch(route('investor.portfolio.return', $investment), ['return_diterima' => 8500000])
        ->assertRedirect(route('investor.portfolio'))
        ->assertSessionHas('status');

    expect((float) $investment->refresh()->return_diterima)->toBe(8500000.0)
        ->and($investment->status_investasi)->toBe('aktif');

    $this->actingAs($user)
        ->get(route('investor.portfolio'))
        ->assertOk()
        ->assertSee('Rp 8.500.000')
        ->assertDontSee('Belum ada return');
});

it('treats the entered amount as the new running total of the return', function (): void {
    $user = portfolioInvestor('running-total@example.test');
    $investment = Investment::factory()->create(['offer_id' => portfolioOffer($user, 'Dapur Batak')->getKey(), 'return_diterima' => 2000000]);

    $this->actingAs($user)->patch(route('investor.portfolio.return', $investment), ['return_diterima' => 5000000]);

    expect((float) $investment->refresh()->return_diterima)->toBe(5000000.0);
});

it('accepts zero as a recorded return', function (): void {
    $user = portfolioInvestor('zero-return@example.test');
    $investment = Investment::factory()->create(['offer_id' => portfolioOffer($user, 'Dapur Batak')->getKey()]);

    $this->actingAs($user)->patch(route('investor.portfolio.return', $investment), ['return_diterima' => 0])->assertSessionHasNoErrors();

    expect((float) $investment->refresh()->return_diterima)->toBe(0.0);
});

it('marks the investment as finished together with the final return', function (): void {
    $user = portfolioInvestor('finish@example.test');
    $investment = Investment::factory()->create(['offer_id' => portfolioOffer($user, 'Dapur Batak')->getKey()]);

    $this->actingAs($user)
        ->patch(route('investor.portfolio.return', $investment), ['return_diterima' => 12000000, 'tandai_selesai' => '1'])
        ->assertRedirect(route('investor.portfolio'))
        ->assertSessionHas('status');

    expect($investment->refresh()->status_investasi)->toBe('selesai')
        ->and((float) $investment->return_diterima)->toBe(12000000.0);
});

it('does not change a finished investment anymore', function (): void {
    $user = portfolioInvestor('locked@example.test');
    $investment = Investment::factory()->completed()->create(['offer_id' => portfolioOffer($user, 'Toko Selesai')->getKey(), 'return_diterima' => 3000000]);

    $this->actingAs($user)
        ->patch(route('investor.portfolio.return', $investment), ['return_diterima' => 9000000])
        ->assertRedirect(route('investor.portfolio'))
        ->assertSessionHas('error');

    expect((float) $investment->refresh()->return_diterima)->toBe(3000000.0);
});

it('shows the record return form only on active investments', function (): void {
    $user = portfolioInvestor('form-visibility@example.test');
    $active = Investment::factory()->create(['offer_id' => portfolioOffer($user, 'Dapur Aktif')->getKey()]);
    $finished = Investment::factory()->completed()->create(['offer_id' => portfolioOffer($user, 'Toko Selesai')->getKey()]);

    $this->actingAs($user)
        ->get(route('investor.portfolio'))
        ->assertOk()
        ->assertSee('action="'.route('investor.portfolio.return', $active).'"', false)
        ->assertDontSee('action="'.route('investor.portfolio.return', $finished).'"', false);
});

it('does not let an investor record the return of another investor', function (): void {
    $owner = portfolioInvestor('owner-return@example.test');
    $intruder = portfolioInvestor('intruder-return@example.test');
    $investment = Investment::factory()->create(['offer_id' => portfolioOffer($owner, 'Dapur Batak')->getKey()]);

    $this->actingAs($intruder)
        ->patch(route('investor.portfolio.return', $investment), ['return_diterima' => 9000000])
        ->assertNotFound();

    expect($investment->refresh()->return_diterima)->toBeNull();
});

it('validates the recorded return', function (mixed $value): void {
    $user = portfolioInvestor('validate-return@example.test');
    $investment = Investment::factory()->create(['offer_id' => portfolioOffer($user, 'Dapur Batak')->getKey()]);

    $this->actingAs($user)
        ->patch(route('investor.portfolio.return', $investment), ['return_diterima' => $value])
        ->assertRedirect(route('investor.portfolio'))
        ->assertSessionHasErrors('return_diterima');

    expect($investment->refresh()->return_diterima)->toBeNull();
})->with([
    'empty' => [''],
    'negative' => [-1],
    'text' => ['banyak'],
    'decimal' => ['1500.5'],
    'above the maximum' => [1_000_000_000_001],
]);

it('only lets investors record returns', function (): void {
    $user = portfolioInvestor('return-owner@example.test');
    $investment = Investment::factory()->create(['offer_id' => portfolioOffer($user, 'Dapur Batak')->getKey()]);
    $customer = portfolioInvestor('return-customer@example.test', 'customer');

    $this->actingAs($customer)
        ->patch(route('investor.portfolio.return', $investment), ['return_diterima' => 1000000])
        ->assertForbidden();

    expect($investment->refresh()->return_diterima)->toBeNull();
});

it('updates the portfolio totals after a return is recorded', function (): void {
    $user = portfolioInvestor('totals@example.test');
    $investment = Investment::factory()->create(['offer_id' => portfolioOffer($user, 'Dapur Batak', 'diterima', 50000000)->getKey(), 'nominal' => 50000000]);

    $this->actingAs($user)->patch(route('investor.portfolio.return', $investment), ['return_diterima' => 5000000]);

    $this->actingAs($user)
        ->get(route('investor.portfolio'))
        ->assertOk()
        ->assertSee('Rp 5.000.000')
        ->assertSee('10,0%');
});
