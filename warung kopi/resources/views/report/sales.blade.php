@extends('layouts.app')

@section('title', 'Laporan penjualan · MR. COFFEE')

@section('content')
<div id="sales-app" data-api-url="{{ route('reports.sales') }}" class="space-y-8">
    <div>
        <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">Laporan penjualan</h1>
        <p class="mt-2 max-w-2xl text-cocoa">Ringkasan penjualan per tanggal.</p>
    </div>
    <noscript><p role="alert" class="rounded-lg border border-red-300 bg-red-50 p-4 text-red-900">Aktifkan JavaScript untuk melihat laporan.</p></noscript>
    <div id="sales-notice" role="status" aria-live="polite" class="hidden rounded-lg border p-4 text-sm"></div>

    <div class="flex flex-wrap items-end gap-3">
        <div>
            <label for="sales-tanggal" class="block text-sm font-semibold">Tanggal</label>
            <input id="sales-tanggal" type="date" class="mt-1 min-h-11 rounded-lg border border-latte-300 bg-paper px-3 text-base focus:border-caramel-500 focus-visible:outline-2 focus-visible:outline-caramel-500">
        </div>
        <button id="sales-filter" type="button" class="min-h-11 rounded-lg bg-espresso-800 px-4 text-sm font-semibold text-white transition hover:bg-espresso-700 focus-visible:outline-2 focus-visible:outline-caramel-500">Lihat laporan</button>
    </div>

    <div id="sales-loading" class="text-cocoa">Memuat laporan…</div>

    <section aria-label="Ringkasan penjualan" class="grid gap-4 sm:grid-cols-2">
        <div class="rounded-xl bg-espresso-800 p-5 text-white">
            <p class="text-sm font-medium text-amber-100/80">Pendapatan</p>
            <p id="sales-pendapatan" class="mt-2 text-3xl font-bold tracking-tight">Rp 0</p>
            <p id="sales-tanggal-label" class="mt-1 text-sm text-amber-100/70"></p>
        </div>
        <div class="rounded-xl border border-latte-200 bg-paper p-5">
            <p class="text-sm font-medium text-cocoa">Transaksi lunas</p>
            <p id="sales-transaksi" class="mt-2 text-3xl font-bold tracking-tight text-espresso-800">0</p>
            <p class="mt-1 text-sm text-cocoa">Jumlah pembayaran pada tanggal ini</p>
        </div>
    </section>

    <section aria-labelledby="sales-terlaris-title" class="overflow-hidden rounded-2xl border border-latte-200 bg-paper">
        <div class="border-b border-latte-200 px-5 py-5">
            <h2 id="sales-terlaris-title" class="text-xl font-bold text-espresso-800">Menu terlaris</h2>
        </div>
        <p id="sales-terlaris-empty" class="hidden px-5 py-10 text-center text-cocoa">Belum ada penjualan pada tanggal ini.</p>
        <ol id="sales-terlaris" class="divide-y divide-latte-200" aria-label="Menu terlaris"></ol>
    </section>
</div>
@endsection
