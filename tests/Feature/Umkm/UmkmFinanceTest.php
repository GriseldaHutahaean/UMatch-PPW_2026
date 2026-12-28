<?php

use App\Models\FinancialCategory;
use App\Models\Role;
use App\Models\UmkmProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('renders database-backed finance summaries and filters transactions', function (): void {
    $user = createFinanceUser('owner@example.test');
    $incomeCategory = FinancialCategory::query()->create(['nama_kategori' => 'Penjualan', 'jenis' => 'pemasukan']);
    $expenseCategory = FinancialCategory::query()->create(['nama_kategori' => 'Operasional', 'jenis' => 'pengeluaran']);
    $profile = $user->umkmProfile;
    $profile->financialTransactions()->createMany([
        ['fin_category_id' => $incomeCategory->getKey(), 'jenis' => 'pemasukan', 'nominal' => 5000000, 'tanggal' => '2026-11-10', 'deskripsi' => 'Penjualan produk'],
        ['fin_category_id' => $expenseCategory->getKey(), 'jenis' => 'pengeluaran', 'nominal' => 1500000, 'tanggal' => '2026-11-11', 'deskripsi' => 'Sewa tempat'],
        ['fin_category_id' => $incomeCategory->getKey(), 'jenis' => 'pemasukan', 'nominal' => 2000000, 'tanggal' => '2026-10-11', 'deskripsi' => 'Periode lain'],
    ]);

    $this->actingAs($user)
        ->get(route('umkm.finance', ['from' => '2026-11-01', 'to' => '2026-11-30', 'q' => 'Penjualan']))
        ->assertOk()
        ->assertSee('Saldo Kas')
        ->assertSee('Rp 5.000.000')
        ->assertSee('Penjualan produk')
        ->assertDontSee('Sewa tempat')
        ->assertDontSee('Periode lain');
});

it('stores a transaction only for the authenticated umkm profile', function (): void {
    $user = createFinanceUser('writer@example.test');
    $category = FinancialCategory::query()->create(['nama_kategori' => 'Penjualan', 'jenis' => 'pemasukan']);

    $this->actingAs($user)
        ->post(route('umkm.finance.transactions.store'), [
            'jenis' => 'pemasukan',
            'fin_category_id' => $category->getKey(),
            'nominal' => 1250000,
            'tanggal' => '2026-11-20',
            'deskripsi' => 'Pesanan online',
        ])
        ->assertRedirect(route('umkm.finance'))
        ->assertSessionHas('success', 'Transaksi berhasil dicatat.');

    $this->assertDatabaseHas('financial_transactions', [
        'umkm_profile_id' => $user->umkmProfile->getKey(),
        'fin_category_id' => $category->getKey(),
        'nominal' => 1250000,
        'deskripsi' => 'Pesanan online',
    ]);
});

it('keeps manually recorded ledger income out of payment-based dashboard turnover', function (): void {
    $user = createFinanceUser('linked-finance@example.test');
    $category = FinancialCategory::query()->create(['nama_kategori' => 'Penjualan', 'jenis' => 'pemasukan']);
    $user->umkmProfile->financialTransactions()->create([
        'fin_category_id' => $category->getKey(),
        'jenis' => 'pemasukan',
        'nominal' => 2750000,
        'tanggal' => now()->toDateString(),
        'deskripsi' => 'Penjualan bulanan',
    ]);

    $this->actingAs($user)->get(route('umkm.dashboard'))->assertOk()->assertSee('Rp 0')->assertDontSee('Rp 2.750.000');
    $this->actingAs($user)->get(route('umkm.finance'))->assertOk()->assertSee('Rp 2.750.000');
    $this->actingAs($user)->get(route('umkm.reports'))->assertOk()->assertSee('Rp 2.750.000');
});

it('rejects a transaction when its category belongs to another transaction type', function (): void {
    $user = createFinanceUser('invalid-category@example.test');
    $category = FinancialCategory::query()->create(['nama_kategori' => 'Operasional', 'jenis' => 'pengeluaran']);

    $this->actingAs($user)
        ->post(route('umkm.finance.transactions.store'), [
            'jenis' => 'pemasukan',
            'fin_category_id' => $category->getKey(),
            'nominal' => 100000,
            'tanggal' => '2026-11-20',
        ])
        ->assertUnprocessable();

    $this->assertDatabaseCount('financial_transactions', 0);
});

it('forbids users without an umkm role from the finance module', function (): void {
    $user = User::query()->create(['nama' => 'Customer', 'email' => 'customer-finance@example.test', 'password' => 'password', 'status_akun' => 'aktif']);
    $role = Role::query()->firstOrCreate(['nama_role' => 'customer']);
    $user->roles()->attach($role->getKey(), ['tanggal_aktif' => now()]);

    $this->actingAs($user)->get(route('umkm.finance'))->assertForbidden();
});

function createFinanceUser(string $email): User
{
    $user = User::query()->create(['nama' => 'UMKM Owner', 'email' => $email, 'password' => 'password', 'status_akun' => 'aktif']);
    $role = Role::query()->firstOrCreate(['nama_role' => 'umkm']);
    $user->roles()->attach($role->getKey(), ['tanggal_aktif' => now()]);
    UmkmProfile::query()->create(['user_id' => $user->getKey(), 'nama_usaha' => 'Usaha Uji', 'kategori_usaha' => 'Kuliner', 'status_verifikasi' => 'verified', 'terima_investasi' => true]);

    return $user->fresh();
}
