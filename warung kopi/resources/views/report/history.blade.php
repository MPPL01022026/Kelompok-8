@extends('layouts.app')

@section('title', 'Riwayat transaksi · MR. COFFEE')
@section('page-class', 'page--list')

@section('content')
<div id="history-app" data-api-url="{{ route('reports.history') }}" class="space-y-5">
    <header class="page-head">
        <div>
            <h1>Riwayat transaksi</h1>
            <p class="lead">Transaksi yang sudah lunas, terbaru di atas. Saring per tanggal bila perlu.</p>
        </div>
    </header>

    <noscript><p role="alert" class="notice notice-error">Aktifkan JavaScript untuk melihat riwayat.</p></noscript>
    <div id="history-notice" role="status" aria-live="polite" class="hidden notice"></div>

    <section aria-label="Saring riwayat" class="sheet sheet-body">
        <div class="grid gap-3 sm:flex sm:flex-wrap sm:items-end">
            <div class="sm:w-44">
                <label for="history-dari" class="label">Dari tanggal</label>
                <input id="history-dari" type="date" class="input">
            </div>
            <div class="sm:w-44">
                <label for="history-sampai" class="label">Sampai tanggal</label>
                <input id="history-sampai" type="date" class="input">
            </div>
            <div class="flex gap-2 sm:gap-3">
                <button id="history-filter" type="button" class="btn btn-solid flex-1 sm:flex-none">Terapkan</button>
                <button id="history-reset" type="button" class="btn btn-quiet flex-1 sm:flex-none">Semua tanggal</button>
            </div>
        </div>
    </section>

    <section aria-labelledby="history-title" class="sheet">
        <div class="sheet-head">
            <h2 id="history-title">Transaksi lunas</h2>
            <p id="history-count" class="text-xs text-muted">Memuat data...</p>
        </div>
        <div id="history-loading" class="px-5 py-8 text-sm text-muted">Memuat riwayat...</div>
        <p id="history-empty" class="hidden px-5 py-10 text-center text-sm text-muted">Belum ada transaksi lunas pada rentang ini. Lebarkan rentang tanggal atau tekan Semua tanggal.</p>
        <ul id="history-list" class="ledger" aria-label="Daftar riwayat transaksi"></ul>
    </section>
</div>
@endsection
