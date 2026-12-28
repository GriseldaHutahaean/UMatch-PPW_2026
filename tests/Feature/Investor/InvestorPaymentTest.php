<?php

use App\Models\Investment;
use App\Models\InvestmentOffer;
use App\Models\InvestmentPayment;
use App\Models\InvestorProfile;
use App\Models\Role;
use App\Models\UmkmProfile;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\Api\Midtrans\InvestmentPaymentGateway;
use App\Services\Investor\InvestmentPaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Mockery\MockInterface;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32)), 'services.midtrans.server_key' => null]);
    $this->withoutVite();
});

function payInvestor(string $email = 'pay-investor@example.test'): User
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

function payOffer(User $investor, string $businessName = 'Dapur Batak', string $status = 'diterima', int $amount = 50000000): InvestmentOffer
{
    $owner = User::query()->create(['nama' => "Pemilik {$businessName}", 'email' => str($businessName)->slug().'-pay@example.test', 'password' => 'secret-password', 'status_akun' => 'aktif']);
    $umkm = UmkmProfile::query()->create(['user_id' => $owner->getKey(), 'nama_usaha' => $businessName, 'kategori_usaha' => 'Makanan', 'status_verifikasi' => 'verified', 'terima_investasi' => true]);

    return InvestmentOffer::factory()->create([
        'investor_profile_id' => $investor->investorProfile->getKey(),
        'umkm_profile_id' => $umkm->getKey(),
        'jumlah_penawaran' => $amount,
        'skema_investasi' => '15% ekuitas',
        'status_penawaran' => $status,
    ]);
}

/**
 * Gateway Midtrans tiruan yang dianggap sudah dikonfigurasi.
 */
function fakeInvestmentGateway(): MockInterface
{
    $gateway = test()->mock(InvestmentPaymentGateway::class);
    $gateway->allows('isConfigured')->andReturn(true);

    return $gateway;
}

/**
 * Respons status Midtrans untuk sebuah pembayaran.
 *
 * @param  array<string, mixed>  $overrides
 */
function midtransStatus(InvestmentPayment $payment, string $transactionStatus = 'settlement', array $overrides = []): object
{
    return (object) array_merge([
        'order_id' => $payment->gateway_order_id,
        'gross_amount' => number_format((float) $payment->jumlah_bayar, 2, '.', ''),
        'currency' => 'IDR',
        'transaction_status' => $transactionStatus,
        'payment_type' => 'bank_transfer',
        'transaction_id' => 'trx-'.$payment->getKey(),
    ], $overrides);
}

it('starts a Midtrans payment for an accepted offer and sends the investor to the payment page', function (): void {
    $investor = payInvestor();
    $offer = payOffer($investor);
    fakeInvestmentGateway()->expects('create')->once()->andReturn((object) ['token' => 'snap-token', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/abc']);

    test()->actingAs($investor)
        ->post(route('investor.offers.invest', $offer))
        ->assertRedirect('https://app.sandbox.midtrans.com/snap/v4/redirection/abc');

    $payment = InvestmentPayment::query()->sole();
    expect($payment->offer_id)->toBe($offer->getKey())
        ->and($payment->status_bayar)->toBe('pending')
        ->and((float) $payment->jumlah_bayar)->toBe(50000000.0)
        ->and($payment->snap_token)->toBe('snap-token')
        ->and($payment->gateway_order_id)->toStartWith('INV-'.$offer->getKey().'-')
        ->and(strlen($payment->gateway_order_id))->toBeLessThanOrEqual(50)
        ->and(Investment::query()->count())->toBe(0)
        ->and(UserNotification::query()->count())->toBe(0);
});

it('reuses the pending payment instead of creating a second bill', function (): void {
    $investor = payInvestor();
    $offer = payOffer($investor);
    fakeInvestmentGateway()->expects('create')->once()->andReturn((object) ['token' => 't', 'redirect_url' => 'https://pay.example.test/one']);

    test()->actingAs($investor)->post(route('investor.offers.invest', $offer))->assertRedirect('https://pay.example.test/one');
    test()->actingAs($investor)->post(route('investor.offers.invest', $offer))->assertRedirect('https://pay.example.test/one');

    expect(InvestmentPayment::query()->count())->toBe(1);
});

it('records the investment only after Midtrans reports a settlement', function (): void {
    $investor = payInvestor();
    $offer = payOffer($investor);
    $payment = InvestmentPayment::factory()->create(['offer_id' => $offer->getKey(), 'jumlah_bayar' => 50000000]);
    fakeInvestmentGateway()->allows('status')->with($payment->gateway_order_id)->andReturn(midtransStatus($payment));

    test()->actingAs($investor)
        ->get(route('investor.payments.finish', ['order_id' => $payment->gateway_order_id]))
        ->assertRedirect(route('investor.portfolio'))
        ->assertSessionHas('status');

    $investment = Investment::query()->sole();
    expect($investment->offer_id)->toBe($offer->getKey())
        ->and((float) $investment->nominal)->toBe(50000000.0)
        ->and($investment->status_investasi)->toBe('aktif')
        ->and($payment->refresh()->status_bayar)->toBe('berhasil')
        ->and($payment->metode)->toBe('bank_transfer')
        ->and($payment->tanggal_bayar)->not->toBeNull()
        ->and(UserNotification::query()->where('user_id', $investor->getKey())->where('judul', 'Investasi berhasil')->count())->toBe(1);
});

it('does not record the investment twice when the finish page is opened again', function (): void {
    $investor = payInvestor();
    $payment = InvestmentPayment::factory()->create(['offer_id' => payOffer($investor)->getKey(), 'jumlah_bayar' => 50000000]);
    fakeInvestmentGateway()->allows('status')->andReturn(midtransStatus($payment));

    test()->actingAs($investor)->get(route('investor.payments.finish', ['order_id' => $payment->gateway_order_id]));
    test()->actingAs($investor)->get(route('investor.payments.finish', ['order_id' => $payment->gateway_order_id]))->assertRedirect(route('investor.portfolio'));

    expect(Investment::query()->count())->toBe(1)->and(UserNotification::query()->count())->toBe(1);
});

it('keeps the payment pending while Midtrans has not settled it', function (string $transactionStatus): void {
    $investor = payInvestor();
    $payment = InvestmentPayment::factory()->create(['offer_id' => payOffer($investor)->getKey(), 'jumlah_bayar' => 50000000]);
    fakeInvestmentGateway()->allows('status')->andReturn(midtransStatus($payment, $transactionStatus));

    test()->actingAs($investor)
        ->get(route('investor.payments.finish', ['order_id' => $payment->gateway_order_id]))
        ->assertRedirect(route('investor.offers'))
        ->assertSessionHas('status');

    expect($payment->refresh()->status_bayar)->toBe('pending')->and(Investment::query()->count())->toBe(0);
})->with(['pending', 'authorize']);

it('does not trust a capture that was not accepted by the fraud check', function (): void {
    $investor = payInvestor();
    $payment = InvestmentPayment::factory()->create(['offer_id' => payOffer($investor)->getKey(), 'jumlah_bayar' => 50000000]);
    fakeInvestmentGateway()->allows('status')->andReturn(midtransStatus($payment, 'capture', ['fraud_status' => 'challenge']));

    test()->actingAs($investor)->get(route('investor.payments.finish', ['order_id' => $payment->gateway_order_id]));

    expect($payment->refresh()->status_bayar)->toBe('pending')->and(Investment::query()->count())->toBe(0);
});

it('accepts a card capture that passed the fraud check', function (): void {
    $investor = payInvestor();
    $payment = InvestmentPayment::factory()->create(['offer_id' => payOffer($investor)->getKey(), 'jumlah_bayar' => 50000000]);
    fakeInvestmentGateway()->allows('status')->andReturn(midtransStatus($payment, 'capture', ['fraud_status' => 'accept', 'payment_type' => 'credit_card']));

    test()->actingAs($investor)->get(route('investor.payments.finish', ['order_id' => $payment->gateway_order_id]));

    expect($payment->refresh()->status_bayar)->toBe('berhasil')->and(Investment::query()->count())->toBe(1);
});

it('closes failed payments without an investment and allows paying again', function (string $transactionStatus, string $expected): void {
    $investor = payInvestor();
    $offer = payOffer($investor);
    $payment = InvestmentPayment::factory()->create(['offer_id' => $offer->getKey(), 'jumlah_bayar' => 50000000]);
    $gateway = fakeInvestmentGateway();
    $gateway->allows('status')->andReturn(midtransStatus($payment, $transactionStatus));

    test()->actingAs($investor)
        ->get(route('investor.payments.finish', ['order_id' => $payment->gateway_order_id]))
        ->assertRedirect(route('investor.offers'))
        ->assertSessionHas('error');

    expect($payment->refresh()->status_bayar)->toBe($expected)->and(Investment::query()->count())->toBe(0);

    $gateway->expects('create')->once()->andReturn((object) ['token' => 'new', 'redirect_url' => 'https://pay.example.test/retry']);
    test()->actingAs($investor)->post(route('investor.offers.invest', $offer))->assertRedirect('https://pay.example.test/retry');

    expect(InvestmentPayment::query()->count())->toBe(2);
})->with([
    'denied' => ['deny', 'gagal'],
    'failed' => ['failure', 'gagal'],
    'expired' => ['expire', 'kedaluwarsa'],
    'cancelled' => ['cancel', 'dibatalkan'],
]);

it('ignores a Midtrans response whose order or amount does not match the bill', function (array $override): void {
    $investor = payInvestor();
    $payment = InvestmentPayment::factory()->create(['offer_id' => payOffer($investor)->getKey(), 'jumlah_bayar' => 50000000]);
    fakeInvestmentGateway()->allows('status')->andReturn(midtransStatus($payment, 'settlement', $override));

    test()->actingAs($investor)->get(route('investor.payments.finish', ['order_id' => $payment->gateway_order_id]));

    expect($payment->refresh()->status_bayar)->toBe('pending')->and(Investment::query()->count())->toBe(0);
})->with([
    'other amount' => [['gross_amount' => '1000.00']],
    'other order' => [['order_id' => 'INV-0-OTHER']],
    'other currency' => [['currency' => 'USD']],
]);

it('stays pending when Midtrans cannot be reached', function (): void {
    $investor = payInvestor();
    $payment = InvestmentPayment::factory()->create(['offer_id' => payOffer($investor)->getKey()]);
    fakeInvestmentGateway()->allows('status')->andReturn(null);

    test()->actingAs($investor)->post(route('investor.payments.check', $payment))->assertRedirect(route('investor.offers'))->assertSessionHas('status');

    expect($payment->refresh()->status_bayar)->toBe('pending');
});

it('checks the status of a pending payment on demand', function (): void {
    $investor = payInvestor();
    $payment = InvestmentPayment::factory()->create(['offer_id' => payOffer($investor)->getKey(), 'jumlah_bayar' => 50000000]);
    fakeInvestmentGateway()->allows('status')->andReturn(midtransStatus($payment));

    test()->actingAs($investor)->post(route('investor.payments.check', $payment))->assertRedirect(route('investor.portfolio'));

    expect(Investment::query()->count())->toBe(1);
});

it('does not let another investor touch a payment', function (): void {
    $owner = payInvestor();
    $intruder = payInvestor('intruder-pay@example.test');
    $payment = InvestmentPayment::factory()->create(['offer_id' => payOffer($owner)->getKey()]);
    fakeInvestmentGateway()->allows('status')->never();

    test()->actingAs($intruder)->get(route('investor.payments.finish', ['order_id' => $payment->gateway_order_id]))->assertNotFound();
    test()->actingAs($intruder)->post(route('investor.payments.check', $payment))->assertNotFound();

    expect($payment->refresh()->status_bayar)->toBe('pending');
});

it('does not start a payment for an offer that belongs to someone else, is not accepted, or is already invested', function (): void {
    $investor = payInvestor();
    $other = payInvestor('other-pay@example.test');
    fakeInvestmentGateway()->allows('create')->never();

    test()->actingAs($other)->post(route('investor.offers.invest', payOffer($investor)))->assertNotFound();
    test()->actingAs($investor)->post(route('investor.offers.invest', payOffer($investor, 'Toko Menunggu', 'menunggu')))->assertRedirect(route('investor.offers'))->assertSessionHas('error');

    $invested = payOffer($investor, 'Toko Sudah');
    Investment::factory()->create(['offer_id' => $invested->getKey()]);
    test()->actingAs($investor)->post(route('investor.offers.invest', $invested))->assertRedirect(route('investor.offers'))->assertSessionHas('error');

    expect(InvestmentPayment::query()->count())->toBe(0);
});

it('removes the bill when Midtrans cannot create the payment', function (): void {
    $investor = payInvestor();
    $offer = payOffer($investor);
    fakeInvestmentGateway()->expects('create')->andThrow(ValidationException::withMessages(['pembayaran' => 'Midtrans belum bisa dihubungi. Coba lagi beberapa saat lagi.']));

    test()->actingAs($investor)
        ->post(route('investor.offers.invest', $offer))
        ->assertRedirect(route('investor.offers'))
        ->assertSessionHas('error', 'Midtrans belum bisa dihubungi. Coba lagi beberapa saat lagi.');

    expect(InvestmentPayment::query()->count())->toBe(0)->and(Investment::query()->count())->toBe(0);
});

it('refuses to simulate a payment when no payment method is available', function (): void {
    $investor = payInvestor();
    $offer = payOffer($investor);
    test()->partialMock(InvestmentPaymentService::class, fn (MockInterface $service) => $service->allows('mode')->andReturn('tidak-tersedia'));

    test()->actingAs($investor)
        ->post(route('investor.offers.invest', $offer))
        ->assertRedirect(route('investor.offers'))
        ->assertSessionHas('error');

    expect(Investment::query()->count())->toBe(0)->and(InvestmentPayment::query()->count())->toBe(0);
});

it('simulates payments only in local and testing environments', function (string $environment, bool $hasKey, string $expected): void {
    config(['services.midtrans.server_key' => $hasKey ? 'sandbox-key' : null]);
    app()->detectEnvironment(fn (): string => $environment);

    expect(app(InvestmentPaymentService::class)->mode())->toBe($expected);
})->with([
    'testing without key' => ['testing', false, 'simulasi'],
    'local without key' => ['local', false, 'simulasi'],
    'production without key' => ['production', false, 'tidak-tersedia'],
    'staging without key' => ['staging', false, 'tidak-tersedia'],
    'production with key' => ['production', true, 'midtrans'],
    'local with key' => ['local', true, 'midtrans'],
]);

it('shows the right payment panel for each payment mode', function (): void {
    $investor = payInvestor();
    $offer = payOffer($investor);

    test()->actingAs($investor)->get(route('investor.offers'))->assertOk()->assertSee('Pembayaran hanya simulasi')->assertSee('Konfirmasi &amp; Bayar', false);

    fakeInvestmentGateway();
    test()->actingAs($investor)->get(route('investor.offers'))->assertOk()->assertSee('halaman pembayaran Midtrans')->assertSee('Bayar Sekarang')->assertDontSee('Pembayaran hanya simulasi');

    InvestmentPayment::factory()->create(['offer_id' => $offer->getKey(), 'redirect_url' => 'https://pay.example.test/continue']);
    test()->actingAs($investor)->get(route('investor.offers'))
        ->assertOk()
        ->assertSee('menunggu diselesaikan')
        ->assertSee('https://pay.example.test/continue', false)
        ->assertSee('Cek Status Pembayaran')
        ->assertDontSee('Bayar Sekarang');
});

it('only lets investors pay', function (): void {
    $investor = payInvestor();
    $offer = payOffer($investor);
    $customer = User::query()->create(['nama' => 'Customer', 'email' => 'customer-pay@example.test', 'password' => 'secret-password', 'status_akun' => 'aktif']);
    $customer->roles()->attach(Role::query()->firstOrCreate(['nama_role' => 'customer'])->getKey(), ['tanggal_aktif' => now()]);
    $payment = InvestmentPayment::factory()->create(['offer_id' => $offer->getKey()]);

    test()->actingAs($customer)->post(route('investor.offers.invest', $offer))->assertForbidden();
    test()->actingAs($customer)->post(route('investor.payments.check', $payment))->assertForbidden();
    test()->actingAs($customer)->get(route('investor.payments.finish', ['order_id' => $payment->gateway_order_id]))->assertForbidden();
});

it('requires an order reference on the finish page', function (): void {
    test()->actingAs(payInvestor())->get(route('investor.payments.finish'))->assertSessionHasErrors('order_id');
});
