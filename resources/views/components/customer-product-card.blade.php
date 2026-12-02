@props(['product', 'favoriteIds' => collect()])

<article class="group overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
    <div class="relative aspect-[4/3] overflow-hidden bg-gradient-to-br from-teal-50 via-sky-50 to-amber-50">
        @if ($product->foto)
            <img src="{{ asset('storage/'.$product->foto) }}" alt="{{ $product->nama_produk }}" class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.03]">
        @else
            <div class="flex h-full items-center justify-center text-[#087d83]/35"><x-icon name="package" size="42"/></div>
        @endif
        <form action="{{ route('customer.favorites.toggle', $product) }}" method="POST" class="absolute right-3 top-3">@csrf
            <button type="submit" aria-label="{{ $favoriteIds->contains($product->product_id) ? 'Hapus dari favorit' : 'Simpan ke favorit' }}" class="flex h-9 w-9 items-center justify-center rounded-full bg-white/95 shadow-sm {{ $favoriteIds->contains($product->product_id) ? 'text-rose-500' : 'text-slate-500' }}"><x-icon name="heart" size="17"/></button>
        </form>
    </div>
    <div class="p-4">
        <p class="truncate text-[11px] font-semibold text-[#087d83]">{{ $product->umkmProfile?->nama_usaha ?? 'UMKM' }} <span class="px-1 text-slate-300">·</span> {{ $product->category?->nama_kategori ?? 'Produk' }}</p>
        <a href="{{ route('customer.products.show', $product) }}" class="mt-1.5 block min-h-10 text-sm font-bold leading-5 text-slate-800 hover:text-[#087d83]">{{ $product->nama_produk }}</a>
        @if ($product->umkmProfile)<a href="{{ route('customer.stores.show', $product->umkmProfile) }}" class="mt-1 block text-[11px] font-semibold text-emerald-700 hover:underline">Lihat profil toko</a>@endif
        <p class="mt-2 text-base font-extrabold text-[#087d83]">Rp {{ number_format((float) $product->harga, 0, ',', '.') }}</p>
        <p class="mt-1 text-[11px] text-slate-500">Stok tersedia: {{ number_format($product->jumlah_stok, 0, ',', '.') }} {{ $product->satuan ?? 'unit' }}</p>
        <div class="mt-3 grid grid-cols-2 gap-2">
            <a href="{{ route('customer.products.show', $product) }}" class="flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-xs font-bold text-slate-600 transition hover:border-teal-200 hover:text-[#087d83]">Detail</a>
            <form action="{{ route('customer.cart.store', $product) }}" method="POST">@csrf<input type="hidden" name="jumlah" value="1"><button type="submit" class="w-full rounded-xl bg-[#087d83] px-3 py-2.5 text-xs font-bold text-white transition hover:bg-[#06696f]">Tambah</button></form>
        </div>
    </div>
</article>
