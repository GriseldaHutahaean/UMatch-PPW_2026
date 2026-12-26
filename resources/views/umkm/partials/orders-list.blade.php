<div id="umkm-orders-list">
    @if ($orders->isEmpty())
        <section class="rounded-2xl border border-slate-100 bg-white p-8 text-center text-sm text-slate-500 shadow-sm">
            Belum ada pesanan masuk.
        </section>
    @else
        <section class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm">
            <div class="divide-y divide-slate-100">
                @foreach ($orders as $order)
                    @php
                        $statusLabel = $statuses[$order->status_pesanan] ?? ucfirst(str_replace('_', ' ', $order->status_pesanan));
                        $statusClass = match ($order->status_pesanan) {
                            'selesai' => 'bg-emerald-50 text-emerald-600',
                            'dibatalkan' => 'bg-red-50 text-red-500',
                            default => 'bg-orange-50 text-orange-600',
                        };
                    @endphp
                    <article class="flex flex-col gap-4 px-4 py-4 sm:flex-row sm:items-start">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-orange-200 to-emerald-700 text-xl">🍲</span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-bold">Pesanan #{{ $order->getKey() }}</p>
                            <p class="mt-1 text-[11px] text-slate-500">
                                {{ $order->customerProfile?->user?->nama ?? 'Customer' }}
                                @if ($order->customerProfile?->user?->email)
                                    • {{ $order->customerProfile->user->email }}
                                @endif
                                @if ($order->customerProfile?->user?->no_hp)
                                    • {{ $order->customerProfile->user->no_hp }}
                                @endif
                            </p>
                            <p class="mt-1 text-[11px] text-slate-400">
                                {{ \Illuminate\Support\Carbon::parse($order->tanggal_pesanan)->format('d M Y, H:i') }}
                            </p>
                            <div class="mt-3 space-y-2">
                                @forelse ($order->items as $item)
                                    <div class="flex flex-wrap justify-between gap-x-4 text-xs">
                                        <span class="font-semibold text-slate-700">
                                            {{ $item->product?->nama_produk ?? 'Produk tidak tersedia' }} × {{ $item->jumlah }}
                                        </span>
                                        <span class="text-slate-500">
                                            Rp {{ number_format($item->jumlah * (float) $item->harga_saat_pesan, 0, ',', '.') }}
                                        </span>
                                    </div>
                                @empty
                                    <p class="text-xs text-slate-400">Tidak ada detail produk untuk UMKM ini.</p>
                                @endforelse
                            </div>
                        </div>
                        <div class="flex flex-col items-start gap-3 sm:items-end">
                            <strong class="text-sm">Rp {{ number_format((float) $order->total, 0, ',', '.') }}</strong>
                            <span class="w-fit rounded-full px-3 py-1.5 text-[10px] font-bold {{ $statusClass }}">
                                {{ $statusLabel }}
                            </span>
                            @if ($order->payment)
                                <x-payment-badge :status="$order->payment->status_bayar" />
                            @endif
                            @php
                                $nextStatuses = collect($statuses)->filter(fn ($label,$status) => $order->canTransitionTo($status) && !($status === 'dibatalkan' && $order->payment?->gateway_order_id && $order->payment?->status_bayar === 'berhasil'));
                            @endphp
                            @if ($nextStatuses->isNotEmpty())
                            <form method="POST" action="{{ route('umkm.orders.status', $order) }}" class="flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <label for="order-status-{{ $order->getKey() }}" class="sr-only">Status pesanan #{{ $order->getKey() }}</label>
                                <select id="order-status-{{ $order->getKey() }}" name="status_pesanan" class="max-w-36 rounded-lg border border-slate-200 px-2 py-2 text-xs">
                                    @if (! array_key_exists($order->status_pesanan, $statuses))
                                        <option value="{{ $order->status_pesanan }}" selected>{{ $statusLabel }}</option>
                                    @endif
                                    @foreach ($nextStatuses as $status => $label)
                                        <option value="{{ $status }}" @selected($order->status_pesanan === $status)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-bold text-slate-600 hover:border-orange-300">
                                    Perbarui
                                </button>
                            </form>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
        <div class="mt-6">{{ $orders->links() }}</div>
    @endif
</div>
