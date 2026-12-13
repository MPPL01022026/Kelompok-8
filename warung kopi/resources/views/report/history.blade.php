@extends('layouts.app')

@section('title', 'Riwayat transaksi · MR. COFFEE')

@section('content')
<div id="history-app" data-api-url="{{ route('reports.history') }}" class="space-y-8">
    <div>
        <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">Riwayat transaksi</h1>
        <p class="mt-2 max-w-2xl text-cocoa">Transaksi yang sudah lunas, terbaru di atas.</p>
    </div>
    <noscript><p role="alert" class="rounded-lg border border-red-300 bg-red-50 p-4 text-red-900">Aktifkan JavaScript untuk melihat riwayat.</p></noscript>
    <div id="history-notice" role="status" aria-live="polite" class="hidden rounded-lg border p-4 text-sm"></div>

    <div class="flex flex-wrap items-end gap-3">
        <div>
            <label for="history-dari" class="block text-sm font-semibold">Dari tanggal</label>
            <input id="history-dari" type="date" class="mt-1 min-h-11 rounded-lg border border-latte-300 bg-paper px-3 text-base focus:border-caramel-500 focus-visible:outline-2 focus-visible:outline-caramel-500">
        </div>
        <div>
            <label for="history-sampai" class="block text-sm font-semibold">Sampai tanggal</label>
            <input id="history-sampai" type="date" class="mt-1 min-h-11 rounded-lg border border-latte-300 bg-paper px-3 text-base focus:border-caramel-500 focus-visible:outline-2 focus-visible:outline-caramel-500">
        </div>
        <button id="history-filter" type="button" class="min-h-11 rounded-lg bg-espresso-800 px-4 text-sm font-semibold text-white transition hover:bg-espresso-700 focus-visible:outline-2 focus-visible:outline-caramel-500">Terapkan</button>
        <button id="history-reset" type="button" class="min-h-11 rounded-lg border border-latte-300 bg-paper px-4 text-sm font-semibold text-espresso-800 transition hover:bg-cream focus-visible:outline-2 focus-visible:outline-caramel-500">Semua tanggal</button>
    </div>

    <section aria-labelledby="history-title" class="overflow-hidden rounded-2xl border border-latte-200 bg-paper">
        <div class="border-b border-latte-200 px-5 py-5">
            <h2 id="history-title" class="text-xl font-bold text-espresso-800">Transaksi lunas</h2>
            <p id="history-count" class="mt-1 text-sm text-cocoa">Memuat data…</p>
        </div>
        <div id="history-loading" class="px-5 py-8 text-cocoa">Memuat riwayat…</div>
        <p id="history-empty" class="hidden px-5 py-10 text-center text-cocoa">Belum ada transaksi lunas pada rentang ini.</p>
        <ul id="history-list" class="divide-y divide-latte-200" aria-label="Daftar riwayat transaksi"></ul>
    </section>
</div>
@endsection
