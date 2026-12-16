<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><rect width=%22100%22 height=%22100%22 rx=%2214%22 fill=%22%23202624%22/><rect x=%2228%22 y=%2230%22 width=%2244%22 height=%2240%22 rx=%226%22 fill=%22%23D9A441%22/></svg>">
    <title>@yield('title', 'MR. COFFEE')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-paper-2 text-ink">
@php
    $peran = auth()->user()->role;
    $isAdmin = $peran === 'admin';
    $labelPeran = $isAdmin ? 'Admin pemilik' : 'Kasir';

    // Tiap tautan harus punya halaman nyata dan label kerja, bukan nomor urut.
    // Tautan hanya tampil bila peran ini memang boleh membukanya.
    $bolehOperasional = in_array($peran, ['kasir', 'admin'], true);
    $grupNavigasi = [
        'Harian' => array_values(array_filter([
            ['route' => 'dashboard', 'label' => 'Dashboard'],
            $bolehOperasional ? ['route' => 'order.form', 'label' => 'Buat pesanan'] : null,
            $bolehOperasional ? ['route' => 'order.list', 'label' => 'Daftar pesanan'] : null,
            $bolehOperasional ? ['route' => 'payment.page', 'label' => 'Pembayaran'] : null,
        ])),
        'Catatan' => $bolehOperasional
            ? [['route' => 'report.history', 'label' => 'Riwayat transaksi']]
            : [],
        'Kelola' => array_values(array_filter([
            $bolehOperasional ? ['route' => 'menu.manage', 'label' => 'Kelola menu'] : null,
            $isAdmin ? ['route' => 'report.sales', 'label' => 'Laporan penjualan'] : null,
        ])),
    ];
@endphp
<div class="shell">
    <aside class="rail">
        <a href="{{ route('dashboard') }}" class="rail-brand" aria-label="MR. COFFEE, ke dashboard">
            <span class="brand-mark" aria-hidden="true">MC</span>
            <span class="min-w-0">
                <strong class="brand-name">MR. COFFEE</strong>
                <small class="brand-sub">Kasir warung</small>
            </span>
        </a>

        <nav class="rail-nav" aria-label="Navigasi utama">
            @foreach ($grupNavigasi as $namaGrup => $tautan)
                @continue (count($tautan) === 0)
                <p class="rail-label">{{ $namaGrup }}</p>
                @foreach ($tautan as $item)
                    <a href="{{ route($item['route']) }}"
                       @if (request()->routeIs($item['route'])) aria-current="page" @endif
                       class="navlink">{{ $item['label'] }}</a>
                @endforeach
            @endforeach
        </nav>

        <div class="rail-foot">
            <span class="min-w-0">
                <span class="account-name">{{ auth()->user()->name }}</span>
                <span class="account-role">{{ $labelPeran }}</span>
            </span>
            <form id="logout-form" method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-quiet btn-sm w-full">Keluar</button>
            </form>
        </div>
    </aside>

    <div class="work">
        <main class="page @yield('page-class')">
            @yield('content')
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>
