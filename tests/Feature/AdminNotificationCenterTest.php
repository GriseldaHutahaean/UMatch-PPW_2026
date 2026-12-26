<?php

use App\Models\CustomerProfile;
use App\Models\Order;
use App\Models\Role;
use App\Models\UmkmProfile;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\AdminNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
    $this->withoutVite();
});

function makeNotifAdmin(string $username = 'griselda'): User
{
    $role = Role::query()->firstOrCreate(['nama_role' => 'admin']);
    $user = User::query()->create([
        'nama' => ucfirst($username),
        'email' => "{$username}@admin.umatch.internal",
        'username_admin' => $username,
        'password' => Hash::make('Admin-Pass-123'),
        'status_akun' => 'aktif',
    ]);
    $user->roles()->attach($role->getKey(), ['tanggal_aktif' => now()]);

    return $user;
}

it('blocks unauthenticated and non-admin access to admin notification endpoints', function (): void {
    $this->getJson(route('admin.notifications.index'))->assertUnauthorized();
    $this->patchJson(route('admin.notifications.read-all'))->assertUnauthorized();

    $customerRole = Role::query()->firstOrCreate(['nama_role' => 'customer']);
    $customer = User::query()->create([
        'nama' => 'Cust',
        'email' => 'cust-nc@example.test',
        'password' => 'password123',
        'status_akun' => 'aktif',
    ]);
    $customer->roles()->attach($customerRole->getKey(), ['tanggal_aktif' => now()]);

    $this->actingAs($customer)->get(route('admin.notifications.index'))->assertRedirect(route('admin.login'));
    $this->actingAs($customer)->patch(route('admin.notifications.read-all'))->assertRedirect(route('admin.login'));
});

it('isolates notifications per admin and prevents reading other users notifications', function (): void {
    $adminA = makeNotifAdmin('griselda');
    $adminB = makeNotifAdmin('nicolas');

    $notifB = UserNotification::query()->create([
        'user_id' => $adminB->getKey(),
        'jenis' => 'kyc',
        'sender_role' => 'investor',
        'judul' => 'KYC Nicolas',
        'isi' => 'Khusus Nicolas',
        'status_baca' => false,
        'waktu' => now(),
    ]);

    $this->actingAs($adminA)
        ->getJson(route('admin.notifications.index'))
        ->assertOk()
        ->assertJsonPath('unread_count', 0)
        ->assertJsonCount(0, 'notifications');

    $this->actingAs($adminA)
        ->patchJson(route('admin.notifications.read', ['notification' => $notifB->getKey()]))
        ->assertForbidden();
});

it('deduplicates notifications and triggers real system notification on transaction flag', function (): void {
    $admin = makeNotifAdmin('griselda');

    $service = app(AdminNotificationService::class);
    $service->notifyAdmins('umkm_kyb', 'Pengajuan UMKM', 'Toko A mendaftar', 'umkm', route('admin.umkm-verification'), 'umkm_kyb:10');
    $service->notifyAdmins('umkm_kyb', 'Pengajuan UMKM', 'Toko A mendaftar', 'umkm', route('admin.umkm-verification'), 'umkm_kyb:10');

    expect(UserNotification::query()->where('user_id', $admin->getKey())->count())->toBe(1);

    // Real transaction flag trigger
    $custUser = User::query()->create(['nama' => 'Cust', 'email' => 'c-flag@example.test', 'password' => 'pass', 'status_akun' => 'aktif']);
    $custProfile = CustomerProfile::query()->create(['user_id' => $custUser->getKey()]);
    $umkmUser = User::query()->create(['nama' => 'Umkm', 'email' => 'u-flag@example.test', 'password' => 'pass', 'status_akun' => 'aktif']);
    $umkmProfile = UmkmProfile::query()->create(['user_id' => $umkmUser->getKey(), 'nama_usaha' => 'Warung', 'kategori_usaha' => 'Kuliner', 'status_verifikasi' => 'verified']);

    $order = new Order;
    $order->customer_profile_id = $custProfile->getKey();
    $order->umkm_profile_id = $umkmProfile->getKey();
    $order->tanggal_pesanan = now();
    $order->total = 50000;
    $order->status_pesanan = 'selesai';
    $order->alamat_pengiriman = 'Jl. Test';
    $order->save();

    $this->actingAs($admin)
        ->postJson(route('admin.transactions.flag', ['type' => 'order', 'id' => $order->getKey()]))
        ->assertOk();

    expect(UserNotification::query()->where('user_id', $admin->getKey())->where('jenis', 'sistem_flag')->exists())->toBeTrue();
});

it('filters unread notifications, marks single and all as read, and formats 99+ badge', function (): void {
    $admin = makeNotifAdmin('laura');
    $otherAdmin = makeNotifAdmin('swasti');

    UserNotification::query()->create([
        'user_id' => $otherAdmin->getKey(),
        'jenis' => 'kyc',
        'judul' => 'Other',
        'isi' => 'Notif admin lain',
        'status_baca' => false,
        'waktu' => now(),
    ]);

    $readNotif = UserNotification::query()->create([
        'user_id' => $admin->getKey(),
        'jenis' => 'umkm_kyb',
        'sender_role' => 'umkm',
        'judul' => 'Sudah dibaca',
        'isi' => 'Info lama',
        'status_baca' => true,
        'waktu' => now()->subDay(),
    ]);

    $unreadNotif = UserNotification::query()->create([
        'user_id' => $admin->getKey(),
        'jenis' => 'kyc',
        'sender_role' => 'investor',
        'judul' => 'Belum dibaca',
        'isi' => 'Info baru',
        'status_baca' => false,
        'waktu' => now(),
    ]);

    $this->actingAs($admin)
        ->getJson(route('admin.notifications.index', ['filter' => 'unread']))
        ->assertOk()
        ->assertJsonPath('unread_count', 1)
        ->assertJsonPath('unread_badge', '1')
        ->assertJsonCount(1, 'notifications')
        ->assertJsonPath('notifications.0.judul', 'Belum dibaca');

    $this->actingAs($admin)
        ->patchJson(route('admin.notifications.read', ['notification' => $unreadNotif->getKey()]))
        ->assertOk()
        ->assertJsonPath('unread_count', 0)
        ->assertJsonPath('unread_badge', '');

    expect($unreadNotif->fresh()->status_baca)->toBeTrue()
        ->and($unreadNotif->fresh()->read_at)->not->toBeNull();

    // Test 99+ badge formatting and mark-all-read
    $bulk = [];
    for ($i = 0; $i < 100; $i++) {
        $bulk[] = [
            'user_id' => $admin->getKey(),
            'jenis' => 'sistem',
            'judul' => "Notif {$i}",
            'isi' => 'Isi',
            'status_baca' => false,
            'waktu' => now(),
        ];
    }
    UserNotification::query()->insert($bulk);

    $this->actingAs($admin)
        ->getJson(route('admin.notifications.index'))
        ->assertOk()
        ->assertJsonPath('unread_count', 100)
        ->assertJsonPath('unread_badge', '99+');

    $this->actingAs($admin)
        ->patchJson(route('admin.notifications.read-all'))
        ->assertOk()
        ->assertJsonPath('unread_count', 0);

    // Other admin's unread notification remains untouched
    expect(UserNotification::query()->where('user_id', $otherAdmin->getKey())->where('status_baca', false)->count())->toBe(1);
});

it('renders the notification center bell and popover on admin dashboard and layout pages', function (): void {
    $admin = makeNotifAdmin('nicolas');

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('adm-notif-trigger')
        ->assertSee('adm-notif-popover')
        ->assertSee('Tandai semua dibaca');

    $this->actingAs($admin)
        ->get(route('admin.users'))
        ->assertOk()
        ->assertSee('adm-notif-trigger')
        ->assertSee('adm-notif-popover');
});
