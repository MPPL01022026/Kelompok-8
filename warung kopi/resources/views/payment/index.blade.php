@extends('layouts.app')

@section('title', 'Pembayaran · MR. COFFEE')

@section('content')
<div id="payment-app" data-unpaid-url="{{ route('orders.unpaid') }}" class="space-y-5">
    <header class="page-head">
        <div>
            <h1>Pembayaran</h1>
            <p class="lead">Pilih pesanan yang belum lunas, masukkan uang yang diterima. Kembalian dihitung otomatis.</p>
        </div>
    </header>

    <noscript><p role="alert" class="notice notice-error">Aktifkan JavaScript untuk memproses pembayaran.</p></noscript>
    <div id="payment-notice" role="status" aria-live="polite" class="hidden notice"></div>

    <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_360px]">
        <section aria-labelledby="unpaid-title" class="sheet">
            <div class="sheet-head">
                <h2 id="unpaid-title">Pesanan belum dibayar</h2>
                <p id="unpaid-count" class="text-xs text-muted">Memuat data...</p>
            </div>
            <div id="unpaid-loading" class="px-5 py-8 text-sm text-muted">Memuat pesanan...</div>
            <p id="unpaid-empty" class="hidden px-5 py-10 text-center text-sm text-muted">Tidak ada pesanan yang menunggu pembayaran. Semua pesanan sudah lunas.</p>
            <ul id="unpaid-list" class="ledger" aria-label="Daftar pesanan belum dibayar"></ul>
        </section>

        <section aria-labelledby="pay-title" class="sheet lg:sticky lg:top-5">
            <div class="sheet-head">
                <h2 id="pay-title">Detail pembayaran</h2>
                <span class="text-xs text-muted">Tunai</span>
            </div>

            <div class="sheet-body">
                <p id="pay-placeholder" class="py-10 text-center text-sm leading-6 text-muted">Belum ada pesanan dipilih. Pilih satu pesanan di daftar.</p>

                <div id="pay-detail" class="hidden">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p id="pay-order-number" class="money break-words text-sm font-semibold"></p>
                            <p id="pay-order-meta" class="mt-1 text-xs text-muted"></p>
                        </div>
                        <span id="pay-order-status" class="tag tag-wait"></span>
                    </div>

                    <ul id="pay-items" class="mt-4 space-y-2 border-y border-line-soft py-3 text-sm"></ul>

                    <div class="mt-3 space-y-2 text-sm">
                        <div class="flex justify-between"><span class="text-muted">Subtotal</span><span id="pay-subtotal" class="money"></span></div>
                        <div class="flex justify-between"><span class="text-muted">Pajak</span><span class="money">Rp 0</span></div>
                        <div class="tear flex items-baseline justify-between pt-3">
                            <span class="font-semibold">Total bayar</span>
                            <strong id="pay-total" class="money text-xl"></strong>
                        </div>
                    </div>

                    <form id="pay-form" class="mt-5 space-y-3" novalidate>
                        <div>
                            <label for="pay-amount" class="label">Uang diterima (Rp)</label>
                            <input id="pay-amount" name="amount_received" type="number" min="0" step="1" inputmode="numeric" required aria-describedby="error-amount_received" class="input money text-lg">
                            <p id="error-amount_received" class="mt-1 text-sm text-danger"></p>
                        </div>
                        <div class="grid grid-cols-4 gap-2" role="group" aria-label="Nominal cepat">
                            <button type="button" data-quick="pas" class="btn btn-quiet btn-sm px-1 text-xs">Uang pas</button>
                            <button type="button" data-quick="20000" class="btn btn-quiet btn-sm px-1 text-xs">20rb</button>
                            <button type="button" data-quick="50000" class="btn btn-quiet btn-sm px-1 text-xs">50rb</button>
                            <button type="button" data-quick="100000" class="btn btn-quiet btn-sm px-1 text-xs">100rb</button>
                        </div>
                        <div class="flex items-baseline justify-between rounded-md border border-line bg-paper-2 px-4 py-3">
                            <span class="text-sm font-semibold">Kembalian</span>
                            <strong id="pay-change" class="money text-lg">Rp 0</strong>
                        </div>
                        <button id="pay-submit" type="submit" class="btn btn-accent w-full">Proses pembayaran</button>
                        <p class="text-center text-xs leading-5 text-muted">Pembayaran tunai. Total akhir ditentukan server.</p>
                    </form>
                </div>

                <div id="receipt" class="hidden">
                    <div class="notice notice-ok">
                        <p class="font-semibold">Pembayaran tercatat</p>
                        <p id="receipt-summary" class="mt-1 text-sm"></p>
                    </div>
                    <div class="receipt-wrap">
                        <div id="receipt-paper" class="receipt" aria-label="Pratinjau struk"></div>
                    </div>
                    <div class="mt-3 grid gap-2 sm:grid-cols-2">
                        <button id="receipt-print" type="button" class="btn btn-solid">Cetak struk</button>
                        <button id="receipt-next" type="button" class="btn btn-quiet">Pembayaran berikutnya</button>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>

@endsection
