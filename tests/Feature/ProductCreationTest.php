<?php

use App\Models\CustomerProfile;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Role;
use App\Models\UmkmProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function productOwner(string $email): User
{
    $user = User::query()->create([
        'nama' => 'Pemilik Produk',
        'email' => $email,
        'password' => 'password123',
        'status_akun' => 'aktif',
    ]);
    $role = Role::query()->firstOrCreate(['nama_role' => 'umkm']);
    $user->roles()->attach($role, ['tanggal_aktif' => now()]);
    UmkmProfile::query()->create([
        'user_id' => $user->getKey(),
        'nama_usaha' => 'Toko Produk Lokal',
        'kategori_usaha' => 'Makanan',
        'status_verifikasi' => 'disetujui',
        'terima_investasi' => false,
    ]);

    return $user;
}

it('shows the shared product form on the dashboard and product page', function (): void {
    $owner = productOwner('owner-form@example.test');
    ProductCategory::query()->create(['nama_kategori' => 'Makanan']);

    $this->actingAs($owner)->get(route('umkm.dashboard'))
        ->assertOk()
        ->assertSee('Foto Produk')
        ->assertSee('Bahan baku')
        ->assertSee(route('umkm.products.store'));

    $this->actingAs($owner)->get(route('umkm.products.create'))
        ->assertOk()
        ->assertSee('Penentuan Harga');
});

it('stores an automatically priced product with photo, stock, and cost breakdown', function (): void {
    Storage::fake('public');
    $owner = productOwner('owner-auto@example.test');
    $category = ProductCategory::query()->create(['nama_kategori' => 'Makanan']);
    $photoPath = tempnam(base_path('storage/framework/testing'), 'product');
    file_put_contents($photoPath, base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////2wBDAf//////////////////////////////////////////////////////////////////////////////////////wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAX/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIQAxAAAAH/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oACAEBAAEFAqf/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oACAEDAQE/AYf/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oACAECAQE/AYf/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oACAEBAAY/Aqf/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oACAEBAAE/IV//2gAMAwEAAgADAAAAEP/EABQRAQAAAAAAAAAAAAAAAAAAABD/2gAIAQMBAT8QH//EABQRAQAAAAAAAAAAAAAAAAAAABD/2gAIAQIBAT8QH//EABQQAQAAAAAAAAAAAAAAAAAAABD/2gAIAQEAAT8QH//Z', true));
    $photo = new UploadedFile($photoPath, 'sambal.jpg', 'image/jpeg', UPLOAD_ERR_OK, true);

    $response = $this->actingAs($owner)->post(route('umkm.products.store'), [
        'foto' => $photo,
        'nama_produk' => 'Sambal Otomatis',
        'category_id' => $category->getKey(),
        'deskripsi' => 'Sambal dengan perhitungan HPP.',
        'jumlah_stok' => 20,
        'satuan' => 'botol',
        'batas_minimum' => 3,
        'metode_harga' => 'otomatis',
        'jumlah_produksi' => 10,
        'target_margin' => 25,
        'bahan' => [
            ['nama' => 'Cabai', 'biaya' => 10000],
            ['nama' => 'Bumbu', 'biaya' => 5000],
        ],
        'biaya_kemasan' => 2000,
        'biaya_tenaga_kerja' => 3000,
        'biaya_tambahan' => 1000,
        'harga' => 3000,
    ]);

    $product = Product::query()->where('nama_produk', 'Sambal Otomatis')->firstOrFail();

    $response->assertRedirect(route('umkm.products'));
    expect((float) $product->biaya_produksi_per_unit)->toBe(2100.0)
        ->and((float) $product->harga)->toBe(3000.0)
        ->and($product->jumlah_stok)->toBe(20)
        ->and($product->satuan)->toBe('botol')
        ->and($product->metode_harga)->toBe('otomatis')
        ->and($product->status_moderasi)->toBe('disetujui');
    expect($product->costItems()->count())->toBe(5);
    Storage::disk('public')->assertExists($product->foto);
    @unlink($photoPath);
});

it('requires a manual sale price and prevents invalid product ownership input', function (): void {
    $owner = productOwner('owner-manual@example.test');
    $category = ProductCategory::query()->create(['nama_kategori' => 'Makanan']);

    $this->actingAs($owner)->from(route('umkm.products.create'))
        ->post(route('umkm.products.store'), [
            'nama_produk' => 'Produk Manual',
            'category_id' => $category->getKey(),
            'jumlah_stok' => 1,
            'satuan' => 'pcs',
            'batas_minimum' => 0,
            'metode_harga' => 'manual',
        ])
        ->assertRedirect(route('umkm.products.create'))
        ->assertSessionHasErrors('harga');

    expect(Product::query()->where('nama_produk', 'Produk Manual')->exists())->toBeFalse();
});

it('shows a saved product in the customer catalog', function (): void {
    $owner = productOwner('owner-catalog@example.test');
    $category = ProductCategory::query()->create(['nama_kategori' => 'Makanan']);
    $this->actingAs($owner)->post(route('umkm.products.store'), [
        'nama_produk' => 'Produk Katalog',
        'category_id' => $category->getKey(),
        'jumlah_stok' => 4,
        'satuan' => 'pcs',
        'batas_minimum' => 1,
        'metode_harga' => 'manual',
        'harga' => 15000,
    ]);

    $customer = User::query()->create(['nama' => 'Customer Katalog', 'email' => 'catalog-customer@example.test', 'password' => 'password123', 'status_akun' => 'aktif']);
    $customerRole = Role::query()->firstOrCreate(['nama_role' => 'customer']);
    $customer->roles()->attach($customerRole, ['tanggal_aktif' => now()]);
    CustomerProfile::query()->create(['user_id' => $customer->getKey(), 'alamat' => null, 'kota' => null]);

    $this->actingAs($customer)->get(route('customer.products.index'))
        ->assertOk()
        ->assertSee('Produk Katalog');
});
