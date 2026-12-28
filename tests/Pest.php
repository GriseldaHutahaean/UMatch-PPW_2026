<?php

use App\Models\CustomerProfile;
use App\Models\Product;
use App\Models\Role;
use App\Models\UmkmProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

function makeUmatchUser(string $roleName, string $email): User
{
    $user = User::query()->create([
        'nama' => ucfirst($roleName).' Test',
        'email' => $email,
        'password' => 'password123',
        'status_akun' => 'aktif',
    ]);

    $role = Role::query()->firstOrCreate(['nama_role' => $roleName]);
    $user->roles()->attach($role->getKey(), ['tanggal_aktif' => now()]);

    return $user;
}

function makeUmatchCustomer(string $email = 'customer@example.test'): User
{
    $user = makeUmatchUser('customer', $email);
    CustomerProfile::query()->create([
        'user_id' => $user->getKey(),
        'alamat' => 'Jl. Merdeka 1',
        'kota' => 'Bandung',
    ]);

    return $user;
}

/** @return array{seller: User, profile: UmkmProfile} */
function makeUmatchSeller(string $email): array
{
    $seller = makeUmatchUser('umkm', $email);
    $profile = UmkmProfile::query()->create([
        'user_id' => $seller->getKey(),
        'nama_usaha' => 'Toko '.$seller->nama,
        'kategori_usaha' => 'Makanan',
        'status_verifikasi' => 'Verified',
        'terima_investasi' => false,
    ]);

    return ['seller' => $seller, 'profile' => $profile];
}

function makeUmatchProduct(UmkmProfile $seller, string $name = 'Produk Lokal', int $stock = 5, string $status = 'aktif'): Product
{
    $categoryId = DB::table('product_categories')->insertGetId(['nama_kategori' => 'Makanan']);
    $productId = DB::table('products')->insertGetId([
        'category_id' => $categoryId,
        'umkm_profile_id' => $seller->getKey(),
        'nama_produk' => $name,
        'deskripsi' => 'Produk buatan UMKM.',
        'harga' => 25000,
        'foto' => null,
        'status_produk' => $status,
        'jumlah_stok' => $stock,
        'batas_minimum' => 1,
        'status_moderasi' => 'approved',
    ]);

    return Product::query()->findOrFail($productId);
}
