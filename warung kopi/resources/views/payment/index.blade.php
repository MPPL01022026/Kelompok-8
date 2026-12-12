@extends('layouts.app')

@section('title', 'Pembayaran — MR. COFFEE')

@section('content')
<div id="payment-app" data-unpaid-url="{{ route('orders.unpaid') }}" class="space-y-8">
    <div>
        <p class="text-xs font-bold uppercase tracking-[0.16em] text-caramel-700">Operasional / Pembayaran</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">Pembayaran</h1>
        <p class="mt-2 max-w-2xl text-cocoa">Pilih pesanan yang belum dibayar, terima uang tunai, lalu cetak struknya.</p>
    </div>
    <noscript><p role="alert" class="rounded-lg border border-red-300 bg-red-50 p-4 text-red-900">Aktifkan JavaScript untuk memproses pembayaran.</p></noscript>
    <div id="payment-notice" role="status" aria-live="polite" class="hidden rounded-lg border p-4 text-sm"></div>

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_380px]">
        <section aria-labelledby="unpaid-title" class="min-w-0 rounded-2xl border border-latte-200 bg-paper shadow-[0_2px_4px_rgba(75,46,36,0.04)]">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-latte-200 px-5 py-5">
                <div>
                    <h2 id="unpaid-title" class="text-xl font-bold text-espresso-800">Pesanan belum dibayar</h2>
                    <p id="unpaid-count" class="mt-1 text-sm text-cocoa">Memuat data…</p>
                </div>
                <button id="unpaid-reload" type="button" class="min-h-11 rounded-lg border border-latte-300 bg-paper px-4 text-sm font-semibold text-espresso-800 transition hover:bg-cream focus-visible:outline-2 focus-visible:outline-caramel-500">Muat ulang</button>
            </div>
            <div id="unpaid-loading" class="px-5 py-8 text-cocoa">Memuat pesanan…</div>
            <p id="unpaid-empty" class="hidden px-5 py-10 text-center text-cocoa">Tidak ada pesanan yang menunggu pembayaran. Semua sudah lunas.</p>
            <ul id="unpaid-list" class="divide-y divide-latte-200" aria-label="Daftar pesanan belum dibayar"></ul>
        </section>

        <section aria-labelledby="pay-title" class="rounded-2xl border border-latte-200 bg-paper p-5 shadow-[0_2px_4px_rgba(75,46,36,0.04)]">
            <h2 id="pay-title" class="text-xl font-bold text-espresso-800">Detail pembayaran</h2>

            <p id="pay-placeholder" class="mt-4 rounded-xl bg-cream px-4 py-6 text-center text-sm text-cocoa">Pilih pesanan di sebelah kiri untuk melihat rinciannya di sini.</p>

            <div id="pay-detail" class="hidden">
                <div class="mt-4 flex items-start justify-between gap-3">
                    <div>
                        <p id="pay-order-number" class="font-bold"></p>
                        <p id="pay-order-meta" class="mt-0.5 text-sm text-cocoa"></p>
                    </div>
                    <span id="pay-order-status" class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold capitalize text-amber-800"></span>
                </div>

                <ul id="pay-items" class="mt-4 space-y-2 border-y border-dashed border-latte-300 py-4 text-sm"></ul>

                <div class="mt-4 space-y-1.5 text-sm">
                    <div class="flex justify-between"><span class="text-cocoa">Subtotal</span><span id="pay-subtotal"></span></div>
                    <div class="flex justify-between"><span class="text-cocoa">Pajak</span><span>Rp 0</span></div>
                    <div class="flex items-baseline justify-between border-t border-latte-200 pt-3">
                        <span class="font-bold">Total bayar</span>
                        <strong id="pay-total" class="text-2xl font-bold text-espresso-800"></strong>
                    </div>
                </div>

                <form id="pay-form" class="mt-5 space-y-4" novalidate>
                    <div>
                        <label for="pay-amount" class="block text-sm font-semibold">Uang diterima (Rp)</label>
                        <input id="pay-amount" name="amount_received" type="number" min="0" step="1" inputmode="numeric" required aria-describedby="error-amount_received"
                               class="mt-2 min-h-12 w-full rounded-lg border border-latte-300 bg-paper px-3 text-lg font-bold text-ink transition focus:border-caramel-500 focus-visible:outline-2 focus-visible:outline-caramel-500">
                        <p id="error-amount_received" class="mt-1 text-sm text-red-700"></p>
                    </div>
                    <div class="flex flex-wrap gap-2" role="group" aria-label="Nominal cepat">
                        <button type="button" data-quick="pas" class="min-h-11 rounded-lg border border-latte-300 bg-paper px-4 text-sm font-semibold text-espresso-800 transition hover:bg-cream focus-visible:outline-2 focus-visible:outline-caramel-500">Uang pas</button>
                        <button type="button" data-quick="20000" class="min-h-11 rounded-lg border border-latte-300 bg-paper px-4 text-sm font-semibold text-espresso-800 transition hover:bg-cream focus-visible:outline-2 focus-visible:outline-caramel-500">20rb</button>
                        <button type="button" data-quick="50000" class="min-h-11 rounded-lg border border-latte-300 bg-paper px-4 text-sm font-semibold text-espresso-800 transition hover:bg-cream focus-visible:outline-2 focus-visible:outline-caramel-500">50rb</button>
                        <button type="button" data-quick="100000" class="min-h-11 rounded-lg border border-latte-300 bg-paper px-4 text-sm font-semibold text-espresso-800 transition hover:bg-cream focus-visible:outline-2 focus-visible:outline-caramel-500">100rb</button>
                    </div>
                    <div class="flex items-baseline justify-between rounded-xl bg-cream px-4 py-3">
                        <span class="text-sm font-semibold text-cocoa">Kembalian</span>
                        <strong id="pay-change" class="text-lg font-bold text-espresso-800">Rp 0</strong>
                    </div>
                    <button id="pay-submit" type="submit" class="min-h-12 w-full rounded-lg bg-espresso-800 px-5 text-sm font-bold text-white transition hover:bg-espresso-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-caramel-500 disabled:cursor-not-allowed disabled:opacity-50">Proses pembayaran</button>
                    <p class="text-center text-xs text-cocoa">Pembayaran tunai. Total akhir ditentukan server.</p>
                </form>
            </div>

            <div id="receipt" class="hidden">
                <div class="mt-4 rounded-xl border border-emerald-300 bg-emerald-50 p-4 text-emerald-950">
                    <p class="font-bold">Pembayaran berhasil dicatat.</p>
                    <p id="receipt-summary" class="mt-1 text-sm"></p>
                </div>
                <div id="receipt-paper" class="mt-4 rounded-xl border border-latte-200 bg-white p-5 font-mono text-sm leading-6 text-ink"></div>
                <div class="mt-4 flex gap-3">
                    <button id="receipt-print" type="button" class="min-h-11 flex-1 rounded-lg bg-espresso-800 px-4 text-sm font-bold text-white transition hover:bg-espresso-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-caramel-500">Cetak struk</button>
                    <button id="receipt-next" type="button" class="min-h-11 flex-1 rounded-lg border border-latte-300 bg-paper px-4 text-sm font-semibold text-espresso-800 transition hover:bg-cream focus-visible:outline-2 focus-visible:outline-caramel-500">Pembayaran berikutnya</button>
                </div>
            </div>
        </section>
    </div>
</div>

<style>
    @media print {
        body * { visibility: hidden; }
        #receipt-paper, #receipt-paper * { visibility: visible; }
        #receipt-paper { position: absolute; inset: 0 auto auto 0; width: 80mm; border: 0; }
    }
</style>
@endsection
