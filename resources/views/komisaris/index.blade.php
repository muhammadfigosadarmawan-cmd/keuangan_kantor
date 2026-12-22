@extends('layouts.app')

@section('content')
@php
    $paymentOptions = config('payment_methods');
    foreach ($paymentMethods as $paymentMethod) {
        if (!array_key_exists($paymentMethod, $paymentOptions)) {
            $paymentOptions[$paymentMethod] = $paymentMethod;
        }
    }
    $selectedPaymentMethod = old('bentuk', 'Cash');
    if (!array_key_exists($selectedPaymentMethod, $paymentOptions)) {
        $paymentOptions[$selectedPaymentMethod] = $selectedPaymentMethod;
    }
    $chartMax = max(
        $monthlyCashflow->max('income') ?? 0,
        $monthlyCashflow->max('expense') ?? 0,
        1
    );
    $lastChartIndex = max($monthlyCashflow->count() - 1, 1);
    $incomePoints = [];
    $expensePoints = [];

    foreach ($monthlyCashflow->values() as $index => $month) {
        $x = 40 + (610 * $index / $lastChartIndex);
        $incomeY = 158 - (120 * $month['income'] / $chartMax);
        $expenseY = 158 - (120 * $month['expense'] / $chartMax);
        $incomePoints[] = number_format($x, 1, '.', '') . ',' . number_format($incomeY, 1, '.', '');
        $expensePoints[] = number_format($x, 1, '.', '') . ',' . number_format($expenseY, 1, '.', '');
    }

    $incomeLine = $incomePoints ? 'M ' . implode(' L ', $incomePoints) : '';
    $expenseLine = $expensePoints ? 'M ' . implode(' L ', $expensePoints) : '';
    $incomeArea = $incomeLine ? $incomeLine . ' L 650 162 L 40 162 Z' : '';
    $expenseArea = $expenseLine ? $expenseLine . ' L 650 162 L 40 162 Z' : '';
    $totalMutationAmount = $pemasukan + $pengeluaran;
    $hasKomisarisErrors = $errors->hasAny(['jenis', 'jumlah', 'tanggal', 'bentuk', 'deskripsi', 'bukti']);
@endphp

<div class="komisaris-page">
    <section class="komisaris-heading">
        <div>
            <div class="komisaris-breadcrumb">
                <span>Keuangan</span><i class="fa-solid fa-chevron-right"></i>
                <span>Otoritas Fiskal</span><i class="fa-solid fa-chevron-right"></i>
                <strong>Komisaris</strong>
            </div>
            <div class="komisaris-title-row">
                <h1>Keuangan Komisaris</h1>
                <span class="komisaris-status"><i></i> Fiskal Independen</span>
            </div>
            <p>Portofolio keuangan Dewan Pengawas &amp; Komisaris untuk mencatat dana pengawasan, biaya audit, rapat, dan honorarium.</p>
        </div>
        <div class="komisaris-heading-actions">
            <a class="komisaris-button secondary" href="{{ route('komisaris.export', request()->query()) }}">
                <i class="fa-solid fa-file-excel"></i> Ekspor Excel
            </a>
            <a class="komisaris-button secondary" href="{{ route('komisaris.print', request()->query()) }}" target="_blank" rel="noopener">
                <i class="fa-solid fa-file-pdf"></i> Cetak / Simpan PDF
            </a>
            <button class="komisaris-button primary" type="button" data-open-komisaris>
                <i class="fa-solid fa-plus"></i> Tambah Transaksi Komisaris
            </button>
        </div>
    </section>

    <section class="komisaris-metrics" aria-label="Ringkasan keuangan Komisaris">
        <article class="komisaris-metric balance">
            <div class="komisaris-metric-top">
                <span>Saldo Komisaris</span>
                <i class="fa-solid fa-wallet"></i>
            </div>
            <strong>@money($saldo)</strong>
            <small>Akumulasi pemasukan dikurangi pengeluaran</small>
        </article>
        <article class="komisaris-metric income">
            <div class="komisaris-metric-top">
                <span>Total Pemasukan Komisaris</span>
                <i class="fa-solid fa-arrow-trend-up"></i>
            </div>
            <strong>@money($pemasukan)</strong>
            <small>{{ number_format($jumlahMasuk, 0, ',', '.') }} transaksi pemasukan</small>
        </article>
        <article class="komisaris-metric expense">
            <div class="komisaris-metric-top">
                <span>Total Pengeluaran Komisaris</span>
                <i class="fa-solid fa-arrow-trend-down"></i>
            </div>
            <strong>@money($pengeluaran)</strong>
            <small>{{ number_format($jumlahKeluar, 0, ',', '.') }} transaksi pengeluaran</small>
        </article>
        <article class="komisaris-metric volume">
            <div class="komisaris-metric-top">
                <span>Total Volume Buku Komisaris</span>
                <i class="fa-solid fa-receipt"></i>
            </div>
            <strong>{{ number_format($jumlahTransaksi, 0, ',', '.') }} transaksi</strong>
            <small>
                <span>{{ number_format($jumlahMasuk, 0, ',', '.') }} masuk</span>
                <span>{{ number_format($jumlahKeluar, 0, ',', '.') }} keluar</span>
            </small>
        </article>
    </section>

    <section class="komisaris-analytics">
        <article class="komisaris-panel komisaris-chart-panel">
            <div class="komisaris-panel-heading">
                <div>
                    <h2>Tren Arus Kas Komisaris</h2>
                    <p>Perbandingan pemasukan dan pengeluaran enam bulan terakhir</p>
                </div>
                <div class="komisaris-legend">
                    <span><i class="income"></i> Pemasukan</span>
                    <span><i class="expense"></i> Pengeluaran</span>
                </div>
            </div>
            <div class="komisaris-chart-wrap">
                <svg class="komisaris-chart" viewBox="0 0 680 185" role="img" aria-label="Grafik pemasukan dan pengeluaran Komisaris enam bulan terakhir">
                    <defs>
                        <linearGradient id="komisarisIncomeFill" x1="0" x2="0" y1="0" y2="1">
                            <stop offset="0%" stop-color="#8B5CF6" stop-opacity=".24"></stop>
                            <stop offset="100%" stop-color="#8B5CF6" stop-opacity="0"></stop>
                        </linearGradient>
                        <linearGradient id="komisarisExpenseFill" x1="0" x2="0" y1="0" y2="1">
                            <stop offset="0%" stop-color="#1769FF" stop-opacity=".15"></stop>
                            <stop offset="100%" stop-color="#1769FF" stop-opacity="0"></stop>
                        </linearGradient>
                    </defs>
                    @foreach([20, 66, 112, 158] as $gridY)
                        <line x1="40" x2="650" y1="{{ $gridY }}" y2="{{ $gridY }}" class="komisaris-grid-line"></line>
                    @endforeach
                    <text x="34" y="23" text-anchor="end" class="komisaris-axis-label">@money($chartMax)</text>
                    <text x="34" y="91" text-anchor="end" class="komisaris-axis-label">@money($chartMax / 2)</text>
                    <text x="34" y="162" text-anchor="end" class="komisaris-axis-label">@money(0)</text>
                    @foreach($monthlyCashflow->values() as $index => $month)
                        @php
                            $barX = 72 + (92 * $index);
                            $incomeHeight = 136 * $month['income'] / $chartMax;
                            $expenseHeight = 136 * $month['expense'] / $chartMax;
                        @endphp
                        <rect x="{{ $barX }}" y="{{ 158 - $incomeHeight }}" width="34" height="{{ max($incomeHeight, 2) }}" rx="7" fill="#1F9D55"></rect>
                        <rect x="{{ $barX + 38 }}" y="{{ 158 - $expenseHeight }}" width="34" height="{{ max($expenseHeight, 2) }}" rx="7" fill="#F59E0B"></rect>
                        <text x="{{ $barX + 36 }}" y="180" text-anchor="middle" class="komisaris-month-label">{{ $month['label'] }}</text>
                    @endforeach
                </svg>
            </div>
        </article>

        <aside class="komisaris-panel komisaris-category-panel">
            <div class="komisaris-panel-heading">
                <div>
                    <h2>Komposisi Transaksi</h2>
                    <p>Nilai berdasarkan kategori komisaris</p>
                </div>
                <i class="fa-solid fa-chart-pie komisaris-category-icon"></i>
            </div>
            @if($categoryTotals->isNotEmpty())
                <div class="komisaris-category-list">
                    @foreach($categoryTotals as $categoryTotal)
                        @php
                            $share = $totalMutationAmount > 0 ? round($categoryTotal->total / $totalMutationAmount * 100) : 0;
                            $kindLabel = $categoryTotal->jenis === 'masuk' ? 'Pemasukan' : 'Pengeluaran';
                        @endphp
                        <div class="komisaris-category-item">
                            <div class="komisaris-category-heading">
                                <span><i class="{{ $categoryTotal->jenis }}"></i><span>{{ $categoryTotal->kategori }} <small>{{ $kindLabel }}</small></span></span>
                                <strong>{{ $share }}%</strong>
                            </div>
                            <div class="komisaris-category-track">
                                <span class="{{ $categoryTotal->jenis }}" style="width: {{ min($share, 100) }}%"></span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="komisaris-empty">Komposisi akan tampil setelah transaksi Komisaris pertama dicatat.</div>
            @endif
        </aside>
    </section>

    <section class="komisaris-panel komisaris-table-panel">
        <div class="komisaris-panel-heading komisaris-table-heading">
            <div>
                <h2>Buku Transaksi Komisaris</h2>
                <p>{{ number_format($transaksi->total(), 0, ',', '.') }} transaksi ditemukan</p>
            </div>
            <a class="komisaris-button secondary komisaris-export-mobile" href="{{ route('komisaris.export', request()->query()) }}">
                <i class="fa-solid fa-file-excel"></i> Excel
            </a>
            <a class="komisaris-button secondary komisaris-export-mobile" href="{{ route('komisaris.print', request()->query()) }}" target="_blank" rel="noopener">
                <i class="fa-solid fa-file-pdf"></i> PDF
            </a>
        </div>

        <nav class="komisaris-tabs" aria-label="Filter jenis transaksi">
            @foreach(['semua' => 'Semua Mutasi', 'masuk' => 'Pemasukan', 'keluar' => 'Pengeluaran'] as $key => $label)
                <a class="{{ $jenis === $key ? 'active' : '' }}"
                   href="{{ route('komisaris.index', array_merge(request()->query(), ['jenis' => $key])) }}">
                    {{ $label }}
                    @if($key === 'masuk')<span>{{ $jumlahMasuk }}</span>@endif
                    @if($key === 'keluar')<span>{{ $jumlahKeluar }}</span>@endif
                </a>
            @endforeach
        </nav>

        <form class="komisaris-filters" method="GET" action="{{ route('komisaris.index') }}">
            <input type="hidden" name="jenis" value="{{ $jenis }}">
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
            <button class="komisaris-button primary filter-submit" type="submit"><i class="fa-solid fa-filter"></i> Filter</button>
            <a class="komisaris-button secondary filter-reset" href="{{ route('komisaris.index') }}" title="Reset filter"><i class="fa-solid fa-rotate-left"></i></a>
        </form>

        <div class="komisaris-table-wrap">
            <table class="komisaris-table">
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
                            $transactionCode = 'TRX-KOM-' . str_pad((string) $item->id, 3, '0', STR_PAD_LEFT);
                            $categoryLabel = $item->kategori;
                            $isCash = preg_match('/tunai|cash/i', $item->bentuk) === 1;
                        @endphp
                        <tr>
                            <td class="row-number">{{ $transaksi->firstItem() + $loop->index }}</td>
                            <td class="komisaris-date">@userDate($item->tanggal)</td>
                            <td class="komisaris-description">
                                <span class="komisaris-kind {{ $item->jenis }}">{{ $item->jenis === 'masuk' ? 'Pemasukan' : 'Pengeluaran' }}</span>
                                @if($categoryLabel)
                                    <span class="komisaris-category-label">{{ $categoryLabel }}</span>
                                @endif
                                <span class="komisaris-detail-description">{{ $item->deskripsi }}</span>
                            </td>
                            <td class="komisaris-payment">{{ $isCash ? 'CASH' : $item->bentuk }}</td>
                            <td class="amount transfer {{ $item->jenis }}">@if(!$isCash)@moneyvalue($item->jumlah)@endif</td>
                            <td class="amount {{ $item->jenis }}">@money($item->jumlah)</td>
                            <td class="receipt">
                                @if($item->bukti)
                                    <a class="komisaris-receipt-link" href="{{ route('komisaris.bukti', $item) }}" title="Unduh bukti transaksi"><i class="fa-solid fa-paperclip"></i> Bukti</a>
                                @else
                                    <span class="komisaris-no-receipt">-</span>
                                @endif
                            </td>
                            <td class="actions">
                                <div class="komisaris-row-actions">
                                    <button class="komisaris-icon-button view" type="button" title="Lihat detail" aria-label="Lihat detail"
                                        data-view-komisaris
                                        data-code="{{ $transactionCode }}"
                                        data-date="@userDate($item->tanggal)"
                                        data-kind="{{ $item->jenis === 'masuk' ? 'Pemasukan Komisaris' : 'Pengeluaran Komisaris' }}"
                                        data-description="{{ $item->deskripsi }}"
                                        data-method="{{ $item->bentuk }}"
                                        data-amount="{{ $item->jenis === 'masuk' ? '+' : '−' }} @money($item->jumlah)"
                                        data-receipt="{{ $item->bukti ? basename($item->bukti) : 'Tidak ada bukti' }}">
                                        <i class="fa-regular fa-eye"></i>
                                    </button>
                                    <button class="komisaris-icon-button edit" type="button" title="Edit transaksi" aria-label="Edit transaksi"
                                        data-edit-komisaris
                                        data-id="{{ $item->id }}"
                                        data-update-url="{{ route('komisaris.update', $item) }}"
                                        data-kind="{{ $item->jenis }}"
                                        data-date="{{ $item->tanggal->format('Y-m-d') }}"
                                        data-amount="{{ $item->jumlah }}"
                                        data-method="{{ $item->bentuk }}"
                                        data-description="{{ $item->deskripsi }}"
                                        data-receipt="{{ $item->bukti ? basename($item->bukti) : '' }}">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <form action="{{ route('komisaris.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus transaksi Komisaris ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="bulan" value="{{ $bulan }}">
                                        <input type="hidden" name="jenis" value="{{ $jenis }}">
                                        <input type="hidden" name="metode" value="{{ $metode }}">
                                        <input type="hidden" name="search" value="{{ $search }}">
                                        <button class="komisaris-icon-button delete" type="submit" title="Hapus transaksi" aria-label="Hapus transaksi"><i class="fa-regular fa-trash-can"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="komisaris-empty-row" colspan="8">Belum ada transaksi Komisaris yang cocok dengan filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($transaksi->hasPages())
            <div class="komisaris-pagination">{{ $transaksi->links() }}</div>
        @endif
    </section>
</div>

<dialog class="komisaris-dialog" id="komisarisDialog" aria-labelledby="komisarisDialogTitle">
    <div class="komisaris-dialog-heading">
        <div>
            <h2 id="komisarisDialogTitle">Tambah Transaksi Komisaris</h2>
            <p>Pembukuan khusus portofolio Komisaris.</p>
        </div>
        <button class="komisaris-dialog-close" type="button" data-close-komisaris aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <form class="komisaris-form" id="komisarisForm" action="{{ route('komisaris.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="_method" id="komisarisMethod" value="PUT" disabled>
        <input type="hidden" name="_transaksi_id" id="komisarisId" value="{{ old('_transaksi_id') }}" disabled>
        <input type="hidden" name="jumlah" id="komisarisAmountRaw" value="{{ old('jumlah') }}">
        <div class="komisaris-form-grid">
            <label class="full">
                Jenis transaksi
                <select name="jenis" id="komisarisKind" required>
                    <option value="masuk" {{ old('jenis', 'masuk') === 'masuk' ? 'selected' : '' }}>Pemasukan Komisaris</option>
                    <option value="keluar" {{ old('jenis') === 'keluar' ? 'selected' : '' }}>Pengeluaran Komisaris</option>
                </select>
                @error('jenis')<small class="komisaris-field-error">{{ $message }}</small>@enderror
            </label>
            <label>
                Tanggal transaksi
                <input type="date" name="tanggal" id="komisarisDate" value="{{ old('tanggal', now()->toDateString()) }}" required>
                @error('tanggal')<small class="komisaris-field-error">{{ $message }}</small>@enderror
            </label>
            <label>
                Nominal (Rp)
                <input type="text" id="komisarisAmount" data-number-format-input="komisarisAmountRaw" inputmode="numeric" autocomplete="off" value="{{ old('jumlah') }}" placeholder="Contoh: 15.000.000" required>
                @error('jumlah')<small class="komisaris-field-error">{{ $message }}</small>@enderror
            </label>
            <label>
                Metode / rekening
                <select name="bentuk" id="komisarisMethodName" required>
                    @foreach($paymentOptions as $value => $label)
                        <option value="{{ $value }}" {{ $selectedPaymentMethod === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                @error('bentuk')<small class="komisaris-field-error">{{ $message }}</small>@enderror
            </label>
            <label class="full">
                Keterangan
                <textarea name="deskripsi" id="komisarisDescription" rows="3" maxlength="1000" placeholder="Jelaskan tujuan pemasukan atau penggunaan dana..." required>{{ old('deskripsi') }}</textarea>
                @error('deskripsi')<small class="komisaris-field-error">{{ $message }}</small>@enderror
            </label>
            <label class="full">
                Lampiran dokumen / bukti bayar <span class="komisaris-optional">(opsional)</span>
                <input type="file" name="bukti" id="komisarisReceipt" accept=".pdf,.png,.jpg,.jpeg">
                <small class="komisaris-field-hint" id="komisarisReceiptHint">PDF, PNG, atau JPG; maksimal 5 MB.</small>
                @error('bukti')<small class="komisaris-field-error">{{ $message }}</small>@enderror
            </label>
        </div>
        <div class="komisaris-dialog-actions">
            <button class="komisaris-button secondary" type="button" data-close-komisaris>Batal</button>
            <button class="komisaris-button primary" type="submit" id="komisarisSubmit">Simpan Transaksi</button>
        </div>
    </form>
</dialog>

<dialog class="komisaris-dialog komisaris-detail-dialog" id="komisarisDetailDialog" aria-labelledby="komisarisDetailTitle">
    <div class="komisaris-dialog-heading">
        <div>
            <h2 id="komisarisDetailTitle">Detail Transaksi Komisaris</h2>
            <p id="komisarisDetailCode"></p>
        </div>
        <button class="komisaris-dialog-close" type="button" data-close-komisaris-detail aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <dl class="komisaris-detail-list">
        <div><dt>Jenis transaksi</dt><dd id="komisarisDetailKind"></dd></div>
        <div><dt>Tanggal</dt><dd id="komisarisDetailDate"></dd></div>
        <div><dt>Keterangan</dt><dd id="komisarisDetailDescription"></dd></div>
        <div><dt>Metode / rekening</dt><dd id="komisarisDetailMethod"></dd></div>
        <div><dt>Nominal</dt><dd id="komisarisDetailAmount"></dd></div>
        <div><dt>Bukti transaksi</dt><dd id="komisarisDetailReceipt"></dd></div>
    </dl>
</dialog>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/komisaris.css') }}">
@endpush

@push('scripts')
<script>
    (() => {
        const dialog = document.getElementById('komisarisDialog');
        const detailDialog = document.getElementById('komisarisDetailDialog');
        const form = document.getElementById('komisarisForm');
        const methodOverride = document.getElementById('komisarisMethod');
        const komisarisId = document.getElementById('komisarisId');
        const kindSelect = document.getElementById('komisarisKind');
        const amountInput = document.getElementById('komisarisAmount');
        const paymentMethod = document.getElementById('komisarisMethodName');
        const title = document.getElementById('komisarisDialogTitle');
        const submit = document.getElementById('komisarisSubmit');
        const createAction = form.action;

        const resetCreateForm = () => {
            form.reset();
            form.action = createAction;
            methodOverride.disabled = true;
            komisarisId.disabled = true;
            kindSelect.value = 'masuk';
            amountInput.value = '';
            document.getElementById('komisarisAmountRaw').value = '';
            document.getElementById('komisarisDate').value = '{{ now()->toDateString() }}';
            title.textContent = 'Tambah Transaksi Komisaris';
            submit.textContent = 'Simpan Transaksi';
            document.getElementById('komisarisReceiptHint').textContent = 'PDF, PNG, atau JPG; maksimal 5 MB.';
        };

        document.querySelectorAll('[data-open-komisaris], [data-open-transaction]').forEach((button) => {
            button.addEventListener('click', () => {
                resetCreateForm();
                dialog.showModal();
            });
        });
        document.querySelectorAll('[data-close-komisaris]').forEach((button) => {
            button.addEventListener('click', () => dialog.close());
        });

        document.querySelectorAll('[data-edit-komisaris]').forEach((button) => {
            button.addEventListener('click', () => {
                form.reset();
                form.action = button.dataset.updateUrl;
                methodOverride.disabled = false;
                komisarisId.disabled = false;
                komisarisId.value = button.dataset.id;
                kindSelect.value = button.dataset.kind;
                document.getElementById('komisarisDate').value = button.dataset.date;
                amountInput.value = button.dataset.amount.replace(/\D/g, '');
                amountInput.dispatchEvent(new Event('input', { bubbles: true }));
                const methodExists = Array.from(paymentMethod.options)
                    .some((option) => option.value === button.dataset.method);
                if (!methodExists) {
                    paymentMethod.add(new Option(button.dataset.method, button.dataset.method));
                }
                paymentMethod.value = button.dataset.method;
                document.getElementById('komisarisDescription').value = button.dataset.description;
                document.getElementById('komisarisReceiptHint').textContent = button.dataset.receipt
                    ? `Bukti saat ini: ${button.dataset.receipt}. Unggah file baru jika ingin menggantinya.`
                    : 'PDF, PNG, atau JPG; maksimal 5 MB.';
                title.textContent = 'Edit Transaksi Komisaris';
                submit.textContent = 'Simpan Perubahan';
                dialog.showModal();
            });
        });

        document.querySelectorAll('[data-view-komisaris]').forEach((button) => {
            button.addEventListener('click', () => {
                document.getElementById('komisarisDetailCode').textContent = button.dataset.code;
                document.getElementById('komisarisDetailKind').textContent = button.dataset.kind;
                document.getElementById('komisarisDetailDate').textContent = button.dataset.date;
                document.getElementById('komisarisDetailDescription').textContent = button.dataset.description;
                document.getElementById('komisarisDetailMethod').textContent = button.dataset.method;
                document.getElementById('komisarisDetailAmount').textContent = button.dataset.amount;
                document.getElementById('komisarisDetailReceipt').textContent = button.dataset.receipt;
                detailDialog.showModal();
            });
        });

        document.querySelectorAll('[data-close-komisaris-detail]').forEach((button) => {
            button.addEventListener('click', () => detailDialog.close());
        });

        if (@json($hasKomisarisErrors)) {
            if (@json(old('_method') === 'PUT') && komisarisId.value) {
                const editButton = Array.from(document.querySelectorAll('[data-edit-komisaris]'))
                    .find((button) => button.dataset.id === komisarisId.value);

                if (editButton) {
                    form.action = editButton.dataset.updateUrl;
                    methodOverride.disabled = false;
                    komisarisId.disabled = false;
                    title.textContent = 'Edit Transaksi Komisaris';
                    submit.textContent = 'Simpan Perubahan';
                }
            }

            dialog.showModal();
        }
    })();
</script>
@endpush
