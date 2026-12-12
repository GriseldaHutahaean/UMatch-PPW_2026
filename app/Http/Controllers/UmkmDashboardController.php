<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\FinancialCategory;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductCostItem;
use App\Models\UmkmProfile;
use App\Services\ProductPricingCalculator;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Throwable;

class UmkmDashboardController extends Controller
{
    public function dashboard(): View
    {
        $profile = Auth::user()->umkmProfile;
        $from = now()->startOfMonth();
        $to = now()->endOfMonth();
        $financeSummary = $profile ? $this->financialTotals($profile, $from, $to) : ['income' => 0, 'expense' => 0, 'balance' => 0, 'count' => 0];

        $products = $profile?->products()->with('category')->latest('product_id')->take(5)->get()->map(fn (Product $product): array => [
            'name' => $product->nama_produk,
            'detail' => 'Rp '.number_format((float) $product->harga, 0, ',', '.').' · '.$product->jumlah_stok.' '.$product->satuan,
            'progress' => $product->jumlah_stok > 0 ? min(100, max(12, $product->jumlah_stok)) : 0,
            'bar' => $product->jumlah_stok <= $product->batas_minimum ? 'bg-amber-500' : 'bg-emerald-500',
            'thumbnail' => 'from-emerald-100 via-teal-200 to-emerald-700',
            'foto' => $product->foto,
        ])->all() ?? [];

        return view('dashboard', [
            'role' => 'umkm',
            'financeSummary' => $financeSummary,
            'categories' => ProductCategory::query()->orderBy('nama_kategori')->get(),
            'products' => $products,
        ]);
    }

    public function createProduct(): View
    {
        return view('umkm.products.create', ['categories' => ProductCategory::query()->orderBy('nama_kategori')->get()]);
    }

    public function storeProduct(StoreProductRequest $request, ProductPricingCalculator $calculator): RedirectResponse
    {
        $profile = Auth::user()->umkmProfile;
        abort_unless($profile, 403, 'Profil UMKM belum tersedia.');

        $validated = $request->validated();
        $pricing = $calculator->calculate($validated);
        $salePrice = $pricing['sale_price'];
        $storedPhoto = null;

        try {
            $storedPhoto = $request->file('foto')?->store('products', 'public');
            $product = DB::transaction(function () use ($profile, $validated, $pricing, $salePrice, $storedPhoto): Product {
                $product = Product::create([
                    'category_id' => $validated['category_id'],
                    'umkm_profile_id' => $profile->umkm_profile_id,
                    'nama_produk' => $validated['nama_produk'],
                    'deskripsi' => $validated['deskripsi'] ?? null,
                    'harga' => $salePrice,
                    'biaya_produksi_per_unit' => $pricing['hpp'],
                    'target_margin' => $pricing['margin'],
                    'berat_bersih' => $validated['berat_bersih'],
                    'satuan_berat' => $validated['satuan_berat'],
                    'foto' => $storedPhoto,
                    'jumlah_stok' => $validated['jumlah_stok'],
                    'batas_minimum' => $validated['batas_minimum'],
                    'satuan' => $validated['satuan'],
                    'metode_harga' => $validated['metode_harga'],
                    'strategi_harga' => $validated['strategi_harga'],
                    'target_markup' => $validated['target_markup'],
                    'jumlah_produksi' => $pricing['production_quantity'],
                    'total_biaya_produksi' => $pricing['total_cost'],
                    'harga_impas' => $pricing['break_even_price'],
                    'harga_rekomendasi' => $pricing['recommended_price'],
                    'markup_persen' => $pricing['markup'],
                    'profit_margin_persen' => $pricing['margin'],
                    'estimasi_omzet' => $pricing['estimated_revenue'],
                    'estimasi_laba' => $pricing['estimated_profit'],
                    'status_produk' => $validated['status_produk'],
                    'status_moderasi' => $validated['status_produk'] === 'aktif' ? 'disetujui' : 'menunggu',
                ]);

                $costItems = $this->costItemsFrom($validated);
                if ($costItems !== []) {
                    $product->costItems()->createMany($costItems);
                }

                return $product;
            });
        } catch (Throwable $exception) {
            if ($storedPhoto !== null) {
                Storage::disk('public')->delete($storedPhoto);
            }

            throw $exception;
        }

        return redirect()->route('umkm.products')
            ->with('success', 'Produk '.$product->nama_produk.' berhasil disimpan.')
            ->with('warning', $pricing['status'] === 'merugikan'
                ? 'Harga jual berada di bawah HPP. Produk berpotensi merugi.'
                : null);
    }

    public function editProduct(Product $product): View
    {
        Gate::authorize('update', $product);

        return view('umkm.products.edit', [
            'product' => $product->load('costItems'),
            'categories' => ProductCategory::query()->orderBy('nama_kategori')->get(),
        ]);
    }

    public function updateProduct(UpdateProductRequest $request, Product $product, ProductPricingCalculator $calculator): RedirectResponse
    {
        Gate::authorize('update', $product);
        $validated = $request->validated();
        $existingCostItems = $product->costItems()->get();
        $pricingInput = $this->pricingInputFrom(
            $validated,
            $existingCostItems,
            $request->has('cost_configuration_present'),
        );
        $pricing = $calculator->calculate($pricingInput);
        $salePrice = $pricing['sale_price'];
        $oldPhoto = $product->foto;
        $storedPhoto = null;

        try {
            $storedPhoto = $request->file('foto')?->store('products', 'public');
            DB::transaction(function () use ($product, $validated, $pricing, $pricingInput, $salePrice, $storedPhoto, $request): void {
                $photo = $storedPhoto;
                if ($photo === null && ! $request->boolean('hapus_foto')) {
                    $photo = $product->foto;
                }

                $product->update([
                    'category_id' => $validated['category_id'],
                    'nama_produk' => $validated['nama_produk'],
                    'deskripsi' => $validated['deskripsi'] ?? null,
                    'harga' => $salePrice,
                    'biaya_produksi_per_unit' => $pricing['hpp'],
                    'target_margin' => $pricing['margin'],
                    'berat_bersih' => $validated['berat_bersih'],
                    'satuan_berat' => $validated['satuan_berat'],
                    'foto' => $photo,
                    'status_produk' => $validated['status_produk'],
                    'jumlah_stok' => $validated['jumlah_stok'],
                    'batas_minimum' => $validated['batas_minimum'],
                    'satuan' => $validated['satuan'],
                    'metode_harga' => $validated['metode_harga'],
                    'strategi_harga' => $validated['strategi_harga'],
                    'target_markup' => $validated['target_markup'],
                    'jumlah_produksi' => $pricing['production_quantity'],
                    'total_biaya_produksi' => $pricing['total_cost'],
                    'harga_impas' => $pricing['break_even_price'],
                    'harga_rekomendasi' => $pricing['recommended_price'],
                    'markup_persen' => $pricing['markup'],
                    'profit_margin_persen' => $pricing['margin'],
                    'estimasi_omzet' => $pricing['estimated_revenue'],
                    'estimasi_laba' => $pricing['estimated_profit'],
                    'status_moderasi' => $validated['status_produk'] === 'aktif' ? 'disetujui' : 'menunggu',
                ]);

                $product->costItems()->delete();
                $costItems = $this->costItemsFrom($pricingInput);
                if ($costItems !== []) {
                    $product->costItems()->createMany($costItems);
                }
            });

            if ($storedPhoto !== null && $oldPhoto !== null) {
                Storage::disk('public')->delete($oldPhoto);
            } elseif ($request->boolean('hapus_foto') && $oldPhoto !== null) {
                Storage::disk('public')->delete($oldPhoto);
            }
        } catch (Throwable $exception) {
            if ($storedPhoto !== null) {
                Storage::disk('public')->delete($storedPhoto);
            }

            throw $exception;
        }

        return redirect()->route('umkm.products')
            ->with('success', 'Produk '.$product->nama_produk.' berhasil diperbarui.')
            ->with('warning', $pricing['status'] === 'merugikan'
                ? 'Harga jual berada di bawah HPP. Produk berpotensi merugi.'
                : null);
    }

    public function destroyProduct(Product $product): RedirectResponse
    {
        Gate::authorize('delete', $product);
        $photo = $product->foto;
        $product->delete();

        if ($photo !== null) {
            Storage::disk('public')->delete($photo);
        }

        return redirect()->route('umkm.products')->with('success', 'Produk berhasil dihapus.');
    }

    public function products(): View
    {
        $profile = Auth::user()->umkmProfile;
        if ($profile) {
            $products = $profile->products()->with('category')->latest('product_id')->get()->map(fn (Product $product): array => [
                'id' => $product->getKey(),
                'name' => $product->nama_produk,
                'category' => $product->category?->nama_kategori ?? 'Lainnya',
                'price' => 'Rp '.number_format((float) $product->harga, 0, ',', '.'),
                'stock' => $product->jumlah_stok,
                'unit' => $product->satuan,
                'max' => max($product->jumlah_stok, 1),
                'status' => $product->jumlah_stok === 0 ? 'Stok Habis' : ($product->jumlah_stok <= $product->batas_minimum ? 'Stok Menipis' : 'Stok Tersedia'),
                'publication_status' => $product->status_produk,
                'photo' => $product->foto,
            ])->all();

            return view('umkm.products.index', ['products' => $products]);
        }

        return view('umkm.management', ['page' => 'products', 'title' => 'Kelola Produk', 'subtitle' => '20 produk terdaftar • stok diperbarui secara real-time', 'products' => [
            ['name' => 'Naniura Khas Toba', 'category' => 'Makanan', 'price' => 'Rp 85.000', 'stock' => 32, 'max' => 50, 'status' => 'Stok Tersedia'], ['name' => 'Mie Gomak Medan', 'category' => 'Makanan', 'price' => 'Rp 35.000', 'stock' => 8, 'max' => 50, 'status' => 'Stok Tersedia'], ['name' => 'Sambal Andaliman Asli', 'category' => 'Makanan', 'price' => 'Rp 32.000', 'stock' => 20, 'max' => 60, 'status' => 'Stok Tersedia'], ['name' => 'Teri Sambal Balado', 'category' => 'Makanan', 'price' => 'Rp 28.000', 'stock' => 15, 'max' => 40, 'status' => 'Stok Tersedia'], ['name' => 'Ayam Napinadar Rempah', 'category' => 'Makanan', 'price' => 'Rp 75.000', 'stock' => 0, 'max' => 30, 'status' => 'Stok Habis'], ['name' => 'Ombus Ombus', 'category' => 'Snack', 'price' => 'Rp 15.000', 'stock' => 40, 'max' => 80, 'status' => 'Stok Tersedia'], ['name' => 'Lappet', 'category' => 'Snack', 'price' => 'Rp 18.000', 'stock' => 3, 'max' => 50, 'status' => 'Stok Menipis'],
        ]]);
    }

    public function orders(Request $request): View
    {
        $profile = $request->user()->umkmProfile;
        abort_unless($profile, 403, 'Profil UMKM belum tersedia.');

        $orders = $profile->orders()
            ->with([
                'customerProfile.user',
                'items' => function (Relation $query) use ($profile): void {
                    $query->whereHas('product', fn (Builder $productQuery): Builder => $productQuery
                        ->where('umkm_profile_id', $profile->getKey()))
                        ->with('product');
                },
            ])
            ->orderByDesc('tanggal_pesanan')
            ->orderByDesc('order_id')
            ->paginate(10);

        if ($request->boolean('partial')) {
            return view('umkm.partials.orders-list', [
                'orders' => $orders,
                'statuses' => Order::STATUSES,
            ]);
        }

        return view('umkm.management', [
            'page' => 'orders',
            'title' => 'Pesanan Masuk',
            'subtitle' => $orders->total().' pesanan perlu dipantau',
            'orders' => $orders,
            'statuses' => Order::STATUSES,
        ]);
    }

    public function updateOrderStatus(Request $request, Order $order): RedirectResponse
    {
        $profile = $request->user()->umkmProfile;
        abort_unless($profile, 403, 'Profil UMKM belum tersedia.');

        $ownedOrder = $profile->orders()->whereKey($order->getKey())->firstOrFail();

        $validated = $request->validate([
            'status_pesanan' => ['required', 'string', Rule::in(array_keys(Order::STATUSES))],
        ]);

        $ownedOrder->status_pesanan = $validated['status_pesanan'];
        $ownedOrder->save();

        return redirect()->route('umkm.orders')->with('status', 'Status pesanan berhasil diperbarui.');
    }

    public function stock(): View
    {
        $profile = Auth::user()->umkmProfile;
        abort_unless($profile, 403, 'Profil UMKM belum tersedia.');

        $stockItems = $profile->products()->orderBy('jumlah_stok')->get()->map(fn (Product $product): array => [
            'name' => $product->nama_produk,
            'stock' => $product->jumlah_stok,
            'max' => max($product->jumlah_stok, 1),
            'state' => $product->jumlah_stok === 0 ? 'empty' : ($product->jumlah_stok <= $product->batas_minimum ? 'low' : 'safe'),
        ])->all();
        $emptyCount = collect($stockItems)->where('state', 'empty')->count();
        $lowCount = collect($stockItems)->where('state', 'low')->count();

        return view('umkm.management', [
            'page' => 'stock',
            'title' => 'Monitor Stok',
            'subtitle' => $emptyCount.' habis • '.$lowCount.' menipis',
            'stockItems' => $stockItems,
        ]);

        return view('umkm.management', ['page' => 'stock', 'title' => 'Monitor Stok', 'subtitle' => '1 habis • 2 menipis', 'stockItems' => [
            ['name' => 'Ayam Napinadar Rempah', 'stock' => 0, 'max' => 30, 'state' => 'empty'], ['name' => 'Lappet', 'stock' => 3, 'max' => 50, 'state' => 'low'], ['name' => 'Ukiran Kayu', 'stock' => 5, 'max' => 15, 'state' => 'low'], ['name' => 'Naniura Khas Toba', 'stock' => 32, 'max' => 50, 'state' => 'safe'], ['name' => 'Mie Gomak Medan', 'stock' => 8, 'max' => 50, 'state' => 'safe'], ['name' => 'Sambal Andaliman Asli', 'stock' => 20, 'max' => 60, 'state' => 'safe'], ['name' => 'Ombus Ombus', 'stock' => 40, 'max' => 80, 'state' => 'safe'], ['name' => 'Stik Keju Andaliman', 'stock' => 24, 'max' => 60, 'state' => 'safe'],
        ]]);
    }

    public function finance(Request $request): View
    {
        $profile = Auth::user()->umkmProfile;
        abort_unless($profile, 403, 'Profil UMKM belum tersedia.');

        $validated = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'q' => ['nullable', 'string', 'max:100'],
            'jenis' => ['nullable', 'in:pemasukan,pengeluaran'],
            'fin_category_id' => ['nullable', 'integer', 'exists:financial_categories,fin_category_id'],
        ]);

        $from = Carbon::parse($validated['from'] ?? now()->startOfMonth()->toDateString())->startOfDay();
        $to = Carbon::parse($validated['to'] ?? now()->endOfMonth()->toDateString())->endOfDay();
        $baseQuery = $profile->financialTransactions()->whereBetween('tanggal', [$from->toDateString(), $to->toDateString()]);
        $filteredQuery = clone $baseQuery;

        if (! empty($validated['q'])) {
            $keyword = $validated['q'];
            $filteredQuery->where(function ($query) use ($keyword): void {
                $query->where('deskripsi', 'like', "%{$keyword}%")
                    ->orWhereHas('category', fn ($categoryQuery) => $categoryQuery->where('nama_kategori', 'like', "%{$keyword}%"));
            });
        }

        if (! empty($validated['jenis'])) {
            $filteredQuery->where('jenis', $validated['jenis']);
        }

        if (! empty($validated['fin_category_id'])) {
            $filteredQuery->where('fin_category_id', $validated['fin_category_id']);
        }

        $summary = (clone $baseQuery)->selectRaw("SUM(CASE WHEN jenis = 'pemasukan' THEN nominal ELSE 0 END) as income, SUM(CASE WHEN jenis = 'pengeluaran' THEN nominal ELSE 0 END) as expense")->first();
        $income = (float) ($summary->income ?? 0);
        $expense = (float) ($summary->expense ?? 0);
        $cashFlow = (clone $baseQuery)->selectRaw('tanggal, jenis, SUM(nominal) as total')->groupBy('tanggal', 'jenis')->orderBy('tanggal')->get();
        $expenseDistribution = (clone $baseQuery)->where('jenis', 'pengeluaran')->with('category')->get()->groupBy('fin_category_id')->map(fn ($items): array => ['label' => $items->first()->category?->nama_kategori ?? 'Tanpa kategori', 'total' => (float) $items->sum('nominal')])->values();
        $categories = FinancialCategory::query()->orderBy('jenis')->orderBy('nama_kategori')->get();
        $transactions = $filteredQuery->with('category')->latest('tanggal')->latest('transaction_id')->paginate(10)->withQueryString();

        $insights = [];
        if ($income === 0 && $expense === 0) {
            $insights[] = ['tone' => 'slate', 'title' => 'Mulai catat arus kas', 'body' => 'Belum ada transaksi pada periode ini. Catat pemasukan dan pengeluaran agar kesehatan kas terlihat.'];
        } elseif ($expense > $income) {
            $insights[] = ['tone' => 'red', 'title' => 'Pengeluaran melampaui pemasukan', 'body' => 'Tinjau pos pengeluaran terbesar dan pertimbangkan menunda biaya yang tidak mendesak.'];
        } elseif ($income > 0 && ($expense / $income) >= 0.7) {
            $insights[] = ['tone' => 'amber', 'title' => 'Rasio pengeluaran cukup tinggi', 'body' => 'Pengeluaran sudah mencapai '.number_format(($expense / $income) * 100, 0, ',', '.').'%. Tetapkan batas biaya agar kas tetap sehat.'];
        } else {
            $insights[] = ['tone' => 'emerald', 'title' => 'Arus kas positif', 'body' => 'Pemasukan masih lebih besar dari pengeluaran pada periode yang dipilih. Pertahankan disiplin pencatatan.'];
        }
        if ($expenseDistribution->isNotEmpty()) {
            $largestExpense = $expenseDistribution->sortByDesc('total')->first();
            $insights[] = ['tone' => 'blue', 'title' => 'Pos terbesar: '.$largestExpense['label'], 'body' => 'Pos ini menyumbang Rp '.number_format($largestExpense['total'], 0, ',', '.').' dari total pengeluaran periode ini.'];
        }

        return view('umkm.management', compact('income', 'expense', 'cashFlow', 'expenseDistribution', 'transactions', 'categories', 'insights') + ['page' => 'finance', 'title' => 'Keuangan', 'subtitle' => 'Catatan kas usaha kamu', 'balance' => $income - $expense, 'from' => $from->toDateString(), 'to' => $to->toDateString()]);
    }

    public function storeTransaction(Request $request): RedirectResponse
    {
        $profile = Auth::user()->umkmProfile;
        abort_unless($profile, 403, 'Profil UMKM belum tersedia.');

        $validated = $request->validate([
            'jenis' => ['required', 'in:pemasukan,pengeluaran'],
            'fin_category_id' => ['required', 'integer', 'exists:financial_categories,fin_category_id'],
            'nominal' => ['required', 'numeric', 'min:1', 'max:9999999999999.99'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
        ]);

        abort_unless(FinancialCategory::query()->whereKey($validated['fin_category_id'])->where('jenis', $validated['jenis'])->exists(), 422, 'Kategori tidak sesuai dengan jenis transaksi.');
        $profile->financialTransactions()->create($validated);

        return redirect()->route('umkm.finance')->with('success', 'Transaksi berhasil dicatat.');
    }

    public function investors(): View
    {
        return view('umkm.management', ['page' => 'investors', 'title' => 'Investor Hub', 'subtitle' => '2 penawaran masuk', 'investors' => [
            ['name' => 'Pak Ahmad Susilo', 'location' => 'Jakarta', 'date' => '20 Sep 2026', 'amount' => 'Rp 50 juta', 'equity' => '15% ekuitas'], ['name' => 'Ibu Dewi Hartono', 'location' => 'Surabaya', 'date' => '22 Sep 2026', 'amount' => 'Rp 30 juta', 'equity' => '10% ekuitas'],
        ]]);
    }

    public function reports(): View
    {
        $profile = Auth::user()->umkmProfile;
        $now = Carbon::now();
        $periods = [
            ['label' => 'Harian', 'date' => $now->format('d M Y'), 'from' => $now->copy()->startOfDay(), 'to' => $now->copy()->endOfDay()],
            ['label' => 'Mingguan', 'date' => $now->copy()->startOfWeek()->format('d M').'–'.$now->copy()->endOfWeek()->format('d M Y'), 'from' => $now->copy()->startOfWeek(), 'to' => $now->copy()->endOfWeek()],
            ['label' => 'Bulanan', 'date' => $now->format('F Y'), 'from' => $now->copy()->startOfMonth(), 'to' => $now->copy()->endOfMonth()],
            ['label' => 'Tahunan', 'date' => $now->format('Y'), 'from' => $now->copy()->startOfYear(), 'to' => $now->copy()->endOfYear()],
        ];
        $reports = collect($periods)->map(function (array $period) use ($profile): array {
            $summary = $profile ? $this->financialTotals($profile, $period['from'], $period['to']) : ['income' => 0, 'expense' => 0, 'balance' => 0, 'count' => 0];

            return ['label' => $period['label'], 'date' => $period['date'], ...$summary];
        })->all();

        return view('umkm.reports', ['reports' => $reports]);
    }

    public function store(): View
    {
        return view('umkm.management', ['page' => 'store', 'title' => 'Profil Toko', 'subtitle' => 'Kelola identitas dan informasi toko kamu']);
    }

    /** @param array<string, mixed> $validated @return list<array{jenis_biaya: string, nama_biaya: string, quantity: float, unit: string, unit_price: float, nominal: float, cost_basis: string}> */
    private function costItemsFrom(array $validated): array
    {
        $items = collect($validated['bahan'] ?? [])
            ->filter(fn (array $material): bool => filled($material['nama'] ?? null))
            ->map(function (array $material): array {
                $quantity = (float) $material['quantity'];
                $unitPrice = (float) $material['unit_price'];

                return [
                    'jenis_biaya' => 'bahan_baku',
                    'nama_biaya' => trim($material['nama']),
                    'quantity' => $quantity,
                    'unit' => $material['unit'],
                    'unit_price' => $unitPrice,
                    'nominal' => $quantity * $unitPrice,
                    'cost_basis' => 'batch',
                ];
            });

        foreach ([
            'biaya_kemasan' => ['jenis' => 'kemasan', 'nama' => 'Biaya kemasan'],
            'biaya_tenaga_kerja' => ['jenis' => 'tenaga_kerja', 'nama' => 'Tenaga kerja'],
            'biaya_tambahan' => ['jenis' => 'tambahan', 'nama' => 'Biaya tambahan'],
        ] as $field => $definition) {
            if ((float) ($validated[$field] ?? 0) > 0) {
                $unitPrice = (float) $validated[$field];

                $items->push([
                    'jenis_biaya' => $definition['jenis'],
                    'nama_biaya' => $definition['nama'],
                    'quantity' => 1,
                    'unit' => 'batch',
                    'unit_price' => $unitPrice,
                    'nominal' => $unitPrice,
                    'cost_basis' => 'batch',
                ]);
            }
        }

        return $items->values()->all();
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  Collection<int, ProductCostItem>  $existingItems
     * @return array<string, mixed>
     */
    private function pricingInputFrom(array $validated, $existingItems, bool $hasCostConfiguration): array
    {
        $pricingInput = $validated;
        $hasCostInput = ! empty($validated['bahan'])
            || collect([
                'biaya_kemasan',
                'biaya_tenaga_kerja',
                'biaya_tambahan',
            ])->contains(fn (string $field): bool => (float) ($validated[$field] ?? 0) > 0);

        if ($hasCostConfiguration || $hasCostInput) {
            return $pricingInput;
        }

        $pricingInput['bahan'] = $existingItems
            ->where('jenis_biaya', 'bahan_baku')
            ->map(fn ($item): array => [
                'nama' => $item->nama_biaya,
                'quantity' => (float) ($item->quantity ?? 1),
                'unit' => $item->unit ?? 'lainnya',
                'unit_price' => (float) ($item->unit_price ?? $item->nominal),
            ])
            ->values()
            ->all();

        foreach ([
            'kemasan' => 'biaya_kemasan',
            'tenaga_kerja' => 'biaya_tenaga_kerja',
            'tambahan' => 'biaya_tambahan',
        ] as $type => $field) {
            $item = $existingItems->firstWhere('jenis_biaya', $type);
            $pricingInput[$field] = (float) ($item?->nominal ?? $item?->unit_price ?? 0);
        }

        return $pricingInput;
    }

    /**
     * @return array{income: float, expense: float, balance: float, count: int}
     */
    private function financialTotals(UmkmProfile $profile, Carbon $from, Carbon $to): array
    {
        $transactions = $profile->financialTransactions()->whereBetween('tanggal', [$from->toDateString(), $to->toDateString()]);
        $income = (float) (clone $transactions)->where('jenis', 'pemasukan')->sum('nominal');
        $expense = (float) (clone $transactions)->where('jenis', 'pengeluaran')->sum('nominal');

        return ['income' => $income, 'expense' => $expense, 'balance' => $income - $expense, 'count' => (clone $transactions)->count()];
    }
}
