@extends('layouts.app')

@section('title', 'Dashboard · MR. COFFEE')
@section('page-class', 'page--dashboard')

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

    $arah = $perbandingan['arah'];
    $kemarin = (float) $perbandingan['kemarin'];
    $selisih = (float) $perbandingan['selisih'];
    $persenTeks = rtrim(rtrim(number_format($perbandingan['persen'], 1, ',', '.'), '0'), ',');
    $selisihTeks = ($selisih > 0 ? '+' : ($selisih < 0 ? '-' : '')).$rupiah(abs($selisih));
    $adaTren = collect($trenPenjualan)->contains(fn ($titik) => $titik['nilai'] > 0);
    $nilaiTertinggiTren = (float) collect($trenPenjualan)->max('nilai');

    // Badge perbandingan jujur: persen hanya bila kemarin ada penjualan.
    if ($selisih > 0 && $kemarin <= 0) {
        $kelasArah = 'trend-up';
        $badgeTeks = 'Baru ada penjualan';
        $badgePanah = '';
        $deskripsiArah = 'baru ada penjualan';
    } elseif ($arah === 'naik') {
        $kelasArah = 'trend-up';
        $badgeTeks = 'Naik '.$persenTeks.'%';
        $badgePanah = '▲';
        $deskripsiArah = 'naik '.$persenTeks.' persen';
    } elseif ($arah === 'turun') {
        $kelasArah = 'trend-down';
        $badgeTeks = 'Turun '.$persenTeks.'%';
        $badgePanah = '▼';
        $deskripsiArah = 'turun '.$persenTeks.' persen';
    } else {
        $kelasArah = 'trend-flat';
        $badgeTeks = 'Tetap '.$persenTeks.'%';
        $badgePanah = '●';
        $deskripsiArah = 'tetap';
    }

    $jumlahTitik = max(count($trenPenjualan), 1);
    $maksTren = (float) $skalaTren['maks'];
    $langkahTren = (float) $skalaTren['langkah'];
    $jumlahSumbu = ($langkahTren > 0 && $maksTren > 0) ? (int) round($maksTren / $langkahTren) : 0;
    $desimalSumbu = $langkahTren >= 1 ? 0 : (int) ceil(-log10($langkahTren));
    $formatSumbu = fn ($nilai) => 'Rp '.number_format((float) $nilai, $desimalSumbu, ',', '.');
    $angkaRingkas = function ($nilai) use ($desimalSumbu) {
        $nilai = (float) $nilai;
        if ($nilai >= 1000000) {
            return rtrim(rtrim(number_format($nilai / 1000000, 1, ',', '.'), '0'), ',').'jt';
        }
        if ($nilai >= 1000) {
            return rtrim(rtrim(number_format($nilai / 1000, 1, ',', '.'), '0'), ',').'rb';
        }

        return number_format($nilai, $desimalSumbu, ',', '.');
    };
    $persenTinggi = fn ($nilai) => $maksTren > 0 ? number_format(((float) $nilai / $maksTren) * 100, 4, '.', '') : '0';

    $posisiHari = [];
    foreach ($trenPenjualan as $i => $titik) {
        $posisiHari[$i] = (float) $persenTinggi($titik['nilai']);
    }
    $jumlahHariTren = count($trenPenjualan);
    $slotTren = 100 / max($jumlahHariTren, 1);
    // Tinggi kurva (dalam persen tinggi plot) pada posisi x tertentu.
    // Kurva memakai smoothstep antar titik, jadi tepat melewati tiap nilai harian.
    $kurvaTren = function (float $x) use ($posisiHari, $jumlahHariTren, $slotTren) {
        $p = $x / $slotTren - 0.5;
        if ($p <= 0) {
            return $posisiHari[0];
        }
        if ($p >= $jumlahHariTren - 1) {
            return $posisiHari[$jumlahHariTren - 1];
        }
        $i = (int) floor($p);
        $t = $p - $i;
        $halus = $t * $t * (3 - 2 * $t);

        return $posisiHari[$i] + ($posisiHari[$i + 1] - $posisiHari[$i]) * $halus;
    };
    // Kembalikan tinggi kurva maksimum bila garis tren melintasi rentang label.
    $rentangDitabrakTren = function (float $kiri, float $kanan, int $indeks) use ($posisiHari, $kurvaTren) {
        $kurvaMaks = max($kurvaTren($kiri), $posisiHari[$indeks], $kurvaTren($kanan));
        foreach ([176, 150] as $tinggi) {
            $bawahLabel = ($posisiHari[$indeks] / 100) * $tinggi + 6;
            if (($kurvaMaks / 100) * $tinggi > $bawahLabel - 3) {
                return $kurvaMaks;
            }
        }

        return null;
    };
    $garisTrenTampil = $adaTren && $maksTren > 0;
    $koordinatTren = [];
    foreach ($posisiHari as $i => $posisi) {
        $koordinatTren[] = [
            'x' => (($i + 0.5) / max($jumlahHariTren, 1)) * 100,
            'y' => 100 - $posisi,
        ];
    }
    $pathTren = '';
    if ($garisTrenTampil && count($koordinatTren) > 0) {
        $fmt = fn ($angka) => number_format($angka, 3, '.', '');
        $pathTren = 'M '.$fmt($koordinatTren[0]['x']).' '.$fmt($koordinatTren[0]['y']);
        for ($i = 1; $i < count($koordinatTren); $i++) {
            $xSebelum = $koordinatTren[$i - 1]['x'];
            $ySebelum = $koordinatTren[$i - 1]['y'];
            $xKini = $koordinatTren[$i]['x'];
            $yKini = $koordinatTren[$i]['y'];
            $xTengah = ($xSebelum + $xKini) / 2;
            $pathTren .= ' C '.$fmt($xTengah).' '.$fmt($ySebelum)
                .', '.$fmt($xTengah).' '.$fmt($yKini)
                .', '.$fmt($xKini).' '.$fmt($yKini);
        }
    }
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
        <div class="sheet sheet-body sheet-accent-top">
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

    <section aria-labelledby="tren-title" class="sheet">
        <div class="sheet-head">
            <h2 id="tren-title">Tren pendapatan</h2>
            <span class="text-xs text-muted">7 hari terakhir · pesanan lunas</span>
        </div>
        <div class="sheet-body space-y-3">
            <div class="trend-summary">
                <div>
                    <p class="text-xs text-muted">Hari ini</p>
                    <p class="money mt-0.5 text-[16px] font-semibold leading-tight">{{ $rupiah($perbandingan['hari_ini']) }}</p>
                </div>
                <div>
                    <p class="text-xs text-muted">Kemarin</p>
                    <p class="money mt-0.5 text-[16px] font-semibold leading-tight">{{ $rupiah($perbandingan['kemarin']) }}</p>
                </div>
                <div>
                    <p class="text-xs text-muted">Selisih</p>
                    <p class="money mt-0.5 text-[16px] font-semibold leading-tight {{ $selisih > 0 ? 'text-ok' : ($selisih < 0 ? 'text-danger' : 'text-ink') }}">{{ $selisihTeks }}</p>
                </div>
                <div class="trend-change {{ $kelasArah }}">
                    @if ($badgePanah !== '')
                        <span class="trend-arrow" aria-hidden="true">{{ $badgePanah }}</span>
                    @endif
                    <span>{{ $badgeTeks }}</span>
                </div>
            </div>

            @if (! $adaTren)
                <div class="trend-empty">
                    <p class="text-sm font-semibold">Belum ada penjualan lunas</p>
                    <p class="mt-1 text-sm leading-6 text-muted">Grafik tren akan tampil setelah ada pembayaran lunas dalam 7 hari terakhir.</p>
                </div>
            @else
                <div class="trend-chart-wrap">
                    <div class="trend-chart" role="img" aria-label="Tren pendapatan harian 7 hari terakhir. Hari ini {{ $rupiah($perbandingan['hari_ini']) }}, kemarin {{ $rupiah($perbandingan['kemarin']) }}, {{ $deskripsiArah }}." style="--cols: {{ $jumlahTitik }}">
                        <div class="trend-axis" aria-hidden="true">
                            @for ($i = 0; $i <= $jumlahSumbu; $i++)
                                @php
                                    $nilaiSumbu = $i * $langkahTren;
                                    $posisiSumbu = $maksTren > 0 ? ($nilaiSumbu / $maksTren) * 100 : 0;
                                @endphp
                                <span class="trend-tick" style="bottom: {{ number_format($posisiSumbu, 4, '.', '') }}%">
                                    <span class="trend-full">{{ $formatSumbu($nilaiSumbu) }}</span>
                                    <span class="trend-short">{{ $angkaRingkas($nilaiSumbu) }}</span>
                                </span>
                            @endfor
                        </div>
                        <div class="trend-main">
                            <div class="trend-plot">
                                @for ($i = 0; $i <= $jumlahSumbu; $i++)
                                    @php
                                        $nilaiSumbu = $i * $langkahTren;
                                        $posisiSumbu = $maksTren > 0 ? ($nilaiSumbu / $maksTren) * 100 : 0;
                                    @endphp
                                    <span class="trend-grid{{ $i === 0 ? ' is-base' : '' }}" style="bottom: {{ number_format($posisiSumbu, 4, '.', '') }}%" aria-hidden="true"></span>
                                @endfor
                                <div class="trend-bars">
                                    @foreach ($trenPenjualan as $indeks => $titik)
                                        @php
                                            $tertinggi = ! $titik['hari_ini'] && $nilaiTertinggiTren > 0 && $titik['nilai'] >= $nilaiTertinggiTren;
                                            $kelasBatang = $titik['hari_ini'] ? 'is-today' : ($tertinggi ? 'is-top' : 'is-plain');
                                            $posisiBatang = $persenTinggi($titik['nilai']);
                                            $posisiLabel = 'calc('.$posisiBatang.'% + 6px)';
                                            $kelasNilai = $kelasBatang;
                                            if ($garisTrenTampil && $titik['nilai'] > 0) {
                                                $tengahHari = ($indeks + 0.5) * $slotTren;
                                                $setengahLabel = 0.36 * $slotTren;
                                                $tabrak = $rentangDitabrakTren($tengahHari - $setengahLabel, $tengahHari + $setengahLabel, $indeks);
                                                if ($tabrak !== null) {
                                                    $kiriBebas = $rentangDitabrakTren($tengahHari - 2 * $setengahLabel, $tengahHari, $indeks) === null;
                                                    $kananBebas = $rentangDitabrakTren($tengahHari, $tengahHari + 2 * $setengahLabel, $indeks) === null;
                                                    if ($kiriBebas) {
                                                        $kelasNilai .= ' is-left';
                                                    } elseif ($kananBebas) {
                                                        $kelasNilai .= ' is-right';
                                                    } else {
                                                        $posisiLabel = 'calc('.number_format($tabrak, 4, '.', '').'% + 5px)';
                                                        $kelasNilai .= ' is-above';
                                                    }
                                                }
                                            }
                                        @endphp
                                        <div class="trend-slot" title="{{ $titik['label'] }}: {{ $rupiah($titik['nilai']) }}">
                                            @if ($titik['nilai'] > 0)
                                                <span class="trend-value {{ $kelasNilai }}" style="bottom: {{ $posisiLabel }}">
                                                    <span class="trend-full">{{ $rupiah($titik['nilai']) }}</span>
                                                    <span class="trend-short">{{ $angkaRingkas($titik['nilai']) }}</span>
                                                </span>
                                                <span class="trend-bar {{ $kelasBatang }}" style="height: {{ $posisiBatang }}%"></span>
                                            @else
                                                <span class="trend-zero{{ $titik['hari_ini'] ? ' is-today' : '' }}" aria-hidden="true"></span>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                                @if ($garisTrenTampil)
                                    <svg class="trend-line-svg" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true" focusable="false">
                                        <path class="trend-line-path" d="{{ $pathTren }}" vector-effect="non-scaling-stroke" />
                                    </svg>
                                    <div class="trend-line-dots" aria-hidden="true">
                                        @foreach ($trenPenjualan as $indeks => $titik)
                                            <span class="trend-line-slot">
                                                <span class="trend-line-dot{{ $titik['hari_ini'] ? ' is-today' : '' }}" style="bottom: {{ $persenTinggi($titik['nilai']) }}%"></span>
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                            <div class="trend-labels" aria-hidden="true">
                                @foreach ($trenPenjualan as $titik)
                                    @php
                                        $pecahLabel = explode(' ', $titik['label'], 2);
                                    @endphp
                                    <div class="trend-day{{ $titik['hari_ini'] ? ' is-today' : '' }}">
                                        <span class="trend-date">
                                            <span>{{ $pecahLabel[0] }}</span>
                                            <span>{{ $pecahLabel[1] ?? '' }}</span>
                                        </span>
                                        @if ($titik['hari_ini'])
                                            <span class="trend-today-tag">Hari ini</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <div class="trend-legend">
                        <span class="trend-legend-item">
                            <span class="trend-legend-bar" aria-hidden="true"></span>
                            Pendapatan harian
                        </span>
                        @if ($garisTrenTampil)
                            <span class="trend-legend-item">
                                <span class="trend-legend-line" aria-hidden="true"></span>
                                Garis tren
                            </span>
                        @endif
                        <span class="trend-legend-item">
                            <span class="trend-legend-dot" aria-hidden="true"></span>
                            Hari ini
                        </span>
                    </div>
                </div>
            @endif
        </div>
    </section>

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
