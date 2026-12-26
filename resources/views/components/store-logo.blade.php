@props(['store'])
<span {{ $attributes->class('relative inline-grid shrink-0 place-items-center overflow-hidden rounded-full bg-emerald-700 font-bold text-white') }}>
    {{ mb_strtoupper(mb_substr($store->nama_usaha,0,1)) }}
    @if ($logo = ($store->store_settings['logo'] ?? null))
        <img class="absolute inset-0 size-full object-cover" src="{{ Storage::disk(config('filesystems.store_media'))->url($logo) }}" alt="" onerror="this.hidden=true">
    @endif
</span>