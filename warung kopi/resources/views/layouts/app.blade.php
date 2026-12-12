<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>☕</text></svg>">
    <title>@yield('title', 'MR. COFFEE')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-cream font-sans text-ink antialiased">
<div class="flex min-h-screen flex-col lg:flex-row">
    {{-- Sidebar --}}
    <aside class="flex shrink-0 flex-col bg-espresso-900 text-amber-50 lg:sticky lg:top-0 lg:h-screen lg:w-64">
        <div class="flex items-center gap-3 px-5 py-5">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-caramel-100 text-xl" aria-hidden="true">☕</span>
            <span class="leading-tight">
                <strong class="block text-sm tracking-[0.12em]">MR. COFFEE</strong>
                <small class="mt-0.5 block text-[10px] tracking-[0.12em] text-amber-200/70">POS &amp; ORDER DESK</small>
            </span>
        </div>

        <div class="mx-5 mb-4 flex items-center gap-3 rounded-xl bg-white/5 px-4 py-3">
            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-caramel-600 text-sm font-bold text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
            <span class="min-w-0 leading-tight">
                <span class="block truncate text-sm font-semibold">{{ auth()->user()->name }}</span>
                <span class="block text-xs capitalize text-amber-200/70">{{ auth()->user()->role }} · akun aktif</span>
            </span>
        </div>

        <nav aria-label="Navigasi utama" class="flex gap-1 overflow-x-auto px-3 pb-4 lg:flex-1 lg:flex-col lg:overflow-visible lg:pb-0">
            @php
                $tautan = [
                    ['route' => 'dashboard', 'label' => 'Dashboard', 'ikon' => 'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z'],
                ];
                if (auth()->user()->role === 'kasir') {
                    $tautan[] = ['route' => 'order.form', 'label' => 'Buat pesanan', 'ikon' => 'M12 5v14M5 12h14'];
                    $tautan[] = ['route' => 'menu.manage', 'label' => 'Kelola menu', 'ikon' => 'M5 4h14v16H5zM9 8h6M9 12h6M9 16h4'];
                    $tautan[] = ['route' => 'payment.page', 'label' => 'Pembayaran', 'ikon' => 'M3 7h18v10H3zM3 10h18M7 15h4'];
                }
                $segera = ['Daftar pesanan', 'Riwayat', 'Laporan'];
            @endphp
            @foreach ($tautan as $item)
                <a href="{{ route($item['route']) }}"
                   @if (request()->routeIs($item['route'])) aria-current="page" @endif
                   class="flex shrink-0 items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-caramel-500 {{ request()->routeIs($item['route']) ? 'bg-espresso-700 text-white' : 'text-amber-100/80 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $item['ikon'] }}"/></svg>
                    {{ $item['label'] }}
                </a>
            @endforeach
            @foreach ($segera as $label)
                <span class="hidden shrink-0 items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-semibold text-amber-100/35 lg:flex" aria-disabled="true">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="8"/><path d="M12 8v4l2.5 2.5"/></svg>
                    {{ $label }}
                    <span class="ml-auto rounded-full bg-white/10 px-2 py-0.5 text-[10px] font-bold tracking-wide text-amber-100/60">SEGERA</span>
                </span>
            @endforeach
        </nav>

        <form method="POST" action="{{ route('logout') }}" class="px-5 pb-5 lg:pt-4">
            @csrf
            <button type="submit" class="flex min-h-11 w-full items-center justify-center gap-2 rounded-lg border border-white/15 px-4 text-sm font-semibold text-amber-50 transition hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-caramel-500">
                Keluar
                <span aria-hidden="true">↗</span>
            </button>
        </form>
    </aside>

    {{-- Konten --}}
    <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-8 sm:px-8 lg:py-10">
        @yield('content')
    </main>
</div>
@stack('scripts')
</body>
</html>
