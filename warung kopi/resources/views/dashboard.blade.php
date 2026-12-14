@extends('layouts.app')

@section('title', 'Dashboard · MR. COFFEE')

@section('content')
@php
    $rupiah = fn ($nilai) => 'Rp '.number_format((float) $nilai, 0, ',', '.');
    $labelStatus = [
        'menunggu' => 'Menunggu',
        'diproses' => 'Diproses',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];
    $kelasStatus = [
        'menunggu' => 'tag tag-wait',
        'diproses' => 'tag tag-plain',
        'selesai' => 'tag tag-ok',
        'dibatalkan' => 'tag tag-danger',
    ];
@endphp

<div class="space-y-5">
    <header class="page-head">
        <div>
            <h1>Dashboard</h1>
            <p class="lead">Halo, {{ auth()->user()->name }}. Ini keadaan warung pada {{ now()->locale('id')->translatedFormat('l, d F Y') }}.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('order.form') }}" class="btn btn-accent">Buat pesanan</a>
            <a href="{{ route('payment.page') }}" class="btn btn-quiet">Terima pembayaran</a>
        </div>
    </header>

    <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <div class="sheet sheet-body">
            <p class="text-[13px] text-muted">Pendapatan hari ini</p>
            <p class="money mt-1 break-words text-[21px] font-semibold leading-tight sm:text-[26px]">{{ $rupiah($pendapatanHariIni) }}</p>
            <p class="mt-1 text-xs text-muted">Pembayaran tunai yang lunas.</p>
        </div>
        <div class="sheet sheet-body">
            <p class="text-[13px] text-muted">Pesanan hari ini</p>
            <p class="money mt-1 text-[21px] font-semibold leading-tight sm:text-[26px]">{{ $pesananHariIni }}</p>
            <p class="mt-1 text-xs text-muted">Pesanan yang dicatat hari ini.</p>
        </div>
        <div class="sheet sheet-body">
            <p class="text-[13px] text-muted">Pesanan aktif</p>
            <p class="money mt-1 text-[21px] font-semibold leading-tight sm:text-[26px]">{{ $pesananAktif }}</p>
            <p class="mt-1 text-xs text-muted">Menunggu atau sedang diproses.</p>
        </div>
        <div class="sheet sheet-body">
            <p class="text-[13px] text-muted">Menu tersedia</p>
            <p class="money mt-1 text-[21px] font-semibold leading-tight sm:text-[26px]">{{ $menuTersedia }}</p>
            <p class="mt-1 text-xs text-muted">Siap dipesan sekarang.</p>
        </div>
    </div>

    <section aria-labelledby="pesanan-terbaru" class="sheet">
        <div class="sheet-head">
            <h2 id="pesanan-terbaru">Pesanan terbaru</h2>
            <a href="{{ route('order.list') }}" class="text-[13px] font-semibold underline underline-offset-4">Lihat semua pesanan</a>
        </div>
        @if ($pesananTerbaru->isEmpty())
            <div class="px-5 py-12 text-center">
                <p class="text-[15px] font-semibold">Belum ada pesanan tercatat</p>
                <p class="mx-auto mt-1 max-w-sm text-sm leading-6 text-muted">Pesanan yang disimpan kasir akan muncul di sini.</p>
                <a href="{{ route('order.form') }}" class="btn btn-solid mt-4">Buat pesanan pertama</a>
            </div>
        @else
            <ul class="ledger" aria-label="Pesanan terbaru">
                @foreach ($pesananTerbaru as $pesanan)
                    <li class="ledger-row flex items-start gap-3 px-4 py-3.5 sm:px-5">
                        <span class="table-chip">
                            <span>Meja</span>
                            <strong>{{ $pesanan->diningTable?->number ?? '-' }}</strong>
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-baseline justify-between gap-3">
                                <a href="{{ route('order.list', ['order' => $pesanan->id]) }}" class="stretched money min-w-0 truncate text-sm font-semibold">{{ $pesanan->order_number }}</a>
                                <span class="money shrink-0 text-sm font-semibold">{{ $rupiah($pesanan->total_amount) }}</span>
                            </div>
                            <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1">
                                <span class="{{ $kelasStatus[$pesanan->status] ?? 'tag tag-plain' }}">{{ $labelStatus[$pesanan->status] ?? $pesanan->status }}</span>
                                @unless ($pesanan->status === 'dibatalkan')
                                    <span class="{{ $pesanan->payment_status === 'lunas' ? 'tag tag-ok' : 'tag tag-wait' }}">
                                        {{ $pesanan->payment_status === 'lunas' ? 'Lunas' : 'Belum dibayar' }}
                                    </span>
                                @endunless
                                <span class="text-xs text-muted">
                                    {{ $pesanan->items_count }} item, {{ $pesanan->order_type === 'take_away' ? 'bawa pulang' : 'makan di tempat' }}, {{ $pesanan->ordered_at?->format('H:i') }}
                                </span>
                            </div>
                            @if ($pesanan->payment_status !== 'lunas' && $pesanan->status !== 'dibatalkan')
                                <a href="{{ route('payment.page', ['order' => $pesanan->id]) }}" class="btn btn-quiet btn-sm mt-2">Bayar</a>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
@endsection
