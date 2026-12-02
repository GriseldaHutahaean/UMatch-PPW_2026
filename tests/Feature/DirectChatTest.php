<?php

use App\Models\Conversation;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function chatUser(string $name, string $email, string $roleName): User
{
    $role = Role::firstOrCreate(['nama_role' => $roleName]);
    $user = User::create([
        'nama' => $name,
        'email' => $email,
        'password' => 'password',
        'status_akun' => 'aktif',
    ]);
    $user->roles()->attach($role, ['tanggal_aktif' => now()]);

    return $user;
}

test('a user can start and send a direct chat to another role', function () {
    $customer = chatUser('Customer', 'customer@example.test', 'customer');
    $umkm = chatUser('UMKM', 'umkm@example.test', 'umkm');

    $response = $this->withSession(['selected_role' => 'customer'])->actingAs($customer)->get(route('chat.start', $umkm));
    $conversation = Conversation::firstOrFail();

    $response->assertRedirect(route('chat.show', $conversation));

    $this->withSession(['selected_role' => 'customer'])->actingAs($customer)
        ->post(route('chat.store', $conversation), ['message' => 'Halo, saya ingin berdiskusi.'])
        ->assertRedirect(route('chat.show', $conversation));

    $this->assertDatabaseHas('conversation_messages', [
        'conversation_id' => $conversation->getKey(),
        'sender_id' => $customer->getKey(),
        'message' => 'Halo, saya ingin berdiskusi.',
    ]);
});

test('a user cannot read another users direct chat', function () {
    $customer = chatUser('Customer', 'customer2@example.test', 'customer');
    $umkm = chatUser('UMKM', 'umkm2@example.test', 'umkm');
    $otherCustomer = chatUser('Other Customer', 'other@example.test', 'customer');

    $this->withSession(['selected_role' => 'customer'])->actingAs($customer)->get(route('chat.start', $umkm));
    $conversation = Conversation::firstOrFail();

    $this->withSession(['selected_role' => 'customer'])->actingAs($otherCustomer)
        ->get(route('chat.show', $conversation))
        ->assertForbidden();
});

test('an investor and an umkm can exchange messages in the same conversation', function () {
    $investor = chatUser('Investor', 'investor3@example.test', 'investor');
    $umkm = chatUser('UMKM', 'umkm3@example.test', 'umkm');

    $this->withSession(['selected_role' => 'investor'])->actingAs($investor)->get(route('chat.start', $umkm));
    $conversation = Conversation::firstOrFail();

    $this->withSession(['selected_role' => 'investor'])->actingAs($investor)
        ->post(route('chat.store', $conversation), ['message' => 'Saya tertarik dengan usaha Anda.'])
        ->assertRedirect(route('chat.show', $conversation));

    $this->withSession(['selected_role' => 'umkm'])->actingAs($umkm)
        ->post(route('chat.store', $conversation), ['message' => 'Terima kasih, mari berdiskusi.'])
        ->assertRedirect(route('chat.show', $conversation));

    $this->assertDatabaseCount('conversation_messages', 2);
});

test('customer and investor cannot start a direct chat without an umkm relation', function () {
    $customer = chatUser('Customer', 'customer3@example.test', 'customer');
    $investor = chatUser('Investor', 'investor4@example.test', 'investor');

    $this->withSession(['selected_role' => 'customer'])->actingAs($customer)
        ->get(route('chat.start', $investor))
        ->assertForbidden();
});

test('an umkm can filter its inbox by customer or investor', function () {
    $umkm = chatUser('UMKM', 'umkm-filter@example.test', 'umkm');
    $customer = chatUser('Customer Filter Contact', 'customer-filter@example.test', 'customer');
    $investor = chatUser('Investor Filter Contact', 'investor-filter@example.test', 'investor');

    $this->withSession(['selected_role' => 'customer'])->actingAs($customer)->get(route('chat.start', $umkm));
    $this->withSession(['selected_role' => 'investor'])->actingAs($investor)->get(route('chat.start', $umkm));

    $this->withSession(['selected_role' => 'umkm'])->actingAs($umkm)
        ->get(route('chat.index', ['type' => 'customer']))
        ->assertOk()
        ->assertSee('Customer Filter Contact')
        ->assertDontSee('Investor Filter Contact');

    $this->withSession(['selected_role' => 'umkm'])->actingAs($umkm)
        ->get(route('chat.index', ['type' => 'investor']))
        ->assertOk()
        ->assertSee('Investor Filter Contact')
        ->assertDontSee('Customer Filter Contact');
});

test('the active role separates conversations for a multi-role account', function () {
    $multiRoleUser = chatUser('Multi Role', 'multi-role@example.test', 'customer');
    $investorRole = Role::firstOrCreate(['nama_role' => 'investor']);
    $multiRoleUser->roles()->attach($investorRole, ['tanggal_aktif' => now()]);
    $umkm = chatUser('UMKM Context', 'umkm-context@example.test', 'umkm');

    $this->withSession(['selected_role' => 'customer'])
        ->actingAs($multiRoleUser)
        ->get(route('chat.start', $umkm));
    $customerConversation = Conversation::query()->latest('conversation_id')->firstOrFail();

    $this->withSession(['selected_role' => 'investor'])
        ->actingAs($multiRoleUser)
        ->get(route('chat.start', $umkm));
    $investorConversation = Conversation::query()->latest('conversation_id')->firstOrFail();

    expect($customerConversation->participant_one_role)->toBe('customer')
        ->and($investorConversation->participant_one_role)->toBe('investor')
        ->and($customerConversation->getKey())->not->toBe($investorConversation->getKey());

    $this->withSession(['selected_role' => 'customer'])
        ->actingAs($multiRoleUser)
        ->get(route('chat.show', $investorConversation))
        ->assertForbidden();

    $this->withSession(['selected_role' => 'customer'])
        ->actingAs($multiRoleUser)
        ->get(route('chat.index'))
        ->assertSee('UMKM Context');
});

test('opening a conversation marks incoming messages as read and new chat searches valid recipients', function () {
    $customer = chatUser('Unread Customer', 'unread-customer@example.test', 'customer');
    $umkm = chatUser('Unread UMKM', 'unread-umkm@example.test', 'umkm');

    $this->withSession(['selected_role' => 'customer'])->actingAs($customer)->get(route('chat.start', $umkm));
    $conversation = Conversation::query()->latest('conversation_id')->firstOrFail();
    $this->withSession(['selected_role' => 'customer'])->actingAs($customer)
        ->post(route('chat.store', $conversation), ['message' => 'Pesan untuk UMKM']);

    $this->withSession(['selected_role' => 'umkm'])->actingAs($umkm)
        ->get(route('chat.index'))
        ->assertSee('Unread Customer')
        ->assertSee('1');

    $this->withSession(['selected_role' => 'umkm'])->actingAs($umkm)
        ->get(route('chat.show', $conversation))
        ->assertOk();

    $this->assertDatabaseMissing('conversation_messages', [
        'conversation_id' => $conversation->getKey(),
        'sender_id' => $customer->getKey(),
        'read_at' => null,
    ]);

    $this->withSession(['selected_role' => 'customer'])->actingAs($customer)
        ->get(route('chat.create', ['q' => 'Unread UMKM']))
        ->assertOk()
        ->assertSee('Unread UMKM');
});
