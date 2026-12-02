<?php

use App\Models\Conversation;
use App\Models\InvestmentOffer;
use App\Models\InvestorProfile;
use App\Models\Message;
use App\Models\Role;
use App\Models\UmkmProfile;
use App\Models\User;
use Database\Seeders\ConversationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
    $this->withoutVite();
});

function chatUser(string $email, string $roleName = 'investor', bool $withProfile = true): User
{
    $user = User::query()->create(['nama' => str($email)->before('@')->title()->toString(), 'email' => $email, 'password' => 'secret-password', 'status_akun' => 'aktif']);
    $user->roles()->attach(Role::query()->firstOrCreate(['nama_role' => $roleName])->getKey(), ['tanggal_aktif' => now()]);

    if ($roleName === 'investor' && $withProfile) {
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

function chatUmkm(string $businessName, string $status = 'verified'): UmkmProfile
{
    $owner = chatUser(str($businessName)->slug().'@umkm.test', 'umkm');

    return UmkmProfile::query()->create([
        'user_id' => $owner->getKey(),
        'nama_usaha' => $businessName,
        'kategori_usaha' => 'Makanan',
        'status_verifikasi' => $status,
        'terima_investasi' => true,
    ]);
}

function chatBetween(User $investor, UmkmProfile $umkm): Conversation
{
    return Conversation::factory()->create([
        'investor_profile_id' => $investor->investorProfile->getKey(),
        'umkm_profile_id' => $umkm->getKey(),
    ]);
}

function chatSay(Conversation $conversation, User $sender, string $text, bool $read = false): Message
{
    return Message::factory()->create([
        'conversation_id' => $conversation->getKey(),
        'sender_user_id' => $sender->getKey(),
        'isi' => $text,
        'waktu' => now(),
        'dibaca_pada' => $read ? now() : null,
    ]);
}

it('links the Pesan menu and the Kirim Pesan buttons', function (): void {
    $user = chatUser('menu@example.test');
    chatUmkm('Dapur Batak');

    $this->actingAs($user)->get(route('investor.dashboard'))->assertSee('href="'.route('investor.messages').'"', false);
    $this->actingAs($user)->get(route('investor.explore'))->assertSee('Kirim Pesan');
});

it('starts a conversation with a verified UMKM only once', function (): void {
    $user = chatUser('start@example.test');
    $umkm = chatUmkm('Dapur Batak');

    $first = $this->actingAs($user)->post(route('investor.messages.start', $umkm));
    $second = $this->actingAs($user)->post(route('investor.messages.start', $umkm));

    $conversation = Conversation::query()->firstOrFail();
    $first->assertRedirect(route('investor.messages.show', $conversation));
    $second->assertRedirect(route('investor.messages.show', $conversation));
    expect(Conversation::query()->count())->toBe(1);
});

it('does not start a conversation with an unverified UMKM', function (): void {
    $user = chatUser('unverified@example.test');
    $umkm = chatUmkm('Toko Pending', 'pending');

    $this->actingAs($user)->post(route('investor.messages.start', $umkm))->assertNotFound();

    expect(Conversation::query()->count())->toBe(0);
});

it('asks an investor without a profile to complete KYC before messaging', function (): void {
    $user = chatUser('no-profile@example.test', 'investor', false);

    $this->actingAs($user)
        ->post(route('investor.messages.start', chatUmkm('Dapur Batak')))
        ->assertRedirect(route('investor.kyc'))
        ->assertSessionHas('error');

    expect(Conversation::query()->count())->toBe(0);
});

it('lists only own conversations with the latest message and unread count', function (): void {
    $user = chatUser('inbox@example.test');
    $other = chatUser('other@example.test');
    $umkm = chatUmkm('Dapur Batak');
    $conversation = chatBetween($user, $umkm);
    chatSay($conversation, $user, 'Halo, apa kabar?', true);
    chatSay($conversation, $umkm->user, 'Pesan terbaru dari UMKM');
    chatSay($conversation, $umkm->user, 'Satu lagi pesan baru');
    chatSay(chatBetween($other, chatUmkm('Toko Orang Lain')), $other, 'Rahasia orang lain');

    $this->actingAs($user)
        ->get(route('investor.messages'))
        ->assertOk()
        ->assertSee('Dapur Batak')
        ->assertSee('Satu lagi pesan baru')
        ->assertSee('2 pesan belum dibaca')
        ->assertDontSee('Toko Orang Lain')
        ->assertDontSee('Rahasia orang lain');
});

it('shows an unread badge in the sidebar and clears it after opening the conversation', function (): void {
    $user = chatUser('badge@example.test');
    $umkm = chatUmkm('Dapur Batak');
    $conversation = chatBetween($user, $umkm);
    chatSay($conversation, $umkm->user, 'Halo investor');

    $this->actingAs($user)->get(route('investor.dashboard'))->assertSee('1 pesan belum dibaca');

    $this->actingAs($user)->get(route('investor.messages.show', $conversation))->assertOk()->assertSee('Halo investor');

    $this->actingAs($user)->get(route('investor.dashboard'))->assertDontSee('pesan belum dibaca');
});

it('marks only incoming messages as read when opening a conversation', function (): void {
    $user = chatUser('read@example.test');
    $umkm = chatUmkm('Dapur Batak');
    $conversation = chatBetween($user, $umkm);
    $incoming = chatSay($conversation, $umkm->user, 'Dari UMKM');
    $outgoing = chatSay($conversation, $user, 'Dari investor');

    $this->actingAs($user)->get(route('investor.messages.show', $conversation))->assertOk();

    expect($incoming->refresh()->dibaca_pada)->not->toBeNull()
        ->and($outgoing->refresh()->dibaca_pada)->toBeNull();
});

it('sends a reply and shows replies from the UMKM', function (): void {
    $user = chatUser('reply@example.test');
    $umkm = chatUmkm('Dapur Batak');
    $conversation = chatBetween($user, $umkm);

    $this->actingAs($user)
        ->post(route('investor.messages.store', $conversation), ['isi' => '  Berapa target omzet bulan depan?  '])
        ->assertRedirect(route('investor.messages.show', $conversation));

    expect(Message::query()->first())
        ->isi->toBe('Berapa target omzet bulan depan?')
        ->sender_user_id->toBe($user->getKey());

    chatSay($conversation, $umkm->user, 'Targetnya Rp 40 juta.');

    $this->actingAs($user)
        ->get(route('investor.messages.show', $conversation))
        ->assertSeeInOrder(['Berapa target omzet bulan depan?', 'Targetnya Rp 40 juta.']);
});

it('escapes message content', function (): void {
    $user = chatUser('xss@example.test');
    $umkm = chatUmkm('Dapur Batak');
    $conversation = chatBetween($user, $umkm);
    chatSay($conversation, $umkm->user, '<script>alert(1)</script>');

    $this->actingAs($user)
        ->get(route('investor.messages.show', $conversation))
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
});

it('rejects empty and overly long messages', function (string $text): void {
    $user = chatUser('invalid@example.test');
    $conversation = chatBetween($user, chatUmkm('Dapur Batak'));

    $this->actingAs($user)
        ->post(route('investor.messages.store', $conversation), ['isi' => $text])
        ->assertSessionHasErrors('isi');

    expect(Message::query()->count())->toBe(0);
})->with([
    'empty' => [''],
    'whitespace only' => ['   '],
    'too long' => [str_repeat('a', 2001)],
]);

it('does not expose or accept messages in the conversation of another investor', function (): void {
    $owner = chatUser('owner@example.test');
    $intruder = chatUser('intruder@example.test');
    $conversation = chatBetween($owner, chatUmkm('Dapur Batak'));
    chatSay($conversation, $owner, 'Pesan pribadi');

    $this->actingAs($intruder)->get(route('investor.messages.show', $conversation))->assertNotFound();
    $this->actingAs($intruder)->post(route('investor.messages.store', $conversation), ['isi' => 'Halo'])->assertNotFound();

    expect(Message::query()->count())->toBe(1);
});

it('forbids users without the investor role', function (): void {
    $customer = chatUser('customer@example.test', 'customer');

    $this->actingAs($customer)->get(route('investor.messages'))->assertForbidden();
});

it('shows the empty states', function (): void {
    $user = chatUser('empty@example.test');
    $conversation = chatBetween($user, chatUmkm('Dapur Batak'));

    $this->actingAs($user)->get(route('investor.messages'))->assertSee('Pilih percakapan');
    $this->actingAs($user)->get(route('investor.messages.show', $conversation))->assertSee('Belum ada pesan. Tulis pesan pertamamu');

    Conversation::query()->delete();
    $this->actingAs($user)->get(route('investor.messages'))->assertSee('Belum ada percakapan');
});

it('lets an investor message the UMKM of an offer from the offers page', function (): void {
    $user = chatUser('offer-chat@example.test');
    $umkm = chatUmkm('Dapur Batak');
    InvestmentOffer::factory()->create(['investor_profile_id' => $user->investorProfile->getKey(), 'umkm_profile_id' => $umkm->getKey()]);

    $this->actingAs($user)
        ->get(route('investor.offers'))
        ->assertSee(route('investor.messages.start', $umkm), false)
        ->assertSee('Kirim Pesan ke UMKM');
});

it('seeds sample conversations once without overwriting existing messages', function (): void {
    $user = chatUser('seed@example.test');
    chatUmkm('Dapur Batak');

    $this->seed(ConversationSeeder::class);
    $this->seed(ConversationSeeder::class);

    expect(Conversation::query()->count())->toBe(1)
        ->and(Message::query()->count())->toBe(2)
        ->and(Message::query()->whereNull('dibaca_pada')->count())->toBe(1);
});
