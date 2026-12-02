@php($product = $product ?? null)
@php($isEditing = $product !== null)
<form method="POST" action="{{ $isEditing ? route('umkm.products.update', $product) : route('umkm.products.store') }}" enctype="multipart/form-data" class="space-y-5" data-product-form>
    @csrf
    @if ($isEditing)
        @method('PUT')
    @endif

    <section class="rounded-2xl border border-emerald-100 bg-emerald-50/50 p-4 sm:p-5">
        <h2 class="text-sm font-extrabold text-slate-900">Informasi Produk</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <label class="sm:col-span-2"><span class="text-xs font-bold text-slate-600">Nama produk</span><input name="nama_produk" value="{{ old('nama_produk', $product?->nama_produk) }}" required maxlength="255" placeholder="Contoh: Sambal Andaliman Asli" class="mt-1.5 w-full rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm outline-none focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100"></label>
            <label><span class="text-xs font-bold text-slate-600">Kategori produk</span><select name="category_id" required class="mt-1.5 w-full rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm outline-none focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100"><option value="">Pilih kategori</option>@foreach($categories as $category)<option value="{{ $category->category_id }}" @selected(old('category_id', $product?->category_id) == $category->category_id)>{{ $category->nama_kategori }}</option>@endforeach</select></label>
            <label><span class="text-xs font-bold text-slate-600">Satuan produk</span><select name="satuan" required class="mt-1.5 w-full rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm outline-none focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100">@foreach(['pcs' => 'Pcs', 'pack' => 'Pack', 'kg' => 'Kg', 'botol' => 'Botol', 'lainnya' => 'Lainnya'] as $value => $label)<option value="{{ $value }}" @selected(old('satuan', $product?->satuan ?? 'pcs') === $value)>{{ $label }}</option>@endforeach</select></label>
            <label class="sm:col-span-2"><span class="text-xs font-bold text-slate-600">Deskripsi produk</span><textarea name="deskripsi" rows="3" maxlength="2000" placeholder="Ceritakan keunggulan dan detail produk..." class="mt-1.5 w-full rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm outline-none focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100">{{ old('deskripsi', $product?->deskripsi) }}</textarea></label>
        </div>
    </section>

    <section class="rounded-2xl border border-emerald-100 bg-white p-4 sm:p-5">
        <h2 class="text-sm font-extrabold text-slate-900">Foto Produk</h2>
        <div class="mt-3 flex flex-col gap-4 sm:flex-row sm:items-center">
            <div class="flex h-28 w-28 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-dashed border-emerald-300 bg-emerald-50" data-photo-preview>@if ($product?->foto)<img src="{{ asset('storage/'.$product->foto) }}" alt="{{ $product->nama_produk }}" class="h-full w-full object-cover">@else<x-icon name="image" size="28" class="text-emerald-500" />@endif</div>
            <div class="min-w-0"><label class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs font-bold text-emerald-800 hover:bg-emerald-100"><x-icon name="upload" size="15" /> Pilih foto<input type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="sr-only" data-photo-input></label><button type="button" class="{{ $product?->foto ? '' : 'hidden' }} ml-2 rounded-xl border border-rose-200 px-3 py-2.5 text-xs font-bold text-rose-600 hover:bg-rose-50" data-photo-remove>Hapus</button>@if ($isEditing)<label class="ml-2 inline-flex items-center gap-1 text-xs text-slate-500"><input type="checkbox" name="hapus_foto" value="1"> Hapus saat disimpan</label>@endif<p class="mt-2 text-[11px] text-slate-500">JPG, PNG, atau WEBP. Maksimal 5 MB.</p></div>
        </div>
    </section>

    <section class="rounded-2xl border border-emerald-100 bg-white p-4 sm:p-5">
        <h2 class="text-sm font-extrabold text-slate-900">Stok</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2"><label><span class="text-xs font-bold text-slate-600">Jumlah stok awal</span><input type="number" name="jumlah_stok" value="{{ old('jumlah_stok', $product?->jumlah_stok ?? 0) }}" min="0" required class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-3 text-sm outline-none focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100"></label><label><span class="text-xs font-bold text-slate-600">Batas minimum stok</span><input type="number" name="batas_minimum" value="{{ old('batas_minimum', $product?->batas_minimum ?? 5) }}" min="0" required class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-3 text-sm outline-none focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100"></label></div>
    </section>

    <section class="rounded-2xl border border-emerald-100 bg-white p-4 sm:p-5">
        <div class="flex flex-wrap items-start justify-between gap-3"><div><h2 class="text-sm font-extrabold text-slate-900">Penentuan Harga</h2><p class="mt-1 text-xs text-slate-500">Pilih harga manual atau gunakan kalkulasi biaya produksi.</p></div><div class="flex rounded-xl bg-emerald-50 p-1 text-xs font-bold"><label class="cursor-pointer rounded-lg px-3 py-2 has-[:checked]:bg-emerald-700 has-[:checked]:text-white"><input class="sr-only" type="radio" name="metode_harga" value="manual" @checked(old('metode_harga', $product?->metode_harga ?? 'manual') === 'manual') data-pricing-method>Manual</label><label class="cursor-pointer rounded-lg px-3 py-2 has-[:checked]:bg-emerald-700 has-[:checked]:text-white"><input class="sr-only" type="radio" name="metode_harga" value="otomatis" @checked(old('metode_harga', $product?->metode_harga) === 'otomatis') data-pricing-method>Otomatis</label></div></div>
        <div class="mt-4" data-manual-price><label><span class="text-xs font-bold text-slate-600">Harga jual (Rp)</span><input type="number" name="harga" value="{{ old('harga', $product?->harga) }}" min="0" step="0.01" placeholder="Contoh: 25000" class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-3 text-sm outline-none focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100" data-sale-price></label></div>
        <div class="mt-4 hidden space-y-4" data-auto-pricing>
            <div class="flex items-center justify-between"><div><h3 class="text-xs font-extrabold text-slate-800">Bahan baku</h3><p class="text-[11px] text-slate-500">Tambahkan biaya setiap bahan untuk satu batch produksi.</p></div><button type="button" class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 px-3 py-2 text-[11px] font-bold text-emerald-800 hover:bg-emerald-100" data-add-material><x-icon name="plus" size="14" /> Tambah bahan</button></div>
            <div class="space-y-2" data-materials><div class="grid grid-cols-[minmax(0,1fr)_130px_34px] gap-2" data-material-row><input name="bahan[0][nama]" placeholder="Nama bahan" class="rounded-xl border border-slate-200 px-3 py-2.5 text-xs outline-none focus:border-emerald-600"><input type="number" name="bahan[0][biaya]" min="0" step="0.01" placeholder="Biaya (Rp)" class="rounded-xl border border-slate-200 px-3 py-2.5 text-xs outline-none focus:border-emerald-600" data-cost-input><button type="button" class="rounded-xl border border-slate-200 text-slate-400 hover:border-rose-200 hover:text-rose-600" data-remove-material aria-label="Hapus bahan"><x-icon name="trash" size="15" /></button></div></div>
            <div class="grid gap-3 sm:grid-cols-3"><label><span class="text-[11px] font-bold text-slate-600">Biaya kemasan</span><input name="biaya_kemasan" type="number" min="0" step="0.01" value="{{ old('biaya_kemasan', 0) }}" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-xs" data-cost-input></label><label><span class="text-[11px] font-bold text-slate-600">Tenaga kerja</span><input name="biaya_tenaga_kerja" type="number" min="0" step="0.01" value="{{ old('biaya_tenaga_kerja', 0) }}" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-xs" data-cost-input></label><label><span class="text-[11px] font-bold text-slate-600">Biaya tambahan</span><input name="biaya_tambahan" type="number" min="0" step="0.01" value="{{ old('biaya_tambahan', 0) }}" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-xs" data-cost-input></label></div>
            <div class="grid gap-3 sm:grid-cols-2"><label><span class="text-[11px] font-bold text-slate-600">Jumlah produk dihasilkan</span><input name="jumlah_produksi" type="number" min="1" value="{{ old('jumlah_produksi', $product?->jumlah_produksi ?? 1) }}" required class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-xs" data-production-quantity></label><label><span class="text-[11px] font-bold text-slate-600">Target keuntungan (%)</span><input name="target_margin" type="number" min="0" max="500" step="0.01" value="{{ old('target_margin', $product?->target_margin ?? 30) }}" required class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-xs" data-margin></label></div>
            <div class="grid gap-2 rounded-2xl bg-emerald-50 p-4 sm:grid-cols-2"><div><p class="text-[11px] text-emerald-700">Total biaya produksi</p><p class="mt-1 text-sm font-extrabold text-emerald-950" data-total-cost>Rp 0</p></div><div><p class="text-[11px] text-emerald-700">HPP per produk</p><p class="mt-1 text-sm font-extrabold text-emerald-950" data-hpp>Rp 0</p></div><div><p class="text-[11px] text-emerald-700">Keuntungan per produk</p><p class="mt-1 text-sm font-extrabold text-emerald-950" data-profit-unit>Rp 0</p></div><div><p class="text-[11px] text-emerald-700">Estimasi total keuntungan</p><p class="mt-1 text-sm font-extrabold text-emerald-950" data-total-profit>Rp 0</p></div><div class="sm:col-span-2"><p class="text-[11px] font-bold text-emerald-700">Rekomendasi harga jual</p><p class="mt-1 text-xl font-extrabold text-emerald-950" data-recommended-price>Rp 0</p><button type="button" class="mt-2 rounded-lg bg-emerald-700 px-3 py-2 text-[11px] font-bold text-white hover:bg-emerald-800" data-use-recommended>Gunakan Harga Rekomendasi</button></div></div>
        </div>
        <div class="mt-4 hidden" data-auto-sale-price><label><span class="text-xs font-bold text-slate-600">Harga jual akhir (Rp)</span></label><input type="number" name="harga" value="{{ old('harga', $product?->harga) }}" min="0" step="0.01" class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-3 text-sm outline-none focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100" data-auto-sale-input disabled><p class="mt-1 text-[11px] text-slate-500">Harga rekomendasi dapat kamu sesuaikan sebelum disimpan.</p></div>
        <div class="mt-4 grid gap-3 sm:grid-cols-2"><label><span class="text-xs font-bold text-slate-600">Status publikasi</span><select name="status_produk" required class="mt-1.5 w-full rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm outline-none focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100">@foreach(['draft' => 'Draft', 'aktif' => 'Aktif', 'nonaktif' => 'Nonaktif'] as $status => $label)<option value="{{ $status }}" @selected(old('status_produk', $product?->status_produk ?? 'draft') === $status)>{{ $label }}</option>@endforeach</select></label><div class="rounded-xl bg-slate-50 p-3 text-xs leading-5 text-slate-500">Produk Draft dan Nonaktif hanya terlihat oleh UMKM pemilik. Produk Aktif tampil di katalog Customer dan Investor.</div></div>
    </section>

    @if ($errors->any())<div class="rounded-xl border border-rose-100 bg-rose-50 p-3 text-xs text-rose-700">{{ $errors->first() }}</div>@endif
    <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-800"><x-icon name="check" size="17" /> Simpan Produk</button>
</form>

<script>
(() => {
    const form = document.querySelector('[data-product-form]');
    if (!form) return;
    const money = (value) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(value || 0);
    const methodFields = form.querySelectorAll('[data-pricing-method]');
    const manual = form.querySelector('[data-manual-price]');
    const automatic = form.querySelector('[data-auto-pricing]');
    const autoSale = form.querySelector('[data-auto-sale-price]');
    const autoSaleInput = form.querySelector('[data-auto-sale-input]');
    const calculate = () => {
        const materialTotal = [...form.querySelectorAll('[data-cost-input]')].reduce((total, field) => total + Number(field.value || 0), 0);
        const quantity = Math.max(1, Number(form.querySelector('[data-production-quantity]')?.value || 1));
        const margin = Number(form.querySelector('[data-margin]')?.value || 0);
        const hpp = materialTotal / quantity;
        const profit = hpp * margin / 100;
        const recommended = hpp + profit;
        form.querySelector('[data-total-cost]').textContent = money(materialTotal);
        form.querySelector('[data-hpp]').textContent = money(hpp);
        form.querySelector('[data-profit-unit]').textContent = money(profit);
        form.querySelector('[data-total-profit]').textContent = money(profit * quantity);
        form.querySelector('[data-recommended-price]').textContent = money(recommended);
        form.dataset.recommended = recommended;
    };
    const toggleMethod = () => {
        const isAutomatic = form.querySelector('[data-pricing-method]:checked')?.value === 'otomatis';
        manual.classList.toggle('hidden', isAutomatic);
        automatic.classList.toggle('hidden', !isAutomatic);
        autoSale.classList.toggle('hidden', !isAutomatic);
        autoSaleInput.disabled = !isAutomatic;
        automatic.querySelectorAll('input').forEach((field) => { field.disabled = !isAutomatic; });
        form.querySelector('[data-sale-price]')?.toggleAttribute('disabled', isAutomatic);
        calculate();
    };
    methodFields.forEach((field) => field.addEventListener('change', toggleMethod));
    form.querySelectorAll('[data-cost-input], [data-production-quantity], [data-margin]').forEach((field) => field.addEventListener('input', calculate));
    form.querySelector('[data-use-recommended]')?.addEventListener('click', () => { autoSaleInput.value = Math.round(Number(form.dataset.recommended || 0) * 100) / 100; });
    form.querySelector('[data-add-material]')?.addEventListener('click', () => {
        const materials = form.querySelector('[data-materials]');
        const index = materials.querySelectorAll('[data-material-row]').length;
        const row = document.createElement('div');
        row.className = 'grid grid-cols-[minmax(0,1fr)_130px_34px] gap-2';
        row.dataset.materialRow = '';
        row.innerHTML = `<input name="bahan[${index}][nama]" placeholder="Nama bahan" class="rounded-xl border border-slate-200 px-3 py-2.5 text-xs outline-none focus:border-emerald-600"><input name="bahan[${index}][biaya]" type="number" min="0" step="0.01" placeholder="Biaya (Rp)" class="rounded-xl border border-slate-200 px-3 py-2.5 text-xs outline-none focus:border-emerald-600" data-cost-input><button type="button" class="rounded-xl border border-slate-200 text-slate-400 hover:border-rose-200 hover:text-rose-600" data-remove-material aria-label="Hapus bahan"><span aria-hidden="true">×</span></button>`;
        materials.appendChild(row);
        row.querySelector('[data-cost-input]').addEventListener('input', calculate);
        row.querySelector('[data-remove-material]').addEventListener('click', () => { row.remove(); calculate(); });
    });
    form.querySelector('[data-photo-input]')?.addEventListener('change', (event) => {
        const file = event.target.files?.[0];
        if (!file) return;
        const preview = form.querySelector('[data-photo-preview]');
        preview.innerHTML = `<img src="${URL.createObjectURL(file)}" alt="Preview foto produk" class="h-full w-full object-cover">`;
        form.querySelector('[data-photo-remove]').classList.remove('hidden');
    });
    form.querySelector('[data-photo-remove]')?.addEventListener('click', () => { form.querySelector('[data-photo-input]').value = ''; form.querySelector('[data-photo-preview]').innerHTML = '<span class="text-emerald-500">Pilih foto</span>'; form.querySelector('[data-photo-remove]').classList.add('hidden'); });
    toggleMethod();
})();
</script>
