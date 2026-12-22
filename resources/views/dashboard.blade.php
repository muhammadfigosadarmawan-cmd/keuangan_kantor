@extends('layouts.app')

@section('topbar_title', 'Dashboard Keuangan')

@php
    $chartMax = max($cashflow->max('income') ?? 0, $cashflow->max('expense') ?? 0, 1);
    $lastChartIndex = max($cashflow->count() - 1, 1);
    $incomePoints = [];
    $expensePoints = [];
    foreach ($cashflow->values() as $index => $month) {
        $x = 42 + (608 * $index / $lastChartIndex);
        $incomeY = 184 - (150 * $month['income'] / $chartMax);
        $expenseY = 184 - (150 * $month['expense'] / $chartMax);
        $incomePoints[] = number_format($x, 1, '.', '') . ',' . number_format($incomeY, 1, '.', '');
        $expensePoints[] = number_format($x, 1, '.', '') . ',' . number_format($expenseY, 1, '.', '');
    }
    $incomeLine = 'M ' . implode(' L ', $incomePoints);
    $expenseLine = 'M ' . implode(' L ', $expensePoints);
    $incomeArea = $incomeLine . ' L 650 184 L 42 184 Z';
    $incomeCount = (int) ($transactionTypes['masuk'] ?? 0);
    $expenseCount = (int) ($transactionTypes['keluar'] ?? 0);
    $typeTotal = $incomeCount + $expenseCount;
    $incomeShare = $typeTotal > 0 ? round($incomeCount / $typeTotal * 100) : 0;
    $expenseShare = $typeTotal > 0 ? 100 - $incomeShare : 0;
    $donutCircumference = 2 * M_PI * 38;
    $incomeSegment = $typeTotal > 0 ? $donutCircumference * $incomeCount / $typeTotal : 0;
    $expenseSegment = $typeTotal > 0 ? $donutCircumference - $incomeSegment : 0;
@endphp

@section('content')
<div class="overview-stack">
    <section class="overview-hero">
        <div class="overview-hero-art" aria-hidden="true">
            <svg viewBox="0 0 360 190" role="presentation">
                <defs>
                    <linearGradient id="walletBody" x1="0" x2="1" y1="0" y2="1"><stop offset="0" stop-color="#d9f3e6"/><stop offset="1" stop-color="#68b88e"/></linearGradient>
                </defs>
                <ellipse cx="181" cy="175" rx="118" rx="118" fill="#0b4f38" opacity=".12"/>
                <rect x="104" y="72" width="142" height="92" rx="22" fill="url(#walletBody)" transform="rotate(-5 175 118)"/>
                <rect x="224" y="96" width="74" height="49" rx="12" fill="#f3fbf7" opacity=".95" transform="rotate(-5 260 120)"/>
                <circle cx="254" cy="120" r="9" fill="#f59e3b"/>
                <rect x="70" y="112" width="58" height="38" rx="9" fill="#bde1cf" transform="rotate(12 99 131)"/>
                <circle cx="76" cy="54" r="22" fill="#f4d58a"/><circle cx="76" cy="54" r="14" fill="#f9e3a9"/>
                <path d="M278 46c18 12 23 30 10 43-14-7-20-21-10-43z" fill="#9fd7b8"/>
            </svg>
        </div>
        <div>
            <span class="overview-eyebrow"><span></span> Sistem Griya Daksinapati Asri</span>
            <h1>Selamat datang, {{ auth()->user()->name }}</h1>
            <p>Ringkasan kas dan aktivitas transaksi kantor Anda.</p>
        </div>
        <div class="overview-hero-actions">
        </div>
    </section>

    <section class="overview-metrics" aria-label="Ringkasan keuangan">
        <article class="overview-metric" data-count="{{ $pemasukan }}"><div class="overview-metric-icon income"><i class="fa-solid fa-arrow-trend-up"></i></div><div class="overview-metric-label">Total pemasukan</div><div class="overview-metric-value">@money($pemasukan)</div><div class="overview-metric-note">{{ number_format($jumlahTransaksi, 0, ',', '.') }} transaksi tercatat</div></article>
        <article class="overview-metric" data-count="{{ $pengeluaran }}"><div class="overview-metric-icon expense"><i class="fa-solid fa-arrow-trend-down"></i></div><div class="overview-metric-label">Total pengeluaran</div><div class="overview-metric-value">@money($pengeluaran)</div><div class="overview-metric-note">Akumulasi seluruh transaksi keluar</div></article>
        <article class="overview-metric balance-metric" data-count="{{ $pemasukan - $pengeluaran }}"><div class="overview-metric-icon balance"><i class="fa-solid fa-wallet"></i></div><div class="overview-metric-label">Saldo bersih</div><div class="overview-metric-value">@money($pemasukan - $pengeluaran)</div><div class="overview-metric-note">Pemasukan dikurangi pengeluaran</div></article>
        <article class="overview-metric" data-count="{{ $jumlahTransaksi }}"><div class="overview-metric-icon count"><i class="fa-solid fa-receipt"></i></div><div class="overview-metric-label">Volume transaksi</div><div class="overview-metric-value">{{ number_format($jumlahTransaksi, 0, ',', '.') }} item</div><div class="overview-metric-note">Semua transaksi tersimpan</div></article>
    </section>

    <section class="overview-analytics">
        <article class="overview-panel overview-chart-panel">
            <div class="overview-panel-heading"><div><h2>Arus kas 6 bulan terakhir</h2><p>Perbandingan pemasukan dan pengeluaran per bulan</p></div><div class="overview-legend"><span><i class="income"></i> Pemasukan</span><span><i class="expense"></i> Pengeluaran</span></div></div>
            <div class="overview-chart-wrap">
                <svg class="overview-chart" viewBox="0 0 680 225" role="img" aria-label="Grafik arus kas enam bulan terakhir">
                    @foreach([34,84,134,184] as $gridY)<line class="overview-grid-line" x1="42" x2="650" y1="{{ $gridY }}" y2="{{ $gridY }}"></line>@endforeach
                    <text class="overview-axis-label" x="37" y="31" text-anchor="end">@money($chartMax)</text><text class="overview-axis-label" x="37" y="106" text-anchor="end">@money($chartMax/2)</text><text class="overview-axis-label" x="37" y="188" text-anchor="end">@money(0)</text>
                    @foreach($cashflow->values() as $index => $month)
                        @php
                            $barX = 48 + (92 * $index);
                            $incomeHeight = 150 * $month['income'] / $chartMax;
                            $expenseHeight = 150 * $month['expense'] / $chartMax;
                        @endphp
                        <rect x="{{ $barX }}" y="{{ 184 - $incomeHeight }}" width="22" height="{{ max($incomeHeight, 2) }}" rx="6" fill="#1F9D55">
                            <title>{{ $month['label'] }} Pemasukan: @money($month['income'])</title>
                        </rect>
                        <rect x="{{ $barX + 25 }}" y="{{ 184 - $expenseHeight }}" width="22" height="{{ max($expenseHeight, 2) }}" rx="6" fill="#F59E0B">
                            <title>{{ $month['label'] }} Pengeluaran: @money($month['expense'])</title>
                        </rect>
                        <text class="overview-month-label" text-anchor="middle" x="{{ $barX + 24 }}" y="211">{{ $month['label'] }}</text>
                    @endforeach
                </svg>
            </div>
        </article>

        <aside class="overview-panel overview-composition-panel">
            <div class="overview-panel-heading"><div><h2>Komposisi transaksi</h2><p>Perbandingan jumlah transaksi masuk dan keluar</p></div></div>
            @if($typeTotal > 0)
                <div class="overview-donut-layout"><div class="overview-donut"><svg viewBox="0 0 100 100" role="img" aria-label="Komposisi {{ $incomeShare }} persen pemasukan dan {{ $expenseShare }} persen pengeluaran"><circle cx="50" cy="50" r="38" fill="none" stroke="#edf3ef" stroke-width="12"/><circle cx="50" cy="50" r="38" fill="none" stroke="#1e9e6a" stroke-width="12" stroke-dasharray="{{ $incomeSegment }} {{ $donutCircumference }}" transform="rotate(-90 50 50)"/><circle cx="50" cy="50" r="38" fill="none" stroke="#EF5B7A" stroke-width="12" stroke-dasharray="{{ $expenseSegment }} {{ $donutCircumference }}" stroke-dashoffset="-{{ $incomeSegment }}" transform="rotate(-90 50 50)"/></svg><div class="overview-donut-center"><strong>{{ number_format($typeTotal,0,',','.') }}</strong><span>transaksi</span></div></div><div class="overview-breakdown"><div class="overview-breakdown-item"><span class="overview-breakdown-dot income"></span><span>Pemasukan</span><strong>{{ $incomeShare }}%</strong></div><div class="overview-breakdown-item"><span class="overview-breakdown-dot expense"></span><span>Pengeluaran</span><strong>{{ $expenseShare }}%</strong></div></div></div>
            @else
                <div class="overview-empty-donut"><span></span><p>Komposisi akan tampil setelah transaksi pertama dicatat.</p></div>
            @endif
        </aside>
    </section>

    <section class="overview-analytics overview-lower-analytics" id="metode-pembayaran">
        <aside class="overview-panel overview-methods-panel"><div class="overview-panel-heading"><div><h2>Metode transaksi</h2><p>Metode pembayaran yang paling sering digunakan</p></div></div>
            @if($paymentMethods->isNotEmpty())
                <div class="overview-methods">@foreach($paymentMethods as $method)@php $share=$jumlahTransaksi>0?round($method->total/$jumlahTransaksi*100):0; @endphp<div class="overview-method"><div class="overview-method-heading"><span><i class="fa-solid fa-wallet"></i> {{ $method->bentuk }}</span><strong>@money($method->total) <small>({{ $share }}%)</small></strong></div><div class="overview-progress"><span style="width:{{ $share }}%"></span></div></div>@endforeach</div><div class="overview-method-foot">Dari {{ number_format($jumlahTransaksi,0,',','.') }} transaksi</div>
            @else
                <div class="overview-empty"><i class="fa-solid fa-circle-notch"></i><p>Metode pembayaran akan tampil setelah transaksi pertama dicatat.</p></div>
            @endif
        </aside>
    </section>

    <section class="overview-panel overview-transactions">
        <div class="overview-panel-heading"><div><h2>Transaksi terbaru</h2><p>@if($tanggal)Transaksi pada @userDate(\Carbon\Carbon::parse($tanggal)) · <a href="{{ route('dashboard') }}" style="color:#0f5132;font-weight:600;">Hapus filter tanggal</a>@else Aktivitas keuangan yang terakhir dicatat @endif</p></div><div class="overview-table-actions"><form class="overview-search" method="GET" action="{{ route('dashboard') }}"><input type="search" name="search" value="{{ $search }}" placeholder="Cari transaksi..." aria-label="Cari transaksi di dashboard"><button type="submit" aria-label="Cari"><i class="fa-solid fa-magnifying-glass"></i></button></form><a class="overview-secondary-button" href="{{ route('transaksi.index') }}">Lihat semua <i class="fa-solid fa-arrow-right"></i></a></div></div>
        <div class="overview-table-wrap"><table class="overview-table"><thead><tr><th>Tanggal</th><th>Jenis</th><th>Deskripsi</th><th>Metode</th><th class="amount">Jumlah</th></tr></thead><tbody>
            @forelse($recentTransactions as $transaksi)
                <tr>
                    <td>@userDate($transaksi->tanggal)</td>
                    <td><span class="overview-type {{ $transaksi->jenis }}">{{ $transaksi->jenis === 'masuk' ? 'Pemasukan' : 'Pengeluaran' }}</span></td>
                    <td class="overview-description">
                        {{ $transaksi->deskripsi }}
                        <small class="overview-scope-label">{{ ['kantor' => 'Keuangan Umum', 'direktur' => 'Keuangan Direktur', 'komisaris' => 'Keuangan Komisaris'][$transaksi->lingkup] ?? $transaksi->lingkup }}</small>
                    </td>
                    <td>{{ $transaksi->bentuk }}</td>
                    <td class="amount {{ $transaksi->jenis }}">{{ $transaksi->jenis === 'masuk' ? '+' : '−' }} @money($transaksi->jumlah)</td>
                </tr>
            @empty
                <tr><td class="overview-empty-row" colspan="5">Belum ada transaksi. Catat transaksi pertama untuk melihat ringkasan di sini.</td></tr>
            @endforelse
        </tbody></table></div>
    </section>
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/dashboard-overview.css') }}">
@endpush

@push('scripts')
<script>
document.querySelectorAll('.overview-metric.count[data-count]').forEach((card,index) => {
    const target = Number(card.dataset.count || 0);
    const number = card.querySelector('.overview-metric-value');
    if (!number) return;
    const duration = 900;
    const start = performance.now();
    setTimeout(() => {
        number.textContent = '0 item';
    }, index*70);
    const step = now => {
        const progress = Math.min((now-start)/duration,1);
        const eased = 1-Math.pow(1-progress,3);
        const formatted = new Intl.NumberFormat('id-ID').format(Math.round(target*eased));
        number.textContent = formatted + ' item';
        if (progress<1) requestAnimationFrame(step);
    };
    setTimeout(() => requestAnimationFrame(step), index*70);
});
</script>
@endpush
