<?php

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Role;
use App\Models\SocialPost;
use App\Models\UmkmProfile;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\VerificationLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
    $this->withoutVite();
});

function admMgmtMakeAdmin(string $username = 'griselda', string $displayName = 'Muhammad Rizky'): User
{
    $role = Role::query()->firstOrCreate(['nama_role' => 'admin']);
    $user = User::query()->create([
        'nama' => $displayName,
        'email' => "{$username}@admin.umatch.internal",
        'username_admin' => $username,
        'password' => Hash::make('Admin-Secret-123'),
        'status_akun' => 'aktif',
    ]);
    $user->roles()->attach($role->getKey(), ['tanggal_aktif' => now()]);

    return $user;
}

function admMgmtMakeUser(string $roleName = 'umkm', array $overrides = []): User
{
    $role = Role::query()->firstOrCreate(['nama_role' => $roleName]);
    $user = User::query()->create([
        'nama' => $overrides['nama'] ?? 'Siti Aminah',
        'email' => $overrides['email'] ?? uniqid('user-').'@example.test',
        'password' => Hash::make('password123'),
        'status_akun' => $overrides['status_akun'] ?? 'aktif',
        'no_hp' => '081234567890',
    ]);
    $user->roles()->attach($role->getKey(), ['tanggal_aktif' => now()]);

    if ($roleName === 'umkm') {
        UmkmProfile::query()->create([
            'user_id' => $user->getKey(),
            'nama_usaha' => $overrides['nama_usaha'] ?? 'Kopi Nusantara',
            'kategori_usaha' => $overrides['kategori_usaha'] ?? 'Kuliner',
            'status_verifikasi' => 'verified',
            'terima_investasi' => true,
        ]);
    }

    return $user;
}

it('blocks unauthenticated or non-admin access to ADM-05, ADM-06, and ADM-07', function (): void {
    $this->get('/admin/users')->assertRedirect(route('admin.login'));
    $this->get('/admin/categories')->assertRedirect(route('admin.login'));
    $this->get('/admin/content-moderation')->assertRedirect(route('admin.login'));

    $customer = admMgmtMakeUser('customer');
    $this->actingAs($customer)
        ->getJson('/admin/users')
        ->assertRedirect(route('admin.login'));
});

it('displays dynamic authenticated admin identity on ADM-05, ADM-06, and ADM-07', function (): void {
    $admin = admMgmtMakeAdmin('griselda', 'Muhammad Rizky');

    foreach (['/admin/users', '/admin/categories', '/admin/content-moderation'] as $route) {
        $this->actingAs($admin)
            ->get($route)
            ->assertOk()
            ->assertSee('Muhammad Rizky')
            ->assertSee('MR');
    }
});

it('supports user search, role filter, deactivate, block with login restriction, and reactivate on ADM-05', function (): void {
    $admin = admMgmtMakeAdmin('griselda', 'Muhammad Rizky');
    $umkmUser = admMgmtMakeUser('umkm', ['nama' => 'Budi Santoso', 'email' => 'budi@umkm.test']);
    $customerUser = admMgmtMakeUser('customer', ['nama' => 'Dewi Lestari', 'email' => 'dewi@cust.test']);

    $this->actingAs($admin)
        ->getJson('/admin/users?partial=1&role=umkm&q=Budi')
        ->assertOk()
        ->assertJsonPath('stats.total_accounts', 2)
        ->assertJsonCount(1, 'rows')
        ->assertJsonPath('rows.0.nama', 'Budi Santoso');

    // Deactivate
    $this->actingAs($admin)
        ->postJson("/admin/users/{$customerUser->getKey()}/status", [
            'action' => 'deactivate',
            'reason' => 'Permintaan pengguna',
            'expected_status' => 'aktif',
        ])
        ->assertOk()
        ->assertJsonPath('status.key', 'nonaktif');

    expect($customerUser->fresh()->status_akun)->toBe('nonaktif');

    // Block requires reason and restricts login
    $this->actingAs($admin)
        ->postJson("/admin/users/{$umkmUser->getKey()}/status", [
            'action' => 'block',
            'reason' => 'Melanggar ketentuan produk terlarang',
            'expected_status' => 'aktif',
        ])
        ->assertOk()
        ->assertJsonPath('status.key', 'diblokir');

    expect($umkmUser->fresh()->status_akun)->toBe('diblokir');
    expect(VerificationLog::query()->where('verifiable_type', 'user')->where('verifiable_id', $umkmUser->getKey())->where('admin_name', 'Muhammad Rizky')->exists())->toBeTrue();

    $this->postJson('/login', [
        'email' => 'budi@umkm.test',
        'password' => 'password123',
    ])->assertStatus(403);

    // Reactivate restores login
    $this->actingAs($admin)
        ->postJson("/admin/users/{$umkmUser->getKey()}/status", [
            'action' => 'activate',
            'expected_status' => 'diblokir',
        ])
        ->assertOk()
        ->assertJsonPath('status.key', 'aktif');

    $this->postJson('/login', [
        'email' => 'budi@umkm.test',
        'password' => 'password123',
    ])->assertOk();
});

it('manages product and business categories safely without breaking relations on ADM-06', function (): void {
    $admin = admMgmtMakeAdmin('swasti', 'Swasti');
    $umkmUser = admMgmtMakeUser('umkm', ['kategori_usaha' => 'Kuliner']);
    $umkmProfile = $umkmUser->umkmProfile;

    // Create product & business categories
    $prodCatRes = $this->actingAs($admin)
        ->postJson('/admin/categories', [
            'nama_kategori' => 'Makanan & Minuman',
            'jenis' => 'produk',
            'deskripsi' => 'Produk kuliner lokal',
        ])
        ->assertCreated();

    $prodCatId = $prodCatRes->json('category.id');

    // Duplicate prevented
    $this->actingAs($admin)
        ->postJson('/admin/categories', [
            'nama_kategori' => 'makanan & minuman',
            'jenis' => 'produk',
        ])
        ->assertStatus(422);

    $bizCatRes = $this->actingAs($admin)
        ->postJson('/admin/categories', [
            'nama_kategori' => 'Kuliner',
            'jenis' => 'bisnis',
        ])
        ->assertCreated();

    $bizCatId = $bizCatRes->json('category.id');

    // Link a product to prodCatId
    $product = Product::query()->create([
        'category_id' => $prodCatId,
        'umkm_profile_id' => $umkmProfile->getKey(),
        'nama_produk' => 'Kopi Robusta',
        'harga' => 45000,
        'status_produk' => 'aktif',
        'jumlah_stok' => 10,
        'batas_minimum' => 2,
        'status_moderasi' => 'disetujui',
    ]);

    // Edit business category name -> syncs UmkmProfile.kategori_usaha
    $this->actingAs($admin)
        ->putJson("/admin/categories/{$bizCatId}", [
            'nama_kategori' => 'Kuliner Nusantara',
            'status' => 'aktif',
        ])
        ->assertOk();

    expect($umkmProfile->fresh()->kategori_usaha)->toBe('Kuliner Nusantara');
    expect($product->fresh()->category_id)->toBe($prodCatId);

    // Delete used category returns 409 warning, deactivate_instead works safely
    $this->actingAs($admin)
        ->deleteJson("/admin/categories/{$prodCatId}")
        ->assertStatus(409)
        ->assertJsonPath('usage_count', 1)
        ->assertJsonPath('can_deactivate', true);

    $this->actingAs($admin)
        ->deleteJson("/admin/categories/{$prodCatId}?deactivate_instead=1")
        ->assertOk()
        ->assertJsonPath('deactivated', true);

    expect(ProductCategory::query()->find($prodCatId)->status)->toBe('nonaktif');
    expect($product->fresh())->not->toBeNull();
});

it('moderates products and promotional posts with audit log and UMKM notifications on ADM-07', function (): void {
    $admin = admMgmtMakeAdmin('laura', 'Laura');
    $umkmUser = admMgmtMakeUser('umkm');
    $umkmProfile = $umkmUser->umkmProfile;
    $category = ProductCategory::query()->create(['nama_kategori' => 'Kerajinan', 'jenis' => 'produk', 'status' => 'aktif']);

    $product = Product::query()->create([
        'category_id' => $category->getKey(),
        'umkm_profile_id' => $umkmProfile->getKey(),
        'nama_produk' => 'Tas Anyaman Bambu',
        'harga' => 120000,
        'status_produk' => 'nonaktif',
        'jumlah_stok' => 5,
        'batas_minimum' => 1,
        'status_moderasi' => 'menunggu',
    ]);

    $post = SocialPost::query()->create([
        'umkm_profile_id' => $umkmProfile->getKey(),
        'judul' => 'Promo Akhir Tahun',
        'caption' => 'Diskon 30% untuk semua tas anyaman!',
        'tanggal_publish' => now(),
        'status_moderasi' => 'menunggu',
    ]);

    // Stats & Queue
    $this->actingAs($admin)
        ->getJson('/admin/content-moderation?partial=1&tab=queue')
        ->assertOk()
        ->assertJsonPath('stats.pending_review', 2)
        ->assertJsonCount(2, 'data.rows');

    // Approve product
    $this->actingAs($admin)
        ->postJson("/admin/content-moderation/product/{$product->getKey()}/decide", [
            'decision' => 'approve',
        ])
        ->assertOk()
        ->assertJsonPath('status.key', 'disetujui');

    expect($product->fresh()->status_moderasi)->toBe('disetujui');
    expect($product->fresh()->status_produk)->toBe('aktif');

    // Hide product (not deleted)
    $this->actingAs($admin)
        ->postJson("/admin/content-moderation/product/{$product->getKey()}/decide", [
            'decision' => 'hide',
            'reason' => 'Foto produk kurang jelas dan perlu verifikasi ulang.',
        ])
        ->assertOk()
        ->assertJsonPath('status.key', 'tersembunyi');

    expect($product->fresh()->status_moderasi)->toBe('tersembunyi');
    expect($product->fresh()->deleted_at)->toBeNull();

    // Soft delete promotional post
    $this->actingAs($admin)
        ->postJson("/admin/content-moderation/social_post/{$post->getKey()}/decide", [
            'decision' => 'delete',
            'reason' => 'Konten promosi mengandung klaim menyesatkan.',
        ])
        ->assertOk()
        ->assertJsonPath('status.key', 'dihapus');

    expect(SocialPost::query()->find($post->getKey()))->toBeNull();
    expect(SocialPost::withTrashed()->find($post->getKey()))->not->toBeNull();

    // Verify audit logs & notifications
    expect(VerificationLog::query()->where('verifiable_type', 'product')->where('admin_name', 'Laura')->count())->toBe(2);
    expect(UserNotification::query()->where('user_id', $umkmUser->getKey())->where('jenis', 'moderasi')->count())->toBe(3);
});
