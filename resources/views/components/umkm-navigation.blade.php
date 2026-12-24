<nav class="space-y-1.5 p-4" aria-label="Navigasi utama">
    @php($items = [['Dashboard','layout-grid','umkm.dashboard'],['Produk','package','umkm.products'],['Pesanan','clipboard','umkm.orders'],['Pesan','message-circle','chat.index'],['Chat Pesanan','mail','umkm.order-chats.index'],['Stok','bar-chart','umkm.stock'],['Keuangan','trending-up','umkm.finance'],['Investor','users','umkm.investors'],['Laporan','file-text','umkm.reports'],['Notifikasi','bell','umkm.notifications'],['Toko','store','umkm.store']])
    @foreach ($items as [$label, $icon, $route])
        <a href="{{ route($route) }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ request()->routeIs($route) ? 'bg-emerald-700 text-white shadow-sm' : 'text-slate-700 hover:bg-emerald-50 hover:text-emerald-800' }}"><x-icon name="{{ $icon }}" size="18" />{{ $label }}</a>
    @endforeach
</nav>
