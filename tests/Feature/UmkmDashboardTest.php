<?php

use App\Models\InvestmentOffer;
use App\Models\InvestorProfile;
use App\Models\Product;
use App\Models\Role;
use App\Models\UmkmProfile;
use App\Models\User;
use App\Services\MidtransGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
});

it("shows only this umkm's successful sales and local weekly totals", function (): void {
    $this->travelTo('2026-12-24 12:00:00');
    ['user' => $user, 'profile' => $profile] = createDashboardUmkm('analytics@example.test', 'Toko Analitik');
    $otherProfile = createDashboardUmkm('other-analytics@example.test', 'Toko Lain')['profile'];
    $customer = createDashboardCustomer('sales-customer@example.test');
    $product = createDashboardProduct($profile, 'Sambal Lokal', 2, 1);
    createDashboardProduct($otherProfile, 'Produk Rahasia', 4, 1);

    createDashboardOrder($profile, $customer, 12000, 'berhasil', '2026-12-24 11:00:00', 'baru', $product, 2);
    createDashboardOrder($profile, $customer, 90000, 'pending', '2026-12-24 11:00:00');
    createDashboardOrder($profile, $customer, 50000, 'berhasil', '2026-12-24 11:00:00', 'dibatalkan');
    createDashboardOrder($profile, $customer, 6000, 'berhasil', '2026-11-30 16:00:00');
    createDashboardOrder($otherProfile, $customer, 25000, 'berhasil', '2026-12-24 11:00:00');

    $this->actingAs($user)->get(route('umkm.dashboard'))
        ->assertOk()
        ->assertSee('Toko Analitik')
        ->assertSee('Rp 12.000')
        ->assertSee('1 transaksi berhasil')
        ->assertSee('+100,0% dari bulan lalu')
        ->assertSee('Total Pesanan')
        ->assertSee('Sambal Lokal')
        ->assertSee('2 unit terjual')
        ->assertDontSee('Produk Rahasia')
        ->assertDontSee('Rp 90.000');
});

it('renders real empty states and returns refreshed dashboard metrics', function (): void {
    ['user' => $user, 'profile' => $profile] = createDashboardUmkm('new-shop@example.test', 'Toko Baru');
    createDashboardProduct($profile, 'Stok Menipis', 2, 3);

    $this->actingAs($user)->get(route('umkm.dashboard'))
        ->assertOk()
        ->assertSee('Rp 0')
        ->assertSee('0 transaksi berhasil')
        ->assertSee('1 menipis')
        ->assertSee('Belum ada pembayaran berhasil dalam 7 hari terakhir.')
        ->assertSee('Belum ada penjualan dengan pembayaran berhasil.');

    $this->get(route('umkm.dashboard.metrics'))
        ->assertOk()
        ->assertSee('Omzet Bulan Ini')
        ->assertSee('Rp 0');

    $this->get(route('umkm.stock'))
        ->assertOk()
        ->assertSee('1 menipis')
        ->assertSee('Stok Menipis')
        ->assertDontSeeText('17 menipis');
});

it('updates only the authenticated umkm store profile', function (): void {
    ['user' => $user, 'profile' => $profile] = createDashboardUmkm('store-owner@example.test', 'Toko Lama');
    $otherProfile = createDashboardUmkm('other-store-owner@example.test', 'Toko Tetangga')['profile'];

    $this->actingAs($user)->put(route('umkm.store.update'), [
        'nama_usaha' => 'Toko Baru',
        'kategori_usaha' => 'Kerajinan',
        'deskripsi' => 'Produk buatan lokal.',
        'alamat_usaha' => 'Jl. Merdeka 10',
        'kontak_usaha' => '+62 812 0000 0000',
    ])->assertRedirect(route('umkm.store'))
        ->assertSessionHas('success', 'Informasi toko berhasil diperbarui.');

    $this->assertDatabaseHas('umkm_profiles', [
        'umkm_profile_id' => $profile->getKey(),
        'nama_usaha' => 'Toko Baru',
        'alamat_usaha' => 'Jl. Merdeka 10',
    ]);
    $this->assertDatabaseHas('umkm_profiles', [
        'umkm_profile_id' => $otherProfile->getKey(),
        'nama_usaha' => 'Toko Tetangga',
    ]);
});

it('shows and processes only investment offers belonging to the current umkm', function (): void {
    ['user' => $user, 'profile' => $profile] = createDashboardUmkm('offer-owner@example.test', 'Toko Penerima');
    $otherProfile = createDashboardUmkm('other-offer-owner@example.test', 'Toko Lain')['profile'];
    $investor = createDashboardUser('Investor Asli', 'real-investor@example.test');
    $investorProfile = InvestorProfile::query()->create([
        'user_id' => $investor->getKey(),
        'nik' => '1234567890123456',
        'pekerjaan' => 'Wiraswasta',
        'penghasilan' => 10000000,
        'jenis_investor' => 'Individu',
        'tingkat_risiko' => 'Moderat',
        'tujuan_investasi' => 'Pertumbuhan modal',
        'status_verifikasi' => 'verified',
    ]);
    $offer = InvestmentOffer::factory()->create([
        'investor_profile_id' => $investorProfile->getKey(),
        'umkm_profile_id' => $profile->getKey(),
        'jumlah_penawaran' => 50000000,
        'skema_investasi' => '15% ekuitas',
    ]);
    InvestmentOffer::factory()->create([
        'investor_profile_id' => $investorProfile->getKey(),
        'umkm_profile_id' => $otherProfile->getKey(),
    ]);

    $this->actingAs($user)->get(route('umkm.investors'))
        ->assertOk()
        ->assertSee('Investor Asli')
        ->assertSee('Rp 50.000.000')
        ->assertDontSee('Toko Lain');

    $this->patch(route('umkm.investors.update', $offer), ['status_penawaran' => 'diterima'])
        ->assertRedirect(route('umkm.investors'));

    $this->assertDatabaseHas('investment_offers', [
        'offer_id' => $offer->getKey(),
        'umkm_profile_id' => $profile->getKey(),
        'status_penawaran' => 'diterima',
    ]);
    $this->assertDatabaseHas('notifications', [
        'user_id' => $investor->getKey(),
        'jenis' => 'investasi',
        'judul' => 'Status penawaran investasi diperbarui',
    ]);
});

it('lists and marks read only notifications owned by the signed-in umkm', function (): void {
    ['user' => $user] = createDashboardUmkm('notification-owner@example.test', 'Toko Notifikasi');
    ['user' => $otherUser] = createDashboardUmkm('other-notification-owner@example.test', 'Toko Lain');
    $notificationId = DB::table('notifications')->insertGetId([
        'user_id' => $user->getKey(),
        'jenis' => 'pesanan',
        'judul' => 'Pesanan baru',
        'isi' => 'Pesanan baru tercatat.',
        'status_baca' => false,
        'waktu' => now(),
    ]);
    $otherNotificationId = DB::table('notifications')->insertGetId([
        'user_id' => $otherUser->getKey(),
        'jenis' => 'pesanan',
        'judul' => 'Notifikasi privat',
        'isi' => 'Milik toko lain.',
        'status_baca' => false,
        'waktu' => now(),
    ]);

    $this->actingAs($user)->get(route('umkm.notifications'))
        ->assertOk()
        ->assertSee('1 notifikasi belum dibaca')
        ->assertSee('Pesanan baru')
        ->assertDontSee('Notifikasi privat');
    $this->get(route('umkm.notifications', ['partial' => 1]))
        ->assertOk()
        ->assertSee('Pesanan baru')
        ->assertDontSee('Notifikasi privat');
    $this->patch(route('umkm.notifications.read', $notificationId))
        ->assertRedirect();
    $this->patch(route('umkm.notifications.read', $otherNotificationId))
        ->assertNotFound();

    $this->assertDatabaseHas('notifications', ['notification_id' => $notificationId, 'status_baca' => true]);
    $this->assertDatabaseHas('notifications', ['notification_id' => $otherNotificationId, 'status_baca' => false]);
});

it('limits global search results to records owned by the signed-in umkm', function (): void {
    ['user' => $user, 'profile' => $profile] = createDashboardUmkm('search-owner@example.test', 'Toko Pencarian');
    $otherProfile = createDashboardUmkm('other-search-owner@example.test', 'Toko Tetangga')['profile'];
    createDashboardProduct($profile, 'Sambal Milik Saya', 4, 1);
    createDashboardProduct($otherProfile, 'Produk Privat Tetangga', 4, 1);

    $this->actingAs($user)->get(route('umkm.search', ['q' => 'Sambal']))
        ->assertOk()
        ->assertSee('Sambal Milik Saya')
        ->assertDontSee('Produk Privat Tetangga');
    $this->get(route('umkm.search', ['q' => 'Privat']))
        ->assertOk()
        ->assertSee('Produk (0)')
        ->assertDontSee('Produk Privat Tetangga');
});

it('restores paid inventory once when an umkm cancels its own order', function (): void {
    ['user' => $user, 'profile' => $profile] = createDashboardUmkm('cancel-owner@example.test', 'Toko Pembatalan');
    $customerProfileId = createDashboardCustomer('cancel-customer@example.test');
    $product = createDashboardProduct($profile, 'Stok Pesanan', 3, 1);
    $product->decrement('jumlah_stok', 2);
    $orderId = createDashboardOrder($profile, $customerProfileId, 12000, 'berhasil', now()->toDateTimeString(), 'baru', $product, 2);

    $this->actingAs($user)->patch(route('umkm.orders.status', $orderId), ['status_pesanan' => 'dibatalkan'])
        ->assertRedirect(route('umkm.orders'));

    $this->assertDatabaseHas('products', ['product_id' => $product->getKey(), 'jumlah_stok' => 3]);
    $this->assertDatabaseHas('orders', ['order_id' => $orderId, 'status_pesanan' => 'dibatalkan']);
    $this->assertDatabaseHas('notifications', [
        'user_id' => DB::table('customer_profiles')->where('customer_profile_id', $customerProfileId)->value('user_id'),
        'jenis' => 'pesanan',
        'judul' => 'Status pesanan diperbarui',
    ]);

    $this->patch(route('umkm.orders.status', $orderId), ['status_pesanan' => 'dibatalkan'])
        ->assertSessionHasErrors('status_pesanan');
    $this->assertDatabaseHas('products', ['product_id' => $product->getKey(), 'jumlah_stok' => 3]);
});

function createDashboardUmkm(string $email, string $businessName): array
{
    $user = createDashboardUser($businessName.' Owner', $email);
    $role = Role::query()->firstOrCreate(['nama_role' => 'umkm']);
    $user->roles()->attach($role->getKey(), ['tanggal_aktif' => now()]);
    $profile = UmkmProfile::query()->create([
        'user_id' => $user->getKey(),
        'nama_usaha' => $businessName,
        'kategori_usaha' => 'Makanan',
        'status_verifikasi' => 'verified',
        'terima_investasi' => true,
    ]);

    return ['user' => $user, 'profile' => $profile];
}

function createDashboardUser(string $name, string $email): User
{
    return User::query()->create([
        'nama' => $name,
        'email' => $email,
        'password' => 'password',
        'status_akun' => 'aktif',
    ]);
}

function createDashboardCustomer(string $email): int
{
    $user = createDashboardUser('Customer', $email);

    return (int) DB::table('customer_profiles')->insertGetId(['user_id' => $user->getKey()]);
}

function createDashboardProduct(UmkmProfile $profile, string $name, int $stock, int $minimum): Product
{
    $categoryId = DB::table('product_categories')->insertGetId(['nama_kategori' => 'Makanan']);

    return Product::query()->create([
        'category_id' => $categoryId,
        'umkm_profile_id' => $profile->getKey(),
        'nama_produk' => $name,
        'harga' => 6000,
        'status_produk' => 'aktif',
        'jumlah_stok' => $stock,
        'batas_minimum' => $minimum,
        'status_moderasi' => 'disetujui',
    ]);
}

function createDashboardOrder(
    UmkmProfile $profile,
    int $customerProfileId,
    float $amount,
    string $paymentStatus,
    string $paidAt,
    string $orderStatus = 'baru',
    ?Product $product = null,
    int $quantity = 1,
): int {
    $orderId = (int) DB::table('orders')->insertGetId([
        'customer_profile_id' => $customerProfileId,
        'umkm_profile_id' => $profile->getKey(),
        'tanggal_pesanan' => $paidAt,
        'total' => $amount,
        'status_pesanan' => $orderStatus,
        'alamat_pengiriman' => 'Alamat customer',
    ]);
    DB::table('payments')->insert([
        'order_id' => $orderId,
        'metode' => 'transfer_bank',
        'jumlah_bayar' => $amount,
        'status_bayar' => $paymentStatus,
        'tanggal_bayar' => $paidAt,
    ]);

    if ($product !== null) {
        DB::table('order_items')->insert([
            'order_id' => $orderId,
            'product_id' => $product->getKey(),
            'jumlah' => $quantity,
            'harga_saat_pesan' => $amount / $quantity,
        ]);
    }

    return $orderId;
}

it('persists owner settings, masks bank details and guards private documents', function (): void {
    ['user' => $owner,'profile' => $shop] = createDashboardUmkm('owner@example.test', 'Toko lama');
    ['user' => $other] = createDashboardUmkm('other@example.test', 'Toko lain');
    Storage::fake('public');
    Storage::fake('local');
    $this->actingAs($owner);
    foreach (['info', 'alamat', 'operasional', 'pembayaran', 'kyc'] as $tab) {
        $this->get(route('umkm.store', ['tab' => $tab]))->assertOk()->assertSee('Kelengkapan profil');
    }
    $info = ['nama_usaha' => 'Rempah', 'kategori_usaha' => 'Makanan', 'deskripsi' => 'Bumbu lokal', 'email' => 'toko@example.test'];
    $this->put(route('umkm.store.settings', 'info'), $info + ['logo' => UploadedFile::fake()->image('logo.png'), 'banner' => UploadedFile::fake()->image('banner.jpg')])->assertSessionHasNoErrors();
    $shop->refresh();
    $oldLogo = $shop->store_settings['logo'];
    Storage::disk('public')->assertExists($oldLogo);
    Storage::disk('public')->assertExists($shop->store_settings['banner']);
    $this->put(route('umkm.store.settings', 'info'), $info + ['hapus_logo' => 1])->assertSessionHasNoErrors();
    expect($shop->refresh()->store_settings)->not->toHaveKey('logo');
    $this->put(route('umkm.store.settings', 'info'), $info + ['logo' => UploadedFile::fake()->create('not-image.txt')])->assertSessionHasErrors('logo');
    $address = ['kota' => 'Bandung', 'provinsi' => 'Jawa Barat', 'alamat_usaha' => 'Alamat privat', 'lokasi_publik' => 1, 'pickup_sama' => 1];
    $this->put(route('umkm.store.settings', 'alamat'), $address)->assertSessionHasNoErrors();
    $this->get(route('umkm.store.preview'))->assertOk()->assertSee('Bandung')->assertDontSee('Alamat privat');
    $this->put(route('umkm.store.settings', 'pembayaran'), ['bank' => 'Bank demo', 'nomor' => '123456789012', 'pemilik' => 'Pemilik demo'])->assertSessionHasNoErrors();
    expect($shop->refresh()->getRawOriginal('bank_details'))->not->toContain('123456789012');
    $this->get(route('umkm.store', ['tab' => 'pembayaran']))->assertOk()->assertSee('********9012')->assertDontSee('123456789012');
    $this->put(route('umkm.store.settings', 'kyc'), ['jenis_dokumen' => 'Identitas', 'dokumen' => UploadedFile::fake()->image('sintetis.png'), 'status_verifikasi' => 'verified'])->assertSessionHasNoErrors();
    $doc = $shop->documents()->sole();
    expect($shop->refresh()->status_verifikasi)->toBe('pending');
    $this->get(route('umkm.store.document', $doc))->assertOk();
    $this->actingAs($other)->get(route('umkm.store.document', $doc))->assertNotFound();
});

it('enforces saved store status, local hours, minimum, and pickup at checkout', function (): void {
    ['user' => $owner,'profile' => $shop] = createDashboardUmkm('ops@example.test', 'Toko');
    $buyer = makeUmatchCustomer();
    $product = makeUmatchProduct($shop);
    $hours = array_fill_keys(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'], ['aktif' => 1, 'buka' => '08:00', 'tutup' => '18:00']);
    $ops = ['status' => 'Tutup', 'zona' => 'Asia/Jakarta', 'pemenuhan' => 'pickup', 'minimum' => 30000, 'ongkir' => 9000, 'jam' => $hours];
    $this->actingAs($owner)->put(route('umkm.store.settings', 'operasional'), $ops)->assertSessionHasNoErrors();
    $shop->update(['alamat_usaha' => 'Loket toko']);
    $this->actingAs($buyer)->post(route('customer.cart.store', $product), ['jumlah' => 1])->assertRedirect();
    $this->post(route('customer.checkout.store'))->assertSessionHasErrors('cart');
    $ops['status'] = 'Buka';
    $this->actingAs($owner)->put(route('umkm.store.settings', 'operasional'), $ops)->assertSessionHasNoErrors();
    $this->travelTo(Carbon::parse('2026-12-26 12:00', 'Asia/Jakarta'));
    expect($shop->refresh()->isOpenForCheckout())->toBeTrue();
    $this->actingAs($buyer)->post(route('customer.checkout.store'))->assertSessionHasErrors('cart');
    $ops['minimum'] = 1;
    $this->actingAs($owner)->put(route('umkm.store.settings', 'operasional'), $ops)->assertSessionHasNoErrors();
    $this->mock(MidtransGateway::class)->allows('create')->andReturn((object) ['token' => 'test', 'redirect_url' => 'https://example.test/pay']);
    $this->actingAs($buyer)->post(route('customer.checkout.store'))->assertRedirect('https://example.test/pay');
    $this->assertDatabaseHas('orders', ['fulfillment_method' => 'pickup', 'shipping_fee' => 0, 'alamat_pengiriman' => 'Loket toko']);
    $this->travelTo(Carbon::parse('2026-12-26 22:00', 'Asia/Jakarta'));
    expect($shop->isOpenForCheckout())->toBeFalse();
});

it('posts legacy paid orders to finance on completion without deducting stock again', function (): void {
    ['user' => $owner,'profile' => $shop] = createDashboardUmkm('ledger@example.test', 'Toko Buku');
    $customer = createDashboardCustomer('reader@example.test');
    $product = createDashboardProduct($shop, 'Buku', 4, 1);
    $order = createDashboardOrder($shop, $customer, 25000, 'berhasil', now()->toDateTimeString(), 'diproses', $product);
    $payment = DB::table('payments')->where('order_id', $order)->value('payment_id');
    $this->actingAs($owner)->patch(route('umkm.orders.status', $order), ['status_pesanan' => 'selesai'])->assertSessionHasNoErrors();
    $this->patch(route('umkm.orders.status', $order), ['status_pesanan' => 'selesai'])->assertSessionHasErrors('status_pesanan');
    $this->assertDatabaseHas('financial_transactions', ['payment_id' => $payment, 'nominal' => 25000, 'umkm_profile_id' => $shop->getKey()]);
    expect(DB::table('financial_transactions')->where('payment_id', $payment)->count())->toBe(1)
        ->and((int) $product->refresh()->jumlah_stok)->toBe(4);
});
