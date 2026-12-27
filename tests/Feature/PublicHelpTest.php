<?php

use App\Models\Faq;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\FaqSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
    $this->withoutVite();
});

function publicHelpAdmin(): User
{
    $admin = User::query()->create(['nama' => 'Admin Bantuan', 'email' => 'admin-help@example.test', 'password' => 'secret-password', 'status_akun' => 'aktif']);
    $admin->roles()->attach(Role::query()->firstOrCreate(['nama_role' => 'admin'])->getKey(), ['tanggal_aktif' => now()]);

    return $admin;
}

function publicHelpFaq(User $admin, string $question, ?string $targetRole = null, string $category = 'Akun'): Faq
{
    return Faq::factory()->create(['user_id' => $admin->getKey(), 'pertanyaan' => $question, 'kategori' => $category, 'target_role' => $targetRole]);
}

it('opens the help center without logging in', function (): void {
    $this->get(route('help.public'))
        ->assertOk()
        ->assertSee('Pusat Bantuan')
        ->assertSee('href="'.route('login').'"', false);
});

it('explains what to do when an account is blocked or deactivated', function (): void {
    config(['umatch.support_email' => 'kontak@example.test']);

    $this->get(route('help.public'))
        ->assertOk()
        ->assertSee('id="akun-terkunci"', false)
        ->assertSeeInOrder(['Akunmu tidak bisa masuk?', 'Akun diblokir', 'Akun dinonaktifkan'])
        ->assertSee('mailto:kontak@example.test', false);
});

it('shows only the general FAQ to visitors', function (): void {
    $admin = publicHelpAdmin();
    publicHelpFaq($admin, 'Pertanyaan umum?');
    publicHelpFaq($admin, 'Pertanyaan khusus investor?', 'investor', 'Investasi');
    publicHelpFaq($admin, 'Pertanyaan khusus UMKM?', 'umkm', 'Usaha');

    $this->get(route('help.public'))
        ->assertOk()
        ->assertSee('Pertanyaan umum?')
        ->assertDontSee('Pertanyaan khusus investor?')
        ->assertDontSee('Pertanyaan khusus UMKM?');
});

it('shows the official contact even when there is no FAQ yet', function (): void {
    config(['umatch.support_email' => 'kontak@example.test']);

    $this->get(route('help.public'))
        ->assertOk()
        ->assertSee('Belum ada FAQ')
        ->assertSee('mailto:kontak@example.test', false);
});

it('can also be opened by a logged in user', function (): void {
    $user = User::query()->create(['nama' => 'Pengguna', 'email' => 'pengguna-help@example.test', 'password' => 'secret-password', 'status_akun' => 'aktif']);

    $this->actingAs($user)->get(route('help.public'))->assertOk()->assertSee('Pusat Bantuan');
});

it('does not expose the investor-only FAQ publicly after seeding', function (): void {
    publicHelpAdmin();
    $this->seed(FaqSeeder::class);

    $this->get(route('help.public'))
        ->assertOk()
        ->assertSee('Bagaimana jika akun saya terkunci dan email tidak bisa diakses?')
        ->assertDontSee('Apa syarat mengirim tawaran investasi?');
});

it('describes the Midtrans Sandbox payment in the investor FAQ', function (): void {
    publicHelpAdmin();
    $this->seed(FaqSeeder::class);

    expect(Faq::query()->where('pertanyaan', 'Apakah pembayaran investasi menggunakan uang sungguhan?')->value('jawaban'))
        ->toContain('Midtrans Sandbox')
        ->not->toContain('disimulasikan');
});
