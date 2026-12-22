@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/laporan.css') }}">
@endpush

@section('content')
@php
    $chartMax = max(
        $chartCashflow->max('income') ?? 0,
        $chartCashflow->max('expense') ?? 0,
        1
    );
    $chartCount = max($chartCashflow->count(), 1);
    $chartWidth = max(760, 110 + ($chartCount * 38));
    $chartPlotStart = 64;
    $chartPlotEnd = $chartWidth - 46;
    $chartPlotWidth = $chartPlotEnd - $chartPlotStart;
    $chartBarWidth = min(28, max(4, (($chartPlotWidth / $chartCount) - 6) / 2));
    $selectedDate = request('tanggal', now()->toDateString());
@endphp

<div class="report-page">
    <section class="report-heading">
        <div>
            <div class="report-breadcrumb">
                <span>Keuangan</span><i class="fa-solid fa-chevron-right"></i><strong>Laporan</strong>
            </div>
            <h1>Laporan Keuangan</h1>
            <p>Ringkasan pemasukan dan pengeluaran kantor, Direktur, serta Komisaris.</p>
        </div>
        <div class="report-actions">
            <a class="report-button secondary" href="{{ route('laporan.export', request()->query()) }}">
                <i class="fa-solid fa-file-excel"></i> Ekspor Excel
            </a>
            <a class="report-button primary" href="{{ route('laporan.print', request()->query()) }}" target="_blank" rel="noopener">
                <i class="fa-solid fa-print"></i> Cetak / Simpan PDF
            </a>
        </div>
    </section>

    <section class="report-filter-panel" aria-label="Filter laporan">
        @if($errors->any())
            <div class="report-errors" role="alert">
                <strong>Filter laporan belum valid.</strong>
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <form method="GET" action="{{ route('laporan.index') }}" class="report-filter-form" id="report-filter-form">
            <div class="report-filter-grid">
                <input type="hidden" name="search" value="{{ $filters['search'] ?? '' }}">
                <label class="report-field">
                    <span>Periode</span>
                    <select name="periode" id="report-period">
                        <option value="harian" @selected(($filters['periode'] ?? 'bulanan') === 'harian')>Harian</option>
                        <option value="mingguan" @selected(($filters['periode'] ?? 'bulanan') === 'mingguan')>Mingguan</option>
                        <option value="bulanan" @selected(($filters['periode'] ?? 'bulanan') === 'bulanan')>Bulanan</option>
                        <option value="tahunan" @selected(($filters['periode'] ?? 'bulanan') === 'tahunan')>Tahunan</option>
                        <option value="custom" @selected(($filters['periode'] ?? 'bulanan') === 'custom')>Rentang tanggal</option>
                    </select>
                </label>
                <label class="report-field" id="report-anchor-field">
                    <span>Tanggal acuan</span>
                    <input type="date" name="tanggal" value="{{ $selectedDate }}">
                </label>
                <label class="report-field report-custom-field">
                    <span>Dari tanggal</span>
                    <input type="date" name="mulai" value="{{ $filters['mulai'] ?? '' }}">
                </label>
                <label class="report-field report-custom-field">
                    <span>Sampai tanggal</span>
                    <input type="date" name="akhir" value="{{ $filters['akhir'] ?? '' }}">
                </label>
                <label class="report-field">
                    <span>Entitas</span>
                    <select name="entitas">
                        <option value="semua" @selected(($filters['entitas'] ?? 'semua') === 'semua')>Semua entitas</option>
                        <option value="kantor" @selected(($filters['entitas'] ?? '') === 'kantor')>Keuangan Umum</option>
                        <option value="direktur" @selected(($filters['entitas'] ?? '') === 'direktur')>Keuangan Direktur</option>
                        <option value="komisaris" @selected(($filters['entitas'] ?? '') === 'komisaris')>Keuangan Komisaris</option>
                    </select>
                </label>
                <label class="report-field">
                    <span>Jenis transaksi</span>
                    <select name="jenis">
                        <option value="semua" @selected(($filters['jenis'] ?? 'semua') === 'semua')>Semua jenis</option>
                        <option value="masuk" @selected(($filters['jenis'] ?? '') === 'masuk')>Pemasukan</option>
                        <option value="keluar" @selected(($filters['jenis'] ?? '') === 'keluar')>Pengeluaran</option>
                    </select>
                </label>
                <label class="report-field report-chart-range">
                    <span>Rentang grafik</span>
                    <select name="grafik">
                        <option value="7d" @selected(($filters['grafik'] ?? '6m') === '7d')>7 hari</option>
                        <option value="1m" @selected(($filters['grafik'] ?? '6m') === '1m')>1 bulan</option>
                        <option value="3m" @selected(($filters['grafik'] ?? '6m') === '3m')>3 bulan</option>
                        <option value="6m" @selected(($filters['grafik'] ?? '6m') === '6m')>6 bulan</option>
                        <option value="1y" @selected(($filters['grafik'] ?? '6m') === '1y')>1 tahun</option>
                        <option value="all" @selected(($filters['grafik'] ?? '6m') === 'all')>Semua periode</option>
                    </select>
                </label>
                <div class="report-filter-submit">
                    <button class="report-button primary" type="submit">
                        <i class="fa-solid fa-filter"></i> Terapkan
                    </button>
                    <a class="report-reset" href="{{ route('laporan.index') }}">Atur ulang</a>
                </div>
            </div>
        </form>
        <div class="report-period-note">
            <i class="fa-regular fa-calendar"></i>
            Menampilkan <strong>{{ $periodLabel }}</strong>
            @if(($filters['entitas'] ?? 'semua') !== 'semua')
                <span>· {{ ['kantor' => 'Keuangan Umum', 'direktur' => 'Keuangan Direktur', 'komisaris' => 'Keuangan Komisaris'][$filters['entitas']] }}</span>
            @else
                <span>· Semua entitas</span>
            @endif
        </div>
    </section>

    <section class="report-metrics" aria-label="Ringkasan laporan">
        <article class="report-metric income">
            <div class="report-metric-top"><span>Total Pemasukan</span><i class="fa-solid fa-arrow-trend-up"></i></div>
            <strong>@money($pemasukan)</strong>
            <small>Dalam periode laporan</small>
        </article>
        <article class="report-metric expense">
            <div class="report-metric-top"><span>Total Pengeluaran</span><i class="fa-solid fa-arrow-trend-down"></i></div>
            <strong>@money($pengeluaran)</strong>
            <small>Dalam periode laporan</small>
        </article>
        <article class="report-metric balance">
            <div class="report-metric-top"><span>Selisih Periode</span><i class="fa-solid fa-scale-balanced"></i></div>
            <strong>@money($saldo)</strong>
            <small>Pemasukan dikurangi pengeluaran</small>
        </article>
        <article class="report-metric volume">
            <div class="report-metric-top"><span>Jumlah Transaksi</span><i class="fa-solid fa-receipt"></i></div>
            <strong>{{ number_format($jumlahTransaksi, 0, ',', '.') }}</strong>
            <small>Sesuai filter yang dipilih</small>
        </article>
    </section>

    <section class="report-section">
        <div class="report-section-heading">
            <div>
                <h2>Ringkasan per Entitas</h2>
                <p>Perbandingan seluruh entitas untuk periode yang sama.</p>
            </div>
            <span class="report-period-chip">{{ $periodLabel }}</span>
        </div>
        <div class="report-portfolios">
            @foreach($portfolios as $portfolio)
                <article class="report-portfolio {{ $portfolio['scope'] }}">
                    <div class="report-portfolio-heading">
                        <span class="report-portfolio-icon">
                            @if($portfolio['scope'] === 'kantor')
                                <i class="fa-solid fa-building"></i>
                            @elseif($portfolio['scope'] === 'direktur')
                                <i class="fa-solid fa-user-tie"></i>
                            @else
                                <i class="fa-solid fa-scale-balanced"></i>
                            @endif
                        </span>
                        <div>
                            <strong>{{ $portfolio['label'] }}</strong>
                            <small>{{ number_format($portfolio['transactions'], 0, ',', '.') }} transaksi</small>
                        </div>
                    </div>
                    <div class="report-portfolio-row">
                        <span>Pemasukan</span><strong>@money($portfolio['income'])</strong>
                    </div>
                    <div class="report-portfolio-row">
                        <span>Pengeluaran</span><strong>@money($portfolio['expense'])</strong>
                    </div>
                    <div class="report-portfolio-balance">
                        <span>Selisih</span><strong>@money($portfolio['balance'])</strong>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <section class="report-analytics">
        <article class="report-panel report-chart-panel">
            <div class="report-section-heading">
                <div>
                    <h2>Tren Arus Kas</h2>
                    <p>Pemasukan dan pengeluaran per {{ $chartBucketLabel }} · {{ $chartCashflow->count() }} {{ $chartBucketLabel }}</p>
                </div>
                <div class="report-legend">
                    <span><i class="income"></i>Pemasukan</span>
                    <span><i class="expense"></i>Pengeluaran</span>
                </div>
            </div>
            <div class="report-chart-wrap" style="--report-chart-width: {{ $chartWidth }}px; --report-chart-count: {{ $chartCount }};">
                <svg class="report-chart" viewBox="0 0 {{ $chartWidth }} 250" role="img" aria-label="Grafik tren pemasukan dan pengeluaran">
                    <line x1="{{ $chartPlotStart }}" y1="45" x2="{{ $chartPlotEnd }}" y2="45" class="chart-grid"></line>
                    <line x1="{{ $chartPlotStart }}" y1="98" x2="{{ $chartPlotEnd }}" y2="98" class="chart-grid"></line>
                    <line x1="{{ $chartPlotStart }}" y1="151" x2="{{ $chartPlotEnd }}" y2="151" class="chart-grid"></line>
                    <line x1="{{ $chartPlotStart }}" y1="210" x2="{{ $chartPlotEnd }}" y2="210" class="chart-axis"></line>
                    @foreach($chartCashflow->values() as $index => $bucket)
                        @php
                            $x = $chartCount === 1
                                ? ($chartPlotStart + $chartPlotEnd) / 2
                                : $chartPlotStart + ($chartPlotWidth * $index / ($chartCount - 1));
                            $incomeHeight = 160 * $bucket['income'] / $chartMax;
                            $expenseHeight = 160 * $bucket['expense'] / $chartMax;
                        @endphp
                        <rect x="{{ number_format($x - $chartBarWidth - 2, 1, '.', '') }}" y="{{ number_format(210 - $incomeHeight, 1, '.', '') }}" width="{{ number_format($chartBarWidth, 1, '.', '') }}" height="{{ number_format(max($incomeHeight, 2), 1, '.', '') }}" rx="4" fill="#1F9D55"></rect>
                        <rect x="{{ number_format($x + 2, 1, '.', '') }}" y="{{ number_format(210 - $expenseHeight, 1, '.', '') }}" width="{{ number_format($chartBarWidth, 1, '.', '') }}" height="{{ number_format(max($expenseHeight, 2), 1, '.', '') }}" rx="4" fill="#F59E0B"></rect>
                    @endforeach
                </svg>
                <div class="report-chart-labels">
                    @foreach($chartCashflow as $bucket)
                        <span>{{ $bucket['label'] }}</span>
                    @endforeach
                </div>
            </div>
        </article>

        <article class="report-panel report-method-panel">
            <div class="report-section-heading">
                <div>
                    <h2>Metode Pembayaran</h2>
                    <p>Transaksi terbanyak berdasarkan nilai.</p>
                </div>
                <i class="fa-solid fa-money-bill-transfer report-heading-icon"></i>
            </div>
            @forelse($paymentMethods as $method)
                <div class="report-method">
                    <div class="report-method-label">
                        <strong>{{ $method->bentuk }}</strong>
                        <span>{{ number_format($method->transactions, 0, ',', '.') }} transaksi</span>
                    </div>
                    <div class="report-method-track">
                        <span style="width: {{ $method->share }}%"></span>
                    </div>
                    <div class="report-method-total">
                        <strong>@money($method->total)</strong>
                        <small>{{ $method->share }}%</small>
                    </div>
                </div>
            @empty
                <div class="report-empty-compact">Belum ada transaksi pada periode ini.</div>
            @endforelse
        </article>
    </section>

    <section class="report-panel report-transactions-panel">
        <div class="report-section-heading">
            <div>
                <h2>Transaksi dalam Laporan</h2>
                <p>Menampilkan hingga delapan transaksi terbaru yang sesuai dengan filter.</p>
            </div>
            <a class="report-text-link" href="{{ route('laporan.export', request()->query()) }}">
                Lihat / ekspor semua <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>
        <div class="report-table-wrap">
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Entitas</th>
                        <th>Keterangan</th>
                        <th>Metode</th>
                        <th>Jenis</th>
                        <th class="amount-column">Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentTransactions as $transaksi)
                        <tr>
                            <td>@userDate($transaksi->tanggal)</td>
                            <td>{{ ['kantor' => 'Umum', 'direktur' => 'Direktur', 'komisaris' => 'Komisaris'][$transaksi->lingkup] ?? $transaksi->lingkup }}</td>
                            <td class="description-cell">{{ $transaksi->deskripsi }}</td>
                            <td>{{ $transaksi->bentuk }}</td>
                            <td>
                                <span class="report-type-badge {{ $transaksi->jenis }}">
                                    {{ $transaksi->jenis === 'masuk' ? 'Pemasukan' : 'Pengeluaran' }}
                                </span>
                            </td>
                            <td class="amount-column {{ $transaksi->jenis }}">
                                {{ $transaksi->jenis === 'masuk' ? '+' : '-' }}@money($transaksi->jumlah)
                            </td>
                        </tr>
                    @empty
                        <tr><td class="report-empty" colspan="6">Tidak ada transaksi yang sesuai dengan filter laporan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection

@push('scripts')
    <script>
        (function () {
            const periodSelect = document.getElementById('report-period');
            const anchorField = document.getElementById('report-anchor-field');
            const customFields = document.querySelectorAll('.report-custom-field');

            function updatePeriodFields() {
                const isCustom = periodSelect.value === 'custom';
                anchorField.hidden = isCustom;
                customFields.forEach(function (field) {
                    field.hidden = !isCustom;
                    field.querySelector('input').required = isCustom;
                });
            }

            periodSelect.addEventListener('change', updatePeriodFields);
            updatePeriodFields();
        })();
    </script>
@endpush
