<?php

use App\Models\CustomerProfile;
use App\Models\Product;
use App\Models\Role;
use App\Models\UmkmProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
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

it('creates one paid order per seller without changing stock at checkout', function (): void {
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

    $this->actingAs($customer)->post(route('customer.checkout.store'), [
        'metode' => 'transfer_bank',
        'hasil_simulasi' => 'berhasil',
        'alamat_pengiriman' => 'Jl. Merdeka 1, Bandung',
    ])->assertRedirect();

    $this->assertDatabaseCount('orders', 2);
    $this->assertDatabaseCount('payments', 2);
    $this->assertDatabaseCount('order_items', 2);
    $this->assertDatabaseHas('payments', ['metode' => 'transfer_bank', 'jumlah_bayar' => 50000, 'status_bayar' => 'berhasil']);
    $this->assertDatabaseHas('products', ['product_id' => $firstProduct->getKey(), 'jumlah_stok' => 4]);
    $this->assertDatabaseHas('products', ['product_id' => $secondProduct->getKey(), 'jumlah_stok' => 6]);
    $this->assertDatabaseMissing('cart_items', ['cart_id' => $cartId]);
    $this->assertDatabaseCount('notifications', 2);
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

it('keeps the cart and creates a notification when simulated payment fails', function (): void {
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
    ])->assertRedirect(route('customer.checkout.create'))
        ->assertSessionHasErrors('pembayaran');

    $this->assertDatabaseCount('orders', 0);
    $this->assertDatabaseCount('payments', 0);
    $this->assertDatabaseHas('cart_items', ['cart_id' => $cartId, 'product_id' => $product->getKey(), 'jumlah' => 1]);
    $this->assertDatabaseHas('notifications', ['user_id' => $customer->getKey(), 'jenis' => 'pembayaran']);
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
