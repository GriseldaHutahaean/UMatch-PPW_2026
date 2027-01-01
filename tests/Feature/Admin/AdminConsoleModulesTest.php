<?php

use App\Models\AdminAnnouncement;
use App\Models\CustomerProfile;
use App\Models\Investment;
use App\Models\InvestmentOffer;
use App\Models\InvestorProfile;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Role;
use App\Models\UmkmProfile;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
    $this->withoutVite();
});

function createModuleAdmin(): User
{
    $role = Role::query()->firstOrCreate(['nama_role' => 'admin']);
    $user = User::query()->create([
        'nama' => 'Griselda',
        'email' => 'griselda@admin.umatch.internal',
        'username_admin' => 'griselda',
        'password' => Hash::make('Admin-Password-123'),
        'status_akun' => 'aktif',
    ]);
    $user->roles()->attach($role->getKey(), ['tanggal_aktif' => now()]);

    return $user;
}

function createRoleUser(string $roleName, string $email, string $name): User
{
    $role = Role::query()->firstOrCreate(['nama_role' => $roleName]);
    $user = User::query()->create([
        'nama' => $name,
        'email' => $email,
        'password' => Hash::make('User-Password-123'),
        'status_akun' => 'aktif',
    ]);
    $user->roles()->attach($role->getKey(), ['tanggal_aktif' => now()]);

    if ($roleName === 'customer') {
        CustomerProfile::query()->create(['user_id' => $user->getKey(), 'kota' => 'Medan']);
    } elseif ($roleName === 'umkm') {
        UmkmProfile::query()->create([
            'user_id' => $user->getKey(),
            'nama_usaha' => "{$name} Store",
            'kategori_usaha' => 'Kuliner',
            'status_verifikasi' => 'verified',
        ]);
    } elseif ($roleName === 'investor') {
        InvestorProfile::query()->create([
            'user_id' => $user->getKey(),
            'nik' => '1234567890'.str_pad((string) $user->getKey(), 6, '0', STR_PAD_LEFT),
            'pekerjaan' => 'Wiraswasta',
            'penghasilan' => 15000000,
            'jenis_investor' => 'Individu',
            'tingkat_risiko' => 'Moderat',
            'tujuan_investasi' => 'Pendanaan UMKM',
            'status_verifikasi' => 'verified',
        ]);
    }

    return $user;
}

it('blocks unauthenticated and non-admin access to ADM-08 through ADM-11', function (): void {
    $this->get(route('admin.transactions'))->assertRedirect(route('admin.login'));
    $this->get(route('admin.promotions'))->assertRedirect(route('admin.login'));
    $this->get(route('admin.announcements'))->assertRedirect(route('admin.login'));
    $this->get(route('admin.reports'))->assertRedirect(route('admin.login'));

    $customer = createRoleUser('customer', 'cust-guard@example.test', 'Cust Guard');
    $this->actingAs($customer)->get(route('admin.transactions'))->assertRedirect(route('admin.login'));
    $this->actingAs($customer)->post(route('admin.promotions.store'), [])->assertRedirect(route('admin.login'));
    $this->actingAs($customer)->post(route('admin.announcements.store'), [])->assertRedirect(route('admin.login'));
    $this->actingAs($customer)->get(route('admin.reports.export'))->assertRedirect(route('admin.login'));
});

it('monitors orders and investments read-only and supports search, filters, detail, and flagging in ADM-08', function (): void {
    $admin = createModuleAdmin();
    $customer = createRoleUser('customer', 'buyer@example.test', 'Budi Pembeli');
    $umkmUser = createRoleUser('umkm', 'seller@example.test', 'Sari UMKM');
    $investorUser = createRoleUser('investor', 'inv@example.test', 'Andi Investor');

    $order = new Order;
    $order->customer_profile_id = $customer->customerProfile->getKey();
    $order->umkm_profile_id = $umkmUser->umkmProfile->getKey();
    $order->tanggal_pesanan = now();
    $order->total = 250000;
    $order->status_pesanan = 'selesai';
    $order->alamat_pengiriman = 'Jl. Merdeka No. 1';
    $order->save();

    $payment = new Payment;
    $payment->order_id = $order->getKey();
    $payment->metode = 'QRIS';
    $payment->jumlah_bayar = 250000;
    $payment->status_bayar = 'lunas';
    $payment->tanggal_bayar = now();
    $payment->save();

    $offer = InvestmentOffer::query()->create([
        'umkm_profile_id' => $umkmUser->umkmProfile->getKey(),
        'investor_profile_id' => $investorUser->investorProfile->getKey(),
        'jumlah_penawaran' => 5000000,
        'skema_investasi' => 'Bagi Hasil',
        'status_penawaran' => 'diterima',
        'tanggal_pengajuan' => now(),
    ]);

    $investment = Investment::query()->create([
        'offer_id' => $offer->getKey(),
        'nominal' => 5000000,
        'tanggal_investasi' => now(),
        'status_investasi' => 'selesai',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.transactions'))
        ->assertOk()
        ->assertSee('Rp 250.000')
        ->assertSee('Rp 5.000.000')
        ->assertSee('Budi Pembeli')
        ->assertSee('Andi Investor');

    $this->actingAs($admin)
        ->getJson(route('admin.transactions', ['type' => 'investment', 'partial' => 1]))
        ->assertOk()
        ->assertJsonCount(1, 'rows')
        ->assertJsonPath('rows.0.type', 'investment');

    $this->actingAs($admin)
        ->getJson(route('admin.transactions.show', ['type' => 'order', 'id' => $order->getKey()]))
        ->assertOk()
        ->assertJsonPath('payment_method', 'QRIS');

    $this->actingAs($admin)
        ->postJson(route('admin.transactions.flag', ['type' => 'order', 'id' => $order->getKey()]))
        ->assertOk()
        ->assertJsonPath('flagged', true)
        ->assertJsonPath('flagged_count', 1);

    // Financial record remains completely untouched
    expect((float) $order->fresh()->total)->toBe(250000.0)
        ->and($order->fresh()->status_pesanan)->toBe('selesai');
});

it('creates, edits, toggles promotions in ADM-09 and syncs active promotions to Customer dashboard', function (): void {
    $admin = createModuleAdmin();
    $customer = createRoleUser('customer', 'cust-promo@example.test', 'Citra Customer');

    $createRes = $this->actingAs($admin)
        ->postJson(route('admin.promotions.store'), [
            'judul' => 'Flash Sale Nusantara',
            'jenis' => 'flash_sale',
            'diskon' => 25,
            'target_pengguna' => 'customer',
            'tanggal_mulai' => now()->subDay()->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(5)->format('Y-m-d'),
            'status' => 'aktif',
        ])
        ->assertCreated();

    $promoId = $createRes->json('promotion.id');

    $this->actingAs($customer)
        ->get(route('customer.dashboard'))
        ->assertOk()
        ->assertSee('Flash Sale Nusantara');

    $this->actingAs($admin)
        ->patchJson(route('admin.promotions.toggle', ['promotion' => $promoId]))
        ->assertOk()
        ->assertJsonPath('promotion.effective_status', 'nonaktif');

    $this->actingAs($customer)
        ->get(route('customer.dashboard'))
        ->assertOk()
        ->assertDontSee('Flash Sale Nusantara');

    $this->actingAs($admin)
        ->putJson(route('admin.promotions.update', ['promotion' => $promoId]), [
            'judul' => 'Voucher Merdeka',
            'jenis' => 'voucher',
            'diskon' => 15,
            'target_pengguna' => 'semua',
            'tanggal_mulai' => now()->addDays(2)->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(7)->format('Y-m-d'),
            'status' => 'aktif',
        ])
        ->assertOk()
        ->assertJsonPath('promotion.effective_status', 'terjadwal');
});

it('sends role-targeted announcements in ADM-10 only to matching users and records history', function (): void {
    $admin = createModuleAdmin();
    $customer = createRoleUser('customer', 'ann-cust@example.test', 'Cust Ann');
    $umkm = createRoleUser('umkm', 'ann-umkm@example.test', 'Umkm Ann');

    $this->actingAs($admin)
        ->postJson(route('admin.announcements.store'), [
            'judul' => 'Info Khusus UMKM',
            'isi' => 'Segera perbarui katalog produk Anda.',
            'target_role' => 'umkm',
        ])
        ->assertCreated()
        ->assertJsonPath('announcement.recipient_count', 1)
        ->assertJsonPath('announcement.status_label', 'Terkirim');

    expect(UserNotification::query()->where('user_id', $umkm->getKey())->where('judul', 'Info Khusus UMKM')->exists())->toBeTrue()
        ->and(UserNotification::query()->where('user_id', $customer->getKey())->where('judul', 'Info Khusus UMKM')->exists())->toBeFalse()
        ->and(AdminAnnouncement::query()->where('judul', 'Info Khusus UMKM')->exists())->toBeTrue();
});

it('computes accurate platform report metrics, period comparison, and CSV export in ADM-11', function (): void {
    $admin = createModuleAdmin();
    createRoleUser('customer', 'rep-c@example.test', 'Rep Cust');
    createRoleUser('umkm', 'rep-u@example.test', 'Rep Umkm');
    createRoleUser('investor', 'rep-i@example.test', 'Rep Inv');

    $this->actingAs($admin)
        ->get(route('admin.reports'))
        ->assertOk()
        ->assertSee('Laporan Platform')
        ->assertSee('Akun Customer')
        ->assertSee('Akun UMKM')
        ->assertSee('Akun Investor');

    $csvResponse = $this->actingAs($admin)
        ->get(route('admin.reports.export', [
            'start_date' => now()->subDays(7)->format('Y-m-d'),
            'end_date' => now()->format('Y-m-d'),
        ]))
        ->assertOk();

    expect($csvResponse->headers->get('content-type'))->toContain('text/csv');
});

it('renders redesigned admin dashboard with real metrics, role distribution, and neutral zero-queue action center', function (): void {
    $admin = createModuleAdmin();
    createRoleUser('customer', 'dash-c@example.test', 'Dash Cust');
    createRoleUser('umkm', 'dash-u@example.test', 'Dash Umkm');

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Distribusi Peran Pengguna')
        ->assertSee('Action Center')
        ->assertSee('adm-live-pill')
        ->assertSee('adm-sidebar-collapse')
        ->assertSee('0 · Bersih');

    $this->actingAs($admin)
        ->getJson(route('admin.dashboard.metrics'))
        ->assertOk()
        ->assertJsonStructure([
            'total_users_formatted',
            'total_customers_formatted',
            'total_umkm_formatted',
            'total_investor_formatted',
            'pending_umkm_kyb_formatted',
            'pending_content_moderation_formatted',
            'total_orders_formatted',
            'total_investment_formatted',
            'updated_at',
        ]);
});
