@extends('layouts.app')

@section('title', 'Kelola menu · MR. COFFEE')
@section('page-class', 'page--menu')

@section('content')
@php($bolehKelola = auth()->user()->role === 'admin')
<div id="menu-app" data-api-url="{{ route('menus.index') }}" data-can-manage="{{ $bolehKelola ? '1' : '0' }}" class="space-y-5">
    <header class="page-head">
        <div>
            <h1>Kelola menu</h1>
            @if ($bolehKelola)
                <p class="lead">Tambah menu baru, ubah harga dan gambar, atau tandai menu yang habis. Menu habis tidak muncul saat mencatat pesanan.</p>
            @else
                <p class="lead">Tandai menu yang habis supaya tidak muncul saat mencatat pesanan. Tandai tersedia lagi setelah stoknya datang.</p>
            @endif
        </div>
        @if ($bolehKelola)
            <div class="page-actions">
                <button id="menu-open" type="button" class="btn btn-accent" @disabled($categories->isEmpty())>Tambah menu baru</button>
            </div>
        @endif
    </header>

    <noscript><p role="alert" class="notice notice-error">Aktifkan JavaScript untuk mengelola menu.</p></noscript>
    <div id="menu-notice" role="status" aria-live="polite" class="hidden notice"></div>

    <section aria-labelledby="list-title" class="sheet">
        <div class="sheet-head">
            <h2 id="list-title">Daftar menu</h2>
            <p id="menu-count" class="text-xs text-muted">Memuat data...</p>
        </div>
        <div id="menu-loading" class="px-5 py-8 text-sm text-muted">Memuat menu...</div>
        <p id="menu-empty" class="hidden px-5 py-10 text-center text-sm text-muted">
            @if ($bolehKelola)
                Belum ada menu. Tambahkan menu pertama lewat tombol Tambah menu baru.
            @else
                Belum ada menu. Minta admin pemilik menambahkan menu.
            @endif
        </p>
        <div id="menu-grid" class="menu-grid" role="list" aria-label="Daftar menu"></div>
    </section>

    @unless ($bolehKelola)
        <p class="text-xs leading-5 text-muted">Menambah, mengubah, dan menghapus menu hanya bisa dilakukan admin pemilik. Kasir cukup menandai menu habis atau tersedia lagi.</p>
    @endunless
</div>

@if ($bolehKelola)
<dialog id="menu-modal" class="modal" aria-labelledby="form-title">
    <form id="menu-form" class="modal-card" novalidate enctype="multipart/form-data">
        <div class="modal-head">
            <h2 id="form-title">Tambah menu</h2>
            <button id="menu-close" type="button" class="modal-close" aria-label="Tutup formulir">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>

        <div class="modal-body space-y-4">
            @if ($categories->isEmpty())
                <p role="alert" class="notice notice-error">Belum ada kategori. Minta pengelola menambahkan kategori terlebih dahulu.</p>
            @endif
            <div>
                <label for="menu-name" class="label">Nama menu</label>
                <input id="menu-name" name="name" type="text" maxlength="100" required aria-describedby="error-name" class="input">
                <p id="error-name" class="mt-1 text-sm text-danger"></p>
            </div>
            <div>
                <label for="menu-category" class="label">Kategori</label>
                <select id="menu-category" name="category_id" required aria-describedby="error-category_id" class="input">
                    <option value="">Pilih kategori</option>
                    @foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach
                </select>
                <p id="error-category_id" class="mt-1 text-sm text-danger"></p>
            </div>
            <div>
                <label for="menu-price" class="label">Harga (Rp)</label>
                <input id="menu-price" name="price" type="number" min="0.01" max="9999999999.99" step="0.01" inputmode="decimal" required aria-describedby="error-price" class="input money">
                <p id="error-price" class="mt-1 text-sm text-danger"></p>
            </div>
            <div class="image-field">
                <div class="image-preview">
                    <img id="menu-preview" alt="Pratinjau gambar menu" class="hidden">
                    <div id="menu-preview-empty" class="image-empty">Belum ada gambar</div>
                </div>
                <div class="min-w-0 flex-1">
                    <label for="menu-image" class="label">Gambar menu <span class="font-normal text-muted">(opsional)</span></label>
                    <input id="menu-image" name="image" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="image-help error-image" class="input file-input">
                    <p id="image-help" class="mt-1 text-xs leading-5 text-muted">JPG, PNG, atau WebP, maksimal 2 MB.</p>
                    <p id="error-image" class="mt-1 text-sm text-danger"></p>
                </div>
            </div>
        </div>

        <div class="modal-foot">
            <button id="menu-cancel" type="button" class="btn btn-quiet">Batal</button>
            <button id="menu-save" type="submit" @disabled($categories->isEmpty()) class="btn btn-accent">Simpan menu</button>
        </div>
    </form>
</dialog>
@endif
@endsection
