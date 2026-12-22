@extends('layouts.app')

@section('content')
@php
    $chartMax = max($cashflow->max('income'), $cashflow->max('expense'), 1);
    $incomePoints = [];
    $expensePoints = [];
    $lastChartIndex = max($cashflow->count() - 1, 1);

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
    $expenseArea = $expenseLine . ' L 650 184 L 42 184 Z';
    $periodLabels = ['harian' => 'Harian', 'mingguan' => 'Mingguan', 'bulanan' => 'Bulanan', 'tahunan' => 'Tahunan', 'semua' => 'Semua'];
@endphp

<div class="dashboard-stack">
    @if($errors->has('confirmation'))
        <div class="field-error" role="alert">{{ $errors->first('confirmation') }}</div>
    @endif
    <section class="welcome-banner">
        <div class="welcome-copy">
            <div class="welcome-icon"><i class="fa-solid fa-arrow-trend-up"></i></div>
            <div>
                <h1>Selamat datang, {{ auth()->user()->name }}</h1>
                <p>Kelola dan pantau keuangan kantor dengan lebih mudah.</p>
            </div>
        </div>
        <div class="welcome-date">
            <i class="fa-regular fa-calendar"></i>
            <span>@userDate(now())</span>
        </div>
    </section>

    <section class="metric-grid" aria-label="Ringkasan keuangan">
        <article class="metric-card">
            <div class="metric-top">
                <span class="metric-icon income"><i class="fa-solid fa-arrow-trend-up"></i></span>
                <div>
                    <div class="metric-label">Total Pemasukan</div>
                    <div class="metric-value">@money($masuk)</div>
                </div>
            </div>
            <div class="metric-note"><span class="trend income"><i class="fa-solid fa-circle-arrow-up"></i> Uang masuk</span><span>{{ $periodLabels[$mode] ?? 'Harian' }}</span></div>
        </article>
        <article class="metric-card">
            <div class="metric-top">
                <span class="metric-icon expense"><i class="fa-solid fa-arrow-trend-down"></i></span>
                <div>
                    <div class="metric-label">Total Pengeluaran</div>
                    <div class="metric-value">@money($keluar)</div>
                </div>
            </div>
            <div class="metric-note"><span class="trend expense"><i class="fa-solid fa-circle-arrow-down"></i> Uang keluar</span><span>{{ $periodLabels[$mode] ?? 'Harian' }}</span></div>
        </article>
        <article class="metric-card">
            <div class="metric-top">
                <span class="metric-icon balance"><i class="fa-solid fa-wallet"></i></span>
                <div>
                    <div class="metric-label">Saldo Akhir</div>
                    <div class="metric-value">@money($masuk - $keluar)</div>
                </div>
            </div>
            <div class="metric-note"><span class="trend balance"><i class="fa-solid fa-scale-balanced"></i> Pemasukan − pengeluaran</span></div>
        </article>
        <article class="metric-card">
            <div class="metric-top">
                <span class="metric-icon count"><i class="fa-solid fa-receipt"></i></span>
                <div>
                    <div class="metric-label">Jumlah Transaksi</div>
                    <div class="metric-value">{{ number_format($jumlah, 0, ',', '.') }}</div>
                </div>
            </div>
            <div class="metric-note"><span class="trend count"><i class="fa-solid fa-list-check"></i> Semua jenis transaksi</span><span>{{ $periodLabels[$mode] ?? 'Harian' }}</span></div>
        </article>
    </section>

    <section class="content-grid" id="cashflow">
        <article class="panel">
            <div class="panel-heading">
                <h2 class="panel-title"><i class="fa-solid fa-chart-column"></i> Grafik Arus Kas</h2>
                <div class="chart-legend">
                    <span class="legend-item"><span class="legend-dot income"></span>Pemasukan</span>
                    <span class="legend-item"><span class="legend-dot expense"></span>Pengeluaran</span>
                </div>
            </div>
            <div class="chart-wrap">
                <svg class="cashflow-chart" viewBox="0 0 680 225" role="img" aria-label="Grafik pemasukan dan pengeluaran enam bulan terakhir">
                    <defs>
                        <linearGradient id="incomeFill" x1="0" x2="0" y1="0" y2="1">
                            <stop offset="0%" stop-color="#2374e9" stop-opacity=".2"></stop>
                            <stop offset="100%" stop-color="#2374e9" stop-opacity="0"></stop>
                        </linearGradient>
                        <linearGradient id="expenseFill" x1="0" x2="0" y1="0" y2="1">
                            <stop offset="0%" stop-color="#ed6172" stop-opacity=".17"></stop>
                            <stop offset="100%" stop-color="#ed6172" stop-opacity="0"></stop>
                        </linearGradient>
                    </defs>
                    @foreach([34, 84, 134, 184] as $gridY)
                        <line class="chart-grid-line" x1="42" x2="650" y1="{{ $gridY }}" y2="{{ $gridY }}"></line>
                    @endforeach
                    <text class="chart-axis-label" x="3" y="37">@money($chartMax)</text>
                    <text class="chart-axis-label" x="3" y="87">@money($chartMax / 2)</text>
                    <text class="chart-axis-label" x="3" y="187">@money(0)</text>
                    @foreach($cashflow->values() as $index => $month)
                        @php
                            $barX = 70 + (92 * $index);
                            $incomeHeight = 150 * $month['income'] / $chartMax;
                            $expenseHeight = 150 * $month['expense'] / $chartMax;
                        @endphp
                        <rect x="{{ $barX }}" y="{{ 184 - $incomeHeight }}" width="34" height="{{ max($incomeHeight, 2) }}" rx="7" fill="#1F9D55">
                            <title>Pemasukan {{ $month['label'] }}: @money($month['income'])</title>
                        </rect>
                        <rect x="{{ $barX + 38 }}" y="{{ 184 - $expenseHeight }}" width="34" height="{{ max($expenseHeight, 2) }}" rx="7" fill="#F59E0B">
                            <title>Pengeluaran {{ $month['label'] }}: @money($month['expense'])</title>
                        </rect>
                        <text class="chart-month-label" text-anchor="middle" x="{{ $barX + 36 }}" y="211">{{ $month['label'] }}</text>
                    @endforeach
                </svg>
            </div>
        </article>

        <aside class="panel quick-panel">
            <div class="panel-heading">
                <h2 class="panel-title"><i class="fa-solid fa-wallet"></i> Distribusi Metode Pembayaran</h2>
            </div>
            @forelse($paymentMethods as $method)
                @php $share = $paymentTotal > 0 ? round($method->total / $paymentTotal * 100) : 0; @endphp
                <div class="quick-method">
                    <div class="quick-method-heading">
                        <span>{{ $method->bentuk ?: 'Metode lainnya' }}</span>
                        <strong>{{ number_format($method->total, 0, ',', '.') }} transaksi · {{ $share }}%</strong>
                    </div>
                    <div class="quick-method-track"><span style="width: {{ min($share, 100) }}%"></span></div>
                </div>
            @empty
                <div class="overview-empty">Distribusi akan tampil setelah transaksi pertama dicatat.</div>
            @endforelse
        </aside>
    </section>

    <section class="content-grid" id="transaksi">
        <article class="panel transaction-panel">
            <div class="panel-heading">
                <h2 class="panel-title"><i class="fa-regular fa-clock"></i> Daftar Transaksi</h2>
                <button class="filter-button" type="button" data-open-transaction><i class="fa-solid fa-plus"></i> Tambah</button>
            </div>

            <div class="transaction-toolbar">
                <nav class="transaction-tabs" aria-label="Filter jenis transaksi">
                    @foreach(['semua' => 'Semua', 'masuk' => 'Uang Masuk', 'keluar' => 'Uang Keluar'] as $key => $label)
                        <a class="transaction-tab {{ $jenis === $key ? 'active' : '' }}"
                           href="{{ route('transaksi.index', ['mode' => $mode, 'tanggal' => $tanggal, 'jenis' => $key, 'search' => $search]) }}"
                           @if($jenis === $key) aria-current="page" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
                <span class="metric-label">{{ number_format($transaksi->count(), 0, ',', '.') }} transaksi</span>
            </div>

            <nav class="period-tabs" aria-label="Filter periode transaksi">
                @foreach($periodLabels as $key => $label)
                    <a class="period-tab {{ $mode === $key ? 'active' : '' }}"
                       href="{{ route('transaksi.index', ['mode' => $key, 'tanggal' => $tanggal, 'jenis' => $jenis, 'search' => $search]) }}"
                       @if($mode === $key) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>

            <form class="filter-form" method="GET" action="{{ route('transaksi.index') }}">
                <input type="hidden" name="mode" value="{{ $mode }}">
                <input type="hidden" name="jenis" value="{{ $jenis }}">
                <input type="date" name="tanggal" value="{{ $tanggal }}" aria-label="Pilih tanggal" {{ $mode === 'semua' ? 'hidden' : '' }}>
                <input type="search" name="search" value="{{ $search }}" placeholder="Cari deskripsi atau metode..." aria-label="Cari transaksi">
                <button class="filter-button" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Cari</button>
                <a class="reset-button" href="{{ route('transaksi.index', ['mode' => $mode, 'tanggal' => $tanggal, 'jenis' => $jenis]) }}">Reset</a>
            </form>

            <div class="table-scroll">
                <table class="dashboard-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Jenis</th>
                            <th>Deskripsi</th>
                            <th>Metode</th>
                            <th>Jumlah</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transaksi as $t)
                            <tr>
                                <td class="table-date">@userDate($t->tanggal)</td>
                                <td><span class="type-badge {{ $t->jenis === 'masuk' ? 'income' : 'expense' }}">{{ $t->jenis === 'masuk' ? 'Pemasukan' : 'Pengeluaran' }}</span></td>
                                <td class="table-description" title="{{ $t->deskripsi }}">{{ $t->deskripsi }}</td>
                                <td class="table-method">{{ $t->bentuk }}</td>
                                <td class="table-amount {{ $t->jenis === 'masuk' ? 'income' : 'expense' }}">
                                    {{ $t->jenis === 'masuk' ? '+' : '−' }} @money($t->jumlah)
                                </td>
                                <td>
                                    <form action="{{ route('transaksi.destroy', $t) }}" method="POST" onsubmit="return confirm('Hapus transaksi ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="delete-button" type="submit" aria-label="Hapus transaksi">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="empty-state" colspan="6">
                                    <i class="fa-regular fa-folder-open"></i>
                                    <p>Belum ada transaksi untuk filter ini.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($transaksi->isNotEmpty())
                <form action="{{ route('transaksi.destroyAll') }}" method="POST" onsubmit="const confirmation = prompt('Ketik HAPUS untuk menghapus seluruh transaksi kantor.'); this.elements.confirmation.value = confirmation || ''; return confirmation === 'HAPUS';">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="confirmation">
                    <button class="delete-all" type="submit"><i class="fa-regular fa-trash-can"></i> Hapus semua transaksi</button>
                </form>
            @endif
        </article>

        <aside class="panel" id="metode-pembayaran">
            <div class="panel-heading">
                <h2 class="panel-title"><i class="fa-regular fa-credit-card"></i> Metode Pembayaran</h2>
            </div>
            @if($paymentMethods->isNotEmpty())
                <div class="methods-list">
                    @foreach($paymentMethods as $method)
                        <div class="method-row">
                            <div class="method-info">
                                <span>{{ $method->bentuk }}</span>
                                <strong>{{ number_format($method->total, 0, ',', '.') }} transaksi</strong>
                            </div>
                            <div class="method-progress" role="img" aria-label="{{ $method->bentuk }}: {{ round($method->total / $paymentTotal * 100) }} persen dari seluruh transaksi">
                                <span style="width: {{ round($method->total / $paymentTotal * 100) }}%"></span>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="method-total">
                    <span>Metode teratas ditampilkan</span>
                    <strong>{{ number_format($paymentTotal, 0, ',', '.') }} transaksi</strong>
                </div>
            @else
                <div class="methods-empty">Metode pembayaran akan ditampilkan setelah transaksi pertama dicatat.</div>
            @endif
        </aside>
    </section>

    <div class="security-note">
        <i class="fa-solid fa-circle-check"></i>
        <span>Catatan keuangan tersimpan dan dapat dipantau melalui ringkasan serta riwayat transaksi.</span>
    </div>
</div>

<dialog class="transaction-dialog" id="transactionDialog" aria-labelledby="transactionDialogTitle">
    <div class="dialog-header">
        <h2 id="transactionDialogTitle"><i class="fa-solid fa-circle-plus"></i> Tambah Transaksi</h2>
        <button class="dialog-close" type="button" data-close-transaction aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <form class="transaction-form" action="{{ route('transaksi.store') }}" method="POST">
        @csrf
        <input type="hidden" name="mode" value="{{ $mode }}">
        <input type="hidden" name="tanggal_kembali" value="{{ $tanggal }}">
        <div class="form-field">
            <label for="jenis">Jenis transaksi</label>
            <select id="jenis" name="jenis" required>
                <option value="masuk" {{ old('jenis') === 'masuk' ? 'selected' : '' }}>Uang Masuk</option>
                <option value="keluar" {{ old('jenis') === 'keluar' ? 'selected' : '' }}>Uang Keluar</option>
            </select>
            @error('jenis')<span class="field-error">{{ $message }}</span>@enderror
        </div>
        <div class="form-field">
            <label for="jumlah">Jumlah (Rp)</label>
            <input type="hidden" name="jumlah" id="jumlahRaw" value="{{ old('jumlah') }}">
            <input id="jumlah" data-number-format-input="jumlahRaw" type="text" inputmode="numeric" autocomplete="off" value="{{ old('jumlah') }}" placeholder="500.000" required>
            @error('jumlah')<span class="field-error">{{ $message }}</span>@enderror
        </div>
        <div class="form-field">
            <label for="tanggal">Tanggal transaksi</label>
            <input id="tanggal" name="tanggal" type="date" value="{{ old('tanggal', now()->format('Y-m-d')) }}" required>
            @error('tanggal')<span class="field-error">{{ $message }}</span>@enderror
        </div>
        <div class="form-field">
            <label for="bentuk">Metode pembayaran</label>
            <select id="bentuk" name="bentuk" required>
                @foreach(config('payment_methods') as $value => $label)
                    <option value="{{ $value }}" {{ old('bentuk', 'Cash') === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            @error('bentuk')<span class="field-error">{{ $message }}</span>@enderror
        </div>
        <div class="form-field full">
            <label for="deskripsi">Deskripsi</label>
            <textarea id="deskripsi" name="deskripsi" rows="3" required>{{ old('deskripsi') }}</textarea>
            @error('deskripsi')<span class="field-error">{{ $message }}</span>@enderror
        </div>
        <div class="dialog-actions">
            <button class="dialog-button" type="button" data-close-transaction>Batal</button>
            <button class="dialog-button primary" type="submit"><i class="fa-solid fa-check"></i> Simpan transaksi</button>
        </div>
    </form>
</dialog>
@endsection

@push('scripts')
<script>
    (() => {
        const dialog = document.getElementById('transactionDialog');
        document.querySelectorAll('[data-open-transaction]').forEach((button) => {
            button.addEventListener('click', () => dialog.showModal());
        });
        document.querySelectorAll('[data-close-transaction]').forEach((button) => {
            button.addEventListener('click', () => dialog.close());
        });
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) dialog.close();
        });
        @if($errors->any())
            dialog.showModal();
        @endif
    })();
</script>
@endpush
