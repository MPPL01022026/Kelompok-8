@extends('layouts.app')

@section('title', 'Buat pesanan — MR. COFFEE')

@section('content')
<div id="order-app" data-create-url="{{ route('orders.create') }}" data-store-url="{{ route('orders.store') }}" class="space-y-8">
    <div>
        <p class="text-xs font-bold uppercase tracking-[0.16em] text-caramel-700">Operasional / Pesanan</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">Buat pesanan</h1>
        <p class="mt-2 max-w-2xl text-cocoa">Catat pesanan pelanggan, pilih menu dan jumlah, lalu simpan.</p>
    </div>
    <noscript><p role="alert" class="rounded-lg border border-red-300 bg-red-50 p-4 text-red-900">Aktifkan JavaScript untuk mencatat pesanan.</p></noscript>
    <div id="order-notice" role="status" aria-live="polite" class="hidden rounded-lg border p-4 text-sm"></div>
    <section id="order-success" role="status" aria-live="polite" aria-labelledby="success-title" class="hidden rounded-2xl border border-emerald-300 bg-emerald-50 p-5 text-emerald-950">
        <h2 id="success-title" class="text-xl font-bold text-espresso-800">Pesanan berhasil dicatat</h2>
        <p id="success-detail" class="mt-2 break-words"></p>
    </section>
    <form id="order-form" method="POST" action="{{ route('orders.store') }}" novalidate>
        @csrf
        <fieldset id="order-fields" disabled class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
            <section aria-labelledby="items-title" class="min-w-0 rounded-2xl border border-latte-200 bg-paper shadow-[0_2px_4px_rgba(75,46,36,0.04)]">
                <div class="border-b border-latte-200 px-5 py-5"><h2 id="items-title" class="text-xl font-bold text-espresso-800">Item pesanan</h2><p class="mt-1 text-sm text-cocoa">Pilih menu dan tentukan jumlah setiap item.</p></div>
                <div class="space-y-4 p-5">
                    <p id="order-loading" class="text-cocoa">Memuat menu dan meja…</p>
                    <p id="order-empty-menus" class="hidden text-cocoa">Belum ada menu tersedia. Tambahkan menu terlebih dahulu di halaman Kelola menu.</p>
                    <p id="error-items" class="text-sm text-red-700" aria-live="polite"></p>
                    <div id="order-items" class="space-y-2"></div>
                    <button id="add-item" type="button" class="min-h-11 rounded-lg border border-latte-300 bg-paper px-4 text-sm font-semibold text-espresso-800 transition hover:bg-cream focus-visible:outline-2 focus-visible:outline-caramel-500 disabled:opacity-50">+ Tambah item</button>
                </div>
            </section>
            <section aria-labelledby="details-title" class="rounded-2xl border border-latte-200 bg-paper p-5 shadow-[0_2px_4px_rgba(75,46,36,0.04)]">
                <h2 id="details-title" class="text-xl font-bold text-espresso-800">Detail pesanan</h2>
                <div class="mt-5 space-y-4">
                    <div><label for="order-type" class="block text-sm font-semibold">Jenis pesanan</label><select id="order-type" name="order_type" aria-describedby="error-order_type" class="mt-2 min-h-11 w-full rounded-lg border border-latte-300 bg-paper px-3 text-base text-ink transition focus:border-caramel-500 focus-visible:outline-2 focus-visible:outline-caramel-500"><option value="dine_in">Makan di tempat</option><option value="take_away">Bawa pulang</option></select><p id="error-order_type" class="mt-1 text-sm text-red-700"></p></div>
                    <div id="table-field"><label for="order-table" class="block text-sm font-semibold">Nomor meja</label><select id="order-table" name="dining_table_id" aria-describedby="error-dining_table_id table-help" class="mt-2 min-h-11 w-full rounded-lg border border-latte-300 bg-paper px-3 text-base text-ink transition focus:border-caramel-500 focus-visible:outline-2 focus-visible:outline-caramel-500"><option value="" selected disabled>Pilih meja</option></select><p id="table-help" class="mt-1 text-sm text-cocoa">Wajib dipilih untuk makan di tempat.</p><p id="error-dining_table_id" class="mt-1 text-sm text-red-700"></p></div>
                    <div><label for="order-notes" class="block text-sm font-semibold">Catatan <span class="font-normal text-cocoa">(opsional)</span></label><textarea id="order-notes" name="notes" rows="3" maxlength="255" aria-describedby="error-notes" class="mt-2 w-full rounded-lg border border-latte-300 bg-paper px-3 py-2 text-base text-ink transition focus:border-caramel-500 focus-visible:outline-2 focus-visible:outline-caramel-500"></textarea><p id="error-notes" class="mt-1 text-sm text-red-700"></p></div>
                    <div class="border-t border-latte-200 pt-4"><div class="flex items-baseline justify-between gap-4"><span class="font-semibold">Perkiraan total</span><strong id="order-total" class="text-lg">Rp 0</strong></div><p class="mt-2 text-sm text-cocoa">Harga dan total akhir ditentukan server saat pesanan disimpan.</p></div>
                    <button id="order-submit" type="submit" class="min-h-12 w-full rounded-lg bg-espresso-800 px-5 text-sm font-bold text-white transition hover:bg-espresso-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-caramel-500 disabled:cursor-not-allowed disabled:opacity-50">Simpan pesanan</button>
                </div>
            </section>
        </fieldset>
    </form>
    <button id="order-retry-load" type="button" class="hidden min-h-11 rounded-lg border border-latte-300 bg-paper px-4 text-sm font-semibold text-espresso-800 transition hover:bg-cream focus-visible:outline-2 focus-visible:outline-caramel-500">Muat ulang data</button>
    <button id="order-new" type="button" class="hidden min-h-11 rounded-lg border border-latte-300 bg-paper px-4 text-sm font-semibold text-espresso-800 transition hover:bg-cream focus-visible:outline-2 focus-visible:outline-caramel-500">Buat pesanan baru</button>
    <template id="order-item-template">
        <div class="order-item rounded-xl border border-latte-200 bg-cream/60 px-3 py-2.5">
            <div class="flex flex-wrap items-end gap-2">
                <span class="item-heading pb-2.5 text-xs font-bold text-cocoa"></span>
                <div class="min-w-40 flex-1">
                    <label class="menu-label sr-only">Menu</label>
                    <select class="item-menu min-h-10 w-full rounded-lg border border-latte-300 bg-paper px-2.5 text-sm text-ink transition focus:border-caramel-500 focus-visible:outline-2 focus-visible:outline-caramel-500"><option value="">Pilih menu</option></select>
                </div>
                <div class="w-20">
                    <label class="quantity-label sr-only">Jumlah</label>
                    <input type="number" min="1" max="65535" step="1" inputmode="numeric" value="1" aria-label="Jumlah" class="item-quantity min-h-10 w-full rounded-lg border border-latte-300 bg-paper px-2.5 text-sm text-ink transition focus:border-caramel-500 focus-visible:outline-2 focus-visible:outline-caramel-500">
                </div>
                <span class="item-subtotal w-24 pb-2 text-right text-sm font-bold text-espresso-800">—</span>
                <button type="button" class="item-remove grid h-10 w-10 shrink-0 place-items-center rounded-lg text-red-700 transition hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-red-400" aria-label="Hapus item">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M9 7V5h6v2m-8 0 1 13h8l1-13"/></svg>
                </button>
            </div>
            <div class="mt-1 flex flex-wrap gap-x-4 text-xs text-cocoa">
                <span class="item-price">Harga satuan: —</span>
                <span class="item-menu-error text-red-700"></span>
                <span class="item-quantity-error text-red-700"></span>
            </div>
        </div>
    </template>
</div>
@endsection
