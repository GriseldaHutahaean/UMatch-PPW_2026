<?php

use App\Models\CustomerProfile;
use App\Models\InvestorProfile;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Role;
use App\Models\UmkmProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function roleUserForProduct(string $role, string $email): User
{
    $user = User::query()->create([
        'nama' => ucfirst($role).' Viewer',
        'email' => $email,
        'password' => 'password123',
        'status_akun' => 'aktif',
    ]);
    $roleModel = Role::query()->firstOrCreate(['nama_role' => $role]);
    $user->roles()->attach($roleModel, ['tanggal_aktif' => now()]);

    return $user;
}

function roleProductOwner(string $email): array
{
    $owner = roleUserForProduct('umkm', $email);
    $profile = UmkmProfile::query()->create([
        'user_id' => $owner->getKey(),
        'nama_usaha' => 'Usaha Terhubung',
        'kategori_usaha' => 'Makanan',
        'status_verifikasi' => 'verified',
        'terima_investasi' => true,
    ]);

    return [$owner, $profile];
}

function roleProductPayload(int $categoryId, string $status = 'aktif'): array
{
    return [
        'nama_produk' => 'Produk Terhubung',
        'category_id' => $categoryId,
        'deskripsi' => 'Deskripsi publik produk.',
        'jumlah_stok' => 12,
        'satuan' => 'pcs',
        'berat_bersih' => 50,
        'satuan_berat' => 'gr',
        'batas_minimum' => 2,
        'metode_harga' => 'manual',
        'jumlah_produksi' => 1,
        'harga' => 25000,
        'status_produk' => $status,
    ];
}

it('publishes one database product to customer and investor catalogs without exposing internal costs', function (): void {
    [$owner, $profile] = roleProductOwner('role-product-owner@example.test');
    $category = ProductCategory::query()->create(['nama_kategori' => 'Makanan']);
    $customer = roleUserForProduct('customer', 'role-product-customer@example.test');
    CustomerProfile::query()->create(['user_id' => $customer->getKey()]);
    $investor = roleUserForProduct('investor', 'role-product-investor@example.test');
    InvestorProfile::query()->create([
        'user_id' => $investor->getKey(),
        'nik' => '1234567890123456',
        'pekerjaan' => 'Profesional',
        'penghasilan' => 10000000,
        'jenis_investor' => 'individu',
        'tingkat_risiko' => 'sedang',
        'tujuan_investasi' => 'Pertumbuhan usaha',
        'status_verifikasi' => 'verified',
    ]);

    $this->actingAs($owner)->post(route('umkm.products.store'), roleProductPayload($category->getKey()))
        ->assertRedirect(route('umkm.products'));
    $product = Product::query()->whereBelongsTo($profile, 'umkmProfile')->firstOrFail();

    $this->actingAs($customer)->get(route('customer.dashboard'))
        ->assertOk()
        ->assertSee('Produk Terhubung')
        ->assertSee('Usaha Terhubung')
        ->assertDontSee('biaya_produksi_per_unit');
    $this->get(route('customer.stores.show', $profile))
        ->assertOk()
        ->assertSee('Produk Terhubung');
    $this->actingAs($investor)->get(route('investor.umkms.show', $profile))
        ->assertOk()
        ->assertSee('Produk Terhubung')
        ->assertSee('Hubungi UMKM')
        ->assertDontSee('biaya_produksi_per_unit');
});

it('keeps draft and nonactive products out of public catalogs and supports owner edit/delete', function (): void {
    [$owner, $profile] = roleProductOwner('role-product-owner-2@example.test');
    $otherOwner = roleProductOwner('role-product-owner-3@example.test')[0];
    $category = ProductCategory::query()->create(['nama_kategori' => 'Minuman']);
    $customer = roleUserForProduct('customer', 'role-product-customer-2@example.test');
    CustomerProfile::query()->create(['user_id' => $customer->getKey()]);

    $this->actingAs($owner)->post(route('umkm.products.store'), roleProductPayload($category->getKey(), 'draft'));
    $product = Product::query()->where('nama_produk', 'Produk Terhubung')->firstOrFail();

    $this->actingAs($customer)->get(route('customer.products.index'))
        ->assertOk()
        ->assertDontSee('Produk Terhubung');
    $this->actingAs($otherOwner)->put(route('umkm.products.update', $product), roleProductPayload($category->getKey(), 'aktif'))
        ->assertForbidden();

    $this->actingAs($owner)->put(route('umkm.products.update', $product), [
        ...roleProductPayload($category->getKey(), 'aktif'),
        'nama_produk' => 'Produk Dipublikasikan',
        'harga' => 30000,
    ])->assertRedirect(route('umkm.products'));
    $this->assertDatabaseHas('products', [
        'product_id' => $product->getKey(),
        'umkm_profile_id' => $profile->getKey(),
        'nama_produk' => 'Produk Dipublikasikan',
        'status_produk' => 'aktif',
    ]);
    $this->actingAs($customer)->get(route('customer.products.index'))
        ->assertOk()
        ->assertSee('Produk Dipublikasikan');

    $this->actingAs($otherOwner)->delete(route('umkm.products.destroy', $product))
        ->assertForbidden();
    $this->actingAs($owner)->delete(route('umkm.products.destroy', $product))
        ->assertRedirect(route('umkm.products'));
    $this->assertDatabaseMissing('products', ['product_id' => $product->getKey()]);
});
