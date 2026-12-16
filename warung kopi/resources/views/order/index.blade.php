@extends('layouts.app')

@section('title', 'Daftar pesanan · MR. COFFEE')
@section('page-class', 'page--list')

@section('content')
<div id="order-list-app" data-api-url="{{ route('orders.index') }}" class="space-y-5">
    <header class="page-head">
        <div>
            <h1>Daftar pesanan</h1>
            <p class="lead">Ubah status pesanan dari menunggu sampai selesai, atau batalkan pesanan yang tidak jadi. Daftar diperbarui tiap 15 detik.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('order.form') }}" class="btn btn-accent">Buat pesanan</a>
        </div>
    </header>

    <noscript><p role="alert" class="notice notice-error">Aktifkan JavaScript untuk memantau pesanan.</p></noscript>
    <div id="order-list-notice" role="status" aria-live="polite" class="hidden notice"></div>

    <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter status pesanan">
        @foreach (['' => 'Semua', 'menunggu' => 'Menunggu', 'diproses' => 'Diproses', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'] as $nilai => $label)
            <button type="button" data-filter="{{ $nilai }}" aria-pressed="{{ $nilai === '' ? 'true' : 'false' }}" class="filter-status filter-btn">{{ $label }}</button>
        @endforeach
    </div>

    <section aria-labelledby="list-title" class="sheet">
        <div class="sheet-head">
            <h2 id="list-title">Pesanan</h2>
            <p id="order-list-count" class="text-xs text-muted">Memuat data...</p>
        </div>
        <div id="order-list-loading" class="px-5 py-8 text-sm text-muted">Memuat pesanan...</div>
        <p id="order-list-empty" class="hidden px-5 py-10 text-center text-sm text-muted">Tidak ada pesanan pada filter ini. Pilih Semua untuk melihat seluruh pesanan.</p>
        <ul id="order-list" class="ledger" aria-label="Daftar pesanan"></ul>
    </section>
</div>
@endsection
