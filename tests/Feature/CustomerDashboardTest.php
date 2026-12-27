<?php

use App\Models\CustomerProfile;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Role;
use App\Models\UmkmProfile;
use App\Models\User;
use App\Services\MidtransGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
    config(['services.midtrans.server_key' => 'isolated-test-only']);
    $this->mock(MidtransGateway::class)->allows('create')->andReturn((object) [
        'token' => 'fixture', 'redirect_url' => 'https://example.test/snap',
    ]);
});

function makeUmatchUser(string $roleName, string $email): User
{
    $user = User::query()->create([
        'nama' => ucfirst($roleName).' Test',
        'email' => $email,
        'password' => 'password123',
        'status_akun' => 'aktif',
    ]);

    $role = Role::query()->firstOrCreate(['nama_role' => $roleName]);
    $user->roles()->attach($role->getKey(), ['tanggal_aktif' => now()]);

    return $user;
}

function makeUmatchCustomer(string $email = 'customer@example.test'): User
{
    $user = makeUmatchUser('customer', $email);
    CustomerProfile::query()->create([
        'user_id' => $user->getKey(),
        'alamat' => 'Jl. Merdeka 1',
        'kota' => 'Bandung',
    ]);

    return $user;
}

/** @return array{seller: User, profile: UmkmProfile} */
function makeUmatchSeller(string $email): array
{
    $seller = makeUmatchUser('umkm', $email);
    $profile = UmkmProfile::query()->create([
        'user_id' => $seller->getKey(),
        'nama_usaha' => 'Toko '.$seller->nama,
        'kategori_usaha' => 'Makanan',
        'status_verifikasi' => 'Verified',
        'terima_investasi' => false,
    ]);

    return ['seller' => $seller, 'profile' => $profile];
}

function makeUmatchProduct(UmkmProfile $seller, string $name = 'Produk Lokal', int $stock = 5, string $status = 'aktif'): Product
{
    $categoryId = DB::table('product_categories')->insertGetId(['nama_kategori' => 'Makanan']);
    $productId = DB::table('products')->insertGetId([
        'category_id' => $categoryId,
        'umkm_profile_id' => $seller->getKey(),
        'nama_produk' => $name,
        'deskripsi' => 'Produk buatan UMKM.',
        'harga' => 25000,
        'foto' => null,
        'status_produk' => $status,
        'jumlah_stok' => $stock,
        'batas_minimum' => 1,
        'status_moderasi' => 'approved',
    ]);

    return Product::query()->findOrFail($productId);
}

it('shows customer-specific activity and only purchasable products on the dashboard', function (): void {
    $customer = makeUmatchCustomer();
    $seller = makeUmatchSeller('seller@example.test')['profile'];
    $product = makeUmatchProduct($seller);

    DB::table('orders')->insert([
        'customer_profile_id' => $customer->customerProfile->getKey(),
        'umkm_profile_id' => $seller->getKey(),
        'tanggal_pesanan' => now(),
        'total' => 25000,
        'status_pesanan' => 'baru',
        'alamat_pengiriman' => 'Jl. Merdeka 1',
    ]);

    $cartId = DB::table('carts')->insertGetId([
        'customer_profile_id' => $customer->customerProfile->getKey(),
        'tanggal_dibuat' => now(),
    ]);
    DB::table('cart_items')->insert(['cart_id' => $cartId, 'product_id' => $product->getKey(), 'jumlah' => 2]);
    makeUmatchProduct($seller, 'Produk Nonaktif', 3, 'nonaktif');

    $this->actingAs($customer)->get(route('customer.dashboard'))
        ->assertOk()
        ->assertSee('Produk Lokal')
        ->assertDontSee('Produk Nonaktif')
        ->assertSee('Produk di keranjang')
        ->assertSee('Selamat datang kembali, Customer Test');
});

it('searches and filters the catalog using product and category records', function (): void {
    $customer = makeUmatchCustomer();
    $seller = makeUmatchSeller('seller@example.test')['profile'];
    makeUmatchProduct($seller, 'Keripik Pisang');
    makeUmatchProduct($seller, 'Kain Tenun');

    $this->actingAs($customer)->get(route('customer.products.index', ['q' => 'Keripik', 'category' => 1]))
        ->assertOk()
        ->assertSee('Keripik Pisang')
        ->assertDontSee('Kain Tenun');
});

it('adds updates and removes cart items while enforcing the current stock', function (): void {
    $customer = makeUmatchCustomer();
    $seller = makeUmatchSeller('seller@example.test')['profile'];
    $product = makeUmatchProduct($seller, 'Sambal Lokal', 3);

    $this->actingAs($customer)->post(route('customer.cart.store', $product), ['jumlah' => 2])
        ->assertRedirect();

    $cart = $customer->customerProfile->cart()->firstOrFail();
    $this->assertDatabaseHas('cart_items', [
        'cart_id' => $cart->getKey(), 'product_id' => $product->getKey(), 'jumlah' => 2,
    ]);

    $this->patch(route('customer.cart.update', $product), ['jumlah' => 4])
        ->assertSessionHasErrors('jumlah');
    $this->assertDatabaseHas('cart_items', ['cart_id' => $cart->getKey(), 'product_id' => $product->getKey(), 'jumlah' => 2]);

    $this->delete(route('customer.cart.destroy', $product))->assertRedirect();
    $this->assertDatabaseMissing('cart_items', ['cart_id' => $cart->getKey(), 'product_id' => $product->getKey()]);
});

it('creates one pending order per seller and deducts its stock exactly once', function (): void {
    $customer = makeUmatchCustomer();
    $firstSeller = makeUmatchSeller('first-seller@example.test')['profile'];
    $secondSeller = makeUmatchSeller('second-seller@example.test')['profile'];
    $firstProduct = makeUmatchProduct($firstSeller, 'Produk Satu', 4);
    $secondProduct = makeUmatchProduct($secondSeller, 'Produk Dua', 6);
    $cartId = DB::table('carts')->insertGetId([
        'customer_profile_id' => $customer->customerProfile->getKey(), 'tanggal_dibuat' => now(),
    ]);
    DB::table('cart_items')->insert([
        ['cart_id' => $cartId, 'product_id' => $firstProduct->getKey(), 'jumlah' => 2],
        ['cart_id' => $cartId, 'product_id' => $secondProduct->getKey(), 'jumlah' => 1],
    ]);

    DB::enableQueryLog();
    $this->actingAs($customer)->post(route('customer.checkout.store'), [
        'metode' => 'transfer_bank',
        'hasil_simulasi' => 'berhasil',
        'alamat_pengiriman' => 'Jl. Merdeka 1, Bandung',
    ])->assertRedirect();

    $checkoutQueries = DB::getQueryLog();
    DB::disableQueryLog();
    expect(count($checkoutQueries))->toBeLessThanOrEqual(14);
    $this->assertDatabaseCount('orders', 2);
    $this->assertDatabaseCount('payments', 2);
    $this->assertDatabaseCount('order_items', 2);
    $this->assertDatabaseHas('payments', ['metode' => 'midtrans', 'jumlah_bayar' => 50000, 'status_bayar' => 'pending']);
    $this->assertDatabaseHas('products', ['product_id' => $firstProduct->getKey(), 'jumlah_stok' => 2]);
    $this->assertDatabaseHas('products', ['product_id' => $secondProduct->getKey(), 'jumlah_stok' => 5]);
    $this->assertDatabaseMissing('cart_items', ['cart_id' => $cartId]);
    $this->assertDatabaseCount('notifications', 0);
});

it('shows each checkout order only to its seller and synchronizes status with the customer', function (): void {
    $customer = makeUmatchCustomer();
    $customer->update(['no_hp' => '+62 812-3456-7890']);
    $firstSeller = makeUmatchSeller('first-seller@example.test');
    $secondSeller = makeUmatchSeller('second-seller@example.test');
    $firstProduct = makeUmatchProduct($firstSeller['profile'], 'Produk Satu');
    $additionalProduct = makeUmatchProduct($firstSeller['profile'], 'Produk Tambahan');
    $secondProduct = makeUmatchProduct($secondSeller['profile'], 'Produk Dua');
    $cartId = DB::table('carts')->insertGetId([
        'customer_profile_id' => $customer->customerProfile->getKey(),
        'tanggal_dibuat' => now(),
    ]);
    DB::table('cart_items')->insert([
        ['cart_id' => $cartId, 'product_id' => $firstProduct->getKey(), 'jumlah' => 2],
        ['cart_id' => $cartId, 'product_id' => $additionalProduct->getKey(), 'jumlah' => 1],
        ['cart_id' => $cartId, 'product_id' => $secondProduct->getKey(), 'jumlah' => 1],
    ]);

    $this->actingAs($customer)->post(route('customer.checkout.store'), [
        'metode' => 'transfer_bank',
        'hasil_simulasi' => 'berhasil',
        'alamat_pengiriman' => 'Jl. Merdeka 1, Bandung',
    ])->assertRedirect();

    foreach (Payment::all() as $payment) {
        $payload = ['order_id' => $payment->gateway_order_id, 'gross_amount' => number_format($payment->jumlah_bayar, 2, '.', ''), 'status_code' => '200'];
        $payload['signature_key'] = hash('sha512', $payload['order_id'].'200'.$payload['gross_amount'].config('services.midtrans.server_key'));
        $this->app->make(MidtransGateway::class)->allows('status')->with($payload['order_id'])->andReturn((object) ($payload + ['transaction_status' => 'settlement', 'payment_type' => 'bank_transfer', 'transaction_id' => $payload['order_id']]));
        $this->postJson(route('midtrans.notification'), [...$payload, 'signature_key' => str_repeat('0', 128)])->assertForbidden();
        $this->postJson(route('midtrans.notification'), $payload)->assertNoContent();
        $this->postJson(route('midtrans.notification'), $payload)->assertNoContent();
    }
    $this->assertDatabaseCount('financial_transactions', 2);
    $this->assertDatabaseCount('notifications', 4);
    $firstOrder = $firstSeller['profile']->orders()->firstOrFail();
    $secondOrder = $secondSeller['profile']->orders()->firstOrFail();
    $this->assertDatabaseHas('orders', [
        'order_id' => $firstOrder->getKey(),
        'customer_profile_id' => $customer->customerProfile->getKey(),
        'umkm_profile_id' => $firstSeller['profile']->getKey(),
        'total' => 75000,
        'status_pesanan' => 'baru',
    ]);
    $this->assertDatabaseHas('order_items', [
        'order_id' => $firstOrder->getKey(),
        'product_id' => $firstProduct->getKey(),
        'jumlah' => 2,
        'harga_saat_pesan' => 25000,
    ]);
    $this->assertDatabaseHas('order_items', [
        'order_id' => $firstOrder->getKey(),
        'product_id' => $additionalProduct->getKey(),
        'jumlah' => 1,
        'harga_saat_pesan' => 25000,
    ]);
    $this->assertDatabaseHas('orders', [
        'order_id' => $secondOrder->getKey(),
        'umkm_profile_id' => $secondSeller['profile']->getKey(),
        'total' => 25000,
    ]);

    $this->actingAs($firstSeller['seller'])->get(route('umkm.orders'))
        ->assertOk()
        ->assertSee('Produk Satu')
        ->assertSee('Produk Tambahan')
        ->assertDontSee('Produk Dua')
        ->assertSee('Customer Test')
        ->assertSee($customer->email)
        ->assertSee('+62 812-3456-7890')
        ->assertSee(now()->format('d M Y, H:i'))
        ->assertSee('Rp 75.000')
        ->assertSee('Baru');

    $this->get(route('umkm.orders', ['partial' => 1]))
        ->assertOk()
        ->assertSee('Produk Satu')
        ->assertDontSee('Produk Dua');

    $this->actingAs($secondSeller['seller'])->get(route('umkm.orders'))
        ->assertOk()
        ->assertSee('Produk Dua')
        ->assertDontSee('Produk Satu')
        ->assertDontSee('Produk Tambahan');

    $this->actingAs($secondSeller['seller'])
        ->patch(route('umkm.orders.status', $firstOrder), ['status_pesanan' => 'diproses'])
        ->assertNotFound();
    $this->assertDatabaseHas('orders', ['order_id' => $firstOrder->getKey(), 'status_pesanan' => 'baru']);

    $this->actingAs($firstSeller['seller'])
        ->patch(route('umkm.orders.status', $firstOrder), ['status_pesanan' => 'invalid'])
        ->assertSessionHasErrors('status_pesanan');

    $this->patch(route('umkm.orders.status', $firstOrder), ['status_pesanan' => 'diproses'])
        ->assertRedirect(route('umkm.orders'));
    $this->assertDatabaseHas('orders', ['order_id' => $firstOrder->getKey(), 'status_pesanan' => 'diproses']);
    $this->actingAs($customer)->get(route('customer.orders.show', $firstOrder))
        ->assertOk()
        ->assertSee('Diproses');
});

it('keeps the cart without reserving stock when Snap is unavailable', function (): void {
    $this->app->forgetInstance(MidtransGateway::class);
    config(['services.midtrans.server_key' => null]);
    $customer = makeUmatchCustomer();
    $seller = makeUmatchSeller('seller@example.test')['profile'];
    $product = makeUmatchProduct($seller);
    $cartId = DB::table('carts')->insertGetId([
        'customer_profile_id' => $customer->customerProfile->getKey(), 'tanggal_dibuat' => now(),
    ]);
    DB::table('cart_items')->insert(['cart_id' => $cartId, 'product_id' => $product->getKey(), 'jumlah' => 1]);

    $this->actingAs($customer)->post(route('customer.checkout.store'), [
        'metode' => 'transfer_bank',
        'hasil_simulasi' => 'gagal',
        'alamat_pengiriman' => 'Jl. Merdeka 1, Bandung',
    ])->assertRedirect()
        ->assertSessionHasErrors('pembayaran');

    $this->assertDatabaseCount('orders', 0);
    $this->assertDatabaseCount('payments', 0);
    $this->assertDatabaseHas('cart_items', ['cart_id' => $cartId, 'product_id' => $product->getKey(), 'jumlah' => 1]);
    $this->assertDatabaseCount('notifications', 0);
});

it('adds and removes a product from only the signed-in customer favorites', function (): void {
    $customer = makeUmatchCustomer();
    $seller = makeUmatchSeller('seller@example.test')['profile'];
    $product = makeUmatchProduct($seller);

    $this->actingAs($customer)->post(route('customer.favorites.toggle', $product))->assertRedirect();
    $this->assertDatabaseHas('favorites', [
        'customer_profile_id' => $customer->customerProfile->getKey(), 'product_id' => $product->getKey(),
    ]);

    $this->post(route('customer.favorites.toggle', $product))->assertRedirect();
    $this->assertDatabaseMissing('favorites', [
        'customer_profile_id' => $customer->customerProfile->getKey(), 'product_id' => $product->getKey(),
    ]);
});

it('lists only the signed-in user notifications and marks owned notifications as read', function (): void {
    $customer = makeUmatchCustomer();
    $otherCustomer = makeUmatchCustomer('other-customer@example.test');
    $notificationId = DB::table('notifications')->insertGetId([
        'user_id' => $customer->getKey(), 'jenis' => 'pesanan', 'judul' => 'Pesanan diperbarui',
        'isi' => 'Pesanan sedang diproses.', 'status_baca' => false, 'waktu' => now(),
    ]);
    DB::table('notifications')->insert([
        'user_id' => $otherCustomer->getKey(), 'jenis' => 'pesanan', 'judul' => 'Rahasia pengguna lain',
        'isi' => 'Notifikasi lain.', 'status_baca' => false, 'waktu' => now(),
    ]);

    $this->actingAs($customer)->get(route('customer.notifications.index'))
        ->assertOk()->assertSee('Pesanan diperbarui')->assertDontSee('Rahasia pengguna lain');
    $this->patch(route('customer.notifications.read', $notificationId))->assertRedirect();
    $this->assertDatabaseHas('notifications', ['notification_id' => $notificationId, 'status_baca' => true]);
});

it('renders the catalog detail favorites cart checkout order and profile pages', function (): void {
    $customer = makeUmatchCustomer();
    $seller = makeUmatchSeller('seller@example.test')['profile'];
    $product = makeUmatchProduct($seller);
    $customer->customerProfile->favorites()->attach($product->getKey(), ['waktu_ditambahkan' => now()]);
    $cartId = DB::table('carts')->insertGetId([
        'customer_profile_id' => $customer->customerProfile->getKey(), 'tanggal_dibuat' => now(),
    ]);
    DB::table('cart_items')->insert(['cart_id' => $cartId, 'product_id' => $product->getKey(), 'jumlah' => 1]);
    $orderId = DB::table('orders')->insertGetId([
        'customer_profile_id' => $customer->customerProfile->getKey(),
        'umkm_profile_id' => $seller->getKey(),
        'tanggal_pesanan' => now(), 'total' => 25000, 'status_pesanan' => 'baru',
        'alamat_pengiriman' => 'Jl. Merdeka 1',
    ]);
    DB::table('order_items')->insert([
        'order_id' => $orderId, 'product_id' => $product->getKey(), 'jumlah' => 1, 'harga_saat_pesan' => 25000,
    ]);
    DB::table('payments')->insert([
        'order_id' => $orderId, 'metode' => 'transfer_bank', 'jumlah_bayar' => 25000,
        'status_bayar' => 'berhasil', 'tanggal_bayar' => now(),
    ]);

    $this->actingAs($customer)->get(route('customer.products.show', $product))->assertOk()->assertSee('Produk Lokal');
    $this->get(route('customer.favorites.index'))->assertOk()->assertSee('Produk Lokal');
    $this->get(route('customer.cart.index'))->assertOk()->assertSee('Produk Lokal');
    $this->get(route('customer.checkout.create'))->assertOk()->assertSee('Checkout');
    $this->get(route('customer.orders.index'))->assertOk()->assertSee('Pesanan #'.$orderId);
    $this->get(route('customer.orders.show', $orderId))->assertOk()->assertSee('Produk Lokal');
    $this->get(route('customer.profile.edit'))->assertOk()->assertSee('Informasi pribadi');
});

it('does not let one customer open another customer order', function (): void {
    $customer = makeUmatchCustomer();
    $otherCustomer = makeUmatchCustomer('other-customer@example.test');
    $seller = makeUmatchSeller('seller@example.test')['profile'];
    $orderId = DB::table('orders')->insertGetId([
        'customer_profile_id' => $otherCustomer->customerProfile->getKey(),
        'umkm_profile_id' => $seller->getKey(),
        'tanggal_pesanan' => now(), 'total' => 25000, 'status_pesanan' => 'baru',
        'alamat_pengiriman' => 'Alamat customer lain',
    ]);

    $this->actingAs($customer)->get(route('customer.orders.show', $orderId))->assertNotFound();
});

it('updates customer profile fields using only the existing profile columns', function (): void {
    $customer = makeUmatchCustomer();

    $this->actingAs($customer)->put(route('customer.profile.update'), [
        'nama' => 'Customer Baru',
        'email' => 'customer@example.test',
        'no_hp' => '+62 812-3456-7890',
        'alamat' => 'Jl. Asia Afrika 2',
        'kota' => 'Jakarta',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $this->assertDatabaseHas('users', ['user_id' => $customer->getKey(), 'nama' => 'Customer Baru']);
    $this->assertDatabaseHas('customer_profiles', [
        'user_id' => $customer->getKey(), 'alamat' => 'Jl. Asia Afrika 2', 'kota' => 'Jakarta',
    ]);
});

it('denies the customer dashboard to users without the customer role', function (): void {
    $umkmUser = makeUmatchUser('umkm', 'umkm-only@example.test');

    $this->actingAs($umkmUser)->get(route('customer.dashboard'))->assertForbidden();
});

it('applies verified payment outcomes without duplicate stock or income', function (string $remote, string $local, int $stock): void {
    $buyer = makeUmatchCustomer();
    $product = makeUmatchProduct(makeUmatchSeller('seller@example.test')['profile'], 'Barang', 2);
    $this->actingAs($buyer)->post(route('customer.cart.store', $product), ['jumlah' => 2]);
    $form = ['alamat_pengiriman' => 'Bandung', 'total' => 1];
    $this->post(route('customer.checkout.store'), $form)->assertRedirect('https://example.test/snap');
    $this->post(route('customer.checkout.store'), $form)->assertSessionHasErrors('cart');
    $payment = Payment::sole();
    expect((int) $payment->jumlah_bayar)->toBe(50000);
    $this->actingAs(makeUmatchCustomer('other@example.test'))->get(route('customer.orders.show', $payment->order_id))->assertNotFound();
    $payload = ['order_id' => $payment->gateway_order_id, 'gross_amount' => '50000.00', 'status_code' => '200'];
    $payload['signature_key'] = hash('sha512', $payload['order_id'].'20050000.00'.config('services.midtrans.server_key'));
    $this->app->make(MidtransGateway::class)->allows('status')->andReturn((object) ($payload + ['transaction_status' => $remote, 'payment_type' => 'qris', 'transaction_id' => 'sandbox-event']));
    $this->postJson(route('midtrans.notification'), $payload)->assertNoContent();
    $this->postJson(route('midtrans.notification'), $payload)->assertNoContent();
    expect($payment->refresh()->status_bayar)->toBe($local)
        ->and((int) $product->refresh()->jumlah_stok)->toBe($stock);
    $this->assertDatabaseCount('financial_transactions', $local === 'berhasil' ? 1 : 0);
})->with([
    ['pending', 'pending', 0], ['settlement', 'berhasil', 0], ['cancel', 'dibatalkan', 2],
    ['expire', 'kedaluwarsa', 2], ['deny', 'gagal', 2],
]);

it('rejects checkout if another customer has reserved the last unit', function (): void {
    $first = makeUmatchCustomer();
    $second = makeUmatchCustomer('second@example.test');
    $product = makeUmatchProduct(makeUmatchSeller('seller@example.test')['profile'], 'Unit terakhir', 1);
    foreach ([$first, $second] as $buyer) {
        $this->actingAs($buyer)->post(route('customer.cart.store', $product), ['jumlah' => 1])->assertRedirect();
    }
    $form = ['alamat_pengiriman' => 'Bandung'];
    $this->actingAs($first)->post(route('customer.checkout.store'), $form)->assertRedirect('https://example.test/snap');
    $this->actingAs($second)->post(route('customer.checkout.store'), $form)->assertSessionHasErrors('cart');
    $this->assertDatabaseCount('orders', 1);
    $this->assertDatabaseCount('payments', 1);
    expect((int) $product->refresh()->jumlah_stok)->toBe(0);
});
