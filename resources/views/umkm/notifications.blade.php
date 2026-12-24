@extends('layouts.umkm')

@section('title', 'Notifikasi — UMatch')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <header>
        <h1 class="text-2xl font-extrabold tracking-tight">Notifikasi</h1>
        <p class="mt-1 text-sm text-slate-500">Pembaruan aktivitas yang tercatat untuk akun UMKM ini.</p>
    </header>
    @if (session('status'))<div role="status" class="rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>@endif
    @include('umkm.partials.notifications-list', ['notifications' => $notifications, 'unreadCount' => $unreadCount])
</div>
@endsection

@push('scripts')
<script>
(() => {
    const endpoint = @json(route('umkm.notifications', ['partial' => 1]));
    const interval = 10000;
    let delay = interval;
    let timer = null;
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
            const response = await fetch(endpoint, { headers: { 'Accept': 'text/html' } });
            if (!response.ok) {
                throw new Error(`Pembaruan notifikasi gagal (${response.status}).`);
            }

            const documentFragment = new DOMParser().parseFromString(await response.text(), 'text/html');
            const updated = documentFragment.getElementById('umkm-notifications-list');
            const current = document.getElementById('umkm-notifications-list');
            if (!updated || !current) {
                throw new Error('Daftar notifikasi tidak ditemukan pada respons.');
            }
            if (updated.innerHTML !== current.innerHTML && !current.contains(document.activeElement)) {
                current.innerHTML = updated.innerHTML;
            }
            delay = interval;
        } catch (error) {
            console.error('Gagal memperbarui notifikasi UMKM.', error);
            delay = Math.min(delay * 2, 120000);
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
