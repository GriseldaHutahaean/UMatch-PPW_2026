<?php

use App\Models\FinancialCategory;
use App\Models\InvestorProfile;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Role;
use App\Models\UmkmProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
    $this->withoutVite();
    // Rabu, 17 Jun 2026 — bulan dan pekan berjalan sudah pasti dalam tahun yang sama.
    Carbon::setTestNow('2026-06-17 10:00:00');
});

afterEach(fn () => Carbon::setTestNow());

function detailInvestor(string $email = 'investor@example.test'): User
{
    $user = User::query()->create(['nama' => 'Investor Uji', 'email' => $email, 'password' => 'secret-password', 'status_akun' => 'aktif']);
    $user->roles()->attach(Role::query()->firstOrCreate(['nama_role' => 'investor'])->getKey(), ['tanggal_aktif' => now()]);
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

    return $user;
}

function detailUmkm(string $name = 'Dapur Batak', string $status = 'verified', bool $open = true): UmkmProfile
{
    $owner = User::query()->create(['nama' => "Pemilik {$name}", 'email' => str($name)->slug().'@umkm.test', 'password' => 'secret-password', 'status_akun' => 'aktif']);
    $owner->roles()->attach(Role::query()->firstOrCreate(['nama_role' => 'umkm'])->getKey(), ['tanggal_aktif' => now()]);

    return UmkmProfile::query()->create([
        'user_id' => $owner->getKey(),
        'nama_usaha' => $name,
        'kategori_usaha' => 'Makanan',
        'status_verifikasi' => $status,
        'terima_investasi' => $open,
    ]);
}

function detailTransaction(UmkmProfile $umkm, string $type, int $amount, string $date, string $category = 'Penjualan'): void
{
    $umkm->financialTransactions()->create([
        'fin_category_id' => FinancialCategory::query()->firstOrCreate(['nama_kategori' => $category, 'jenis' => $type])->getKey(),
        'jenis' => $type,
        'nominal' => $amount,
        'tanggal' => $date,
    ]);
}

function detailProduct(UmkmProfile $umkm, string $name, int $stock, int $minimum, string $status = 'aktif'): Product
{
    return Product::query()->create([
        'category_id' => ProductCategory::query()->firstOrCreate(['nama_kategori' => 'Makanan'])->getKey(),
        'umkm_profile_id' => $umkm->getKey(),
        'nama_produk' => $name,
        'harga' => 25000,
        'status_produk' => $status,
        'jumlah_stok' => $stock,
        'batas_minimum' => $minimum,
        'status_moderasi' => 'disetujui',
    ]);
}

function viewDetail(User $investor, UmkmProfile $umkm, array $query = []): TestResponse
{
    return test()->actingAs($investor)->get(route('investor.umkms.show', ['umkm' => $umkm] + $query));
}

it('summarizes the monthly finance of the UMKM like the UMKM report', function (): void {
    $umkm = detailUmkm();
    detailTransaction($umkm, 'pemasukan', 6000000, '2026-06-02');
    detailTransaction($umkm, 'pemasukan', 2000000, '2026-06-10');
    detailTransaction($umkm, 'pengeluaran', 3500000, '2026-06-05', 'Bahan Baku');
    detailTransaction($umkm, 'pemasukan', 9000000, '2026-05-20');

    viewDetail(detailInvestor(), $umkm)
        ->assertOk()
        ->assertSee('Ringkasan Bulanan')
        ->assertSee('Juni 2026')
        ->assertSeeInOrder(['Pemasukan', 'Rp 8.000.000', 'Pengeluaran', 'Rp 3.500.000', 'Saldo Bersih', 'Rp 4.500.000', 'Jumlah Transaksi', '3']);
});

it('switches the finance period', function (): void {
    $umkm = detailUmkm();
    detailTransaction($umkm, 'pemasukan', 1000000, '2026-06-17');
    detailTransaction($umkm, 'pemasukan', 2000000, '2026-06-15');
    detailTransaction($umkm, 'pemasukan', 4000000, '2026-03-10');
    $investor = detailInvestor();

    viewDetail($investor, $umkm, ['periode' => 'harian'])
        ->assertSeeInOrder(['Ringkasan Harian', 'Pemasukan', 'Rp 1.000.000', 'Pengeluaran', 'Rp 0', 'Saldo Bersih', 'Rp 1.000.000', 'Jumlah Transaksi', '1']);
    viewDetail($investor, $umkm, ['periode' => 'mingguan'])
        ->assertSeeInOrder(['Ringkasan Mingguan', '15 Jun – 21 Jun 2026', 'Pemasukan', 'Rp 3.000.000', 'Jumlah Transaksi', '2']);
    viewDetail($investor, $umkm, ['periode' => 'tahunan'])
        ->assertSeeInOrder(['Ringkasan Tahunan', '2026', 'Pemasukan', 'Rp 7.000.000', 'Jumlah Transaksi', '3']);
});

it('rejects an unknown period', function (): void {
    viewDetail(detailInvestor(), detailUmkm(), ['periode' => 'abadi'])->assertSessionHasErrors('periode');
});

it('shows a negative balance clearly', function (): void {
    $umkm = detailUmkm();
    detailTransaction($umkm, 'pemasukan', 1000000, '2026-06-02');
    detailTransaction($umkm, 'pengeluaran', 2500000, '2026-06-03', 'Sewa');

    viewDetail(detailInvestor(), $umkm)->assertSee('-Rp 1.500.000');
});

it('lists the largest expense categories with their share', function (): void {
    $umkm = detailUmkm();
    detailTransaction($umkm, 'pengeluaran', 750000, '2026-06-02', 'Bahan Baku');
    detailTransaction($umkm, 'pengeluaran', 250000, '2026-06-03', 'Listrik');
    detailTransaction($umkm, 'pengeluaran', 999000, '2026-05-03', 'Bulan Lalu');

    viewDetail(detailInvestor(), $umkm)
        ->assertSeeInOrder(['Distribusi Pengeluaran', 'Bahan Baku', 'Rp 750.000', '75%', 'Listrik', 'Rp 250.000', '25%'])
        ->assertDontSee('Bulan Lalu');
});

it('draws the six month cash flow and tells when there is no data', function (): void {
    $investor = detailInvestor();
    $withData = detailUmkm('Dapur Batak');
    detailTransaction($withData, 'pemasukan', 5000000, '2026-01-10');
    detailTransaction($withData, 'pemasukan', 5000000, '2025-12-10');

    viewDetail($investor, $withData)
        ->assertSee('Arus Kas 6 Bulan Terakhir')
        ->assertSee('title="Pemasukan Rp 5.000.000"', false)
        ->assertSeeInOrder(['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun']);

    viewDetail($investor, detailUmkm('Toko Baru'))->assertSee('Belum ada data transaksi')->assertSee('Belum ada pengeluaran pada periode ini');
});

it('only uses the transactions of the viewed UMKM', function (): void {
    $umkm = detailUmkm('Dapur Batak');
    $other = detailUmkm('Toko Lain');
    detailTransaction($umkm, 'pemasukan', 1000000, '2026-06-02');
    detailTransaction($other, 'pemasukan', 8000000, '2026-06-02');

    viewDetail(detailInvestor(), $umkm)->assertSee('Rp 1.000.000')->assertDontSee('Rp 8.000.000')->assertDontSee('Rp 9.000.000');
});

it('classifies stock with the same rules as the UMKM stock monitor', function (): void {
    $umkm = detailUmkm();
    detailProduct($umkm, 'Sambal Aman', 40, 10);
    detailProduct($umkm, 'Mie Menipis', 8, 10);
    detailProduct($umkm, 'Naniura Batas', 10, 10);
    detailProduct($umkm, 'Ayam Habis', 0, 10);

    $response = viewDetail(detailInvestor(), $umkm)
        ->assertOk()
        ->assertSee('1 Stok Aman')
        ->assertSee('2 Stok Menipis')
        ->assertSee('1 Stok Habis')
        ->assertSee('Stok 8 pcs · batas minimum 10');

    $content = $response->getContent();
    expect(strpos($content, 'Ayam Habis'))->toBeLessThan(strpos($content, 'Mie Menipis'))
        ->and(strpos($content, 'Mie Menipis'))->toBeLessThan(strpos($content, 'Sambal Aman'));
});

it('keeps draft products and production costs out of the investor view', function (): void {
    $umkm = detailUmkm();
    detailProduct($umkm, 'Produk Tayang', 20, 5);
    detailProduct($umkm, 'Produk Draft Rahasia', 0, 5, 'draft');

    viewDetail(detailInvestor(), $umkm)
        ->assertSee('Produk Tayang')
        ->assertSee('1 Stok Aman')
        ->assertSee('0 Stok Habis')
        ->assertDontSee('Produk Draft Rahasia')
        ->assertDontSee('biaya_produksi')
        ->assertDontSee('Harga Impas');
});

it('shows whether the UMKM is open for funding', function (): void {
    $investor = detailInvestor();

    viewDetail($investor, detailUmkm('Dapur Terbuka', 'verified', true))->assertSee('Pendanaan terbuka');
    viewDetail($investor, detailUmkm('Dapur Tertutup', 'verified', false))->assertSee('Pendanaan tertutup');
});

it('shows an UMKM regardless of legacy verification status', function (): void {
    viewDetail(detailInvestor(), detailUmkm('Toko Pending', 'pending'))->assertOk()->assertSee('Toko Pending');
});

it('forbids users without the investor role', function (): void {
    $customer = User::query()->create(['nama' => 'Customer', 'email' => 'customer@example.test', 'password' => 'secret-password', 'status_akun' => 'aktif']);
    $customer->roles()->attach(Role::query()->firstOrCreate(['nama_role' => 'customer'])->getKey(), ['tanggal_aktif' => now()]);

    viewDetail($customer, detailUmkm())->assertForbidden();
});

it('computes the stock status on the product', function (int $stock, int $minimum, string $expected): void {
    $product = new Product(['jumlah_stok' => $stock, 'batas_minimum' => $minimum]);

    expect($product->stockStatus())->toBe($expected);
})->with([
    'empty' => [0, 5, 'habis'],
    'empty without minimum' => [0, 0, 'habis'],
    'at the minimum' => [5, 5, 'menipis'],
    'below the minimum' => [3, 5, 'menipis'],
    'above the minimum' => [6, 5, 'aman'],
    'no minimum configured' => [1, 0, 'aman'],
]);

it('lets the investor pick how many months the cash flow covers', function (): void {
    $investor = detailInvestor();
    $umkm = detailUmkm('Dapur Batak');
    detailTransaction($umkm, 'pemasukan', 1111111, '2026-05-10');
    detailTransaction($umkm, 'pemasukan', 3333333, '2026-02-10');
    detailTransaction($umkm, 'pemasukan', 7777777, '2025-08-10');

    viewDetail($investor, $umkm, ['rentang' => 3])
        ->assertOk()
        ->assertSee('Arus Kas 3 Bulan Terakhir')
        ->assertSee('title="Pemasukan Rp 1.111.111"', false)
        ->assertDontSee('title="Pemasukan Rp 3.333.333"', false)
        ->assertDontSee('title="Pemasukan Rp 7.777.777"', false);

    viewDetail($investor, $umkm)
        ->assertSee('Arus Kas 6 Bulan Terakhir')
        ->assertSee('title="Pemasukan Rp 3.333.333"', false)
        ->assertDontSee('title="Pemasukan Rp 7.777.777"', false);

    viewDetail($investor, $umkm, ['rentang' => 12])
        ->assertSee('Arus Kas 12 Bulan Terakhir')
        ->assertSee('title="Pemasukan Rp 7.777.777"', false)
        ->assertSeeInOrder(['Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun']);
});

it('keeps the financial period and the cash flow range when switching either one', function (): void {
    $umkm = detailUmkm('Dapur Batak');

    $response = viewDetail(detailInvestor(), $umkm, ['periode' => 'tahunan', 'rentang' => 12])->assertOk();

    $response->assertSee(e(route('investor.umkms.show', ['umkm' => $umkm, 'periode' => 'harian', 'rentang' => 12]).'#keuangan'), false)
        ->assertSee(e(route('investor.umkms.show', ['umkm' => $umkm, 'periode' => 'tahunan', 'rentang' => 3]).'#keuangan'), false)
        ->assertSee(e(route('investor.umkms.show', ['umkm' => $umkm, 'periode' => 'tahunan', 'rentang' => 6]).'#keuangan'), false);
    expect(substr_count($response->getContent(), 'aria-label="Rentang arus kas"'))->toBe(1);
});

it('rejects a cash flow range that is not offered', function (mixed $range): void {
    viewDetail(detailInvestor(), detailUmkm('Dapur Batak'), ['rentang' => $range])->assertSessionHasErrors('rentang');
})->with(['five' => 5, 'zero' => 0, 'negative' => -6, 'text' => 'setahun', 'twenty four' => 24]);
