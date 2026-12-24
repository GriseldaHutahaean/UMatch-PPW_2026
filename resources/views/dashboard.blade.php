@extends('layouts.umkm')

@section('title', 'Dashboard '.$dashboard['profile']->nama_usaha.' — UMatch')

@section('content')
<div class="fixed inset-0 z-50 {{ $errors->any() ? 'flex' : 'hidden' }} items-center justify-center bg-slate-950/40 p-4 backdrop-blur-sm" data-product-modal>
    <div class="max-h-[92vh] w-full max-w-4xl overflow-y-auto rounded-3xl border border-emerald-100 bg-white p-5 shadow-2xl sm:p-7" role="dialog" aria-modal="true" aria-labelledby="product-modal-title">
        <div class="mb-5 flex items-start justify-between gap-4">
            <div><p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">Katalog UMKM</p><h2 id="product-modal-title" class="mt-1 text-xl font-extrabold text-slate-900">Tambah Produk</h2><p class="mt-1 text-sm text-slate-500">Simpan produk langsung ke katalog dan stok usaha.</p></div>
            <button type="button" data-product-modal-close class="rounded-xl p-2 text-slate-400 hover:bg-slate-50 hover:text-slate-700" aria-label="Tutup"><x-icon name="x" size="19" /></button>
        </div>
        @include('components.umkm-product-form')
    </div>
</div>
<div class="mx-auto max-w-7xl space-y-6">
    <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm text-slate-500">Selamat datang, {{ $dashboard['profile']->user?->nama ?? 'Pemilik usaha' }}</p>
            <h1 class="mt-1 text-2xl font-extrabold tracking-tight">Dashboard {{ $dashboard['profile']->nama_usaha }}</h1>
            <p class="mt-1 text-sm text-slate-400">{{ now('Asia/Jakarta')->format('d M Y') }} · {{ $dashboard['profile']->kategori_usaha }}</p>
        </div>
        <button type="button" data-product-modal-open class="inline-flex w-fit items-center gap-2 rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-800">
            <x-icon name="plus" size="17" /> Tambah Produk
        </button>
    </header>

    <p class="sr-only" role="status" aria-live="polite" data-dashboard-refresh-status></p>
    @include('umkm.partials.dashboard-metrics', ['dashboard' => $dashboard])
</div>
@endsection

@push('scripts')
<script>
const productModal = document.querySelector('[data-product-modal]');
document.querySelector('[data-product-modal-open]')?.addEventListener('click', () => {
    productModal?.classList.remove('hidden');
    productModal?.classList.add('flex');
});
document.querySelectorAll('[data-product-modal-close]').forEach((button) => button.addEventListener('click', () => {
    productModal?.classList.add('hidden');
    productModal?.classList.remove('flex');
}));
productModal?.addEventListener('click', (event) => {
    if (event.target === productModal) {
        productModal.classList.add('hidden');
        productModal.classList.remove('flex');
    }
});

(() => {
    const endpoint = @json(route('umkm.dashboard.metrics'));
    const interval = 15000;
    const maximumBackoff = 120000;
    let timer = null;
    let delay = interval;
    let inFlight = false;

    const schedule = (nextDelay) => {
        window.clearTimeout(timer);
        if (!document.hidden) {
            timer = window.setTimeout(refresh, nextDelay);
        }
    };

    const refresh = async () => {
        if (document.hidden || inFlight) {
            return;
        }

        inFlight = true;
        try {
            const response = await fetch(endpoint, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'text/html',
                },
            });
            if (!response.ok) {
                throw new Error(`Pembaruan dashboard gagal (${response.status}).`);
            }

            const parsed = new DOMParser().parseFromString(await response.text(), 'text/html');
            const updated = parsed.getElementById('umkm-dashboard-metrics');
            const current = document.getElementById('umkm-dashboard-metrics');
            if (!updated || !current) {
                throw new Error('Ringkasan dashboard tidak ditemukan pada respons.');
            }
            if (updated.innerHTML !== current.innerHTML) {
                current.replaceWith(updated);
            }

            document.querySelector('[data-dashboard-refresh-status]').textContent = '';
            delay = interval;
        } catch (error) {
            console.error('Gagal memperbarui dashboard UMKM.', error);
            document.querySelector('[data-dashboard-refresh-status]').textContent = 'Pembaruan tertunda; data akan dicoba kembali.';
            delay = Math.min(delay * 2, maximumBackoff);
        } finally {
            inFlight = false;
            schedule(delay);
        }
    };

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            window.clearTimeout(timer);
        } else {
            delay = interval;
            refresh();
        }
    });

    schedule(interval);
})();
</script>
@endpush
