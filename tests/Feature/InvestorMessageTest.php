<?php

use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\InvestmentOffer;
use App\Models\InvestorProfile;
use App\Models\Role;
use App\Models\UmkmProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
    $this->withoutVite();
});

/**
 * Sisi Investor memakai chat bersama milik tim (route chat.*), jadi tes ini
 * memastikan integrasi halaman Investor dengan chat tersebut.
 */
function investorChatUser(string $email, string $roleName): User
{
    $user = User::query()->create(['nama' => str($email)->before('@')->title()->toString(), 'email' => $email, 'password' => 'secret-password', 'status_akun' => 'aktif']);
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

function investorChatUmkm(string $businessName): UmkmProfile
{
    $owner = investorChatUser(str($businessName)->slug().'@umkm.test', 'umkm');

    return UmkmProfile::query()->create([
        'user_id' => $owner->getKey(),
        'nama_usaha' => $businessName,
        'kategori_usaha' => 'Makanan',
        'status_verifikasi' => 'verified',
        'terima_investasi' => true,
    ]);
}

it('links the Pesan menu to the shared chat', function (): void {
    $user = investorChatUser('menu@example.test', 'investor');

    $this->withSession(['selected_role' => 'investor'])->actingAs($user)
        ->get(route('investor.dashboard'))
        ->assertOk()
        ->assertSee('href="'.route('chat.index').'"', false);
});

it('offers a chat button on the Jelajahi page and the offers page', function (): void {
    $user = investorChatUser('buttons@example.test', 'investor');
    $umkm = investorChatUmkm('Dapur Batak');
    InvestmentOffer::factory()->create(['investor_profile_id' => $user->investorProfile->getKey(), 'umkm_profile_id' => $umkm->getKey()]);
    $chatLink = 'href="'.route('chat.start', $umkm->user).'"';

    $this->withSession(['selected_role' => 'investor'])->actingAs($user)
        ->get(route('investor.explore'))
        ->assertSee($chatLink, false);

    $this->withSession(['selected_role' => 'investor'])->actingAs($user)
        ->get(route('investor.offers'))
        ->assertSee($chatLink, false)
        ->assertSee('Kirim Pesan ke UMKM');
});

it('lets an investor and an UMKM reply to each other', function (): void {
    $investor = investorChatUser('talk@example.test', 'investor');
    $umkm = investorChatUmkm('Dapur Batak');

    $this->withSession(['selected_role' => 'investor'])->actingAs($investor)->get(route('chat.start', $umkm->user));
    $conversation = Conversation::query()->firstOrFail();

    $this->withSession(['selected_role' => 'investor'])->actingAs($investor)
        ->post(route('chat.store', $conversation), ['message' => 'Berapa target omzet bulan depan?'])
        ->assertRedirect(route('chat.show', $conversation));

    $this->withSession(['selected_role' => 'umkm'])->actingAs($umkm->user)
        ->post(route('chat.store', $conversation), ['message' => 'Targetnya Rp 40 juta.'])
        ->assertRedirect(route('chat.show', $conversation));

    $this->withSession(['selected_role' => 'investor'])->actingAs($investor)
        ->get(route('chat.show', $conversation))
        ->assertOk()
        ->assertSeeInOrder(['Berapa target omzet bulan depan?', 'Targetnya Rp 40 juta.']);
});

it('shows the unread message badge in the investor menu until the chat is opened', function (): void {
    $investor = investorChatUser('badge@example.test', 'investor');
    $umkm = investorChatUmkm('Dapur Batak');
    $conversation = Conversation::query()->create([
        'participant_one_id' => $investor->getKey(),
        'participant_one_role' => 'investor',
        'participant_two_id' => $umkm->user_id,
        'participant_two_role' => 'umkm',
        'last_message_at' => now(),
    ]);
    ConversationMessage::query()->create(['conversation_id' => $conversation->getKey(), 'sender_id' => $umkm->user_id, 'sender_role' => 'umkm', 'message' => 'Halo investor', 'sent_at' => now()]);

    $this->withSession(['selected_role' => 'investor'])->actingAs($investor)
        ->get(route('investor.dashboard'))
        ->assertSee('1 pesan belum dibaca');

    $this->withSession(['selected_role' => 'investor'])->actingAs($investor)
        ->get(route('chat.show', $conversation))
        ->assertOk()
        ->assertSee('Halo investor');

    $this->withSession(['selected_role' => 'investor'])->actingAs($investor)
        ->get(route('investor.dashboard'))
        ->assertDontSee('pesan belum dibaca');
});

it('only counts unread messages from conversations held as an investor', function (): void {
    $user = investorChatUser('both-roles@example.test', 'investor');
    $user->roles()->attach(Role::query()->firstOrCreate(['nama_role' => 'customer'])->getKey(), ['tanggal_aktif' => now()]);
    $umkm = investorChatUmkm('Dapur Batak');
    $conversation = Conversation::query()->create([
        'participant_one_id' => $user->getKey(),
        'participant_one_role' => 'customer',
        'participant_two_id' => $umkm->user_id,
        'participant_two_role' => 'umkm',
        'last_message_at' => now(),
    ]);
    ConversationMessage::query()->create(['conversation_id' => $conversation->getKey(), 'sender_id' => $umkm->user_id, 'sender_role' => 'umkm', 'message' => 'Pesan untuk customer', 'sent_at' => now()]);

    $this->withSession(['selected_role' => 'investor'])->actingAs($user)
        ->get(route('investor.dashboard'))
        ->assertDontSee('pesan belum dibaca');
});

it('does not let an investor read the chat of other people', function (): void {
    $owner = investorChatUser('owner@example.test', 'investor');
    $intruder = investorChatUser('intruder@example.test', 'investor');
    $umkm = investorChatUmkm('Dapur Batak');

    $this->withSession(['selected_role' => 'investor'])->actingAs($owner)->get(route('chat.start', $umkm->user));

    $this->withSession(['selected_role' => 'investor'])->actingAs($intruder)
        ->get(route('chat.show', Conversation::query()->firstOrFail()))
        ->assertForbidden();
});
