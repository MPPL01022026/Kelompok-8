@extends('layouts.app')

@section('title', 'Laporan penjualan · MR. COFFEE')
@section('page-class', 'page--report')

@section('content')
<div id="sales-app" data-api-url="{{ route('reports.sales') }}" data-export-url="{{ route('reports.sales.export') }}" class="space-y-5">
    <header class="page-head">
        <div>
            <h1>Laporan penjualan</h1>
            <p class="lead">Pendapatan, jumlah transaksi lunas, dan menu terlaris pada satu tanggal.</p>
        </div>
    </header>

    <noscript><p role="alert" class="notice notice-error">Aktifkan JavaScript untuk melihat laporan.</p></noscript>
    <div id="sales-notice" role="status" aria-live="polite" class="hidden notice"></div>

    <section aria-label="Pilih tanggal laporan" class="sheet sheet-body">
        <div class="flex flex-wrap items-end gap-3">
            <div class="min-w-44">
                <label for="sales-tanggal" class="label">Tanggal</label>
                <input id="sales-tanggal" type="date" class="input">
            </div>
            <button id="sales-filter" type="button" class="btn btn-solid">Lihat laporan</button>
            <a id="sales-export" class="btn btn-quiet" href="{{ route('reports.sales.export') }}">Ekspor CSV</a>
        </div>
        <p class="mt-2 text-xs leading-5 text-muted">Ekspor CSV memakai tanggal yang sedang dipilih di atas.</p>
    </section>

    <div id="sales-loading" class="text-sm text-muted">Memuat laporan...</div>

    <div class="grid gap-4 sm:grid-cols-2">
        <section aria-label="Pendapatan" class="sheet sheet-body">
            <h2 class="text-[13px] font-semibold text-muted">Pendapatan</h2>
            <p id="sales-pendapatan" class="money mt-1 break-words text-[30px] font-semibold leading-tight">Rp 0</p>
            <p id="sales-tanggal-label" class="mt-1 text-xs text-muted"></p>
        </section>
        <section aria-label="Transaksi lunas" class="sheet sheet-body">
            <h2 class="text-[13px] font-semibold text-muted">Transaksi lunas</h2>
            <p id="sales-transaksi" class="money mt-1 text-[30px] font-semibold leading-tight">0</p>
            <p class="mt-1 text-xs text-muted">Jumlah pembayaran pada tanggal ini.</p>
        </section>
    </div>

    <section aria-labelledby="sales-terlaris-title" class="sheet">
        <div class="sheet-head">
            <h2 id="sales-terlaris-title">Menu terlaris</h2>
            <span class="text-xs text-muted">Lima teratas</span>
        </div>
        <p id="sales-terlaris-empty" class="hidden px-5 py-10 text-center text-sm text-muted">Belum ada penjualan pada tanggal ini. Pilih tanggal lain lalu tekan Lihat laporan.</p>
        <ol id="sales-terlaris" class="ledger" aria-label="Menu terlaris"></ol>
    </section>
</div>
@endsection
