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
    $hasDirectorErrors = $errors->hasAny(['jenis', 'jumlah', 'tanggal', 'bentuk', 'deskripsi', 'bukti']);
@endphp

<div class="director-page">
    <section class="director-heading">
        <div>
            <div class="director-breadcrumb">
                <span>Keuangan</span><i class="fa-solid fa-chevron-right"></i>
                <span>Otoritas Fiskal</span><i class="fa-solid fa-chevron-right"></i>
                <strong>Direktur</strong>
            </div>
            <div class="director-title-row">
                <h1>Keuangan Direktur</h1>
                <span class="director-status"><i></i> Pembukuan terpisah</span>
            </div>
            <p>Catat dan pantau pemasukan serta pengeluaran Direktur secara terpisah dari keuangan kantor.</p>
        </div>
        <div class="director-heading-actions">
            <a class="director-button secondary" href="{{ route('direktur.export', request()->query()) }}">
                <i class="fa-solid fa-file-excel"></i> Ekspor Excel
            </a>
            <a class="director-button secondary" href="{{ route('direktur.print', request()->query()) }}" target="_blank" rel="noopener">
                <i class="fa-solid fa-file-pdf"></i> Cetak / Simpan PDF
            </a>
            <button class="director-button primary" type="button" data-open-director>
                <i class="fa-solid fa-plus"></i> Tambah Transaksi Direktur
            </button>
        </div>
    </section>

    <section class="director-metrics" aria-label="Ringkasan keuangan Direktur">
        <article class="director-metric balance">
            <div class="director-metric-top">
                <span>Saldo Direktur</span>
                <i class="fa-solid fa-wallet"></i>
            </div>
            <strong>@money($saldo)</strong>
            <small>Akumulasi pemasukan dikurangi pengeluaran</small>
        </article>
        <article class="director-metric income">
            <div class="director-metric-top">
                <span>Total Pemasukan Direktur</span>
                <i class="fa-solid fa-arrow-trend-up"></i>
            </div>
            <strong>@money($pemasukan)</strong>
            <small>{{ number_format($jumlahMasuk, 0, ',', '.') }} transaksi pemasukan</small>
        </article>
        <article class="director-metric expense">
            <div class="director-metric-top">
                <span>Total Pengeluaran Direktur</span>
                <i class="fa-solid fa-arrow-trend-down"></i>
            </div>
            <strong>@money($pengeluaran)</strong>
            <small>{{ number_format($jumlahKeluar, 0, ',', '.') }} transaksi pengeluaran</small>
        </article>
        <article class="director-metric volume">
            <div class="director-metric-top">
                <span>Total Volume Buku Direksi</span>
                <i class="fa-solid fa-receipt"></i>
            </div>
            <strong>{{ number_format($jumlahTransaksi, 0, ',', '.') }} transaksi</strong>
            <small>
                <span>{{ number_format($jumlahMasuk, 0, ',', '.') }} masuk</span>
                <span>{{ number_format($jumlahKeluar, 0, ',', '.') }} keluar</span>
            </small>
        </article>
    </section>

    <section class="director-analytics">
        <article class="director-panel director-chart-panel">
            <div class="director-panel-heading">
                <div>
                    <h2>Tren Arus Kas Direktur</h2>
                    <p>Perbandingan pemasukan dan pengeluaran enam bulan terakhir</p>
                </div>
                <div class="director-legend">
                    <span><i class="income"></i> Pemasukan</span>
                    <span><i class="expense"></i> Pengeluaran</span>
                </div>
            </div>
            <div class="director-chart-wrap">
                <svg class="director-chart" viewBox="0 0 680 185" role="img" aria-label="Grafik pemasukan dan pengeluaran Direktur enam bulan terakhir">
                    <defs>
                        <linearGradient id="directorIncomeFill" x1="0" x2="0" y1="0" y2="1">
                            <stop offset="0%" stop-color="#10a879" stop-opacity=".24"></stop>
                            <stop offset="100%" stop-color="#10a879" stop-opacity="0"></stop>
                        </linearGradient>
                        <linearGradient id="directorExpenseFill" x1="0" x2="0" y1="0" y2="1">
                            <stop offset="0%" stop-color="#d34d5a" stop-opacity=".15"></stop>
                            <stop offset="100%" stop-color="#d34d5a" stop-opacity="0"></stop>
                        </linearGradient>
                    </defs>
                    @foreach([20, 66, 112, 158] as $gridY)
                        <line x1="40" x2="650" y1="{{ $gridY }}" y2="{{ $gridY }}" class="director-grid-line"></line>
                    @endforeach
                    <text x="34" y="23" text-anchor="end" class="director-axis-label">@money($chartMax)</text>
                    <text x="34" y="91" text-anchor="end" class="director-axis-label">@money($chartMax / 2)</text>
                    <text x="34" y="162" text-anchor="end" class="director-axis-label">@money(0)</text>
                    @foreach($monthlyCashflow->values() as $index => $month)
                        @php
                            $barX = 72 + (92 * $index);
                            $incomeHeight = 136 * $month['income'] / $chartMax;
                            $expenseHeight = 136 * $month['expense'] / $chartMax;
                        @endphp
                        <rect x="{{ $barX }}" y="{{ 158 - $incomeHeight }}" width="34" height="{{ max($incomeHeight, 2) }}" rx="7" fill="#1F9D55"></rect>
                        <rect x="{{ $barX + 38 }}" y="{{ 158 - $expenseHeight }}" width="34" height="{{ max($expenseHeight, 2) }}" rx="7" fill="#F59E0B"></rect>
                        <text x="{{ $barX + 36 }}" y="180" text-anchor="middle" class="director-month-label">{{ $month['label'] }}</text>
                    @endforeach
                </svg>
            </div>
        </article>

        <aside class="director-panel director-category-panel">
            <div class="director-panel-heading">
                <div>
                    <h2>Komposisi Transaksi</h2>
                    <p>Nilai berdasarkan kategori direksi</p>
                </div>
                <i class="fa-solid fa-chart-pie director-category-icon"></i>
            </div>
            @if($categoryTotals->isNotEmpty())
                <div class="director-category-list">
                    @foreach($categoryTotals as $categoryTotal)
                        @php
                            $share = $totalMutationAmount > 0 ? round($categoryTotal->total / $totalMutationAmount * 100) : 0;
                            $kindLabel = $categoryTotal->jenis === 'masuk' ? 'Pemasukan' : 'Pengeluaran';
                        @endphp
                        <div class="director-category-item">
                            <div class="director-category-heading">
                                <span><i class="{{ $categoryTotal->jenis }}"></i><span>{{ $categoryTotal->kategori }} <small>{{ $kindLabel }}</small></span></span>
                                <strong>{{ $share }}%</strong>
                            </div>
                            <div class="director-category-track">
                                <span class="{{ $categoryTotal->jenis }}" style="width: {{ min($share, 100) }}%"></span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="director-empty">Komposisi akan tampil setelah transaksi Direktur pertama dicatat.</div>
            @endif
        </aside>
    </section>

    <section class="director-panel director-table-panel">
        <div class="director-panel-heading director-table-heading">
            <div>
                <h2>Buku Transaksi Direktur</h2>
                <p>{{ number_format($transaksi->total(), 0, ',', '.') }} transaksi ditemukan</p>
            </div>
            <a class="director-button secondary director-export-mobile" href="{{ route('direktur.export', request()->query()) }}">
                <i class="fa-solid fa-file-excel"></i> Excel
            </a>
            <a class="director-button secondary director-export-mobile" href="{{ route('direktur.print', request()->query()) }}" target="_blank" rel="noopener">
                <i class="fa-solid fa-file-pdf"></i> PDF
            </a>
        </div>

        <nav class="director-tabs" aria-label="Filter jenis transaksi">
            @foreach(['semua' => 'Semua Mutasi', 'masuk' => 'Pemasukan', 'keluar' => 'Pengeluaran'] as $key => $label)
                <a class="{{ $jenis === $key ? 'active' : '' }}"
                   href="{{ route('direktur.index', array_merge(request()->query(), ['jenis' => $key])) }}">
                    {{ $label }}
                    @if($key === 'masuk')<span>{{ $jumlahMasuk }}</span>@endif
                    @if($key === 'keluar')<span>{{ $jumlahKeluar }}</span>@endif
                </a>
            @endforeach
        </nav>

        <form class="director-filters" method="GET" action="{{ route('direktur.index') }}">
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
            <button class="director-button primary filter-submit" type="submit"><i class="fa-solid fa-filter"></i> Filter</button>
            <a class="director-button secondary filter-reset" href="{{ route('direktur.index') }}" title="Reset filter"><i class="fa-solid fa-rotate-left"></i></a>
        </form>

        <div class="director-table-wrap">
            <table class="director-table">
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
                            $transactionCode = 'TRX-DIR-' . str_pad((string) $item->id, 3, '0', STR_PAD_LEFT);
                            $categoryLabel = $item->kategori;
                            $isCash = preg_match('/tunai|cash/i', $item->bentuk) === 1;
                        @endphp
                        <tr>
                            <td class="row-number">{{ $transaksi->firstItem() + $loop->index }}</td>
                            <td class="director-date">@userDate($item->tanggal)</td>
                            <td class="director-description">
                                <span class="director-kind {{ $item->jenis }}">{{ $item->jenis === 'masuk' ? 'Pemasukan' : 'Pengeluaran' }}</span>
                                @if($categoryLabel)
                                    <span class="director-category-label">{{ $categoryLabel }}</span>
                                @endif
                                <span class="director-detail-description">{{ $item->deskripsi }}</span>
                            </td>
                            <td class="director-payment">{{ $isCash ? 'CASH' : $item->bentuk }}</td>
                            <td class="amount transfer {{ $item->jenis }}">@if(!$isCash)@moneyvalue($item->jumlah)@endif</td>
                            <td class="amount {{ $item->jenis }}">@money($item->jumlah)</td>
                            <td class="receipt">
                                @if($item->bukti)
                                    <a class="director-receipt-link" href="{{ route('direktur.bukti', $item) }}" title="Unduh bukti transaksi"><i class="fa-solid fa-paperclip"></i> Bukti</a>
                                @else
                                    <span class="director-no-receipt">-</span>
                                @endif
                            </td>
                            <td class="actions">
                                <div class="director-row-actions">
                                    <button class="director-icon-button view" type="button" title="Lihat detail" aria-label="Lihat detail"
                                        data-view-director
                                        data-code="{{ $transactionCode }}"
                                        data-date="@userDate($item->tanggal)"
                                        data-kind="{{ $item->jenis === 'masuk' ? 'Pemasukan Direktur' : 'Pengeluaran Direktur' }}"
                                        data-description="{{ $item->deskripsi }}"
                                        data-method="{{ $item->bentuk }}"
                                        data-amount="{{ $item->jenis === 'masuk' ? '+' : '−' }} @money($item->jumlah)"
                                        data-receipt="{{ $item->bukti ? basename($item->bukti) : 'Tidak ada bukti' }}">
                                        <i class="fa-regular fa-eye"></i>
                                    </button>
                                    <button class="director-icon-button edit" type="button" title="Edit transaksi" aria-label="Edit transaksi"
                                        data-edit-director
                                        data-id="{{ $item->id }}"
                                        data-update-url="{{ route('direktur.update', $item) }}"
                                        data-kind="{{ $item->jenis }}"
                                        data-date="{{ $item->tanggal->format('Y-m-d') }}"
                                        data-amount="{{ $item->jumlah }}"
                                        data-method="{{ $item->bentuk }}"
                                        data-description="{{ $item->deskripsi }}"
                                        data-receipt="{{ $item->bukti ? basename($item->bukti) : '' }}">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <form action="{{ route('direktur.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus transaksi Direktur ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="bulan" value="{{ $bulan }}">
                                        <input type="hidden" name="jenis" value="{{ $jenis }}">
                                        <input type="hidden" name="metode" value="{{ $metode }}">
                                        <input type="hidden" name="search" value="{{ $search }}">
                                        <button class="director-icon-button delete" type="submit" title="Hapus transaksi" aria-label="Hapus transaksi"><i class="fa-regular fa-trash-can"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="director-empty-row" colspan="8">Belum ada transaksi Direktur yang cocok dengan filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($transaksi->hasPages())
            <div class="director-pagination">{{ $transaksi->links() }}</div>
        @endif
    </section>
</div>

<dialog class="director-dialog" id="directorDialog" aria-labelledby="directorDialogTitle">
    <div class="director-dialog-heading">
        <div>
            <h2 id="directorDialogTitle">Tambah Transaksi Direktur</h2>
            <p>Pembukuan khusus portofolio Direktur.</p>
        </div>
        <button class="director-dialog-close" type="button" data-close-director aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <form class="director-form" id="directorForm" action="{{ route('direktur.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="_method" id="directorMethod" value="PUT" disabled>
        <input type="hidden" name="_transaksi_id" id="directorId" value="{{ old('_transaksi_id') }}" disabled>
        <input type="hidden" name="jumlah" id="directorAmountRaw" value="{{ old('jumlah') }}">
        <div class="director-form-grid">
            <label class="full">
                Jenis transaksi
                <select name="jenis" id="directorKind" required>
                    <option value="masuk" {{ old('jenis', 'masuk') === 'masuk' ? 'selected' : '' }}>Pemasukan Direktur</option>
                    <option value="keluar" {{ old('jenis') === 'keluar' ? 'selected' : '' }}>Pengeluaran Direktur</option>
                </select>
                @error('jenis')<small class="director-field-error">{{ $message }}</small>@enderror
            </label>
            <label>
                Tanggal transaksi
                <input type="date" name="tanggal" id="directorDate" value="{{ old('tanggal', now()->toDateString()) }}" required>
                @error('tanggal')<small class="director-field-error">{{ $message }}</small>@enderror
            </label>
            <label>
                Nominal (Rp)
                <input type="text" id="directorAmount" data-number-format-input="directorAmountRaw" inputmode="numeric" autocomplete="off" value="{{ old('jumlah') }}" placeholder="Contoh: 15.000.000" required>
                @error('jumlah')<small class="director-field-error">{{ $message }}</small>@enderror
            </label>
            <label>
                Metode / rekening
                <select name="bentuk" id="directorMethodName" required>
                    @foreach($paymentOptions as $value => $label)
                        <option value="{{ $value }}" {{ $selectedPaymentMethod === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                @error('bentuk')<small class="director-field-error">{{ $message }}</small>@enderror
            </label>
            <label class="full">
                Keterangan
                <textarea name="deskripsi" id="directorDescription" rows="3" maxlength="1000" placeholder="Jelaskan tujuan pemasukan atau penggunaan dana..." required>{{ old('deskripsi') }}</textarea>
                @error('deskripsi')<small class="director-field-error">{{ $message }}</small>@enderror
            </label>
            <label class="full">
                Lampiran dokumen / bukti bayar <span class="director-optional">(opsional)</span>
                <input type="file" name="bukti" id="directorReceipt" accept=".pdf,.png,.jpg,.jpeg">
                <small class="director-field-hint" id="directorReceiptHint">PDF, PNG, atau JPG; maksimal 5 MB.</small>
                @error('bukti')<small class="director-field-error">{{ $message }}</small>@enderror
            </label>
        </div>
        <div class="director-dialog-actions">
            <button class="director-button secondary" type="button" data-close-director>Batal</button>
            <button class="director-button primary" type="submit" id="directorSubmit">Simpan Transaksi</button>
        </div>
    </form>
</dialog>

<dialog class="director-dialog director-detail-dialog" id="directorDetailDialog" aria-labelledby="directorDetailTitle">
    <div class="director-dialog-heading">
        <div>
            <h2 id="directorDetailTitle">Detail Transaksi Direktur</h2>
            <p id="directorDetailCode"></p>
        </div>
        <button class="director-dialog-close" type="button" data-close-director-detail aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <dl class="director-detail-list">
        <div><dt>Jenis transaksi</dt><dd id="directorDetailKind"></dd></div>
        <div><dt>Tanggal</dt><dd id="directorDetailDate"></dd></div>
        <div><dt>Keterangan</dt><dd id="directorDetailDescription"></dd></div>
        <div><dt>Metode / rekening</dt><dd id="directorDetailMethod"></dd></div>
        <div><dt>Nominal</dt><dd id="directorDetailAmount"></dd></div>
        <div><dt>Bukti transaksi</dt><dd id="directorDetailReceipt"></dd></div>
    </dl>
</dialog>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/direktur.css') }}">
@endpush

@push('scripts')
<script>
    (() => {
        const dialog = document.getElementById('directorDialog');
        const detailDialog = document.getElementById('directorDetailDialog');
        const form = document.getElementById('directorForm');
        const methodOverride = document.getElementById('directorMethod');
        const directorId = document.getElementById('directorId');
        const kindSelect = document.getElementById('directorKind');
        const amountInput = document.getElementById('directorAmount');
        const paymentMethod = document.getElementById('directorMethodName');
        const title = document.getElementById('directorDialogTitle');
        const submit = document.getElementById('directorSubmit');
        const createAction = form.action;

        const resetCreateForm = () => {
            form.reset();
            form.action = createAction;
            methodOverride.disabled = true;
            directorId.disabled = true;
            kindSelect.value = 'masuk';
            amountInput.value = '';
            document.getElementById('directorAmountRaw').value = '';
            document.getElementById('directorDate').value = '{{ now()->toDateString() }}';
            title.textContent = 'Tambah Transaksi Direktur';
            submit.textContent = 'Simpan Transaksi';
            document.getElementById('directorReceiptHint').textContent = 'PDF, PNG, atau JPG; maksimal 5 MB.';
        };

        document.querySelectorAll('[data-open-director], [data-open-transaction]').forEach((button) => {
            button.addEventListener('click', () => {
                resetCreateForm();
                dialog.showModal();
            });
        });
        document.querySelectorAll('[data-close-director]').forEach((button) => {
            button.addEventListener('click', () => dialog.close());
        });

        document.querySelectorAll('[data-edit-director]').forEach((button) => {
            button.addEventListener('click', () => {
                form.reset();
                form.action = button.dataset.updateUrl;
                methodOverride.disabled = false;
                directorId.disabled = false;
                directorId.value = button.dataset.id;
                kindSelect.value = button.dataset.kind;
                document.getElementById('directorDate').value = button.dataset.date;
                amountInput.value = button.dataset.amount.replace(/\D/g, '');
                amountInput.dispatchEvent(new Event('input', { bubbles: true }));
                const methodExists = Array.from(paymentMethod.options)
                    .some((option) => option.value === button.dataset.method);
                if (!methodExists) {
                    paymentMethod.add(new Option(button.dataset.method, button.dataset.method));
                }
                paymentMethod.value = button.dataset.method;
                document.getElementById('directorDescription').value = button.dataset.description;
                document.getElementById('directorReceiptHint').textContent = button.dataset.receipt
                    ? `Bukti saat ini: ${button.dataset.receipt}. Unggah file baru jika ingin menggantinya.`
                    : 'PDF, PNG, atau JPG; maksimal 5 MB.';
                title.textContent = 'Edit Transaksi Direktur';
                submit.textContent = 'Simpan Perubahan';
                dialog.showModal();
            });
        });

        document.querySelectorAll('[data-view-director]').forEach((button) => {
            button.addEventListener('click', () => {
                document.getElementById('directorDetailCode').textContent = button.dataset.code;
                document.getElementById('directorDetailKind').textContent = button.dataset.kind;
                document.getElementById('directorDetailDate').textContent = button.dataset.date;
                document.getElementById('directorDetailDescription').textContent = button.dataset.description;
                document.getElementById('directorDetailMethod').textContent = button.dataset.method;
                document.getElementById('directorDetailAmount').textContent = button.dataset.amount;
                document.getElementById('directorDetailReceipt').textContent = button.dataset.receipt;
                detailDialog.showModal();
            });
        });

        document.querySelectorAll('[data-close-director-detail]').forEach((button) => {
            button.addEventListener('click', () => detailDialog.close());
        });

        if (@json($hasDirectorErrors)) {
            if (@json(old('_method') === 'PUT') && directorId.value) {
                const editButton = Array.from(document.querySelectorAll('[data-edit-director]'))
                    .find((button) => button.dataset.id === directorId.value);

                if (editButton) {
                    form.action = editButton.dataset.updateUrl;
                    methodOverride.disabled = false;
                    directorId.disabled = false;
                    title.textContent = 'Edit Transaksi Direktur';
                    submit.textContent = 'Simpan Perubahan';
                }
            }

            dialog.showModal();
        }
    })();
</script>
@endpush
