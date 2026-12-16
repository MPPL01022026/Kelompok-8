@extends('layouts.app')

@section('title', 'Buat pesanan · MR. COFFEE')
@section('page-class', 'page--order')

@section('content')
<div id="order-app" data-create-url="{{ route('orders.create') }}" data-store-url="{{ route('orders.store') }}" class="space-y-5">
    <header class="page-head">
        <div>
            <h1>Buat pesanan</h1>
            <p class="lead">Klik gambar menu untuk menambah item ke Nota pesanan, atur jumlah, lalu simpan. Harga diambil dari daftar menu.</p>
        </div>
    </header>

    <noscript><p role="alert" class="notice notice-error">Aktifkan JavaScript untuk mencatat pesanan.</p></noscript>
    <div id="order-notice" role="status" aria-live="polite" class="hidden notice"></div>

    <section id="order-success" role="status" aria-live="polite" aria-labelledby="success-title" class="hidden notice notice-ok">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h2 id="success-title" class="text-[15px] font-semibold">Pesanan tersimpan</h2>
                <p id="success-detail" class="money mt-1 break-words text-sm"></p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('order.list') }}" class="btn btn-quiet btn-sm">Lihat daftar pesanan</a>
                <button id="success-dismiss" type="button" class="btn btn-solid btn-sm">Lanjut pesanan baru</button>
            </div>
        </div>
    </section>

    <form id="order-form" method="POST" action="{{ route('orders.store') }}" novalidate>
        @csrf
        <fieldset id="order-fields" disabled class="order-layout">
            <section aria-labelledby="picker-title" class="sheet">
                <div class="sheet-head">
                    <h2 id="picker-title">Pilih menu</h2>
                    <label for="menu-search" class="sr-only">Cari menu</label>
                    <input id="menu-search" type="search" placeholder="Cari menu" autocomplete="off" class="input !min-h-9 w-full max-w-[190px] !text-[13px]">
                </div>
                <div class="sheet-body">
                    <p id="order-loading" class="text-sm text-muted">Memuat menu dan meja...</p>
                    <p id="order-empty-menus" class="hidden rounded-md border border-line bg-paper-2 p-4 text-sm leading-6 text-muted">
                        Belum ada menu tersedia. Tambahkan menu di halaman Kelola menu.
                    </p>
                    <p id="menu-picker-empty" class="hidden py-4 text-center text-sm text-muted">Tidak ada menu yang cocok. Coba kata lain.</p>
                    <div id="menu-picker" class="menu-picker" role="group" aria-label="Pilih menu untuk pesanan"></div>
                </div>
            </section>

            <section aria-labelledby="nota-title" class="sheet order-panel lg:sticky lg:top-5">
                <div class="sheet-head">
                    <h2 id="nota-title">Nota pesanan</h2>
                    <span id="cart-count" class="text-xs text-muted">Belum ada item</span>
                </div>
                <div class="order-panel-body">
                    <div class="order-items-scroll">
                        <p id="error-items" class="mb-2 text-sm text-danger" aria-live="polite"></p>
                        <p id="cart-empty" class="rounded-md border border-dashed border-line px-4 py-5 text-center text-sm text-muted">
                            Klik menu untuk menambah item.
                        </p>
                        <ul id="order-items" class="cart-list" aria-label="Item pesanan"></ul>
                    </div>

                    <div class="order-panel-fields">
                        <div>
                            <label for="order-type" class="label">Jenis pesanan</label>
                            <select id="order-type" name="order_type" aria-describedby="error-order_type" class="input">
                                <option value="dine_in">Makan di tempat</option>
                                <option value="take_away">Bawa pulang</option>
                            </select>
                            <p id="error-order_type" class="mt-1 text-sm text-danger"></p>
                        </div>
                        <div id="table-field">
                            <label for="order-table" class="label">Nomor meja</label>
                            <select id="order-table" name="dining_table_id" aria-describedby="table-help error-dining_table_id" class="input">
                                <option value="" selected disabled>Pilih meja</option>
                            </select>
                            <p id="table-help" class="mt-1 text-xs leading-5 text-muted">Wajib dipilih untuk makan di tempat.</p>
                            <p id="error-dining_table_id" class="mt-1 text-sm text-danger"></p>
                        </div>
                        <div>
                            <label for="order-notes" class="label">Catatan <span class="font-normal text-muted">(opsional)</span></label>
                            <textarea id="order-notes" name="notes" rows="2" maxlength="255" aria-describedby="error-notes" class="input"></textarea>
                            <p id="error-notes" class="mt-1 text-sm text-danger"></p>
                        </div>
                        <div class="tear flex items-baseline justify-between gap-4 pt-3">
                            <span class="text-sm font-semibold">Total</span>
                            <strong id="order-total" class="money text-xl">Rp 0</strong>
                        </div>
                        <button id="order-submit" type="submit" class="btn btn-accent w-full">Simpan pesanan</button>
                    </div>
                </div>
            </section>
        </fieldset>
    </form>

    <div class="flex flex-wrap gap-2">
        <button id="order-retry-load" type="button" class="btn btn-quiet hidden">Muat ulang data</button>
    </div>

    <template id="order-item-template">
        <li class="cart-row">
            <div class="cart-thumb">
                <img class="cart-photo hidden" alt="">
                <span class="cart-initial" aria-hidden="true"></span>
            </div>
            <div class="cart-main">
                <span class="cart-name"></span>
                <span class="item-price text-xs text-muted"></span>
                <input type="hidden" class="item-menu">
            </div>
            <div class="qty-stepper">
                <button type="button" class="qty-down" aria-label="Kurangi jumlah">−</button>
                <input type="number" min="1" max="65535" step="1" inputmode="numeric" value="1" aria-label="Jumlah" class="item-quantity input money">
                <button type="button" class="qty-up" aria-label="Tambah jumlah">+</button>
            </div>
            <span class="item-subtotal money"></span>
            <button type="button" class="item-remove btn btn-quiet btn-sm !min-h-11 !px-0 text-danger" aria-label="Hapus item">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M9 7V5h6v2m-8 0 1 13h8l1-13"/></svg>
            </button>
            <p class="cart-errors">
                <span class="item-menu-error text-danger"></span>
                <span class="item-quantity-error text-danger"></span>
            </p>
        </li>
    </template>
</div>
@endsection
