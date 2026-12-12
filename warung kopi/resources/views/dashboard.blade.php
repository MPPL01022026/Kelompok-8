@extends('layouts.app')

@section('title', 'Dashboard — MR. COFFEE')

@section('content')
@php
    $rupiah = fn ($nilai) => 'Rp '.number_format((float) $nilai, 0, ',', '.');
    $badgeStatus = [
        'menunggu' => 'bg-amber-100 text-amber-800',
        'diproses' => 'bg-sky-100 text-sky-800',
        'selesai' => 'bg-emerald-100 text-emerald-800',
        'dibatalkan' => 'bg-red-100 text-red-800',
    ];
    $statistik = [
        ['label' => 'Pesanan hari ini', 'nilai' => $pesananHariIni, 'keterangan' => 'Total pesanan tercatat hari ini'],
        ['label' => 'Pesanan aktif', 'nilai' => $pesananAktif, 'keterangan' => 'Menunggu atau sedang diproses'],
        ['label' => 'Pendapatan hari ini', 'nilai' => $rupiah($pendapatanHariIni), 'keterangan' => 'Dari pembayaran yang sudah lunas'],
        ['label' => 'Menu tersedia', 'nilai' => $menuTersedia, 'keterangan' => 'Siap dipesan pelanggan'],
    ];
@endphp

<div class="space-y-8">
    <div>
        <p class="text-xs font-bold uppercase tracking-[0.16em] text-caramel-700">Dashboard</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">Selamat datang, {{ auth()->user()->name }}.</h1>
        <p class="mt-2 text-cocoa">Ringkasan operasional warung kopi hari ini, {{ now()->locale('id')->translatedFormat('l, d F Y') }}.</p>
    </div>

    <section aria-label="Ringkasan hari ini" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($statistik as $stat)
            <div class="rounded-2xl border border-latte-200 bg-paper p-5 shadow-[0_2px_4px_rgba(75,46,36,0.04)]">
                <p class="text-xs font-bold uppercase tracking-[0.12em] text-cocoa">{{ $stat['label'] }}</p>
                <p class="mt-2 text-3xl font-bold tracking-tight text-espresso-800">{{ $stat['nilai'] }}</p>
                <p class="mt-1 text-sm text-cocoa">{{ $stat['keterangan'] }}</p>
            </div>
        @endforeach
    </section>

    @if (auth()->user()->role === 'kasir')
        <section aria-label="Aksi cepat" class="grid gap-4 sm:grid-cols-2">
            <a href="{{ route('order.form') }}" class="group rounded-2xl bg-espresso-800 p-6 text-white shadow-[0_8px_16px_-2px_rgba(75,46,36,0.25)] transition hover:bg-espresso-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-caramel-500">
                <span class="text-xs font-bold uppercase tracking-[0.12em] text-caramel-100/80">Operasional</span>
                <span class="mt-2 flex items-center justify-between text-xl font-bold">Buat pesanan <span aria-hidden="true" class="transition group-hover:translate-x-1">→</span></span>
                <span class="mt-1 block text-sm text-amber-100/80">Catat pesanan pelanggan, pilih menu dan meja, lalu simpan.</span>
            </a>
            <a href="{{ route('menu.manage') }}" class="group rounded-2xl border border-latte-200 bg-paper p-6 shadow-[0_2px_4px_rgba(75,46,36,0.04)] transition hover:border-caramel-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-caramel-500">
                <span class="text-xs font-bold uppercase tracking-[0.12em] text-caramel-700">Operasional</span>
                <span class="mt-2 flex items-center justify-between text-xl font-bold text-espresso-800">Kelola menu <span aria-hidden="true" class="transition group-hover:translate-x-1">→</span></span>
                <span class="mt-1 block text-sm text-cocoa">Atur nama, kategori, dan harga menu yang tersedia untuk kasir.</span>
            </a>
        </section>
    @endif

    <section aria-labelledby="pesanan-terbaru" class="overflow-hidden rounded-2xl border border-latte-200 bg-paper shadow-[0_2px_4px_rgba(75,46,36,0.04)]">
        <div class="border-b border-latte-200 px-5 py-5">
            <h2 id="pesanan-terbaru" class="text-xl font-bold text-espresso-800">Pesanan terbaru</h2>
            <p class="mt-1 text-sm text-cocoa">Enam pesanan terakhir yang tercatat di sistem.</p>
        </div>
        @if ($pesananTerbaru->isEmpty())
            <p class="px-5 py-10 text-center text-cocoa">Belum ada pesanan tercatat. Pesanan pertama akan muncul di sini.</p>
        @else
            <ul class="divide-y divide-latte-200">
                @foreach ($pesananTerbaru as $pesanan)
                    <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-4">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-caramel-100 text-center leading-none">
                            <span>
                                <span class="block text-[9px] font-bold uppercase tracking-wider text-caramel-700">Meja</span>
                                <span class="block text-sm font-bold text-espresso-800">{{ $pesanan->diningTable?->number ?? '—' }}</span>
                            </span>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-semibold">{{ $pesanan->order_number }}</span>
                            <span class="mt-0.5 block text-sm text-cocoa">
                                {{ $pesanan->items_count }} item · {{ $pesanan->order_type === 'take_away' ? 'Bawa pulang' : 'Makan di tempat' }} · {{ $pesanan->ordered_at?->format('d M Y, H:i') }}
                            </span>
                        </span>
                        <span class="rounded-full px-2.5 py-1 text-xs font-bold capitalize {{ $badgeStatus[$pesanan->status] ?? 'bg-stone-100 text-stone-700' }}">{{ $pesanan->status }}</span>
                        <span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $pesanan->payment_status === 'lunas' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                            {{ $pesanan->payment_status === 'lunas' ? 'Lunas' : 'Belum dibayar' }}
                        </span>
                        <span class="w-28 text-right font-bold text-espresso-800">{{ $rupiah($pesanan->total_amount) }}</span>
                        @if (auth()->user()->role === 'kasir' && $pesanan->payment_status !== 'lunas' && $pesanan->status !== 'dibatalkan')
                            <a href="{{ route('payment.page', ['order' => $pesanan->id]) }}" class="rounded-lg bg-espresso-800 px-4 py-2 text-sm font-bold text-white transition hover:bg-espresso-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-caramel-500">Bayar</a>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
@endsection
