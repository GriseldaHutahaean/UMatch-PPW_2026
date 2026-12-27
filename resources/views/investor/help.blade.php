@extends('layouts.investor')

@section('title', 'Pusat Bantuan — UMatch')

@section('content')
<div class="mx-auto max-w-7xl space-y-7">
    <section>
        <h1 class="text-2xl font-bold tracking-tight text-gray-900">Pusat Bantuan</h1>
        <p class="mt-0.5 text-sm text-gray-400">Pertanyaan yang sering diajukan (FAQ) dan kontak resmi UMatch</p>
    </section>

    @include('investor.partials.help-content')
</div>
@endsection
