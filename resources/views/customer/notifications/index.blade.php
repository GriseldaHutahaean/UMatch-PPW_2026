@extends('layouts.customer')

@section('page-title', 'Notifikasi | UMatch')

@section('customer-content')
<div><p class="text-xs font-bold uppercase tracking-[.16em] text-[#087d83]">Pembaruan akun</p><h1 class="mt-1 text-2xl font-extrabold tracking-tight">Notifikasi</h1><p class="mt-2 text-sm text-slate-500">{{ $unreadCount }} notifikasi belum dibaca.</p></div>
@if ($notifications->isEmpty())
    <div class="mt-5 rounded-2xl border border-dashed border-slate-200 bg-white px-5 py-14 text-center"><span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-teal-50 text-[#087d83]"><x-icon name="bell" size="22"/></span><h2 class="mt-3 font-bold">Belum ada notifikasi</h2><p class="mt-1 text-sm text-slate-500">Pembaruan terkait akun dan pesanan akan muncul di sini.</p></div>
@else
    <div class="mt-5 divide-y divide-slate-100 rounded-2xl border border-slate-100 bg-white px-4 shadow-sm sm:px-6">@foreach ($notifications as $notification)<article class="flex flex-wrap items-start justify-between gap-3 py-4"><div class="flex min-w-0 gap-3"><span class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full {{ $notification->status_baca ? 'bg-slate-200' : 'bg-[#f9b21b]' }}"></span><div><h2 class="text-sm font-bold">{{ $notification->judul }}</h2><p class="mt-1 text-sm leading-5 text-slate-500">{{ $notification->isi }}</p><time class="mt-2 block text-[11px] text-slate-400">{{ \Illuminate\Support\Carbon::parse($notification->waktu)->format('d M Y, H:i') }}</time></div></div>@if (!$notification->status_baca)<form action="{{ route('customer.notifications.read', $notification->notification_id) }}" method="POST">@csrf @method('PATCH')<button type="submit" class="rounded-lg px-3 py-2 text-xs font-bold text-[#087d83] hover:bg-teal-50">Tandai dibaca</button></form>@endif</article>@endforeach</div><div class="mt-6">{{ $notifications->links() }}</div>
@endif
@endsection
