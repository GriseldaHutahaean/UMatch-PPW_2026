<?php

use App\Models\CustomerProfile;
use App\Models\Order;
use App\Models\OrderMessage;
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

/** @return array{customer: User, umkm: User, order: Order} */
function createOrderChatScenario(string $suffix = ''): array
{
    $customer = createOrderChatUser('customer', 'customer'.$suffix.'@example.test');
    $umkm = createOrderChatUser('umkm', 'umkm'.$suffix.'@example.test');

    $customerProfile = CustomerProfile::query()->create([
        'user_id' => $customer->getKey(),
        'alamat' => 'Jl. Merdeka 1',
        'kota' => 'Bandung',
    ]);

    $umkmProfile = UmkmProfile::query()->create([
        'user_id' => $umkm->getKey(),
        'nama_usaha' => 'Toko Chat '.$suffix,
        'kategori_usaha' => 'Makanan',
        'status_verifikasi' => 'Verified',
        'terima_investasi' => false,
    ]);

    $orderId = DB::table('orders')->insertGetId([
        'customer_profile_id' => $customerProfile->getKey(),
        'umkm_profile_id' => $umkmProfile->getKey(),
        'tanggal_pesanan' => now(),
        'total' => 25000,
        'status_pesanan' => 'baru',
        'alamat_pengiriman' => 'Jl. Merdeka 1, Bandung',
    ]);

    return [
        'customer' => $customer,
        'umkm' => $umkm,
        'order' => Order::query()->findOrFail($orderId),
    ];
}

function createOrderChatUser(string $roleName, string $email): User
{
    $user = User::query()->create([
        'nama' => ucfirst($roleName).' Chat',
        'email' => $email,
        'password' => 'password123',
        'status_akun' => 'aktif',
    ]);

    $role = Role::query()->firstOrCreate(['nama_role' => $roleName]);
    $user->roles()->attach($role->getKey(), ['tanggal_aktif' => now()]);

    return $user;
}

it('lets a customer start a chat from their own order', function (): void {
    ['customer' => $customer, 'order' => $order] = createOrderChatScenario('first');

    $this->actingAs($customer)
        ->get(route('customer.orders.chat', $order))
        ->assertOk()
        ->assertSee('Chat terkait pesanan #'.$order->getKey())
        ->assertSee('Toko Chat first');

    $this->actingAs($customer)
        ->post(route('customer.orders.chat.store', $order), ['message' => 'Mohon konfirmasi jadwal pengiriman.'])
        ->assertRedirect(route('customer.orders.chat', $order));

    $this->assertDatabaseHas('order_messages', [
        'order_id' => $order->getKey(),
        'sender_id' => $customer->getKey(),
        'message' => 'Mohon konfirmasi jadwal pengiriman.',
    ]);
});

it('lets the related UMKM reply and shows the conversation in its inbox', function (): void {
    ['customer' => $customer, 'umkm' => $umkm, 'order' => $order] = createOrderChatScenario('reply');
    OrderMessage::factory()->create([
        'order_id' => $order->getKey(),
        'sender_id' => $customer->getKey(),
        'message' => 'Apakah pesanan sudah disiapkan?',
    ]);

    $this->actingAs($umkm)
        ->get(route('umkm.order-chats.index'))
        ->assertOk()
        ->assertSee('Customer Chat')
        ->assertSee('Apakah pesanan sudah disiapkan?');

    $this->actingAs($umkm)
        ->post(route('umkm.orders.chat.store', $order), ['message' => 'Pesanan sedang kami siapkan.'])
        ->assertRedirect(route('umkm.orders.chat', $order));

    $this->actingAs($customer)
        ->get(route('customer.orders.chat', $order))
        ->assertOk()
        ->assertSee('Pesanan sedang kami siapkan.');
});

it('does not expose an order chat to an unrelated customer or UMKM', function (): void {
    ['order' => $order] = createOrderChatScenario('private');
    $otherCustomer = createOrderChatUser('customer', 'other-customer@example.test');
    $otherUmkm = createOrderChatUser('umkm', 'other-umkm@example.test');
    CustomerProfile::query()->create(['user_id' => $otherCustomer->getKey()]);
    UmkmProfile::query()->create([
        'user_id' => $otherUmkm->getKey(),
        'nama_usaha' => 'Toko Lain',
        'kategori_usaha' => 'Makanan',
        'status_verifikasi' => 'Verified',
        'terima_investasi' => false,
    ]);

    $this->actingAs($otherCustomer)->get(route('customer.orders.chat', $order))->assertNotFound();
    $this->actingAs($otherCustomer)->post(route('customer.orders.chat.store', $order), ['message' => 'Tidak boleh'])->assertNotFound();
    $this->actingAs($otherUmkm)->get(route('umkm.orders.chat', $order))->assertNotFound();
    $this->actingAs($otherUmkm)->post(route('umkm.orders.chat.store', $order), ['message' => 'Tidak boleh'])->assertNotFound();
});

it('validates message length before storing it', function (): void {
    ['customer' => $customer, 'order' => $order] = createOrderChatScenario('validation');

    $this->actingAs($customer)
        ->post(route('customer.orders.chat.store', $order), ['message' => str_repeat('a', 2001)])
        ->assertSessionHasErrors('message');

    $this->assertDatabaseCount('order_messages', 0);
});
