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

it('shows the simple shared product form', function (): void {
    $owner = productOwner('owner-form@example.test');
    ProductCategory::query()->create(['nama_kategori' => 'Makanan']);

    $this->actingAs($owner)->get(route('umkm.dashboard'))
        ->assertOk()
        ->assertSee('Foto Produk')
        ->assertSee('Bahan baku')
        ->assertSee(route('umkm.products.store'));

    $this->actingAs($owner)->get(route('umkm.products.create'))
        ->assertOk()
        ->assertSee('Penentuan Harga')
        ->assertSee('Target keuntungan (%)')
        ->assertSee('Biaya kemasan')
        ->assertSee('Tenaga kerja')
        ->assertSee('Biaya tambahan')
        ->assertDontSee('Overhead tetap')
        ->assertDontSee('Biaya pemasaran');
});

it('stores an automatically priced product with simple cost breakdown', function (): void {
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
        'berat_bersih' => 50,
        'satuan_berat' => 'gr',
        'batas_minimum' => 3,
        'metode_harga' => 'otomatis',
        'strategi_harga' => 'cost_based',
        'jumlah_produksi' => 20,
        'target_markup' => 30,
        'bahan' => [
            ['nama' => 'Bahan baku', 'quantity' => 1, 'unit' => 'pack', 'unit_price' => 170000],
        ],
        'biaya_kemasan' => 40000,
        'biaya_tenaga_kerja' => 50000,
        'biaya_tambahan' => 20000,
    ]);

    $product = Product::query()->where('nama_produk', 'Sambal Otomatis')->firstOrFail();

    $response->assertRedirect(route('umkm.products'));
    expect((float) $product->biaya_produksi_per_unit)->toBe(14000.0)
        ->and((float) $product->total_biaya_produksi)->toBe(280000.0)
        ->and((float) $product->harga)->toBe(18200.0)
        ->and((float) $product->harga_rekomendasi)->toBe(18200.0)
        ->and((float) $product->profit_margin_persen)->toBe(23.08)
        ->and((float) $product->estimasi_omzet)->toBe(364000.0)
        ->and((float) $product->estimasi_laba)->toBe(84000.0)
        ->and($product->metode_harga)->toBe('otomatis')
        ->and($product->strategi_harga)->toBe('cost_based');
    expect($product->costItems()->count())->toBe(4);
    expect((float) $product->costItems()->where('jenis_biaya', 'bahan_baku')->value('nominal'))->toBe(170000.0);
    Storage::disk('public')->assertExists($product->foto);
    @unlink($photoPath);
});

it('requires a manual sale price', function (): void {
    $owner = productOwner('owner-manual@example.test');
    $category = ProductCategory::query()->create(['nama_kategori' => 'Makanan']);

    $this->actingAs($owner)->from(route('umkm.products.create'))
        ->post(route('umkm.products.store'), [
            'nama_produk' => 'Produk Manual',
            'category_id' => $category->getKey(),
            'jumlah_stok' => 1,
            'satuan' => 'pcs',
            'berat_bersih' => 100,
            'satuan_berat' => 'gr',
            'batas_minimum' => 0,
            'metode_harga' => 'manual',
            'jumlah_produksi' => 1,
        ])
        ->assertRedirect(route('umkm.products.create'))
        ->assertSessionHasErrors('harga');

    expect(Product::query()->where('nama_produk', 'Produk Manual')->exists())->toBeFalse();
});

it('shows the final simple sale price in the customer catalog', function (): void {
    $owner = productOwner('owner-catalog@example.test');
    $category = ProductCategory::query()->create(['nama_kategori' => 'Makanan']);
    $this->actingAs($owner)->post(route('umkm.products.store'), [
        'nama_produk' => 'Produk Katalog',
        'category_id' => $category->getKey(),
        'jumlah_stok' => 4,
        'satuan' => 'pcs',
        'berat_bersih' => 100,
        'satuan_berat' => 'gr',
        'batas_minimum' => 1,
        'metode_harga' => 'manual',
        'jumlah_produksi' => 1,
        'harga' => 15000,
    ]);

    $customer = User::query()->create(['nama' => 'Customer Katalog', 'email' => 'catalog-customer@example.test', 'password' => 'password123', 'status_akun' => 'aktif']);
    $customerRole = Role::query()->firstOrCreate(['nama_role' => 'customer']);
    $customer->roles()->attach($customerRole, ['tanggal_aktif' => now()]);
    CustomerProfile::query()->create(['user_id' => $customer->getKey()]);

    $this->actingAs($customer)->get(route('customer.products.index'))
        ->assertOk()
        ->assertSee('Produk Katalog')
        ->assertSee('Rp 15.000');
});

it('rejects negative production costs and zero production quantity', function (): void {
    $owner = productOwner('owner-invalid-pricing@example.test');
    $category = ProductCategory::query()->create(['nama_kategori' => 'Makanan']);

    $this->actingAs($owner)->from(route('umkm.products.create'))
        ->post(route('umkm.products.store'), [
            'nama_produk' => 'Produk Tidak Valid',
            'category_id' => $category->getKey(),
            'jumlah_stok' => 1,
            'satuan' => 'pcs',
            'berat_bersih' => 50,
            'satuan_berat' => 'gr',
            'batas_minimum' => 0,
            'metode_harga' => 'otomatis',
            'strategi_harga' => 'cost_based',
            'target_markup' => 30,
            'jumlah_produksi' => 0,
            'biaya_kemasan' => -1,
            'bahan' => [
                ['nama' => 'Cabai', 'quantity' => 1, 'unit' => 'kg', 'unit_price' => -1],
            ],
        ])
        ->assertRedirect(route('umkm.products.create'))
        ->assertSessionHasErrors(['biaya_kemasan', 'bahan.0.unit_price', 'jumlah_produksi']);

    expect(Product::query()->where('nama_produk', 'Produk Tidak Valid')->exists())->toBeFalse();
});

it('updates stored simple pricing configuration', function (): void {
    $owner = productOwner('owner-edit-pricing@example.test');
    $category = ProductCategory::query()->create(['nama_kategori' => 'Makanan']);

    $this->actingAs($owner)->post(route('umkm.products.store'), [
        'nama_produk' => 'Sambal Edit',
        'category_id' => $category->getKey(),
        'jumlah_stok' => 20,
        'satuan' => 'pack',
        'berat_bersih' => 50,
        'satuan_berat' => 'gr',
        'batas_minimum' => 2,
        'metode_harga' => 'otomatis',
        'strategi_harga' => 'cost_based',
        'jumlah_produksi' => 20,
        'target_markup' => 30,
        'bahan' => [
            ['nama' => 'Bahan baku', 'quantity' => 1, 'unit' => 'pack', 'unit_price' => 170000],
        ],
        'biaya_kemasan' => 40000,
        'biaya_tenaga_kerja' => 50000,
        'biaya_tambahan' => 20000,
        'status_produk' => 'aktif',
    ]);
    $product = Product::query()->where('nama_produk', 'Sambal Edit')->firstOrFail();

    $this->actingAs($owner)->get(route('umkm.products.edit', $product))
        ->assertOk()
        ->assertViewHas('product', function (Product $viewProduct): bool {
            $material = $viewProduct->costItems->firstWhere('jenis_biaya', 'bahan_baku');

            return (float) $viewProduct->target_markup === 30.0
                && (float) $viewProduct->jumlah_produksi === 20.0
                && (float) $material?->unit_price === 170000.0;
        });

    $response = $this->actingAs($owner)->put(route('umkm.products.update', $product), [
        'nama_produk' => 'Sambal Edit',
        'category_id' => $category->getKey(),
        'jumlah_stok' => 18,
        'satuan' => 'pack',
        'berat_bersih' => 50,
        'satuan_berat' => 'gr',
        'batas_minimum' => 2,
        'metode_harga' => 'manual',
        'strategi_harga' => 'manual',
        'jumlah_produksi' => 20,
        'bahan' => [
            ['nama' => 'Bahan baku', 'quantity' => 1, 'unit' => 'pack', 'unit_price' => 170000],
        ],
        'biaya_kemasan' => 40000,
        'biaya_tenaga_kerja' => 50000,
        'biaya_tambahan' => 20000,
        'harga' => 12000,
        'status_produk' => 'aktif',
        'cost_configuration_present' => '1',
    ]);

    $response->assertRedirect(route('umkm.products'))
        ->assertSessionHas('warning');
    $product->refresh();
    expect((float) $product->harga)->toBe(12000.0)
        ->and((float) $product->biaya_produksi_per_unit)->toBe(14000.0)
        ->and((float) $product->profit_margin_persen)->toBe(-16.67)
        ->and((float) $product->estimasi_omzet)->toBe(240000.0)
        ->and((float) $product->estimasi_laba)->toBe(-40000.0)
        ->and($product->strategi_harga)->toBe('manual');
});
