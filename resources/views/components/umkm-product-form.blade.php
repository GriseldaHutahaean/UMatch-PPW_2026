@php
    $product = $product ?? null;
    $isEditing = $product !== null;
    $costItems = $product?->costItems ?? collect();
    $materialItems = old('bahan');

    if ($materialItems === null) {
        $materialItems = $costItems
            ->where('jenis_biaya', 'bahan_baku')
            ->map(fn ($item): array => [
                'nama' => $item->nama_biaya,
                'quantity' => (float) ($item->quantity ?? 1),
                'unit' => $item->unit ?? 'lainnya',
                'unit_price' => (float) ($item->unit_price ?? $item->nominal),
            ])
            ->values()
            ->all();
    }

    if ($materialItems === []) {
        $materialItems = [['nama' => '', 'quantity' => '', 'unit' => 'gr', 'unit_price' => '']];
    }

    $costItem = fn (string $type) => $costItems->firstWhere('jenis_biaya', $type);
    $costValue = fn (string $field, string $type = '') => old(
        $field,
        $type !== '' ? (float) (($costItem($type)?->nominal ?? $costItem($type)?->unit_price) ?? 0) : 0,
    );
    $method = old('metode_harga', $product?->metode_harga ?? 'manual');
    $strategy = old('strategi_harga', $product?->strategi_harga ?? 'cost_based');
@endphp

<form method="POST" action="{{ $isEditing ? route('umkm.products.update', $product) : route('umkm.products.store') }}" enctype="multipart/form-data" class="space-y-5" data-product-form>
    @csrf
    @if(isset($product) && $product->exists)<input type="hidden" name="stok_sebelumnya" value="{{ $product->jumlah_stok }}">@endif
    @if ($isEditing)
        @method('PUT')
    @endif
    <input type="hidden" name="cost_configuration_present" value="1">

    <section class="rounded-2xl border border-emerald-100 bg-emerald-50/50 p-4 sm:p-5">
        <div>
            <h2 class="text-sm font-extrabold text-slate-900">Informasi Produk</h2>
            <p class="mt-1 text-xs text-slate-500">Isi detail yang akan dilihat pelanggan dan investor.</p>
        </div>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <label class="sm:col-span-2">
                <span class="text-xs font-bold text-slate-600">Nama produk</span>
                <input name="nama_produk" value="{{ old('nama_produk', $product?->nama_produk) }}" required maxlength="255" placeholder="Contoh: Sambal Andaliman 50 gr" class="mt-1.5 w-full rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm outline-none focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100">
            </label>
            <label>
                <span class="text-xs font-bold text-slate-600">Kategori produk</span>
                <select name="category_id" required class="mt-1.5 w-full rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm outline-none focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100">
                    <option value="">Pilih kategori</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->category_id }}" @selected(old('category_id', $product?->category_id) == $category->category_id)>{{ $category->nama_kategori }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span class="text-xs font-bold text-slate-600">Satuan penjualan</span>
                <select name="satuan" required class="mt-1.5 w-full rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm outline-none focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100">
                    @foreach(['pcs' => 'Pcs', 'pack' => 'Pack', 'kg' => 'Kg', 'botol' => 'Botol', 'lainnya' => 'Lainnya'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('satuan', $product?->satuan ?? 'pcs') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span class="text-xs font-bold text-slate-600">Berat bersih per produk</span>
                <input type="number" name="berat_bersih" value="{{ old('berat_bersih', $product?->berat_bersih) }}" min="0.0001" step="0.0001" required placeholder="Contoh: 50" class="mt-1.5 w-full rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm outline-none focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100">
                <span class="mt-1 block text-[11px] text-slate-500">Isi isi bersih satu kemasan, bukan berat keseluruhan batch.</span>
            </label>
            <label>
                <span class="text-xs font-bold text-slate-600">Satuan berat</span>
                <select name="satuan_berat" required class="mt-1.5 w-full rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm outline-none focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100">
                    @foreach(['gr' => 'Gram (gr)', 'kg' => 'Kilogram (kg)', 'ml' => 'Mililiter (ml)', 'liter' => 'Liter'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('satuan_berat', $product?->satuan_berat ?? 'gr') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="sm:col-span-2">
                <span class="text-xs font-bold text-slate-600">Deskripsi produk</span>
                <textarea name="deskripsi" rows="3" maxlength="2000" placeholder="Ceritakan keunggulan dan detail produk..." class="mt-1.5 w-full rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm outline-none focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100">{{ old('deskripsi', $product?->deskripsi) }}</textarea>
            </label>
        </div>
    </section>

    <section class="rounded-2xl border border-emerald-100 bg-white p-4 sm:p-5">
        <h2 class="text-sm font-extrabold text-slate-900">Foto Produk</h2>
        <div class="mt-3 flex flex-col gap-4 sm:flex-row sm:items-center">
            <div class="flex h-28 w-28 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-dashed border-emerald-300 bg-emerald-50" data-photo-preview>
                @if ($product?->foto)
                    <img src="{{ asset('storage/'.$product->foto) }}" alt="{{ $product->nama_produk }}" class="h-full w-full object-cover">
                @else
                    <x-icon name="image" size="28" class="text-emerald-500" />
                @endif
            </div>
            <div class="min-w-0">
                <label class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs font-bold text-emerald-800 hover:bg-emerald-100">
                    <x-icon name="upload" size="15" /> Pilih foto
                    <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="sr-only" data-photo-input>
                </label>
                <button type="button" class="{{ $product?->foto ? '' : 'hidden' }} ml-2 rounded-xl border border-rose-200 px-3 py-2.5 text-xs font-bold text-rose-600 hover:bg-rose-50" data-photo-remove>Hapus</button>
                @if ($isEditing)
                    <label class="ml-2 inline-flex items-center gap-1 text-xs text-slate-500"><input type="checkbox" name="hapus_foto" value="1"> Hapus saat disimpan</label>
                @endif
                <p class="mt-2 text-[11px] text-slate-500">JPG, PNG, atau WEBP. Maksimal 5 MB.</p>
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-emerald-100 bg-white p-4 sm:p-5">
        <h2 class="text-sm font-extrabold text-slate-900">Stok dan Produksi</h2>
        <p class="mt-1 text-xs text-slate-500">Stok tersedia adalah barang siap dijual. Jumlah produksi adalah hasil satu batch.</p>
        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <label>
                <span class="text-xs font-bold text-slate-600">Jumlah stok awal</span>
                <input type="number" name="jumlah_stok" value="{{ old('jumlah_stok', $product?->jumlah_stok ?? 0) }}" min="0" required class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-3 text-sm outline-none focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100">
                <span class="mt-1 block text-[11px] text-slate-500">Jumlah produk siap dijual saat produk dibuat atau diperbarui.</span>
            </label>
            <label>
                <span class="text-xs font-bold text-slate-600">Batas minimum stok</span>
                <input type="number" name="batas_minimum" value="{{ old('batas_minimum', $product?->batas_minimum ?? 5) }}" min="0" required class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-3 text-sm outline-none focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100">
            </label>
            <label class="sm:col-span-2">
                <span class="text-xs font-bold text-slate-600">Jumlah produk per batch</span>
                <input type="number" name="jumlah_produksi" value="{{ old('jumlah_produksi', $product?->jumlah_produksi ?? 1) }}" min="1" required class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-3 text-sm outline-none focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100" data-production-quantity>
                <span class="mt-1 block text-[11px] text-slate-500">Contoh: 20 pack dari satu kali produksi. Nilai ini tidak menambah stok otomatis.</span>
            </label>
        </div>
    </section>

    <section class="rounded-2xl border border-emerald-100 bg-white p-4 sm:p-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-sm font-extrabold text-slate-900">Penentuan Harga &amp; Estimasi Laba</h2>
                <p class="mt-1 text-xs text-slate-500">Masukkan biaya aktual. Sistem menghitung HPP dan keuntungan secara otomatis.</p>
            </div>
            <div class="flex rounded-xl bg-emerald-50 p-1 text-xs font-bold">
                <label class="cursor-pointer rounded-lg px-3 py-2 has-[:checked]:bg-emerald-700 has-[:checked]:text-white">
                    <input class="sr-only" type="radio" name="metode_harga" value="manual" @checked($method === 'manual') data-pricing-method>Manual
                </label>
                <label class="cursor-pointer rounded-lg px-3 py-2 has-[:checked]:bg-emerald-700 has-[:checked]:text-white">
                    <input class="sr-only" type="radio" name="metode_harga" value="otomatis" @checked($method === 'otomatis') data-pricing-method>Otomatis
                </label>
            </div>
        </div>

        <div class="mt-5 space-y-5">
            <div>
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="text-xs font-extrabold text-slate-800">Bahan baku per batch</h3>
                        <p class="mt-1 text-[11px] text-slate-500">Subtotal = kuantitas × harga per satuan.</p>
                    </div>
                    <button type="button" class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 px-3 py-2 text-[11px] font-bold text-emerald-800 hover:bg-emerald-100" data-add-material>
                        <x-icon name="plus" size="14" /> Tambah bahan
                    </button>
                </div>
                <div class="mt-3 space-y-2" data-materials>
                    @foreach($materialItems as $index => $material)
                        <div class="grid gap-2 rounded-xl border border-slate-100 bg-slate-50 p-2 sm:grid-cols-[minmax(0,1.4fr)_110px_95px_125px_110px_34px]" data-material-row>
                            <input name="bahan[{{ $index }}][nama]" value="{{ old('bahan.'. $index .'.nama', $material['nama'] ?? '') }}" placeholder="Nama bahan" class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs outline-none focus:border-emerald-600">
                            <input type="number" name="bahan[{{ $index }}][quantity]" value="{{ old('bahan.'. $index .'.quantity', $material['quantity'] ?? '') }}" min="0.0001" step="0.0001" placeholder="Jumlah" class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs outline-none focus:border-emerald-600" data-material-quantity>
                            <select name="bahan[{{ $index }}][unit]" class="rounded-xl border border-slate-200 bg-white px-2 py-2.5 text-xs outline-none focus:border-emerald-600">
                                @foreach(['gr' => 'gr', 'kg' => 'kg', 'ml' => 'ml', 'liter' => 'liter', 'pcs' => 'pcs', 'pack' => 'pack', 'botol' => 'botol', 'lainnya' => 'lainnya'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('bahan.'. $index .'.unit', $material['unit'] ?? 'gr') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <input type="number" name="bahan[{{ $index }}][unit_price]" value="{{ old('bahan.'. $index .'.unit_price', $material['unit_price'] ?? '') }}" min="0" step="0.01" placeholder="Harga/satuan" class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs outline-none focus:border-emerald-600" data-material-unit-price>
                            <output class="flex items-center rounded-xl bg-emerald-50 px-3 py-2.5 text-xs font-bold text-emerald-800" data-material-subtotal>Rp 0</output>
                            <button type="button" class="rounded-xl border border-slate-200 bg-white text-slate-400 hover:border-rose-200 hover:text-rose-600" data-remove-material aria-label="Hapus bahan">
                                <x-icon name="trash" size="15" />
                            </button>
                        </div>
                    @endforeach
                </div>
            </div>

            <div>
                <h3 class="text-xs font-extrabold text-slate-800">Biaya produksi lain</h3>
                <p class="mt-1 text-[11px] text-slate-500">Seluruh biaya berikut dihitung untuk satu batch produksi.</p>
                <div class="mt-3 grid gap-3 lg:grid-cols-2">
                    @foreach([
                        'kemasan' => ['field' => 'biaya_kemasan', 'label' => 'Biaya kemasan'],
                        'tenaga_kerja' => ['field' => 'biaya_tenaga_kerja', 'label' => 'Tenaga kerja'],
                        'tambahan' => ['field' => 'biaya_tambahan', 'label' => 'Biaya tambahan'],
                    ] as $type => $definition)
                        <div class="rounded-xl border border-slate-100 bg-slate-50 p-2">
                            <label>
                                <span class="text-[11px] font-bold text-slate-600">{{ $definition['label'] }}</span>
                                <input name="{{ $definition['field'] }}" type="number" min="0" step="0.01" value="{{ $costValue($definition['field'], $type) }}" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs" data-cost-input>
                            </label>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="hidden rounded-2xl border border-emerald-100 bg-emerald-50/60 p-4" data-auto-pricing>
                <div>
                    <h3 class="text-xs font-extrabold text-slate-800">Target Keuntungan</h3>
                    <p class="mt-1 text-[11px] text-slate-500">Harga rekomendasi dihitung dari HPP dan target keuntungan.</p>
                </div>
                <div class="mt-3">
                    <label>
                        <span class="text-[11px] font-bold text-slate-600">Target keuntungan (%)</span>
                        <input type="number" name="target_markup" value="{{ old('target_markup', $product?->target_markup ?? 30) }}" min="0" max="9999.99" step="0.01" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs" data-target-markup>
                    </label>
                </div>
            </div>

            <div>
                <label>
                    <span class="text-xs font-bold text-slate-600">Harga jual akhir per produk (Rp)</span>
                    <input type="number" name="harga" value="{{ old('harga', $product?->harga) }}" min="0" step="0.01" required class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-3 text-sm outline-none focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100 disabled:bg-slate-100 disabled:text-slate-600" data-sale-price>
                    <span class="mt-1 block text-[11px] text-slate-500">Harga ini akan dipakai di katalog Customer dan Investor.</span>
                </label>
            </div>

            <div class="rounded-2xl border border-emerald-200 bg-gradient-to-br from-emerald-50 to-white p-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="text-xs font-extrabold text-slate-800">Hasil Kalkulasi Realtime</h3>
                        <p class="mt-1 text-[11px] text-slate-500">Nilai diperbarui saat biaya atau harga jual diubah.</p>
                    </div>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-[11px] font-bold text-slate-600" data-price-status>Belum dihitung</span>
                </div>
                <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="rounded-xl bg-white/80 p-3"><p class="text-[11px] text-slate-500">Total biaya produksi</p><p class="mt-1 text-sm font-extrabold text-slate-900" data-total-cost>Rp 0</p></div>
                    <div class="rounded-xl bg-white/80 p-3"><p class="text-[11px] text-slate-500">HPP per produk</p><p class="mt-1 text-sm font-extrabold text-slate-900" data-hpp>Rp 0</p></div>
                    <div class="rounded-xl bg-white/80 p-3"><p class="text-[11px] text-slate-500">Harga impas</p><p class="mt-1 text-sm font-extrabold text-slate-900" data-break-even>Rp 0</p></div>
                    <div class="rounded-xl bg-white/80 p-3"><p class="text-[11px] text-slate-500">Rekomendasi harga</p><p class="mt-1 text-sm font-extrabold text-emerald-800" data-recommended-price>Rp 0</p></div>
                    <div class="rounded-xl bg-white/80 p-3"><p class="text-[11px] text-slate-500">Laba per produk</p><p class="mt-1 text-sm font-extrabold text-slate-900" data-profit-unit>Rp 0</p></div>
                    <div class="rounded-xl bg-white/80 p-3"><p class="text-[11px] text-slate-500">Markup aktual</p><p class="mt-1 text-sm font-extrabold text-slate-900" data-markup>0%</p></div>
                    <div class="rounded-xl bg-white/80 p-3"><p class="text-[11px] text-slate-500">Profit margin</p><p class="mt-1 text-sm font-extrabold text-slate-900" data-margin>0%</p></div>
                    <div class="rounded-xl bg-white/80 p-3"><p class="text-[11px] text-slate-500">Estimasi omzet</p><p class="mt-1 text-sm font-extrabold text-slate-900" data-estimated-revenue>Rp 0</p></div>
                    <div class="rounded-xl bg-emerald-700 p-3 text-white sm:col-span-2 xl:col-span-4">
                        <div class="flex flex-wrap items-end justify-between gap-3">
                            <div><p class="text-[11px] text-emerald-100">Estimasi total laba</p><p class="mt-1 text-xl font-extrabold" data-total-profit>Rp 0</p></div>
                            <button type="button" class="rounded-lg bg-white px-3 py-2 text-[11px] font-bold text-emerald-800 hover:bg-emerald-50" data-use-recommended>Gunakan Harga Rekomendasi</button>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <p class="text-[11px] font-bold text-slate-600">Alternatif harga berdasarkan markup HPP</p>
                    <div class="mt-2 flex flex-wrap gap-2" data-alternatives></div>
                    <p class="mt-2 text-[10px] text-slate-500">Alternatif ini hanya simulasi markup, bukan prediksi harga pasar.</p>
                </div>
                <p class="mt-3 hidden rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700" data-price-warning>Harga jual berada di bawah HPP. Produk berpotensi merugi.</p>
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-emerald-100 bg-white p-4 sm:p-5">
        <div class="grid gap-4 sm:grid-cols-2">
            <label>
                <span class="text-xs font-bold text-slate-600">Status publikasi</span>
                <select name="status_produk" required class="mt-1.5 w-full rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm outline-none focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100">
                    @foreach(['draft' => 'Draft', 'aktif' => 'Aktif', 'nonaktif' => 'Nonaktif'] as $status => $label)
                        <option value="{{ $status }}" @selected(old('status_produk', $product?->status_produk ?? 'draft') === $status)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <div class="rounded-xl bg-slate-50 p-3 text-xs leading-5 text-slate-500">Produk Draft dan Nonaktif hanya terlihat oleh UMKM pemilik. Produk Aktif tampil di katalog Customer dan Investor.</div>
        </div>
    </section>

    @if ($errors->any())
        <div class="rounded-xl border border-rose-100 bg-rose-50 p-3 text-xs text-rose-700">{{ $errors->first() }}</div>
    @endif
    <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-800">
        <x-icon name="check" size="17" /> Simpan Produk
    </button>
</form>
