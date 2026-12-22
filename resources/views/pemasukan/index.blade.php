@extends('layouts.app')

@section('content')
@php
    $chartMax = max($monthlyIncome->max('amount') ?? 0, 1);
    $paymentOptions = config('payment_methods');
    foreach ($paymentMethods as $paymentMethod) {
        if (!array_key_exists($paymentMethod, $paymentOptions)) {
            $paymentOptions[$paymentMethod] = $paymentMethod;
        }
    }
    $selectedIncomeMethod = old('bentuk', 'Cash');
    if (!array_key_exists($selectedIncomeMethod, $paymentOptions)) {
        $paymentOptions[$selectedIncomeMethod] = $selectedIncomeMethod;
    }
    $lastChartIndex = max($monthlyIncome->count() - 1, 1);
    $chartPoints = [];

    foreach ($monthlyIncome->values() as $index => $month) {
        $x = 35 + (610 * $index / $lastChartIndex);
        $y = 155 - (120 * $month['amount'] / $chartMax);
        $chartPoints[] = number_format($x, 1, '.', '') . ',' . number_format($y, 1, '.', '');
    }

    $chartLine = $chartPoints ? 'M ' . implode(' L ', $chartPoints) : '';
    $chartArea = $chartLine ? $chartLine . ' L 645 160 L 35 160 Z' : '';
    $legacyCategory = 'Pendapatan Kas Masuk';
    $hasIncomeErrors = $errors->hasAny(['tanggal', 'kategori', 'jumlah', 'deskripsi', 'bentuk', 'bukti']);
@endphp

<div class="income-page">
    <section class="income-heading">
        <div>
            <div class="income-eyebrow">
                <span>Buku Besar Kas Masuk</span>
                <i></i>
                <span>Tahun Fiskal {{ now()->format('Y') }}</span>
            </div>
            <h1>Data Pemasukan</h1>
            <p>Kelola seluruh pemasukan kantor dengan pencatatan yang rapi dan mudah ditelusuri.</p>
        </div>
        <div class="income-heading-actions">
            <a class="income-button secondary" href="{{ route('pemasukan.export', request()->query()) }}">
                <i class="fa-solid fa-file-excel"></i> Ekspor Excel
            </a>
            <a class="income-button secondary" href="{{ route('pemasukan.print', request()->query()) }}" target="_blank" rel="noopener">
                <i class="fa-solid fa-file-pdf"></i> Cetak / PDF
            </a>
            <button class="income-button primary" type="button" data-open-income>
                <i class="fa-solid fa-plus"></i> Tambah Pemasukan
            </button>
        </div>
    </section>

    <section class="income-metrics" aria-label="Ringkasan pemasukan">
        <article class="income-metric">
            <div class="income-metric-top">
                <span>Total Pemasukan</span>
                <span class="income-metric-icon blue"><i class="fa-solid fa-arrow-trend-up"></i></span>
            </div>
            <strong>@money($totalPemasukan)</strong>
            <small>Akumulasi seluruh kas masuk</small>
        </article>
        <article class="income-metric">
            <div class="income-metric-top">
                <span>Pemasukan Bulan Ini</span>
                <span class="income-metric-icon lavender"><i class="fa-regular fa-calendar"></i></span>
            </div>
            <strong>@money($pemasukanBulanIni)</strong>
            <small>{{ now()->locale('id')->translatedFormat('F Y') }}</small>
        </article>
        <article class="income-metric">
            <div class="income-metric-top">
                <span>Total Volume Masuk</span>
                <span class="income-metric-icon teal"><i class="fa-solid fa-receipt"></i></span>
            </div>
            <strong>{{ number_format($jumlahTransaksi, 0, ',', '.') }} transaksi</strong>
            <small>Rata-rata @money($rataRataPemasukan) per transaksi</small>
        </article>
        <article class="income-metric">
            <div class="income-metric-top">
                <span>Rata-rata Nominal</span>
                <span class="income-metric-icon amber"><i class="fa-solid fa-calculator"></i></span>
            </div>
            <strong>@money($rataRataPemasukan)</strong>
            <small>Dihitung dari seluruh pemasukan</small>
        </article>
    </section>

    <section class="income-analytics">
        <article class="income-panel income-trend-panel">
            <div class="income-panel-heading">
                <div>
                    <h2>Tren Pemasukan 6 Bulan Terakhir</h2>
                    <p>Realisasi penerimaan kas setiap bulan</p>
                </div>
                <span class="income-chart-legend"><i></i> Pemasukan</span>
            </div>
            <div class="income-chart-wrap">
                <svg class="income-chart" viewBox="0 0 680 180" role="img" aria-label="Grafik pemasukan enam bulan terakhir">
                    <defs>
                        <linearGradient id="incomeAreaFill" x1="0" x2="0" y1="0" y2="1">
                            <stop offset="0%" stop-color="#1769e8" stop-opacity=".24"></stop>
                            <stop offset="100%" stop-color="#1769e8" stop-opacity="0"></stop>
                        </linearGradient>
                    </defs>
                    @foreach([20, 65, 110, 155] as $gridY)
                        <line x1="35" x2="645" y1="{{ $gridY }}" y2="{{ $gridY }}" class="income-grid-line"></line>
                    @endforeach
                    <text x="30" y="23" text-anchor="end" class="income-axis-label">@money($chartMax)</text>
                    <text x="30" y="91" text-anchor="end" class="income-axis-label">@money($chartMax / 2)</text>
                    <text x="30" y="159" text-anchor="end" class="income-axis-label">@money(0)</text>
                    @foreach($monthlyIncome->values() as $index => $month)
                        @php
                            $barWidth = 48;
                            $barX = 70 + (112 * $index);
                            $barHeight = 136 * $month['amount'] / $chartMax;
                            $barY = 155 - $barHeight;
                        @endphp
                        <rect x="{{ $barX }}" y="{{ $barY }}" width="{{ $barWidth }}" height="{{ max($barHeight, 2) }}" rx="7" class="income-chart-bar"></rect>
                        <text x="{{ $barX + ($barWidth / 2) }}" y="176" text-anchor="middle" class="income-month-label">{{ $month['label'] }}</text>
                        @if($month['amount'] > 0)
                            <title>{{ $month['label'] }}: @money($month['amount'])</title>
                        @endif
                    @endforeach
                </svg>
            </div>
        </article>

        <aside class="income-panel income-sources-panel">
            <div class="income-panel-heading">
                <div>
                    <h2>Distribusi Metode Pembayaran</h2>
                    <p>Proporsi nilai pemasukan per metode</p>
                </div>
                <span class="income-chart-icon"><i class="fa-solid fa-chart-pie"></i></span>
            </div>
            @if($paymentMethodTotals->isNotEmpty())
                <div class="income-source-list">
                    @foreach($paymentMethodTotals as $method)
                        @php $share = $totalPemasukan > 0 ? round($method->total / $totalPemasukan * 100) : 0; @endphp
                        <div class="income-source">
                            <div class="income-source-heading">
                                <span><i class="income-source-dot color-{{ $loop->index }}"></i>{{ $method->bentuk ?: 'Metode lainnya' }}</span>
                                <strong>@money($method->total)</strong>
                            </div>
                            <div class="income-source-track"><span class="color-{{ $loop->index }}" style="width: {{ min($share, 100) }}%"></span></div>
                            <small>{{ number_format($method->transactions, 0, ',', '.') }} transaksi · {{ $share }}%</small>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="income-empty">Distribusi akan tampil setelah pemasukan pertama dicatat.</div>
            @endif
        </aside>
    </section>

    <section class="income-panel income-table-panel">
        <div class="income-panel-heading income-table-heading">
            <div>
                <h2>Daftar Pemasukan</h2>
                <p>{{ number_format($transaksi->total(), 0, ',', '.') }} transaksi ditemukan</p>
            </div>
        </div>
        <form class="income-filters" method="GET" action="{{ route('pemasukan.index') }}">
            <input type="hidden" name="search" value="{{ $search }}">
            <select name="bulan" aria-label="Filter bulan">
                @if($bulan !== 'all' && \Carbon\Carbon::createFromFormat('Y-m', $bulan)->lt(now()->startOfMonth()->subMonths(11)))
                    <option value="{{ $bulan }}" selected>{{ \Carbon\Carbon::createFromFormat('Y-m', $bulan)->locale('id')->translatedFormat('F Y') }}</option>
                @endif
                @foreach(range(0, 11) as $offset)
                    @php $optionMonth = now()->startOfMonth()->subMonths($offset); @endphp
                    <option value="{{ $optionMonth->format('Y-m') }}" {{ $bulan === $optionMonth->format('Y-m') ? 'selected' : '' }}>
                        {{ $optionMonth->locale('id')->translatedFormat('F Y') }}
                    </option>
                @endforeach
                <option value="all" {{ $bulan === 'all' ? 'selected' : '' }}>Semua bulan</option>
            </select>
            <select name="metode" aria-label="Filter metode pembayaran">
                <option value="">Semua metode bayar</option>
                @foreach($paymentMethods as $paymentMethod)
                    <option value="{{ $paymentMethod }}" {{ $metode === $paymentMethod ? 'selected' : '' }}>{{ $paymentMethod }}</option>
                @endforeach
            </select>
            <button class="income-button primary filter-submit" type="submit"><i class="fa-solid fa-filter"></i> Filter</button>
            <a class="income-button secondary filter-reset" href="{{ route('pemasukan.index') }}" title="Reset filter"><i class="fa-solid fa-rotate-left"></i></a>
        </form>

        <div class="income-table-wrap">
            <table class="income-table">
                <thead>
                    <tr>
                        <th class="row-number">No</th>
                        <th>Tanggal</th>
                        <th>Rincian</th>
                        <th>Bank</th>
                        <th class="transfer">Transfer/Tarik</th>
                        <th class="amount">Bayar</th>
                        <th class="receipt">Bukti</th>
                        <th class="actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transaksi as $item)
                        @php
                            $categoryLabel = $item->kategori ?: $legacyCategory;
                            $transactionCode = 'TRX-IN-' . str_pad((string) $item->id, 3, '0', STR_PAD_LEFT);
                            $isCash = preg_match('/tunai|cash/i', $item->bentuk) === 1;
                        @endphp
                        <tr>
                            <td class="row-number">{{ $transaksi->firstItem() + $loop->index }}</td>
                            <td class="income-date">@userDate($item->tanggal)</td>
                            <td class="income-description">
                                <span class="income-category">{{ $categoryLabel }}</span>
                                <span class="income-detail-description">{{ $item->deskripsi }}</span>
                            </td>
                            <td class="income-bank">{{ $isCash ? 'CASH' : $item->bentuk }}</td>
                            <td class="amount">@if(!$isCash)@moneyvalue($item->jumlah)@endif</td>
                            <td class="amount">@money($item->jumlah)</td>
                            <td class="receipt">
                                @if($item->bukti)
                                    <a class="income-receipt-link" href="{{ route('pemasukan.bukti', $item) }}" title="Unduh bukti transaksi">
                                        <i class="fa-solid fa-paperclip"></i> {{ basename($item->bukti) }}
                                    </a>
                                @else
                                    <span class="income-no-receipt">Tidak ada</span>
                                @endif
                            </td>
                            <td class="actions">
                                <div class="income-row-actions">
                                    <button class="income-icon-button view" type="button" title="Lihat detail" aria-label="Lihat detail"
                                        data-view-income
                                        data-code="{{ $transactionCode }}"
                                        data-date="@userDate($item->tanggal)"
                                        data-category="{{ $categoryLabel }}"
                                        data-description="{{ $item->deskripsi }}"
                                        data-method="{{ $item->bentuk }}"
                                        data-amount="@money($item->jumlah)"
                                        data-receipt="{{ $item->bukti ? basename($item->bukti) : 'Tidak ada bukti' }}">
                                        <i class="fa-regular fa-eye"></i>
                                    </button>
                                    <button class="income-icon-button edit" type="button" title="Edit data" aria-label="Edit data"
                                        data-edit-income
                                        data-id="{{ $item->id }}"
                                        data-update-url="{{ route('pemasukan.update', $item) }}"
                                        data-date="{{ $item->tanggal->format('Y-m-d') }}"
                                        data-description="{{ $item->deskripsi }}"
                                        data-method="{{ $item->bentuk }}"
                                        data-amount="{{ $item->jumlah }}">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <form action="{{ route('pemasukan.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus pemasukan ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="bulan" value="{{ $bulan }}">
                                        <input type="hidden" name="search" value="{{ $search }}">
                                        <input type="hidden" name="metode" value="{{ $metode }}">
                                        <button class="income-icon-button delete" type="submit" title="Hapus data" aria-label="Hapus data">
                                            <i class="fa-regular fa-trash-can"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="income-empty-row" colspan="8">Belum ada pemasukan yang cocok dengan filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($transaksi->hasPages())
            <div class="income-pagination">{{ $transaksi->links() }}</div>
        @endif
    </section>
</div>

<dialog class="income-dialog" id="incomeDialog" aria-labelledby="incomeDialogTitle">
    <div class="income-dialog-heading">
        <div>
            <h2 id="incomeDialogTitle">Catat Pemasukan Baru</h2>
            <p>Registrasi transaksi kas masuk kantor.</p>
        </div>
        <button class="income-dialog-close" type="button" data-close-income aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <form class="income-form" id="incomeForm" action="{{ route('pemasukan.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="_method" id="incomeMethod" value="PUT" disabled>
        <input type="hidden" name="_transaksi_id" id="incomeId" value="{{ old('_transaksi_id') }}" disabled>
        <input type="hidden" name="jenis" value="masuk">
        <input type="hidden" name="jumlah" id="incomeAmountRaw" value="{{ old('jumlah') }}">
        <input type="hidden" name="bulan" value="{{ $bulan }}">
        <div class="income-form-grid">
            <label>
                Jumlah (Rp)
                <input type="text" id="incomeAmount" data-number-format-input="incomeAmountRaw" inputmode="numeric" autocomplete="off" value="{{ old('jumlah') }}" placeholder="Contoh: 15.000.000" required>
                @error('jumlah')<small class="income-field-error">{{ $message }}</small>@enderror
            </label>
            <label>
                Tanggal transaksi
                <input type="date" name="tanggal" id="incomeDate" value="{{ old('tanggal', now()->toDateString()) }}" required>
                @error('tanggal')<small class="income-field-error">{{ $message }}</small>@enderror
            </label>
            <label>
                Metode pembayaran
                <select name="bentuk" id="incomePaymentMethod" required>
                    @foreach($paymentOptions as $value => $label)
                        <option value="{{ $value }}" {{ $selectedIncomeMethod === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                @error('bentuk')<small class="income-field-error">{{ $message }}</small>@enderror
            </label>
            <label class="full">
                Deskripsi
                <textarea name="deskripsi" id="incomeDescription" rows="3" maxlength="1000" required>{{ old('deskripsi') }}</textarea>
                @error('deskripsi')<small class="income-field-error">{{ $message }}</small>@enderror
            </label>
            <label class="full">
                Unggah bukti transaksi <span class="income-optional">(opsional)</span>
                <input type="file" name="bukti" id="incomeReceipt" accept=".pdf,.png,.jpg,.jpeg">
                <small class="income-field-hint" id="incomeReceiptHint">PDF, PNG, atau JPG; maksimal 5 MB.</small>
                @error('bukti')<small class="income-field-error">{{ $message }}</small>@enderror
            </label>
        </div>
        <div class="income-dialog-actions">
            <button class="income-button secondary" type="button" data-close-income>Batal</button>
            <button class="income-button primary" type="submit" id="incomeSubmit">Simpan Pemasukan</button>
        </div>
    </form>
</dialog>

<dialog class="income-dialog income-detail-dialog" id="incomeDetailDialog" aria-labelledby="incomeDetailTitle">
    <div class="income-dialog-heading">
        <div>
            <h2 id="incomeDetailTitle">Detail Pemasukan</h2>
            <p id="incomeDetailCode"></p>
        </div>
        <button class="income-dialog-close" type="button" data-close-detail aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <dl class="income-detail-list">
        <div><dt>Tanggal</dt><dd id="incomeDetailDate"></dd></div>
        <div><dt>Kategori</dt><dd id="incomeDetailCategory"></dd></div>
        <div><dt>Keterangan / Sumber</dt><dd id="incomeDetailDescription"></dd></div>
        <div><dt>Metode pembayaran</dt><dd id="incomeDetailMethod"></dd></div>
        <div><dt>Nominal</dt><dd id="incomeDetailAmount"></dd></div>
        <div><dt>Bukti transaksi</dt><dd id="incomeDetailReceipt"></dd></div>
    </dl>
</dialog>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pemasukan.css') }}">
@endpush

@push('scripts')
<script>
    (() => {
        const incomeDialog = document.getElementById('incomeDialog');
        const detailDialog = document.getElementById('incomeDetailDialog');
        const form = document.getElementById('incomeForm');
        const methodOverride = document.getElementById('incomeMethod');
        const incomeId = document.getElementById('incomeId');
        const paymentMethod = document.getElementById('incomePaymentMethod');
        const title = document.getElementById('incomeDialogTitle');
        const submit = document.getElementById('incomeSubmit');
        const createAction = form.action;

        const openCreateDialog = () => {
            form.reset();
            form.action = createAction;
            methodOverride.disabled = true;
            incomeId.disabled = true;
            document.getElementById('incomeAmount').value = '';
            document.getElementById('incomeAmountRaw').value = '';
            document.getElementById('incomeDate').value = '{{ now()->toDateString() }}';
            title.textContent = 'Catat Pemasukan Baru';
            submit.textContent = 'Simpan Pemasukan';
            document.getElementById('incomeReceiptHint').textContent = 'PDF, PNG, atau JPG; maksimal 5 MB.';
            incomeDialog.showModal();
        };

        document.querySelectorAll('[data-open-income], [data-open-transaction]').forEach((button) => {
            button.addEventListener('click', openCreateDialog);
        });
        document.querySelectorAll('[data-close-income]').forEach((button) => {
            button.addEventListener('click', () => incomeDialog.close());
        });

        document.querySelectorAll('[data-edit-income]').forEach((button) => {
            button.addEventListener('click', () => {
                form.reset();
                form.action = button.dataset.updateUrl;
                methodOverride.disabled = false;
                incomeId.disabled = false;
                incomeId.value = button.dataset.id;
                document.getElementById('incomeDate').value = button.dataset.date;
                const amountInput = document.getElementById('incomeAmount');
                amountInput.value = button.dataset.amount;
                amountInput.dispatchEvent(new Event('input', { bubbles: true }));
                const methodExists = Array.from(paymentMethod.options)
                    .some((option) => option.value === button.dataset.method);
                if (!methodExists) {
                    paymentMethod.add(new Option(button.dataset.method, button.dataset.method));
                }
                paymentMethod.value = button.dataset.method;
                document.getElementById('incomeDescription').value = button.dataset.description;
                document.getElementById('incomeReceiptHint').textContent = 'Pilih file baru hanya jika ingin mengganti bukti yang tersimpan.';
                title.textContent = 'Edit Pemasukan';
                submit.textContent = 'Simpan Perubahan';
                incomeDialog.showModal();
            });
        });

        document.querySelectorAll('[data-view-income]').forEach((button) => {
            button.addEventListener('click', () => {
                document.getElementById('incomeDetailCode').textContent = button.dataset.code;
                document.getElementById('incomeDetailDate').textContent = button.dataset.date;
                document.getElementById('incomeDetailCategory').textContent = button.dataset.category;
                document.getElementById('incomeDetailDescription').textContent = button.dataset.description;
                document.getElementById('incomeDetailMethod').textContent = button.dataset.method;
                document.getElementById('incomeDetailAmount').textContent = button.dataset.amount;
                document.getElementById('incomeDetailReceipt').textContent = button.dataset.receipt;
                detailDialog.showModal();
            });
        });

        document.querySelectorAll('[data-close-detail]').forEach((button) => {
            button.addEventListener('click', () => detailDialog.close());
        });

        if (@json($hasIncomeErrors)) {
            if (@json(old('_method') === 'PUT') && incomeId.value) {
                const editButton = Array.from(document.querySelectorAll('[data-edit-income]'))
                    .find((button) => button.dataset.id === incomeId.value);

                if (editButton) {
                    form.action = editButton.dataset.updateUrl;
                    methodOverride.disabled = false;
                    incomeId.disabled = false;
                    title.textContent = 'Edit Pemasukan';
                    submit.textContent = 'Simpan Perubahan';
                }
            }

            incomeDialog.showModal();
        }
    })();
</script>
@endpush
