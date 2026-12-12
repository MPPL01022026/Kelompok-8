@extends('layouts.app')

@section('title', 'Daftar pesanan · MR. COFFEE')

@section('content')
<div id="order-list-app" data-api-url="{{ route('orders.index') }}" class="space-y-8">
    <div>
        <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">Daftar pesanan</h1>
        <p class="mt-2 max-w-2xl text-cocoa">Geser statusnya dari menunggu sampai selesai, atau batalkan yang tidak jadi.</p>
    </div>
    <noscript><p role="alert" class="rounded-lg border border-red-300 bg-red-50 p-4 text-red-900">Aktifkan JavaScript untuk memantau pesanan.</p></noscript>
    <div id="order-list-notice" role="status" aria-live="polite" class="hidden rounded-lg border p-4 text-sm"></div>

    <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter status pesanan">
        @foreach (['' => 'Semua', 'menunggu' => 'Menunggu', 'diproses' => 'Diproses', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'] as $nilai => $label)
            <button type="button" data-filter="{{ $nilai }}"
                    class="filter-status min-h-11 rounded-full border px-4 text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-caramel-500 {{ $nilai === '' ? 'border-espresso-800 bg-espresso-800 text-white' : 'border-latte-300 bg-paper text-espresso-800 hover:bg-cream' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    <section aria-labelledby="list-title" class="overflow-hidden rounded-2xl border border-latte-200 bg-paper shadow-[0_2px_4px_rgba(75,46,36,0.04)]">
        <div class="border-b border-latte-200 px-5 py-5">
            <h2 id="list-title" class="text-xl font-bold text-espresso-800">Pesanan</h2>
            <p id="order-list-count" class="mt-1 text-sm text-cocoa">Memuat data…</p>
        </div>
        <div id="order-list-loading" class="px-5 py-8 text-cocoa">Memuat pesanan…</div>
        <p id="order-list-empty" class="hidden px-5 py-10 text-center text-cocoa">Tidak ada pesanan pada filter ini.</p>
        <ul id="order-list" class="divide-y divide-latte-200" aria-label="Daftar pesanan"></ul>
    </section>
</div>
@endsection
